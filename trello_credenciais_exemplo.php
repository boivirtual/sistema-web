<?php
// MODELO da chave de acesso ao Trello (integração Solicitações x Trello).
//
// Como usar: copie este arquivo para "trello_credenciais.php" (na mesma pasta) e preencha.
// O trello_credenciais.php NÃO vai para o GitHub (.gitignore) e é .php de propósito:
// aberto pelo navegador ele não mostra nada (um .inc seria mostrado como texto).
//
// Uma entrada por cliente (o número do banco de dados, o mesmo id_cliente do login).
//   key    = API Key do Power-Up/app criado em https://trello.com/power-ups/admin
//   token  = token gerado com essa key pela conta que é membro dos quadros (NOVOS CARTÕES e COMPRAS)
//   secret = (opcional) "Secret" da mesma página; com ele o sistema confere a assinatura dos avisos do Trello
return array(
    '00000000000' => array(
        'key'    => '',
        'token'  => '',
        'secret' => ''
    )
);
