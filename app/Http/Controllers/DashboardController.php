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

        $query = Unit::query()
            ->orderBy('kategori')
            ->orderBy('nama');

        if (! $user->isSuperadmin()) {
            if ($user->unit_id !== null) {
                $query->where('id', $user->unit_id);
            } else {
                $query->whereIn('kategori', $user->allowedUnitCategories()->all());
            }
        }

        // Optimasi: Jika user sedang membuka liveview (unit atau dvr spesifik),
        // jangan eager load 180 kamera dari seluruh 40 unit agar hemat memori & CPU.
        $isViewingLiveview = $request->filled('unit') || $request->filled('dvr');
        if (! $isViewingLiveview) {
            $query->with(['dvrs' => fn ($q) => $q->select('id', 'unit_id')->withCount('cameras')]);
        }

        $units = $query->get();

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
            $requestedUnit = Unit::with('dvrs.cameras')->find($request->integer('unit'));

            abort_unless($requestedUnit !== null, 404);
            abort_unless($units->contains('id', $requestedUnit->id), 403);

            $selectedUnit = $requestedUnit;
        } elseif ($units->count() === 1) {
            // Akun khusus 1 unit otomatis langsung membuka liveview unit miliknya
            $selectedUnit = $units->first()->load('dvrs.cameras');
        }

        if ($selectedUnit !== null) {
            session(['last_selected_unit_id' => $selectedUnit->id]);
        } else {
            session()->forget('last_selected_unit_id');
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
