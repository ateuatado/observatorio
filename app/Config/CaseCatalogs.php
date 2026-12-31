<?php

declare(strict_types=1);

namespace Config;

final class CaseCatalogs
{
    public const DEFINITIONS = [
        'ufs' => ['Estados (UFs)', 'Identifica a unidade federativa do caso.', 'main_uf', false],
        'municipios' => ['Municípios', 'Identifica municípios associados a uma UF.', 'main_municipio', false],
        'periodos_dia' => ['Períodos do dia', 'Descreve o período aproximado do fato.', 'main_periododia', false],
    ];
}
