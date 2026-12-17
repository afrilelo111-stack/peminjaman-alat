<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->whereNull('deleted_at'),
            ],
            'password' => [
                'required',
                'confirmed',
                Rules\Password::defaults(),
            ],
        ], [
            'email.unique' => 'Alamat email ini sudah digunakan oleh akun aktif.',
        ]);

        $user = DB::transaction(function () use ($request) {
            $softDeletedUser = User::withTrashed()
                ->where('email', $request->email)
                ->lockForUpdate()
                ->first();

            if ($softDeletedUser) {
                $softDeletedUser->restore();
                $softDeletedUser->forceFill([
                    'name' => $request->name,
                    'password' => Hash::make($request->password),
                    'role' => 'user',
                    'email_verified_at' => null,
                ])->save();

                return $softDeletedUser;
            }

            return User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'user',
            ]);
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('user.alats.index');
    }
}