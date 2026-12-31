<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Services\Ocorrencias\EvaluateOccurrenceCompleteness;
use PHPUnit\Framework\TestCase;

final class OccurrenceCompletenessTest extends TestCase
{
    public function testIncompleteCaseShowsMissingInformationAndUnimplementedSafeguards(): void
    {
        $issues = (new EvaluateOccurrenceCompleteness())->forReview(['periodo_dia_id' => 1], [], [], [], []);
        $codes = array_column($issues, 'code');
        foreach (['data_ausente', 'municipio_ausente', 'relato_ausente', 'violacao_ausente', 'vitima_ausente', 'fonte_ausente', 'privacidade_indisponivel', 'versao_indisponivel'] as $code) self::assertContains($code, $codes);
    }

    public function testCaseWithRecordsStillRequiresPrivacyAndVersionAndWarnsAboutLinks(): void
    {
        $case = ['data_ocorrencia' => '2026-12-01', 'cidade' => 'São Paulo', 'descricao' => 'Relato'];
        $violation = [['id' => 7, 'tipo' => 'Lesão']];
        $service = new EvaluateOccurrenceCompleteness();
        $issues = $service->forReview($case, $violation, [['id' => 2]], [['id' => 3]], []);
        self::assertSame(['vinculos_pendentes_7', 'privacidade_indisponivel', 'versao_indisponivel'], array_column($issues, 'code'));
        self::assertSame('warning', $issues[0]['severity']);
        $issues = $service->forReview($case, $violation, [['id' => 2]], [['id' => 3]], [7 => ['vitimas' => 1, 'agentes' => 1, 'fontes' => 1]]);
        self::assertSame(['privacidade_indisponivel', 'versao_indisponivel'], array_column($issues, 'code'));
    }

    public function testAnEmptyViolationDoesNotCountAsClassified(): void
    {
        $issues = (new EvaluateOccurrenceCompleteness())->forReview([], [['id' => 7, 'tipo' => null]], [], [], []);
        self::assertContains('violacao_sem_tipo', array_column($issues, 'code'));
    }
}
