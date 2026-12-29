<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Shield\Config\AuthGroups as ShieldAuthGroups;

class AuthGroups extends ShieldAuthGroups
{
    /**
     * Grupo padrão para novos usuários registrados.
     */
    public string $defaultGroup = 'usuario';

    /**
     * Grupos disponíveis no sistema OVPDH.
     *
     * @var array<string, array<string, string>>
     */
    public array $groups = [
        'usuario' => [
            'title'       => 'Usuário comum',
            'description' => 'Documenta suas ocorrências e acompanha a curadoria. O escopo de cada registro é verificado separadamente.',
        ],
        'curador' => [
            'title'       => 'Curador',
            'description' => 'Documenta, revisa e publica ocorrências autorizadas. Não decide sobre registros de própria autoria.',
        ],
        'administrador' => [
            'title'       => 'Administrador',
            'description' => 'Administra usuários, catálogos e conteúdo, além das atribuições de curadoria.',
        ],
        'superadministrador' => [
            'title'       => 'Superadministrador',
            'description' => 'Administra configurações institucionais explicitamente concedidas; não herda acesso a ocorrências ou usuários.',
        ],
    ];

    /**
     * Permissões reconhecidas pelo Shield.
     *
     * O catálogo completo, com módulo e descrição, fica em Permissions.
     *
     * @var array<string, string>
     */
    public array $permissions = Permissions::CATALOG;

    /**
     * Matriz de permissões por grupo.
     */
    public array $matrix = [
        'usuario' => [
            Permissions::OCORRENCIAS_CRIAR,
            Permissions::OCORRENCIAS_EDITAR,
            Permissions::OCORRENCIAS_ENVIAR_REVISAO,
        ],
        'curador' => [
            Permissions::OCORRENCIAS_CRIAR,
            Permissions::OCORRENCIAS_EDITAR,
            Permissions::OCORRENCIAS_ENVIAR_REVISAO,
            Permissions::OCORRENCIAS_REVISAR,
            Permissions::OCORRENCIAS_PUBLICAR,
            Permissions::OCORRENCIAS_CONSULTAR_TODAS,
            Permissions::OCORRENCIAS_ATRIBUIR,
            Permissions::OCORRENCIAS_DESPUBLICAR,
            Permissions::OCORRENCIAS_ARQUIVAR,
            Permissions::OCORRENCIAS_LER_RESTRITAS,
            Permissions::RELATORIOS_CONSULTAR,
        ],
        'administrador' => [
            Permissions::ADMIN_ACESSAR,
            Permissions::ADMIN_CONFIGURAR,
            Permissions::USUARIOS_GERENCIAR,
            Permissions::USUARIOS_CRIAR,
            Permissions::USUARIOS_EDITAR,
            Permissions::USUARIOS_DESATIVAR,
            Permissions::OCORRENCIAS_CRIAR,
            Permissions::OCORRENCIAS_EDITAR,
            Permissions::OCORRENCIAS_EXCLUIR,
            Permissions::OCORRENCIAS_ENVIAR_REVISAO,
            Permissions::OCORRENCIAS_REVISAR,
            Permissions::OCORRENCIAS_PUBLICAR,
            Permissions::OCORRENCIAS_CONSULTAR_TODAS,
            Permissions::OCORRENCIAS_ATRIBUIR,
            Permissions::OCORRENCIAS_DESPUBLICAR,
            Permissions::OCORRENCIAS_ARQUIVAR,
            Permissions::OCORRENCIAS_LER_RESTRITAS,
            Permissions::RELATORIOS_CONSULTAR,
            Permissions::RELATORIOS_EXPORTAR,
            Permissions::HISTORICO_GERENCIAR,
            Permissions::PRODUTOS_GERENCIAR,
        ],
        'superadministrador' => [
            Permissions::ADMIN_CONFIGURAR,
        ],
    ];
}
