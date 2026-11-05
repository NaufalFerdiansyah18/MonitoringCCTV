<?php

namespace Tests\Feature;

use App\Models\Camera;
use App\Models\Dvr;
use App\Models\TechnicalGroup;
use App\Models\TechnicalGroupUnitCategory;
use App\Models\Unit;
use App\Models\User;
use App\Services\PtzService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PtzExportTest extends TestCase
{
    use RefreshDatabase;

    private function kebunTeknis(): User
    {
        $group = TechnicalGroup::factory()->create();
        TechnicalGroupUnitCategory::create(['technical_group_id' => $group->id, 'kategori' => 'kebun']);

        return User::factory()->withTechnicalGroup($group)->create();
    }

    private function cameraOn(Unit $unit, string $lokasi = 'Gerbang', bool $canPtz = false): Camera
    {
        $dvr = Dvr::factory()->for($unit, 'unit')->create([
            'nama' => 'DVR '.$unit->nama,
        ]);

        return Camera::factory()->for($dvr, 'dvr')->forChannel(1)->create([
            'nama_lokasi' => $lokasi,
            'can_ptz' => $canPtz,
        ]);
    }

    private function bindPtzRequester(callable $requester): void
    {
        $this->app->instance(PtzService::class, new PtzService($requester));
    }

    public function test_guest_is_redirected_for_ptz(): void
    {
        $this->post(route('ptz.send', ['camera' => 1]), ['action' => 'start', 'code' => 'Up'])
            ->assertRedirect(route('login'));
    }

    public function test_teknis_cannot_send_ptz_to_out_of_category_camera(): void
    {
        $teknis = $this->kebunTeknis();
        $pks = Unit::factory()->create(['kategori' => 'pks']);
        $camera = $this->cameraOn($pks, canPtz: true);

        $this->actingAs($teknis)
            ->postJson(route('ptz.send', $camera), ['action' => 'start', 'code' => 'Up'])
            ->assertForbidden();
    }

    public function test_ptz_rejected_when_camera_not_ptz_capable(): void
    {
        $admin = User::factory()->superadmin()->create();
        $unit = Unit::factory()->create();
        $camera = $this->cameraOn($unit, canPtz: false);

        $this->actingAs($admin)
            ->postJson(route('ptz.send', $camera), ['action' => 'start', 'code' => 'Up'])
            ->assertStatus(422);
    }

    public function test_ptz_send_builds_correct_cgi_url_and_never_leaks_credentials(): void
    {
        $admin = User::factory()->superadmin()->create();
        $unit = Unit::factory()->create();
        $dvr = Dvr::factory()->for($unit, 'unit')->create([
            'ip_local' => '192.168.1.50',
            'port_local' => 554,
            'username' => 'admin',
            'password' => 'rahasia-p',
        ]);
        $camera = Camera::factory()->for($dvr, 'dvr')->forChannel(1)->create([
            'nama_lokasi' => 'PTZ Gate',
            'can_ptz' => true,
        ]);

        $captured = [];
        $this->bindPtzRequester(function (string $url, string $username, string $password) use (&$captured): bool {
            $captured = ['url' => $url, 'user' => $username, 'pass' => $password];

            return true;
        });

        $response = $this->actingAs($admin)
            ->postJson(route('ptz.send', $camera), ['action' => 'start', 'code' => 'Up'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame(
            'http://192.168.1.50:554/cgi-bin/ptz_control.cgi?action=start&code=Up&channel=1',
            $captured['url']
        );
        $this->assertSame('admin', $captured['user']);
        $this->assertSame('rahasia-p', $captured['pass']);
        $this->assertStringNotContainsString('rahasia-p', (string) $response->getContent());
        $this->assertStringNotContainsString('rtsp://', (string) $response->getContent());
        $this->assertStringNotContainsString('Basic ', (string) $response->getContent());
    }

    public function test_ptz_stop_normalizes_code_to_stop(): void
    {
        $admin = User::factory()->superadmin()->create();
        $unit = Unit::factory()->create();
        $dvr = Dvr::factory()->for($unit, 'unit')->create([
            'ip_local' => '192.168.1.50',
            'port_local' => 554,
        ]);
        $camera = Camera::factory()->for($dvr, 'dvr')->forChannel(2)->create([
            'can_ptz' => true,
        ]);

        $captured = [];
        $this->bindPtzRequester(function (string $url) use (&$captured): bool {
            $captured['url'] = $url;

            return true;
        });

        $this->actingAs($admin)
            ->postJson(route('ptz.send', $camera), ['action' => 'stop', 'code' => 'Up'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertStringEndsWith('action=stop&code=Stop&channel=2', $captured['url']);
    }
}
