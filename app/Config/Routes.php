<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// =====================================================================
// ROTAS PÚBLICAS
// =====================================================================
$routes->get('/', 'Public\Home::index');
$routes->get('sobre', 'Public\Sobre::index');

// Histórico
$routes->get('historico', 'Public\Historico::index');
$routes->get('historico/(:num)', 'Public\Historico::show/$1');

// Produtos
$routes->get('produtos', 'Public\Produtos::index');
$routes->get('produtos/(:num)', 'Public\Produtos::show/$1');

// Link PUC (redirect)
$routes->get('pucsp', function() {
    return redirect()->to('https://www.pucsp.br');
});

// =====================================================================
// AUTENTICAÇÃO (Shield)
// =====================================================================
service('auth')->routes($routes);

// =====================================================================
// PAINEL INTERNO — requer sessão e autorização por rota/ocorrência
// =====================================================================
$routes->group('painel', ['filter' => 'session'], function($routes) {

    // Visão geral
    $routes->get('/', 'Painel\Dashboard::index');
    $routes->get('dashboard', static fn () => redirect()->to('/painel'));

    // Documentação de ocorrências
    $routes->get('ocorrencias', 'Admin\Ocorrencias::index');
    $routes->get('ocorrencias/nova', 'Admin\Ocorrencias::create', ['filter' => 'permission:ocorrencias.create']);
    $routes->post('ocorrencias/nova', 'Admin\Ocorrencias::store', ['filter' => 'permission:ocorrencias.create']);
    $routes->get('ocorrencias/(:num)', 'Admin\Ocorrencias::show/$1', ['filter' => 'occurrence-access:view,3']);
    $routes->get('ocorrencias/(:num)/editar', 'Admin\Ocorrencias::edit/$1', ['filter' => 'occurrence-access:edit,3']);
    $routes->post('ocorrencias/(:num)/editar', 'Admin\Ocorrencias::update/$1', ['filter' => 'occurrence-access:edit,3']);
    $routes->get('ocorrencias/(:num)/fontes/nova', 'Admin\Fontes::form/$1', ['filter' => 'occurrence-access:edit,3']);
    $routes->post('ocorrencias/(:num)/fontes/nova', 'Admin\Fontes::save/$1', ['filter' => ['occurrence-access:edit,3', 'csrf']]);
    $routes->get('ocorrencias/(:num)/fontes/(:num)', 'Admin\Fontes::show/$1/$2', ['filter' => 'occurrence-access:view,3']);
    $routes->get('ocorrencias/(:num)/fontes/(:num)/editar', 'Admin\Fontes::form/$1/$2', ['filter' => 'occurrence-access:edit,3']);
    $routes->post('ocorrencias/(:num)/fontes/(:num)/editar', 'Admin\Fontes::save/$1/$2', ['filter' => ['occurrence-access:edit,3', 'csrf']]);
    $routes->get('ocorrencias/(:num)/fontes/(:num)/arquivos/(:num)', 'Admin\Fontes::download/$1/$2/$3', ['filter' => 'occurrence-access:view,3']);
    $routes->get('ocorrencias/(:num)/violacoes/nova', 'Admin\Violacoes::form/$1', ['filter' => 'occurrence-access:edit,3']);
    $routes->post('ocorrencias/(:num)/violacoes/nova', 'Admin\Violacoes::save/$1', ['filter' => ['occurrence-access:edit,3', 'csrf']]);
    $routes->get('ocorrencias/(:num)/violacoes/(:num)', 'Admin\Violacoes::show/$1/$2', ['filter' => 'occurrence-access:view,3']);
    $routes->get('ocorrencias/(:num)/violacoes/(:num)/editar', 'Admin\Violacoes::form/$1/$2', ['filter' => 'occurrence-access:edit,3']);
    $routes->post('ocorrencias/(:num)/violacoes/(:num)/editar', 'Admin\Violacoes::save/$1/$2', ['filter' => ['occurrence-access:edit,3', 'csrf']]);
    $routes->get('ocorrencias/(:num)/violacoes/(:num)/relacoes/nova', 'Admin\Atribuicoes::form/$1/$2', ['filter' => 'occurrence-access:edit,3']);
    $routes->post('ocorrencias/(:num)/violacoes/(:num)/relacoes/nova', 'Admin\Atribuicoes::save/$1/$2', ['filter' => ['occurrence-access:edit,3', 'csrf']]);
    $routes->get('ocorrencias/(:num)/violacoes/(:num)/relacoes/(:num)/editar', 'Admin\Atribuicoes::form/$1/$2/$3', ['filter' => 'occurrence-access:edit,3']);
    $routes->post('ocorrencias/(:num)/violacoes/(:num)/relacoes/(:num)/editar', 'Admin\Atribuicoes::save/$1/$2/$3', ['filter' => ['occurrence-access:edit,3', 'csrf']]);
    $routes->post('ocorrencias/(:num)/violacoes/(:num)/relacoes/(:num)/desfazer', 'Admin\Atribuicoes::remove/$1/$2/$3', ['filter' => ['occurrence-access:edit,3', 'csrf']]);
    $routes->get('ocorrencias/(:num)/participantes/(:segment)/novo', 'Admin\Participantes::form/$1/$2', ['filter' => 'occurrence-access:edit,3']);
    $routes->post('ocorrencias/(:num)/participantes/(:segment)/novo', 'Admin\Participantes::save/$1/$2', ['filter' => ['occurrence-access:edit,3', 'csrf']]);
    $routes->get('ocorrencias/(:num)/participantes/(:segment)/(:num)/editar', 'Admin\Participantes::form/$1/$2/$3', ['filter' => 'occurrence-access:edit,3']);
    $routes->post('ocorrencias/(:num)/participantes/(:segment)/(:num)/editar', 'Admin\Participantes::save/$1/$2/$3', ['filter' => ['occurrence-access:edit,3', 'csrf']]);
    $routes->get('ocorrencias/(:num)/participantes/(:segment)/(:num)/identificacao', 'Admin\Identificacao::form/$1/$2/$3', ['filter' => 'occurrence-access:view,3']);
    $routes->post('ocorrencias/(:num)/participantes/(:segment)/(:num)/identificacao', 'Admin\Identificacao::process/$1/$2/$3', ['filter' => ['occurrence-access:view,3', 'csrf']]);
    $routes->post('ocorrencias/(:num)/status', 'Admin\Ocorrencias::updateStatus/$1', ['filter' => 'occurrence-access:review,3']);
    $routes->get('ocorrencias/(:num)/preparacao-publica', 'Admin\PreparacaoPublica::form/$1', ['filter' => 'occurrence-access:edit,3']);
    $routes->post('ocorrencias/(:num)/preparacao-publica', 'Admin\PreparacaoPublica::save/$1', ['filter' => ['occurrence-access:edit,3', 'csrf']]);
    $routes->get('ocorrencias/(:num)/preparacao-publica/fontes', 'Admin\FontesResumo::form/$1', ['filter' => 'occurrence-access:edit,3']);
    $routes->post('ocorrencias/(:num)/preparacao-publica/fontes', 'Admin\FontesResumo::save/$1', ['filter' => ['occurrence-access:edit,3', 'csrf']]);
    $routes->get('ocorrencias/(:num)/privacidade', 'Admin\PrivacidadeCaso::show/$1', ['filter' => 'occurrence-access:view,3']);

    // Os cadastros legados expõem dados entre ocorrências e serão substituídos
    // pela ficha integrada, com autorização por ocorrência e auditoria.

    // Curadoria. O prefixo "revisao" antigo permanece apenas como atalho.
    $routes->get('curadoria', 'Admin\Revisao::index', ['filter' => 'permission:ocorrencias.review']);
    $routes->get('curadoria/(:num)', 'Admin\Revisao::show/$1', ['filter' => 'occurrence-access:review,3']);
    $routes->post('curadoria/(:num)/acao', 'Admin\Revisao::acao/$1', ['filter' => 'occurrence-access:review,3']);
    $routes->get('revisao', static fn () => redirect()->to('/painel/curadoria'));
    $routes->get('revisao/(:num)', static fn (int $id) => redirect()->to('/painel/curadoria/' . $id));
    $routes->post('revisao/(:num)/acao', 'Admin\Revisao::acao/$1', ['filter' => 'occurrence-access:review,3']);

    // Relatórios
    $routes->get('relatorios', 'Admin\Relatorios::index', ['filter' => 'permission:relatorios.view']);

    // Administração de usuários. Os POSTs antigos são mantidos até os
    // formulários administrativos migrarem para o prefixo canônico.
    $routes->get('admin/catalogos', 'Admin\CatalogosVitimas::index', ['filter' => 'permission:users.manage']);
    $routes->get('admin/catalogos/(:segment)', 'Admin\CatalogosVitimas::show/$1', ['filter' => 'permission:users.manage']);
    $routes->post('admin/catalogos/(:segment)', 'Admin\CatalogosVitimas::save/$1', ['filter' => ['permission:users.manage', 'csrf']]);
    $routes->get('admin/usuarios', 'Admin\Usuarios::index', ['filter' => 'permission:users.manage']);
    $routes->get('admin/usuarios/novo', 'Admin\Usuarios::create', ['filter' => 'permission:users.create']);
    $routes->post('admin/usuarios/novo', 'Admin\Usuarios::store', ['filter' => 'permission:users.create']);
    $routes->get('admin/usuarios/(:num)/editar', 'Admin\Usuarios::edit/$1', ['filter' => 'permission:users.edit']);
    $routes->post('admin/usuarios/(:num)/editar', 'Admin\Usuarios::update/$1', ['filter' => 'permission:users.edit']);
    $routes->post('admin/usuarios/(:num)/toggle', 'Admin\Usuarios::toggleStatus/$1', ['filter' => 'permission:users.edit']);
    $routes->get('usuarios', static fn () => redirect()->to('/painel/admin/usuarios'));
    $routes->get('usuarios/novo', static fn () => redirect()->to('/painel/admin/usuarios/novo'));
    $routes->get('usuarios/(:num)/editar', static fn (int $id) => redirect()->to('/painel/admin/usuarios/' . $id . '/editar'));
    $routes->post('usuarios/novo', 'Admin\Usuarios::store', ['filter' => 'permission:users.create']);
    $routes->post('usuarios/(:num)/editar', 'Admin\Usuarios::update/$1', ['filter' => 'permission:users.edit']);
    $routes->post('usuarios/(:num)/toggle', 'Admin\Usuarios::toggleStatus/$1', ['filter' => 'permission:users.edit']);

    // Gestão editorial
    $routes->get('editorial/acervo', 'Admin\Historico::index', ['filter' => 'permission:historico.manage']);
    $routes->get('editorial/acervo/novo', 'Admin\Historico::create', ['filter' => 'permission:historico.manage']);
    $routes->post('editorial/acervo/novo', 'Admin\Historico::store', ['filter' => 'permission:historico.manage']);
    $routes->get('historico', static fn () => redirect()->to('/painel/editorial/acervo'));
    $routes->get('historico/novo', static fn () => redirect()->to('/painel/editorial/acervo/novo'));
    $routes->post('historico/novo', 'Admin\Historico::store', ['filter' => 'permission:historico.manage']);

    $routes->get('editorial/producoes', 'Admin\ProdutosAdmin::index', ['filter' => 'permission:produtos.manage']);
    $routes->get('editorial/producoes/nova', 'Admin\ProdutosAdmin::create', ['filter' => 'permission:produtos.manage']);
    $routes->post('editorial/producoes/nova', 'Admin\ProdutosAdmin::store', ['filter' => 'permission:produtos.manage']);
    $routes->get('produtos-admin', static fn () => redirect()->to('/painel/editorial/producoes'));
    $routes->get('produtos-admin/novo', static fn () => redirect()->to('/painel/editorial/producoes/nova'));
    $routes->post('produtos-admin/novo', 'Admin\ProdutosAdmin::store', ['filter' => 'permission:produtos.manage']);
});
