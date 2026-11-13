<?php

namespace App\Http\Responses;

use App\Support\MensagensDeAcesso;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

/** Login concluído (sem 2FA): boas-vindas com o primeiro nome. */
class LoginResponse implements LoginResponseContract
{
    use AoEntrar;

    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        return $this->responderAoEntrar($request, 'login', MensagensDeAcesso::ehPrimeiroAcesso($request->user()));
    }
}
