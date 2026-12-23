<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        return view('users.index', ['users' => User::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('users.form', ['user' => new User(['role' => 'admin', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users'],
            'role' => ['required', Rule::in(array_keys(User::STAFF_ROLES))],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        // Password dari pemilik hanya sementara: pengguna wajib menggantinya saat login
        User::create([...$data, 'is_active' => true, 'must_change_password' => true]);

        return redirect()->route('users.index')->with('success', 'Pengguna ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users')->ignore($user)],
            // Akun penyewa tetap penyewa, akun pengelola tetap pengelola
            'role' => ['required', Rule::in($user->isTenant() ? ['tenant'] : array_keys(User::STAFF_ROLES))],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);
        if (blank($data['password'])) {
            unset($data['password']);
        } elseif (! $user->is($request->user())) {
            $data['must_change_password'] = true;
        }
        $data['is_active'] = $request->boolean('is_active');

        if ($user->is($request->user()) && ($data['role'] !== 'owner' || ! $data['is_active'])) {
            return back()->with('error', 'Anda tidak dapat menurunkan peran atau menonaktifkan akun sendiri.');
        }
        $user->update($data);

        return redirect()->route('users.index')->with('success', 'Pengguna diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Tidak dapat menghapus akun sendiri.');
        }
        $user->delete();

        return back()->with('success', 'Pengguna dihapus.');
    }
}
