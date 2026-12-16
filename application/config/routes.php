<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}
/*
| -------------------------------------------------------------------------
| URI ROUTING
| -------------------------------------------------------------------------
| This file lets you re-map URI requests to specific controller functions.
|
| Typically there is a one-to-one relationship between a URL string
| and its corresponding controller class/method. The segments in a
| URL normally follow this pattern:
|
|	example.com/class/method/id/
|
| In some instances, however, you may want to remap this relationship
| so that a different class/function is called than the one
| corresponding to the URL.
|
| Please see the user guide for complete details:
|
|	http://codeigniter.com/user_guide/general/routing.html
|
| -------------------------------------------------------------------------
| RESERVED ROUTES
| -------------------------------------------------------------------------
|
| There area two reserved routes:
|
|	$route['default_controller'] = 'welcome';
|
| This route indicates which controller class should be loaded if the
| URI contains no data. In the above example, the "welcome" class
| would be loaded.
|
|	$route['404_override'] = 'errors/page_missing';
|
| This route will tell the Router what URI segments to use if those provided
| in the URL cannot be matched to a valid route.
|
*/

$route['default_controller'] = 'mapos';
$route['404_override'] = '';

// Rotas da API
if (filter_var($_ENV['API_ENABLED'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
    require APPPATH . 'config/routes_api.php';
}

// Rota pública de aprovação de OS (link temporário enviado ao cliente)
$route['aprovacao/confirmar'] = 'aprovacao/confirmar';
$route['aprovacao/enviarCodigo'] = 'aprovacao/enviarCodigo';
$route['aprovacao/validarCodigo'] = 'aprovacao/validarCodigo';
$route['aprovacao/solicitar'] = 'aprovacao/solicitar';
$route['aprovacao/enviarLink'] = 'aprovacao/enviarLink';
$route['aprovacao/(:any)'] = 'aprovacao/index/$1';

// Rota pública de aceite do serviço realizado (link temporário + assinatura)
$route['aceite/confirmar'] = 'aceite/confirmar';
$route['aceite/foto/(:any)/(:num)'] = 'aceite/foto/$1/$2';
$route['aceite/assinatura/(:any)/(:num)'] = 'aceite/assinatura/$1/$2';
$route['aceite/(:any)'] = 'aceite/index/$1';

// Rota pública de acompanhamento da OS + avaliação NPS (ADR-007)
$route['acompanhar/avaliar'] = 'acompanhar/avaliar';
$route['acompanhar/(:any)'] = 'acompanhar/index/$1';

// Encurtador de links interno (dominio/l/<slug>) e RDO público por token
$route['l/(:any)'] = 'l/index/$1';
$route['rdo/foto/(:any)/(:num)'] = 'rdo/foto/$1/$2';
$route['rdo/(:any)'] = 'rdo/index/$1';

// Rotas do Relatório de Atendimentos
$route['relatorioatendimentos'] = 'relatorioatendimentos';
$route['relatorioatendimentos/listar'] = 'relatorioatendimentos/listar';
$route['relatorioatendimentos/estatisticas'] = 'relatorioatendimentos/estatisticas';
$route['relatorioatendimentos/exportar'] = 'relatorioatendimentos/exportar';
$route['relatorioatendimentos/visualizar/(:num)'] = 'relatorioatendimentos/visualizar/$1';

// Links antigos da 4.x (favoritos, e-mails, WhatsApp): a tela da venda era vendas/visualizarVenda/ID.
$route['vendas/visualizarVenda/(:num)'] = 'vendas/visualizar/$1';

/* End of file routes.php */
/* Location: ./application/config/routes.php */
