<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContributorUserController extends Controller
{
    public function index(): View
    {
        $users = User::whereHas('roles', function ($query): void {
            $query->where('slug', 'contributor');
        })->with(['roles' => function ($query): void {
            $query->where('slug', 'contributor');
        }])->orderBy('name')->paginate(10);

        return view('contributor.users.index', compact('users'));
    }

    public function create(): View
    {
        $roles = Role::where('slug', 'contributor')->orderBy('name')->get();

        return view('contributor.users.create', compact('roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['required', 'string', 'max:50'],
            'roles' => ['required', 'array'],
            'roles.*' => ['exists:roles,id'],
        ]);

        $allowedRoleIds = Role::where('slug', 'contributor')->pluck('id');
        abort_unless(collect($data['roles'])->diff($allowedRoleIds)->isEmpty(), 422, 'Role tidak valid untuk modul contributor.');

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        $user->roles()->sync($data['roles'] ?? []);

        Employee::updateOrCreate(
            ['user_id' => $user->id],
            [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'is_active' => true,
            ]
        );

        return redirect()->route('contributor.users.index')->with('success', 'User berhasil dibuat.');
    }

    public function edit(User $user): View
    {
        abort_unless($user->hasRole('contributor'), 404);
        $user->load(['roles', 'employee']);
        $roles = Role::where('slug', 'contributor')->orderBy('name')->get();

        return view('contributor.users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'phone' => ['required', 'string', 'max:50'],
            'roles' => ['required', 'array'],
            'roles.*' => ['exists:roles,id'],
        ]);

        $allowedRoleIds = Role::where('slug', 'contributor')->pluck('id');
        abort_unless(collect($data['roles'])->diff($allowedRoleIds)->isEmpty(), 422, 'Role tidak valid untuk modul contributor.');

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
        ]);

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();
        $user->roles()->sync($data['roles'] ?? []);

        Employee::updateOrCreate(
            ['user_id' => $user->id],
            [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'is_active' => true,
            ]
        );

        return redirect()->route('contributor.users.index')->with('success', 'User berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_unless($user->hasRole('contributor'), 404);
        $user->roles()->detach();
        $user->delete();

        return redirect()->route('contributor.users.index')->with('success', 'User berhasil dihapus.');
    }
}
