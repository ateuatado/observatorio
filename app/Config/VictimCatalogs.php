<?php

declare(strict_types=1);

namespace Config;

/** Listas da ficha de vítimas e suas origens históricas. */
final class VictimCatalogs
{
    public const DEFINITIONS = [
        'tipos_entidade_vitima' => ['Tipo de vítima', 'Identifica a natureza da pessoa ou entidade afetada.', 'main_entidadetipo', false],
        'racas_cores' => ['Raça/cor', 'Registra a raça ou cor informada na documentação.', 'main_corraca', false],
        'generos' => ['Gênero', 'Registra o gênero informado na documentação.', 'main_genero', false],
        'escolaridades' => ['Escolaridade', 'Registra a escolaridade informada.', 'main_escolaridade', false],
        'habitacoes' => ['Habitação', 'Registra a situação de habitação informada.', 'main_habitacao', true],
        'nacionalidades' => ['Nacionalidade', 'Registra a nacionalidade informada.', 'main_nacionalidade', true],
        'ocupacoes' => ['Ocupação', 'Registra a ocupação informada.', 'main_ocupacao', true],
        'orientacoes_sexuais' => ['Orientação sexual', 'Registra orientação sexual quando necessária e conhecida.', 'main_orientacaosexual', true],
        'religioes_credos' => ['Religião ou credo', 'Registra religião ou credo quando necessário e conhecido.', 'main_religiaocredo', true],
    ];

    public const PUBLIC_FIELDS = [
        'tipo_entidade_id' => 'tipos_entidade_vitima',
        'raca_cor_id' => 'racas_cores',
        'genero_id' => 'generos',
        'escolaridade_id' => 'escolaridades',
    ];

    public const RESTRICTED_FIELDS = [
        'habitacao_id' => 'habitacoes',
        'nacionalidade_id' => 'nacionalidades',
        'ocupacao_id' => 'ocupacoes',
        'orientacao_sexual_id' => 'orientacoes_sexuais',
        'religiao_credo_id' => 'religioes_credos',
    ];
}
