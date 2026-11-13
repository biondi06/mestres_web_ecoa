<?php

namespace App\Models;

use App\Enums\Perfil;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name',
    'email',
    'password',
    // "perfil" fica de fora de propósito: ele define permissões, então nunca
    // pode ser preenchido por atribuição em massa a partir de um formulário.
    // Quem define perfil (convite, seeders) usa forceFill explicitamente.
])]
#[Hidden([
    'password',
    'remember_token',
    'two_factor_secret',
    'two_factor_recovery_codes',
])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function consentimentos()
    {
        return $this->hasMany(Consentimento::class);
    }

    /*
     * Cada perfil tem uma tabela própria com os dados específicos dele
     * (ex.: registro profissional do fonoaudiólogo). O campo "perfil" diz qual
     * delas vale para este usuário.
     */

    public function fonoaudiologo()
    {
        return $this->hasOne(Fonoaudiologo::class, 'usuario_id');
    }

    public function responsavelLegal()
    {
        return $this->hasOne(ResponsavelLegal::class, 'usuario_id');
    }

    public function coordenadorClinico()
    {
        return $this->hasOne(CoordenadorClinico::class, 'usuario_id');
    }

    public function administradorTi()
    {
        return $this->hasOne(AdministradorTi::class, 'usuario_id');
    }

    /** O perfil como enum (null se a conta ainda não tem perfil válido). */
    public function perfilEnum(): ?Perfil
    {
        return Perfil::tryFrom((string) $this->perfil);
    }

    /**
     * Foto do perfil, se houver (implementada na tela "Meu perfil"). Sem
     * foto, o layout mostra as iniciais do nome.
     */
    public function fotoUrl(): ?string
    {
        // A foto fica no disco privado e só é entregue pela rota perfil.foto
        // (a própria pessoa logada). O "v" muda quando a foto muda, para o
        // navegador não mostrar a versão antiga do cache.
        return $this->foto_caminho
            ? route('perfil.foto', ['v' => substr(md5($this->foto_caminho), 0, 8)])
            : null;
    }

    /**
     * Link otpauth:// usado no QR code e no botão "Abrir no app autenticador".
     *
     * Substitui o do Fortify só para trocar o emissor: o Fortify usa APP_NAME,
     * que pode ser "Laravel" no ambiente. A família precisa reconhecer a conta
     * no app como "Ecoa". O segredo e o algoritmo continuam os do Fortify.
     */
    public function twoFactorQrCodeUrl()
    {
        return app(TwoFactorAuthenticationProvider::class)->qrCodeUrl(
            config('ecoa.nome_no_autenticador', 'Ecoa'),
            $this->email,
            Fortify::currentEncrypter()->decrypt($this->two_factor_secret)
        );
    }

    /**
     * Envia o e-mail de recuperação DEPOIS de responder ao navegador.
     *
     * Enviar o e-mail leva tempo e só acontece quando o e-mail tem conta.
     * Se o envio fosse durante a requisição, a demora da resposta revelaria
     * quem tem cadastro, mesmo com a mensagem igual para todos (enumeração por
     * tempo de resposta, OWASP Forgot Password Cheat Sheet). A notificação e
     * o log do pedido (requisito 2.6) continuam iguais.
     */
    public function sendPasswordResetNotification($token): void
    {
        dispatch(fn () => $this->notify(new \Illuminate\Auth\Notifications\ResetPassword($token)))->afterResponse();
    }

    public function temPerfil(Perfil $perfil): bool
    {
        return $this->perfilEnum() === $perfil;
    }
}