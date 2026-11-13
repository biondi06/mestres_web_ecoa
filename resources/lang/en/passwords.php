<?php

// "sent", "throttled" e "user" têm o MESMO texto de propósito: responder
// diferente revelaria se o e-mail tem cadastro (enumeração de usuários,
// OWASP). O Fortify usa App\Http\Responses\PedidoDeRecuperacaoResponse; estes
// textos são a segunda barreira, caso algum código use o broker de senhas direto.
$generica = 'Se o e-mail estiver cadastrado, você vai receber as instruções para criar uma nova senha em alguns minutos. Confira também a caixa de spam.';

return [
    'reset' => 'Senha redefinida! Agora é só entrar com a nova senha.',
    'sent' => $generica,
    'throttled' => $generica,
    'token' => 'Este link de redefinição de senha é inválido ou já expirou. Peça um novo em "Esqueci minha senha".',
    'user' => $generica,
];
