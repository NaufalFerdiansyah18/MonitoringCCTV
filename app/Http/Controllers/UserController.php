<?php

namespace App\Http\Controllers;

use App\Models\TechnicalGroup;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::with(['technicalGroup', 'unit']);

        if ($request->filled('search')) {
            $search = trim($request->string('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->string('role'));
        }

        $users = $query->orderByDesc('id')->paginate(10)->withQueryString();

        return view('users.index', ['users' => $users]);
    }

    public function create(): View
    {
        return view('users.create', [
            'groups' => $this->groups(),
            'units' => $this->units(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:255', Rule::unique('users', 'username')],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in([User::ROLE_SUPERADMIN, User::ROLE_TEKNIS])],
            'technical_group_id' => ['nullable', 'exists:technical_groups,id'],
            'unit_id' => ['nullable', 'exists:units,id'],
        ]);

        $data['username'] = filled($data['username'] ?? null) ? trim($data['username']) : null;

        if ($data['role'] === User::ROLE_SUPERADMIN) {
            $data['technical_group_id'] = null;
            $data['unit_id'] = null;
        } elseif (empty($data['technical_group_id']) && empty($data['unit_id'])) {
            return back()->withInput()->withErrors(['technical_group_id' => 'Pilih salah satu: Grup Teknis (Bagian) atau Unit Khusus untuk staf teknis.']);
        }

        User::create($data);

        return redirect()->route('admin.users.index')
            ->with('success', 'User berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('users.edit', [
            'user' => $user,
            'groups' => $this->groups(),
            'units' => $this->units(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if ($user->is(Auth::user())) {
            $request->merge([
                'role' => User::ROLE_SUPERADMIN,
                'technical_group_id' => null,
                'unit_id' => null,
            ]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', Rule::in([User::ROLE_SUPERADMIN, User::ROLE_TEKNIS])],
            'technical_group_id' => ['nullable', 'exists:technical_groups,id'],
            'unit_id' => ['nullable', 'exists:units,id'],
        ]);

        $data['username'] = filled($data['username'] ?? null) ? trim($data['username']) : null;

        if ($user->is(Auth::user())) {
            $data['role'] = User::ROLE_SUPERADMIN;
            $data['technical_group_id'] = null;
            $data['unit_id'] = null;
        }

        if ($data['role'] === User::ROLE_SUPERADMIN) {
            $data['technical_group_id'] = null;
            $data['unit_id'] = null;
        } elseif (empty($data['technical_group_id']) && empty($data['unit_id'])) {
            return back()->withInput()->withErrors(['technical_group_id' => 'Pilih salah satu: Grup Teknis (Bagian) atau Unit Khusus untuk staf teknis.']);
        }

        $user->fill([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'role' => $data['role'],
            'technical_group_id' => $data['technical_group_id'],
            'unit_id' => $data['unit_id'],
        ]);

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        return redirect()->route('admin.users.index')
            ->with('success', 'User berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is(Auth::user())) {
            abort(403, 'Tidak dapat menghapus akun yang sedang digunakan.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', 'User berhasil dihapus.');
    }

    private function groups()
    {
        return TechnicalGroup::orderBy('nama')->get();
    }

    private function units()
    {
        return Unit::orderBy('kategori')->orderBy('nama')->get();
    }
}
