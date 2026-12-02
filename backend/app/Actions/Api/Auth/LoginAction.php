<?php

namespace App\Actions\Api\Auth;

use App\Data\Auth\AuthTokenData;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginAction
{
    public function execute(string $email, string $password): AuthTokenData
    {
        $user = User::where('email', Str::lower($email))->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        return new AuthTokenData(
            token: $user->createToken('app')->plainTextToken,
        );
    }
}
