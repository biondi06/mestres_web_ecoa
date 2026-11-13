<?php

namespace App\Http\Controllers;

use App\Enums\Perfil;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Support\ArquivosPrivados;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Meu perfil": cada pessoa edita os próprios dados de apresentação.
 *
 * O que NÃO se edita aqui, de propósito:
 * - perfil de acesso (define permissões; só a administração atribui);
 * - e-mail (é o login; trocar sem confirmar a senha abriria caminho para
 *   tomada de conta com uma sessão roubada).
 */
class PerfilController extends Controller
{
    public function show(Request $request): View
    {
        $usuario = $request->user()->load('fonoaudiologo', 'responsavelLegal');

        return view('perfil.show', [
            'usuario' => $usuario,
            'fonoaudiologo' => $usuario->temPerfil(Perfil::Fonoaudiologo) ? $usuario->fonoaudiologo : null,
            'responsavelLegal' => $usuario->temPerfil(Perfil::ResponsavelLegal) ? $usuario->responsavelLegal : null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $usuario = $request->user();
        $ehFono = $usuario->temPerfil(Perfil::Fonoaudiologo) && $usuario->fonoaudiologo;

        $dados = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            // Dados profissionais só são lidos para quem é fonoaudiólogo.
            'registro_profissional' => [$ehFono ? 'required' : 'exclude', 'string', 'max:30'],
            'especialidade' => [$ehFono ? 'nullable' : 'exclude', 'string', 'max:120'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=64,min_height=64'],
        ], [
            'name.required' => 'Informe o seu nome.',
            'registro_profissional.required' => 'Informe o número do registro no CRFa.',
            'foto.image' => 'A foto precisa ser uma imagem.',
            'foto.mimes' => 'Envie a foto em JPG, PNG ou WebP.',
            'foto.max' => 'A foto pode ter no máximo 2 MB.',
            'foto.dimensions' => 'A foto precisa ter pelo menos 64 × 64 pixels.',
        ]);

        $usuario->forceFill(['name' => $dados['name']]);

        if ($request->hasFile('foto')) {
            // Disco privado e nome aleatório; a foto antiga é apagada (não fica lixo pessoal guardado).
            $antiga = $usuario->foto_caminho;
            $usuario->foto_caminho = ArquivosPrivados::guardar($request->file('foto'), 'fotos-perfil');
            ArquivosPrivados::apagar($antiga);
        }
        $usuario->save();

        // Lembrete semanal por e-mail: só a família tem (caixa desmarcada = desligado).
        if ($usuario->temPerfil(Perfil::ResponsavelLegal) && $usuario->responsavelLegal) {
            $usuario->responsavelLegal->update(['lembrete_semanal' => $request->boolean('lembrete_semanal')]);
        }

        if ($ehFono) {
            $usuario->fonoaudiologo->update([
                'registro_profissional' => $dados['registro_profissional'],
                'especialidade' => $dados['especialidade'] ?? null,
            ]);
        }

        return redirect()->route('perfil.show')->with('status', 'Perfil atualizado.');
    }

    /** Entrega a foto da PRÓPRIA pessoa logada (a rota não recebe id de ninguém). */
    public function foto(Request $request): Response
    {
        $caminho = $request->user()->foto_caminho;
        abort_unless($caminho, 404);

        return ArquivosPrivados::responder($caminho, ['Cache-Control' => 'private, max-age=86400']);
    }

    public function removerFoto(Request $request): RedirectResponse
    {
        $usuario = $request->user();
        if ($usuario->foto_caminho) {
            ArquivosPrivados::apagar($usuario->foto_caminho);
            $usuario->forceFill(['foto_caminho' => null])->save();
        }

        return redirect()->route('perfil.show')->with('status', 'Foto removida.');
    }
}
