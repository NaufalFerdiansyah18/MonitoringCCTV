<?php

namespace App\Http\Controllers;

use App\Models\Dvr;
use App\Models\Unit;
use App\Services\StreamManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private StreamManager $streams)
    {
        //
    }

    public function index(Request $request): View
    {
        $user = Auth::user();

        $units = Unit::query()
            ->whereIn('kategori', $user->allowedUnitCategories()->all())
            ->with('dvrs.cameras')
            ->orderBy('kategori')
            ->orderBy('nama')
            ->get();

        $selectedUnit = null;
        $selectedDvr = null;
        $kategori = trim((string) $request->string('kategori'));

        if ($request->filled('dvr')) {
            $selectedDvr = Dvr::with(['unit', 'cameras'])->find($request->integer('dvr'));

            abort_unless($selectedDvr !== null, 404);
            abort_unless($units->contains('id', $selectedDvr->unit_id), 403);

            $selectedUnit = $selectedDvr->unit;
            $selectedUnit->setRelation('dvrs', collect([$selectedDvr]));
        } elseif ($request->filled('unit')) {
            $requestedUnit = Unit::find($request->integer('unit'));

            abort_unless($requestedUnit !== null, 404);
            abort_unless($units->contains('id', $requestedUnit->id), 403);

            $selectedUnit = $requestedUnit->load('dvrs.cameras');
        }

        if ($selectedUnit !== null) {
            $lastUnitId = session('last_selected_unit_id');
            session(['last_selected_unit_id' => $selectedUnit->id]);

            // Hanya hentikan stream lama ketika pengguna BERPINDAH ke unit yang berbeda
            // Jika masih di unit yang sama (refresh/filter kategori), biarkan stream berjalan
            if ($lastUnitId !== null && $lastUnitId !== $selectedUnit->id) {
                $currentCameraKeys = $selectedUnit->dvrs->flatMap(fn (Dvr $dvr) => $dvr->cameras)->map(fn ($c) => 'cam-'.$c->id)->all();
                $this->streams->stopExcept($currentCameraKeys);
            }
        } else {
            // Ketika berada di halaman utama (pilih unit), matikan seluruh siaran yang masih menyala
            session()->forget('last_selected_unit_id');
            $this->streams->stopAll();
        }

        $cameraKategoris = $selectedUnit
            ? $selectedUnit->dvrs->flatMap(fn ($dvr) => $dvr->cameras->pluck('kategori'))
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all()
            : [];

        if ($selectedUnit !== null && $kategori !== '') {
            $selectedUnit->dvrs->each(function (Dvr $dvr) use ($kategori) {
                $dvr->setRelation('cameras', $dvr->cameras->where('kategori', $kategori)->values());
            });
        }

        $justLoggedIn = (bool) $request->session()->pull('just_logged_in', false);

        return view('dashboard.index', [
            'units' => $units,
            'selectedUnit' => $selectedUnit,
            'selectedDvr' => $selectedDvr,
            'mode' => config('cctv.mode'),
            'kategori' => $kategori,
            'cameraKategoris' => $cameraKategoris,
            'justLoggedIn' => $justLoggedIn,
        ]);
    }
}
