<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\PhoneNumber;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class ResetPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset requests
    | and uses a simple trait to include this behavior. You're free to
    | explore this trait and override any methods you wish to tweak.
    |
    */

    use ResetsPasswords;

    public function __construct()
    {
        $this->middleware('throttle:10,1')->only('reset');
    }

    public function showResetForm(Request $request)
    {
        return view('auth.passwords.reset')->with([
            'token' => $request->route()->parameter('token'),
            'identifier' => $request->query('identifier', $request->query('email')),
        ]);
    }

    public function reset(Request $request)
    {
        $request->merge([
            'identifier' => $request->input('identifier', $request->input('email')),
        ]);
        $validated = $request->validate([
            'identifier' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! filter_var($value, FILTER_VALIDATE_EMAIL) && ! PhoneNumber::isSearchInput($value)) {
                        $fail(__('Enter a valid email address or phone number.'));
                    }
                },
            ],
            'token' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ]);

        $identifier = trim($validated['identifier']);
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            $accountCredentials = ['email' => mb_strtolower($identifier)];
        } else {
            $normalizedPhone = PhoneNumber::normalize($identifier);
            $phoneMatches = User::query()
                ->where('phone_number_normalized', $normalizedPhone)
                ->count();

            $accountCredentials = $normalizedPhone !== null && $phoneMatches === 1
                ? ['phone_number_normalized' => $normalizedPhone]
                : ['phone_number_normalized' => '__unmatched__'];
        }

        $response = $this->broker()->reset(
            $accountCredentials + [
                'token' => $validated['token'],
                'password' => $validated['password'],
                'password_confirmation' => $validated['password_confirmation'],
            ],
            function ($user, string $password): void {
                $this->resetPassword($user, $password);
            }
        );

        if ($response === Password::PASSWORD_RESET) {
            return $this->sendResetResponse($request, $response);
        }

        if ($request->wantsJson()) {
            return new JsonResponse(['message' => trans($response)], 422);
        }

        return back()->withInput($request->only('identifier'))
            ->withErrors(['token' => trans($response)]);
    }

    /**
     * Where to redirect users after resetting their password.
     *
     * @var string
     */
    protected $redirectTo = '/home';
}
