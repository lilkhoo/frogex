<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'user' => $request->user()->only([
                'id', 'name', 'email', 'phone', 'nik', 'avatar_url', 'notify_email',
            ]),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name'         => ['required', 'string', 'max:120'],
            'email'        => ['required', 'email', 'max:160', Rule::unique('users')->ignore($user->id)],
            'phone'        => ['nullable', 'string', 'max:30'],
            'nik'          => ['nullable', 'string', 'max:50', Rule::unique('users')->ignore($user->id)],
            'notify_email' => ['boolean'],
            'avatar'       => ['nullable', 'image', 'max:4096'],
        ]);

        if ($request->hasFile('avatar')) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $file = $request->file('avatar');
            $name = (string) Str::uuid() . '.' . $file->getClientOriginalExtension();
            $data['avatar_path'] = $file->storeAs('avatars', $name, 'public');
        }

        unset($data['avatar']);
        $user->fill($data)->save();

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update(['password' => Hash::make($data['password'])]);

        return back()->with('success', 'Password berhasil diubah.');
    }
}
