<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function edit()
    {
        return view('settings.edit', ['user' => Auth::user()]);
    }

    public function updateEmail(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore(Auth::id())],
            'allow_email_lookup' => ['sometimes', 'required', 'boolean'],
        ]);

        $user = $request->user();
        $user->email = mb_strtolower(trim($validated['email']));
        $user->allow_email_lookup = (bool) ($validated['allow_email_lookup'] ?? false);
        $user->save();

        return back()->with('email_status', __('Email address updated successfully.'));
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.current_password' => __('Current password is incorrect.'),
        ]);

        $user = $request->user();
        $user->password = $validated['password'];
        $user->setRememberToken(Str::random(60));
        $user->save();
        $request->session()->regenerate();

        return back()->with('password_status', __('Password changed successfully.'));
    }
}
