<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\PhoneNumber;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use RegistersUsers;

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
        $this->middleware('throttle:5,1')->only('register');
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data)
    {
        $data['email'] = mb_strtolower(trim((string) ($data['email'] ?? '')));

        return Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:users,username'],
            'preferred_language' => ['required', Rule::in(array_keys(config('app.supported_locales')))],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone_number' => ['nullable', 'string', 'max:32', new PhoneNumber()],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'agree' => ['sometimes', 'accepted'],
        ], [
            'agree.accepted' => 'You must agree to the terms and policy to create an account.',
        ]);
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @return User
     */
    protected function create(array $data)
    {
        $phoneNumber = trim((string) ($data['phone_number'] ?? ''));

        return User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => mb_strtolower(trim($data['email'])),
            'phone_number' => $phoneNumber !== '' ? $phoneNumber : null,
            'phone_number_normalized' => PhoneNumber::normalize($phoneNumber),
            'password' => $data['password'],
            'preferred_language' => $data['preferred_language'],
        ]);
    }
}
