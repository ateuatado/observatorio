<?php

declare(strict_types=1);

namespace Config;

final class SourceCatalogs
{
    public const DEFINITIONS = [
        'tipos_fonte' => ['Tipos de fonte', 'Identifica a natureza ou origem da fonte.', 'main_fontetipo', false],
        'tipos_audiovisual' => ['Tipos de conteúdo audiovisual', 'Identifica a natureza do conteúdo audiovisual informado.', 'main_audiovisualtipo', false],
    ];
}
