<?php

namespace Tests\Feature;

use App\Models\Camera;
use App\Models\CameraDowntime;
use App\Models\CameraMonitorRun;
use App\Models\Dvr;
use App\Models\Unit;
use App\Models\User;
use App\Services\RtspProber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_monitor_tracks_offline_online_offline_transitions_and_uptime(): void
    {
        $unit = Unit::factory()->create(['kategori' => 'pks', 'nama' => 'PKS Sei Galuh']);
        $dvr = Dvr::factory()->for($unit, 'unit')->create(['nama' => 'DVR Utama']);
        $cam1 = Camera::factory()->for($dvr, 'dvr')->forChannel(1)->create(['nama_lokasi' => 'Gerbang']);
        $cam2 = Camera::factory()->for($dvr, 'dvr')->forChannel(2)->create(['nama_lokasi' => 'Timbangan']);

        // Simulasi waktu: 10:00 -> cam1 offline, cam2 online (gangguan kamera tunggal)
        Carbon::setTestNow(Carbon::parse('2026-12-08 10:00:00'));
        $this->app->instance(RtspProber::class, new RtspProber(null, function (array $cmd) {
            return str_contains(implode(' ', $cmd), 'channel=2');
        }));
        $this->artisan('cctv:monitor')->assertExitCode(0);

        $this->assertDatabaseCount('camera_downtimes', 1);
        $this->assertDatabaseCount('camera_monitor_runs', 1);

        $firstIncident = CameraDowntime::first();
        $this->assertSame($cam1->id, $firstIncident->camera_id);
        $this->assertNull($firstIncident->ended_at);
        $this->assertSame(CameraDowntime::SCOPE_CAMERA, $firstIncident->failure_scope);

        // 10:10 -> cam1 masih offline -> tidak membuat baris baru, durasi bertambah (600 dtk)
        Carbon::setTestNow(Carbon::parse('2026-12-08 10:10:00'));
        $this->artisan('cctv:monitor')->assertExitCode(0);
        $this->assertDatabaseCount('camera_downtimes', 1);
        $this->assertSame(600, $firstIncident->fresh()->duration_seconds);

        // 10:15 -> cam1 kembali online -> insiden ditutup (900 dtk)
        Carbon::setTestNow(Carbon::parse('2026-12-08 10:15:00'));
        $this->app->instance(RtspProber::class, new RtspProber(null, fn () => true));
        $this->artisan('cctv:monitor')->assertExitCode(0);

        $firstIncident->refresh();
        $this->assertNotNull($firstIncident->ended_at);
        $this->assertSame(900, $firstIncident->duration_seconds);

        // 10:20 -> seluruh channel pada DVR offline -> buat insiden baru bertipe dvr
        Carbon::setTestNow(Carbon::parse('2026-12-08 10:20:00'));
        $this->app->instance(RtspProber::class, new RtspProber(null, fn () => false));
        $this->artisan('cctv:monitor')->assertExitCode(0);

        $this->assertDatabaseCount('camera_downtimes', 3); // 1 lama + 2 baru (cam1 & cam2)
        $latestCam1 = CameraDowntime::where('camera_id', $cam1->id)->latest('id')->first();
        $this->assertNull($latestCam1->ended_at);
        $this->assertSame(CameraDowntime::SCOPE_DVR, $latestCam1->failure_scope);

        // Buka halaman laporan sebagai superadmin
        $superadmin = User::factory()->superadmin()->create();
        $response = $this->actingAs($superadmin)->get(route('reports.index'));
        $response->assertOk()
            ->assertSee('PKS Sei Galuh')
            ->assertSee('Gerbang')
            ->assertSee('DVR / Internet Unit');
    }

    public function test_superadmin_can_reset_report_hours_and_non_superadmin_is_forbidden(): void
    {
        $unit = Unit::factory()->create(['kategori' => 'pks', 'nama' => 'PKS Sei Galuh']);
        $dvr = Dvr::factory()->for($unit, 'unit')->create();
        $cam = Camera::factory()->for($dvr, 'dvr')->forChannel(1)->create();

        CameraMonitorRun::create([
            'checked_at' => now()->subHour(),
            'interval_seconds' => 300,
            'total_cameras' => 1,
            'online_cameras' => 0,
            'offline_cameras' => 1,
        ]);

        CameraDowntime::create([
            'camera_id' => $cam->id,
            'dvr_id' => $dvr->id,
            'unit_id' => $unit->id,
            'started_at' => now()->subHour(),
            'ended_at' => null,
            'duration_seconds' => 3600,
            'failure_scope' => CameraDowntime::SCOPE_DVR,
        ]);

        $teknis = User::factory()->create(['role' => User::ROLE_TEKNIS, 'unit_id' => $unit->id]);
        $this->actingAs($teknis)
            ->post(route('reports.reset'))
            ->assertForbidden();

        $superadmin = User::factory()->superadmin()->create();
        $this->actingAs($superadmin)
            ->post(route('reports.reset'))
            ->assertRedirect(route('reports.index'));

        $this->assertDatabaseCount('camera_downtimes', 0);
        $this->assertDatabaseCount('camera_monitor_runs', 0);
    }

    public function test_report_respects_unit_access_and_allows_updating_note_and_export(): void
    {
        $unitA = Unit::factory()->create(['kategori' => 'pks', 'nama' => 'PKS Unit A']);
        $unitB = Unit::factory()->create(['kategori' => 'kebun', 'nama' => 'Kebun Unit B']);

        $dvrA = Dvr::factory()->for($unitA, 'unit')->create();
        $dvrB = Dvr::factory()->for($unitB, 'unit')->create();

        $camA = Camera::factory()->for($dvrA, 'dvr')->forChannel(1)->create(['nama_lokasi' => 'Cam A']);
        $camB = Camera::factory()->for($dvrB, 'dvr')->forChannel(1)->create(['nama_lokasi' => 'Cam B']);

        CameraMonitorRun::create([
            'checked_at' => now()->subMinutes(10),
            'interval_seconds' => 300,
            'total_cameras' => 2,
            'online_cameras' => 0,
            'offline_cameras' => 2,
            'avg_latency_ms' => 120,
        ]);

        $downtimeA = CameraDowntime::create([
            'camera_id' => $camA->id,
            'dvr_id' => $dvrA->id,
            'unit_id' => $unitA->id,
            'started_at' => now()->subMinutes(10),
            'ended_at' => now()->subMinutes(5),
            'duration_seconds' => 300,
            'failure_scope' => CameraDowntime::SCOPE_CAMERA,
        ]);

        $downtimeB = CameraDowntime::create([
            'camera_id' => $camB->id,
            'dvr_id' => $dvrB->id,
            'unit_id' => $unitB->id,
            'started_at' => now()->subMinutes(10),
            'ended_at' => now()->subMinutes(5),
            'duration_seconds' => 300,
            'failure_scope' => CameraDowntime::SCOPE_DVR,
        ]);

        $userA = User::factory()->create([
            'role' => User::ROLE_TEKNIS,
            'unit_id' => $unitA->id,
        ]);

        // User unit A hanya boleh melihat unit A
        $this->actingAs($userA)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('PKS Unit A')
            ->assertDontSee('Kebun Unit B');

        // User unit A ditolak jika memfilter unit B atau mengubah catatan unit B
        $this->actingAs($userA)
            ->get(route('reports.index', ['unit_id' => $unitB->id]))
            ->assertForbidden();

        $this->actingAs($userA)
            ->patch(route('reports.incidents.note', $downtimeB), ['note' => 'Hack'])
            ->assertForbidden();

        // User unit A bisa menyimpan catatan insiden miliknya dan export CSV
        $this->actingAs($userA)
            ->patch(route('reports.incidents.note', $downtimeA), ['note' => 'Adaptor diganti'])
            ->assertRedirect();

        $this->assertSame('Adaptor diganti', $downtimeA->fresh()->note);

        $export = $this->actingAs($userA)->get(route('reports.export'));
        $export->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('PKS Unit A', $export->getContent());
        $this->assertStringContainsString('Adaptor diganti', $export->getContent());
        $this->assertStringNotContainsString('Kebun Unit B', $export->getContent());
    }

    public function test_unit_filter_scopes_categories_and_camera_locations_to_selected_unit(): void
    {
        $unitPks = Unit::factory()->create(['kategori' => 'pks', 'nama' => 'PKS Sei Galuh']);
        $unitBiogas = Unit::factory()->create(['kategori' => 'biogas', 'nama' => 'Biogas 1']);

        $dvrPks = Dvr::factory()->for($unitPks, 'unit')->create();
        $dvrBiogas = Dvr::factory()->for($unitBiogas, 'unit')->create();

        $camPks1 = Camera::factory()->for($dvrPks, 'dvr')->forChannel(1)->create([
            'nama_lokasi' => 'PINTU GERBANG',
            'kategori' => 'GERBANG',
        ]);
        Camera::factory()->for($dvrPks, 'dvr')->forChannel(2)->create([
            'nama_lokasi' => 'TIMBANGAN 1',
            'kategori' => 'JEMBATAN TIMBANG',
        ]);
        $camBiogas = Camera::factory()->for($dvrBiogas, 'dvr')->forChannel(1)->create([
            'nama_lokasi' => 'Reaktor Anaerobik',
            'kategori' => 'Reaktor',
        ]);

        $superadmin = User::factory()->superadmin()->create();

        // Filter ke PKS Sei Galuh: hanya kategori & lokasi milik PKS Sei Galuh yang muncul
        $res = $this->actingAs($superadmin)->get(route('reports.index', ['unit_id' => $unitPks->id]));
        $res->assertOk()
            ->assertViewHas('cameraKategoris', fn ($cats) => $cats->contains('GERBANG') && $cats->contains('JEMBATAN TIMBANG') && ! $cats->contains('Reaktor'))
            ->assertViewHas('availableCameras', fn ($cams) => $cams->contains('id', $camPks1->id) && ! $cams->contains('id', $camBiogas->id))
            ->assertSee('PINTU GERBANG')
            ->assertDontSee('Reaktor Anaerobik');

        // Jika berpindah unit sambil membawa kategori/camera_id lama milik Biogas, otomatis dibersihkan
        $resStale = $this->actingAs($superadmin)->get(route('reports.index', [
            'unit_id' => $unitPks->id,
            'kategori' => 'Reaktor',
            'camera_id' => $camBiogas->id,
        ]));
        $resStale->assertOk()
            ->assertViewHas('filters', fn ($f) => $f['unit_id'] === $unitPks->id && $f['kategori'] === '' && $f['camera_id'] === null)
            ->assertSee('PINTU GERBANG')
            ->assertSee('TIMBANGAN 1');

        // Filter lokasi kamera spesifik di dalam unit yang dipilih
        $resLoc = $this->actingAs($superadmin)->get(route('reports.index', [
            'unit_id' => $unitPks->id,
            'camera_id' => $camPks1->id,
        ]));
        $resLoc->assertOk()
            ->assertViewHas('camerasSummary', fn ($rows) => $rows->count() === 1 && $rows->first()['camera']->id === $camPks1->id);
    }

    public function test_unchecked_units_do_not_show_fake_100_percent_uptime_or_mati_count(): void
    {
        $checkedUnit = Unit::factory()->create(['kategori' => 'pks', 'nama' => 'PKS Checked']);
        $uncheckedUnit = Unit::factory()->create(['kategori' => 'pks', 'nama' => 'PKS Unchecked']);

        $checkedDvr = Dvr::factory()->for($checkedUnit, 'unit')->create();
        $uncheckedDvr = Dvr::factory()->for($uncheckedUnit, 'unit')->create();

        Camera::factory()->for($checkedDvr, 'dvr')->forChannel(1)->create([
            'is_online' => true,
            'last_checked_at' => now(),
            'latency_ms' => 120,
        ]);

        Camera::factory()->for($uncheckedDvr, 'dvr')->forChannel(1)->create([
            'is_online' => false,
            'last_checked_at' => null,
            'latency_ms' => null,
        ]);

        CameraMonitorRun::create([
            'checked_at' => now()->subMinutes(5),
            'interval_seconds' => 300,
            'total_cameras' => 1,
            'online_cameras' => 1,
            'offline_cameras' => 0,
            'avg_latency_ms' => 120,
        ]);

        $superadmin = User::factory()->superadmin()->create();
        $res = $this->actingAs($superadmin)->get(route('reports.index'));

        $res->assertOk()
            ->assertSee('display: block;', false)
            ->assertSee('1 Belum dicek')
            ->assertSee('Belum Ada Data')
            ->assertViewHas('unitsSummary', function ($units) use ($checkedUnit, $uncheckedUnit) {
                $checkedRow = $units->firstWhere('unit.id', $checkedUnit->id);
                $uncheckedRow = $units->firstWhere('unit.id', $uncheckedUnit->id);

                return $checkedRow !== null
                    && $checkedRow['uptime_percent'] === 100.0
                    && $checkedRow['online_now'] === 1
                    && $uncheckedRow !== null
                    && $uncheckedRow['uptime_percent'] === null
                    && $uncheckedRow['offline_now'] === 0
                    && $uncheckedRow['unchecked_now'] === 1;
            });
    }

    public function test_scope_filter_filters_incident_timeline_without_hiding_dvr_downtime_from_uptime(): void
    {
        $unitCam = Unit::factory()->create(['kategori' => 'pks', 'nama' => 'PKS 10']);
        $unitDvr = Unit::factory()->create(['kategori' => 'pks', 'nama' => 'PKS Tanjung Medan']);

        $dvrCam = Dvr::factory()->for($unitCam, 'unit')->create();
        $dvrOut = Dvr::factory()->for($unitDvr, 'unit')->create();

        $camOnline = Camera::factory()->for($dvrCam, 'dvr')->forChannel(1)->create([
            'is_online' => true,
            'last_checked_at' => now(),
        ]);
        $camBroken = Camera::factory()->for($dvrCam, 'dvr')->forChannel(2)->create([
            'is_online' => false,
            'last_checked_at' => now(),
        ]);
        $camDvrDown = Camera::factory()->for($dvrOut, 'dvr')->forChannel(1)->create([
            'is_online' => false,
            'last_checked_at' => now(),
        ]);

        CameraMonitorRun::create([
            'checked_at' => now()->subMinutes(5),
            'interval_seconds' => 300,
            'total_cameras' => 3,
            'online_cameras' => 1,
            'offline_cameras' => 2,
        ]);

        CameraDowntime::create([
            'camera_id' => $camBroken->id,
            'dvr_id' => $dvrCam->id,
            'unit_id' => $unitCam->id,
            'started_at' => now()->subMinutes(5),
            'ended_at' => null,
            'duration_seconds' => 300,
            'failure_scope' => CameraDowntime::SCOPE_CAMERA,
        ]);

        CameraDowntime::create([
            'camera_id' => $camDvrDown->id,
            'dvr_id' => $dvrOut->id,
            'unit_id' => $unitDvr->id,
            'started_at' => now()->subMinutes(5),
            'ended_at' => null,
            'duration_seconds' => 300,
            'failure_scope' => CameraDowntime::SCOPE_DVR,
        ]);

        $superadmin = User::factory()->superadmin()->create();
        $res = $this->actingAs($superadmin)->get(route('reports.index', ['scope' => 'camera']));

        $res->assertOk()
            ->assertViewHas('incidents', fn ($incidents) => $incidents->count() === 1 && $incidents->first()->unit_id === $unitCam->id)
            ->assertViewHas('unitsSummary', function ($units) use ($unitCam, $unitDvr) {
                $rowCam = $units->firstWhere('unit.id', $unitCam->id);
                $rowDvr = $units->firstWhere('unit.id', $unitDvr->id);

                return $rowCam !== null
                    && $rowCam['uptime_percent'] === 50.0
                    && $rowDvr !== null
                    && $rowDvr['uptime_percent'] === 0.0;
            });
    }
}
