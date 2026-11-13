<?php

namespace App\Support;

/**
 * Traduz os códigos de evento da trilha de auditoria (ex.: "login_falha")
 * para um texto legível e define a cor do selo. Usado pela página
 * "Meus dados" e pelo painel de auditoria, para os dois mostrarem os
 * eventos do mesmo jeito.
 */
class EventoAuditoria
{
    private const ROTULOS = [
        'login_sucesso'                   => 'Login realizado',
        'login_falha'                     => 'Falha de login',
        '2fa_falha'                       => 'Falha na verificação em duas etapas',
        '2fa_reiniciado_segredo_invalido' => '2FA reiniciado (segredo inválido)',
        'lgpd_consentimento_concedido'    => 'Consentimento concedido',
        'lgpd_consentimento_revogado'     => 'Consentimento revogado',
        'lgpd_exportacao'                 => 'Exportação de dados',
        'lgpd_exclusao'                   => 'Exclusão de dados',
        'convite_criado'                  => 'Convite de acesso criado',
        'convite_usado'                   => 'Convite de acesso utilizado',
        'convite_revogado'                => 'Convite de acesso revogado',
        'administrador_inicial_criado'    => 'Administrador inicial criado',
        // Área clínica: registra QUEM fez e QUANDO, mas só o id do registro
        // (nunca o conteúdo clínico), para a trilha não virar cópia do prontuário.
        'crianca_cadastrada'              => 'Criança cadastrada',
        'crianca_atualizada'              => 'Dados da criança atualizados',
        'vinculo_fonoaudiologo'           => 'Fonoaudiólogo vinculado ao caso',
        'plano_criado'                    => 'Plano terapêutico criado',
        'plano_atualizado'                => 'Plano terapêutico atualizado',
        'evolucao_registrada'             => 'Registro no diário de evolução',
        // Gestão de contas pelo Administrador de TI
        'usuario_perfil_alterado'         => 'Perfil de acesso alterado',
        'usuario_desativado'              => 'Conta desativada',
        'usuario_reativado'               => 'Conta reativada',
        '2fa_reiniciado_admin'            => '2FA reiniciado pelo administrador',
        // Relatórios da coordenação
        'relatorio_exportado'             => 'Relatório exportado (CSV)',
    ];

    public static function rotulo(string $evento): string
    {
        return self::ROTULOS[$evento] ?? $evento;
    }

    /** Classe do selo: success, danger, warning ou neutral. */
    public static function classe(string $evento): string
    {
        return match (true) {
            in_array($evento, ['login_sucesso', 'lgpd_consentimento_concedido', 'convite_usado'], true) => 'success',
            str_contains($evento, 'falha') => 'danger',
            in_array($evento, ['lgpd_consentimento_revogado', 'lgpd_exclusao', '2fa_reiniciado_segredo_invalido', 'convite_revogado', 'usuario_perfil_alterado', 'usuario_desativado', '2fa_reiniciado_admin'], true) => 'warning',
            default => 'neutral',
        };
    }
}
