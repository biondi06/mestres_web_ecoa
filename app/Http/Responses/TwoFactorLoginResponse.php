<?php

namespace App\Http\Responses;

use App\Support\MensagensDeAcesso;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;

/** Login concluído depois do código do 2FA: mesma boas-vindas do login comum. */
class TwoFactorLoginResponse implements TwoFactorLoginResponseContract
{
    use AoEntrar;

    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 204);
        }

        return $this->responderAoEntrar($request, 'login', MensagensDeAcesso::ehPrimeiroAcesso($request->user()));
    }
}
