<?php

namespace App\Http\Controllers;

use App\Models\Camera;
use App\Models\Unit;
use App\Services\StreamManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LiveviewController extends Controller
{
    public function __construct(private StreamManager $streams)
    {
        //
    }

    public function start(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'camera_id' => ['required', 'integer'],
            'mode' => ['required', 'in:local,public'],
            'subtype' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $camera = Camera::with('dvr.unit')->find($validated['camera_id']);
        $this->authorizeUnit($camera?->dvr?->unit);

        $sessionId = $request->session()->getId();
        // Lepaskan lock sesi secepatnya agar request paralel lain tidak terblokir
        $request->session()->save();

        $subtype = isset($validated['subtype'])
            ? (int) $validated['subtype']
            : (int) config('cctv.grid_subtype', 1);

        $result = $this->streams->start($camera, $validated['mode'], $subtype);
        if (! empty($result['streamKey'])) {
            $this->streams->touchViewer($result['streamKey'], $sessionId);
        }

        return response()->json($result);
    }

    public function stop(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'stream_key' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9\-_]+$/'],
        ]);

        $sessionId = $request->session()->getId();
        $this->authorizeStreamKey($validated['stream_key']);
        $request->session()->save();

        $this->streams->stop($validated['stream_key'], $sessionId);

        return response()->json(['ok' => true]);
    }

    public function stopAll(): JsonResponse
    {
        $this->streams->stopAll();

        return response()->json(['ok' => true]);
    }

    public function status(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'stream_key' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9\-_]+$/'],
        ]);

        $this->authorizeStreamKey($validated['stream_key']);

        $sessionId = $request->session()->getId();
        // Lepaskan lock sesi secepatnya agar request paralel lain tidak terblokir
        $request->session()->save();

        $status = $this->streams->status($validated['stream_key']);
        if ($status === 'connected') {
            $this->streams->touchViewer($validated['stream_key'], $sessionId);
        }

        return response()->json([
            'status' => $status,
            'error' => $status === 'failed' ? $this->streams->error($validated['stream_key']) : null,
        ]);
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'stream_keys' => ['required', 'array', 'max:64'],
            'stream_keys.*' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9\-_]+$/'],
        ]);

        foreach ($validated['stream_keys'] as $streamKey) {
            $this->authorizeStreamKey($streamKey);
        }

        $sessionId = $request->session()->getId();
        $request->session()->save();

        $dead = $this->streams->touchViewers($validated['stream_keys'], $sessionId);

        return response()->json([
            'ok' => true,
            'dead' => $dead,
        ]);
    }

    private function authorizeUnit(?Unit $unit): void
    {
        if ($unit === null) {
            abort(404);
        }

        $user = Auth::user();
        if ($user->isSuperadmin()) {
            return;
        }

        if ($user->unit_id !== null) {
            if ($unit->id !== $user->unit_id) {
                abort(403);
            }
            return;
        }

        $categories = $user->allowedUnitCategories()->all();
        if (! in_array($unit->kategori, $categories, true)) {
            abort(403);
        }
    }

    private function authorizeStreamKey(string $streamKey): void
    {
        $user = Auth::user();
        if ($user && $user->isSuperadmin()) {
            return;
        }

        if (preg_match('/^cam-(\d+)$/', $streamKey, $m) !== 1) {
            return;
        }

        $cameraId = (int) $m[1];

        // Cache izin akses kamera dalam sesi untuk menghindari query SQLite berulang setiap detik
        $allowed = session('auth_cams', []);
        if (in_array($cameraId, $allowed, true)) {
            return;
        }

        $camera = Camera::with('dvr.unit')->find($cameraId);
        if ($camera !== null) {
            $this->authorizeUnit($camera->dvr->unit);
            $allowed[] = $cameraId;
            session(['auth_cams' => $allowed]);
        }
    }
}
