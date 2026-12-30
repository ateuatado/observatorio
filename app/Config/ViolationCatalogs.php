<?php

declare(strict_types=1);

namespace Config;

final class ViolationCatalogs
{
    public const DEFINITIONS = [
        'tipos_violencia' => ['Tipos de violação', 'Classifica a violação documentada.', 'ovpdh_violacaotipo', false],
        'condutas' => ['Condutas', 'Descreve a forma ou contexto da ação.', 'ovpdh_conduta', false],
        'meios_instrumentos' => ['Meios e instrumentos', 'Identifica os meios relacionados à violação.', 'ovpdh_meioinstrumento', false],
        'lesoes_corpo' => ['Partes do corpo', 'Identifica as regiões do corpo relacionadas à violação.', 'ovpdh_lesaocorpo', false],
        'classes_juridicas' => ['Classificações jurídicas', 'Agrupa os tipos jurídicos indicativos.', 'ovpdh_juridicoclasse', false],
        'tipos_juridicos' => ['Tipificações jurídicas', 'Identifica o enquadramento jurídico indicativo.', 'ovpdh_juridicotipo', false],
    ];
}
