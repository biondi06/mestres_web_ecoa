<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\ViewErrorBag;

/**
 * Formato ÚNICO de notificação do Ecoa, usado tanto no retorno do servidor
 * (flash de sessão) quanto nas respostas AJAX.
 *
 * Cada notificação é: ['tipo' => sucesso|erro|aviso|info, 'mensagem' => '...'].
 *
 * Os controllers existentes continuam funcionando como estão: esta classe
 * converte o que eles já gravam na sessão ("status" + "status_type", e os
 * códigos internos do Fortify) para o formato acima. Assim a mudança é só de
 * apresentação, sem alterar regra de negócio.
 */
class Notificacoes
{
    public const TIPOS = ['sucesso', 'erro', 'aviso', 'info'];

    /** Códigos que o Laravel Fortify grava em session('status'), traduzidos. */
    private const CODIGOS_FORTIFY = [
        'two-factor-authentication-enabled' => ['info', 'Configuração iniciada. Siga os 3 passos abaixo para adicionar a conta no aplicativo autenticador e confirmar com o código de 6 dígitos.'],
        'two-factor-authentication-confirmed' => ['sucesso', 'Verificação em duas etapas ativada. Guarde os seus códigos de recuperação em um lugar seguro.'],
        'two-factor-authentication-disabled' => ['aviso', 'Verificação em duas etapas desativada.'],
        'recovery-codes-generated' => ['sucesso', 'Novos códigos de recuperação gerados. Os anteriores deixaram de valer.'],
        'password-updated' => ['sucesso', 'Senha alterada com sucesso.'],
        'profile-information-updated' => ['sucesso', 'Dados do perfil atualizados.'],
    ];

    /** Tipos antigos ("status_type") usados nos controllers, mapeados para os novos. */
    private const TIPOS_ANTIGOS = [
        'success' => 'sucesso',
        'danger' => 'erro',
        'error' => 'erro',
        'warning' => 'aviso',
        'info' => 'info',
    ];

    /**
     * Notificações pendentes na sessão (flash), prontas para o front-end.
     *
     * @return array<int, array{tipo: string, mensagem: string}>
     */
    public static function daSessao(): array
    {
        $lista = [];

        if ($status = session('status')) {
            [$tipo, $mensagem] = self::CODIGOS_FORTIFY[$status]
                ?? [self::TIPOS_ANTIGOS[session('status_type', 'success')] ?? 'sucesso', $status];
            $lista[] = ['tipo' => $tipo, 'mensagem' => $mensagem];
        }

        // Forma nova, para código novo: ->with('notificacao', ['tipo' => 'aviso', 'mensagem' => '...'])
        $nova = session('notificacao');
        if (is_array($nova) && isset($nova['mensagem'])) {
            $lista[] = ['tipo' => self::normalizarTipo($nova['tipo'] ?? 'info'), 'mensagem' => (string) $nova['mensagem']];
        }

        return $lista;
    }

    /**
     * Erros de validação agrupados por campo, para o JS colocar cada mensagem
     * junto do campo correspondente.
     *
     * @return array<string, array<int, string>>
     */
    public static function errosDeValidacao(?ViewErrorBag $erros): array
    {
        if (! $erros) {
            return [];
        }

        // Junta todos os "bags": o Fortify usa bags próprios (ex.: a troca de
        // senha grava em "updatePassword"); só o "default" deixaria esses
        // erros sem aparecer.
        $todos = [];
        foreach ($erros->getBags() as $bag) {
            $todos = array_merge($todos, $bag->toArray());
        }

        return $todos;
    }

    /** Resposta JSON padrão para requisições AJAX (lida pelo notificacoes.js). */
    public static function json(string $tipo, string $mensagem, array $dados = [], int $status = 200): JsonResponse
    {
        return response()->json($dados + [
            'notificacao' => ['tipo' => self::normalizarTipo($tipo), 'mensagem' => $mensagem],
        ], $status);
    }

    private static function normalizarTipo(string $tipo): string
    {
        $tipo = self::TIPOS_ANTIGOS[$tipo] ?? $tipo;

        return in_array($tipo, self::TIPOS, true) ? $tipo : 'info';
    }
}
