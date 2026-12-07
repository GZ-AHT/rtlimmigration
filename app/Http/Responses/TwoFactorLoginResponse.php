<?php

namespace App\Http\Responses;

use App\Support\Auth\IntendedUrl;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Fortify;

/** Same as LoginResponse, for sign-ins that pass the two-factor challenge. */
class TwoFactorLoginResponse implements TwoFactorLoginResponseContract
{
    public function toResponse($request)
    {
        IntendedUrl::dropIfForbidden($request, $request->user());

        return $request->wantsJson()
            ? new JsonResponse('', 204)
            : redirect()->intended(Fortify::redirects('login'));
    }
}
