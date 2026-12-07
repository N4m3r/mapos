<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}
/*
| -------------------------------------------------------------------------
| Hooks
| -------------------------------------------------------------------------
| This file lets you define "hooks" to extend CI without hacking the core
| files.  Please see the user guide for info:
|
|	http://codeigniter.com/user_guide/general/hooks.html
|
*/

// compress output
$hook['display_override'][] = [
    'class' => '',
    'function' => 'compress',
    'filename' => 'compress.php',
    'filepath' => 'hooks',
];

// Cabeçalhos de segurança e CSP em report-only (#2867). Ver
// docs/cabecalhos-de-seguranca.md.
$hook['pre_system'][] = [
    'class' => '',
    'function' => 'enviarCabecalhosSeguranca',
    'filename' => 'security_headers.php',
    'filepath' => 'hooks',
];

// Página de erro 500 para exceção não tratada em produção (#2849). Antes do
// Whoops: se ele estiver habilitado (development), o handler dele vence.
$hook['pre_system'][] = [
    'class' => '',
    'function' => 'registrarPaginaDeErro',
    'filename' => 'pagina_de_erro.php',
    'filepath' => 'hooks',
];

$hook['pre_system'][] = [
    'class' => 'WhoopsHook',
    'function' => 'bootWhoops',
    'filename' => 'whoops.php',
    'filepath' => 'hooks',
    'params' => [],
];

// Content-Security-Policy com nonce (APP_CSP no .env)
$hook['post_controller_constructor'][] = [
    'class' => '',
    'function' => 'enviar_csp',
    'filename' => 'csp.php',
    'filepath' => 'hooks',
];
// Disparo automático da fila de e-mails (a cada ~2 min, sem cron externo).
$hook['post_system'][] = [
    'class' => '',
    'function' => 'dispatch_email_queue',
    'filename' => 'email_queue.php',
    'filepath' => 'hooks',
    'params' => [],
];

/* End of file hooks.php */
/* Location: ./application/config/hooks.php */
