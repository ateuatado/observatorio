<?php

declare(strict_types=1);

namespace Config;

/**
 * Catálogo canônico de permissões do OVPDH.
 *
 * Os perfis recebem permissões em AuthGroups; acesso a uma ocorrência e a
 * dados restritos também exige a verificação de escopo na camada de domínio.
 */
final class Permissions
{
    public const ADMIN_ACESSAR = 'admin.access';
    public const ADMIN_CONFIGURAR = 'admin.settings';

    public const USUARIOS_GERENCIAR = 'users.manage';
    public const USUARIOS_CRIAR = 'users.create';
    public const USUARIOS_EDITAR = 'users.edit';
    public const USUARIOS_DESATIVAR = 'users.delete';

    public const OCORRENCIAS_CRIAR = 'ocorrencias.create';
    public const OCORRENCIAS_EDITAR = 'ocorrencias.edit';
    public const OCORRENCIAS_EXCLUIR = 'ocorrencias.delete';
    public const OCORRENCIAS_CONSULTAR_TODAS = 'ocorrencias.view_all';
    public const OCORRENCIAS_ATRIBUIR = 'ocorrencias.assign';
    public const OCORRENCIAS_ENVIAR_REVISAO = 'ocorrencias.submit';
    public const OCORRENCIAS_REVISAR = 'ocorrencias.review';
    public const OCORRENCIAS_PUBLICAR = 'ocorrencias.publish';
    public const OCORRENCIAS_DESPUBLICAR = 'ocorrencias.unpublish';
    public const OCORRENCIAS_ARQUIVAR = 'ocorrencias.archive';
    public const OCORRENCIAS_LER_RESTRITAS = 'ocorrencias.restricted.read';

    public const CATALOGOS_CONSULTAR = 'catalogos.view';
    public const CATALOGOS_SUGERIR = 'catalogos.suggest';
    public const CATALOGOS_GERENCIAR = 'catalogos.manage';

    public const AUTORIZACOES_GERENCIAR = 'autorizacoes.manage';
    public const AUDITORIA_CONSULTAR = 'governanca.audit.view';
    public const PENDENCIAS_GERENCIAR = 'governanca.qualification.manage';

    public const COLECOES_GERENCIAR = 'editorial.collections.manage';
    public const HISTORICO_GERENCIAR = 'historico.manage';
    public const PRODUTOS_GERENCIAR = 'produtos.manage';

    public const RELATORIOS_CONSULTAR = 'relatorios.view';
    public const RELATORIOS_EXPORTAR = 'relatorios.export';

    /**
     * @var array<string, string>
     */
    public const CATALOG = [
        self::ADMIN_ACESSAR => 'Acessa a área administrativa.',
        self::ADMIN_CONFIGURAR => 'Altera configurações institucionais do sistema.',

        self::USUARIOS_GERENCIAR => 'Consulta e administra usuários.',
        self::USUARIOS_CRIAR => 'Cria contas de usuários.',
        self::USUARIOS_EDITAR => 'Edita contas e vínculos institucionais.',
        self::USUARIOS_DESATIVAR => 'Desativa contas sem apagar autoria ou histórico.',

        self::OCORRENCIAS_CRIAR => 'Cria ocorrências em rascunho.',
        self::OCORRENCIAS_EDITAR => 'Edita ocorrências no escopo autorizado.',
        self::OCORRENCIAS_EXCLUIR => 'Arquiva ou exclui logicamente ocorrências no escopo autorizado.',
        self::OCORRENCIAS_CONSULTAR_TODAS => 'Consulta ocorrências internas no escopo autorizado.',
        self::OCORRENCIAS_ATRIBUIR => 'Atribui responsável e colaboradores.',
        self::OCORRENCIAS_ENVIAR_REVISAO => 'Envia ocorrência completa para curadoria.',
        self::OCORRENCIAS_REVISAR => 'Aprova, rejeita ou devolve ocorrência para correção.',
        self::OCORRENCIAS_PUBLICAR => 'Publica versão aprovada após os bloqueios de privacidade.',
        self::OCORRENCIAS_DESPUBLICAR => 'Retira publicação vigente com justificativa.',
        self::OCORRENCIAS_ARQUIVAR => 'Arquiva ocorrência não publicada com justificativa.',
        self::OCORRENCIAS_LER_RESTRITAS => 'Lê dados restritos de ocorrência, com auditoria.',

        self::CATALOGOS_CONSULTAR => 'Consulta catálogos e glossários internos.',
        self::CATALOGOS_SUGERIR => 'Sugere itens de catálogo para homologação.',
        self::CATALOGOS_GERENCIAR => 'Homologa, funde, renomeia ou inativa itens de catálogo.',

        self::AUTORIZACOES_GERENCIAR => 'Concede, consulta e revoga autorizações acadêmicas.',
        self::AUDITORIA_CONSULTAR => 'Consulta metadados de auditoria.',
        self::PENDENCIAS_GERENCIAR => 'Resolve pendências de qualificação sem alterar evidências.',

        self::COLECOES_GERENCIAR => 'Administra coleções editoriais.',
        self::HISTORICO_GERENCIAR => 'Administra o acervo histórico.',
        self::PRODUTOS_GERENCIAR => 'Administra produções acadêmicas.',

        self::RELATORIOS_CONSULTAR => 'Consulta indicadores internos agregados.',
        self::RELATORIOS_EXPORTAR => 'Exporta relatórios autorizados.',
    ];

    /**
     * @var array<string, list<string>>
     */
    public const MODULES = [
        'administracao' => [self::ADMIN_ACESSAR, self::ADMIN_CONFIGURAR],
        'usuarios' => [self::USUARIOS_GERENCIAR, self::USUARIOS_CRIAR, self::USUARIOS_EDITAR, self::USUARIOS_DESATIVAR],
        'ocorrencias' => [self::OCORRENCIAS_CRIAR, self::OCORRENCIAS_EDITAR, self::OCORRENCIAS_EXCLUIR, self::OCORRENCIAS_CONSULTAR_TODAS, self::OCORRENCIAS_ATRIBUIR, self::OCORRENCIAS_ENVIAR_REVISAO, self::OCORRENCIAS_REVISAR, self::OCORRENCIAS_PUBLICAR, self::OCORRENCIAS_DESPUBLICAR, self::OCORRENCIAS_ARQUIVAR, self::OCORRENCIAS_LER_RESTRITAS],
        'catalogos' => [self::CATALOGOS_CONSULTAR, self::CATALOGOS_SUGERIR, self::CATALOGOS_GERENCIAR],
        'governanca' => [self::AUTORIZACOES_GERENCIAR, self::AUDITORIA_CONSULTAR, self::PENDENCIAS_GERENCIAR],
        'editorial' => [self::COLECOES_GERENCIAR, self::HISTORICO_GERENCIAR, self::PRODUTOS_GERENCIAR],
        'relatorios' => [self::RELATORIOS_CONSULTAR, self::RELATORIOS_EXPORTAR],
    ];
}
