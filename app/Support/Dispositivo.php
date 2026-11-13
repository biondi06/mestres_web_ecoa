<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Detecção simples de celular/tablet pelo User-Agent.
 *
 * Usada só para escolher a APRESENTAÇÃO (ex.: na ativação do 2FA, mostrar o
 * botão "Abrir no app autenticador" em vez de pedir para escanear um QR code
 * na própria tela). Nunca decide permissão: o User-Agent é informado pelo
 * navegador e pode ser falsificado. Por isso a tela sempre oferece também a
 * alternativa (QR code e chave em texto).
 *
 * O iPad com iPadOS 13+ se apresenta como "Macintosh"; esse caso é corrigido
 * no navegador (resources/js/seguranca/dois-fatores.js, pelo toque).
 */
class Dispositivo
{
    private const PADRAO_MOVEL = '/Android|iPhone|iPad|iPod|Mobile|Windows Phone|IEMobile|Opera Mini|BlackBerry|Silk|webOS/i';

    public static function ehMovel(?string $userAgent): bool
    {
        return $userAgent !== null && preg_match(self::PADRAO_MOVEL, $userAgent) === 1;
    }

    public static function daRequisicao(Request $request): bool
    {
        return self::ehMovel($request->userAgent());
    }
}
