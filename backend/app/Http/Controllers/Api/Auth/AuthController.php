<?php

namespace App\Http\Controllers\Api\Auth;

use App\Actions\Api\Auth\LoginAction;
use App\Http\Requests\Api\Auth\LoginRequest;
use App\Http\Resources\Api\Auth\AuthTokenResource;

class AuthController
{
    /**
     * Log in
     *
     * Issues a personal access token for the given credentials. Send the token
     * as an `Authorization: Bearer` header on subsequent requests. Wrong
     * credentials are a 422 on `email`.
     */
    public function login(LoginRequest $request, LoginAction $action): AuthTokenResource
    {
        $data = $action->execute(
            $request->string('email')->toString(),
            $request->string('password')->toString(),
        );

        return new AuthTokenResource($data);
    }
}
