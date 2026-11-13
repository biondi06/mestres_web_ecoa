<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Crianca;
use App\Models\Fonoaudiologo;
use App\Models\PlanoTerapeutico;
use App\Models\ResponsavelLegal;
use App\Support\Notificacoes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaUsuarios;
use Tests\TestCase;

/**
 * Componente único de notificações: o servidor entrega ao JS, em JSON, as
 * mensagens da sessão (já no formato único) e os erros agrupados por campo.
 */
class NotificacoesTest extends TestCase
{
    use CriaUsuarios, RefreshDatabase;

    public function test_status_antigo_dos_controllers_vira_o_formato_unico(): void
    {
        session()->flash('status', 'Plano atualizado.');
        $this->assertSame([['tipo' => 'sucesso', 'mensagem' => 'Plano atualizado.']], Notificacoes::daSessao());

        session()->flash('status', 'Cadeia violada.');
        session()->flash('status_type', 'danger');
        $this->assertSame('erro', Notificacoes::daSessao()[0]['tipo']);
    }

    public function test_codigo_interno_do_fortify_e_traduzido(): void
    {
        session()->flash('status', 'two-factor-authentication-disabled');

        $this->assertSame(
            ['tipo' => 'aviso', 'mensagem' => 'Verificação em duas etapas desativada.'],
            Notificacoes::daSessao()[0]
        );
    }

    public function test_tipo_desconhecido_cai_em_info(): void
    {
        session()->flash('notificacao', ['tipo' => 'qualquer-coisa', 'mensagem' => 'Oi']);

        $this->assertSame('info', Notificacoes::daSessao()[0]['tipo']);
    }

    public function test_resposta_json_padrao_para_ajax(): void
    {
        $resposta = Notificacoes::json('success', 'Salvo.', ['id' => 7]);

        $this->assertSame(['id' => 7, 'notificacao' => ['tipo' => 'sucesso', 'mensagem' => 'Salvo.']], $resposta->getData(true));
    }

    public function test_pagina_entrega_o_flash_e_os_erros_por_campo_ao_js(): void
    {
        $fono = $this->profissional(Perfil::Fonoaudiologo);
        $fonoaudiologo = Fonoaudiologo::create(['usuario_id' => $fono->id, 'registro_profissional' => 'CRFa 1']);
        $mae = $this->responsavel();
        $resp = ResponsavelLegal::create(['usuario_id' => $mae->id, 'nome' => 'Mãe', 'contato' => '1', 'email' => $mae->email]);
        $crianca = Crianca::create(['nome' => 'Lucas', 'data_nascimento' => '2021-01-01', 'responsavel_legal_id' => $resp->id]);
        $crianca->fonoaudiologos()->attach($fonoaudiologo->id, ['papel' => 'responsavel']);
        $plano = PlanoTerapeutico::create([
            'crianca_id' => $crianca->id, 'fonoaudiologo_responsavel_id' => $fonoaudiologo->id,
            'tipo_dificuldade' => 'x', 'fonemas_alvo' => 'x', 'metas' => 'x', 'status' => 'ativo',
            'data_criacao' => now()->subDay()->toDateString(),
        ]);

        // Sucesso: o flash vai para o JSON lido pelo JS (e não para um <div> fixo).
        $this->actingAs($fono)->from(route('planos.show', $plano))
            ->followingRedirects()
            ->post(route('planos.comentarios.store', $plano), ['comentario' => 'Ok'])
            ->assertOk()
            ->assertSee('"tipo":"sucesso","mensagem":"Comentário publicado."', false)
            ->assertSee('id="modalConfirmacao"', false);

        // Erro de validação: chega agrupado por campo, para aparecer junto do campo.
        $this->actingAs($fono)->from(route('planos.edit', $plano))
            ->followingRedirects()
            ->put(route('planos.update', $plano), ['status' => 'ativo'])
            ->assertOk()
            ->assertSee('"erros":{"tipo_dificuldade":', false);
    }

    public function test_mensagem_com_script_nao_quebra_o_bloco_json(): void
    {
        session()->flash('status', '</script><script>alert(1)</script>');

        $html = $this->get('/login')->getContent();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('</script>', $html);
    }

    public function test_telas_de_login_e_internas_tem_o_componente(): void
    {
        $this->get('/login')->assertOk()->assertSee('id="toastPilha"', false);

        $admin = $this->profissional(Perfil::AdministradorTi);
        foreach (['/home', '/administracao/convites', '/auditoria'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk()->assertSee('id="toastPilha"', false);
        }
    }
}
