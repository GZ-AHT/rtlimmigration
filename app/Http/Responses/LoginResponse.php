<?php

namespace App\Http\Responses;

use App\Support\Auth\IntendedUrl;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;

/** Fortify's default login response, minus an intended page the user may not open. */
class LoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        IntendedUrl::dropIfForbidden($request, $request->user());

        return $request->wantsJson()
            ? new JsonResponse(['two_factor' => false], 200)
            : redirect()->intended(Fortify::redirects('login'));
    }
}
