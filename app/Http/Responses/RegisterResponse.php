<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

/** Conta criada (cadastro aberto ou por convite): sempre é o primeiro acesso. */
class RegisterResponse implements RegisterResponseContract
{
    use AoEntrar;

    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 201);
        }

        return $this->responderAoEntrar($request, 'register', primeiroAcesso: true);
    }
}
