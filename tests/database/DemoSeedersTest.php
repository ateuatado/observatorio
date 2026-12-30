<?php

declare(strict_types=1);

namespace Tests\Database;

use App\Database\Seeds\NovasCredenciaisSeeder;
use App\Database\Seeds\OvpdhSeeder;
use CodeIgniter\Database\Seeder;
use CodeIgniter\Shield\Models\UserModel;
use Config\Database;
use RuntimeException;
use Tests\Support\PostgresTestCase;

final class DemoSeedersTest extends PostgresTestCase
{
    private const VARIABLE = 'ovpdh.senhaDemonstracao';

    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    /** @var array{mixed, mixed, string|false} */
    private array $original;

    protected function setUp(): void
    {
        parent::setUp();
        $this->original = [$_ENV[self::VARIABLE] ?? null, $_SERVER[self::VARIABLE] ?? null, getenv(self::VARIABLE)];
        $this->clearVariable();
    }

    protected function tearDown(): void
    {
        $this->clearVariable();
        [$env, $server, $process] = $this->original;
        if ($env !== null) {
            $_ENV[self::VARIABLE] = $env;
        }
        if ($server !== null) {
            $_SERVER[self::VARIABLE] = $server;
        }
        if ($process !== false) {
            putenv(self::VARIABLE . '=' . $process);
        }
        parent::tearDown();
    }

    public function testMissingOrShortPasswordStopsBeforeWriting(): void
    {
        foreach ([null, 'curta'] as $value) {
            if ($value !== null) {
                $_ENV[self::VARIABLE] = $value;
            }
            foreach ([OvpdhSeeder::class, NovasCredenciaisSeeder::class] as $class) {
                $this->assertStopsWithoutWriting($this->seeder($class), self::VARIABLE);
            }
        }
    }

    public function testProductionIsRefused(): void
    {
        $_ENV[self::VARIABLE] = bin2hex(random_bytes(12));
        $main = new class (config(Database::class), $this->db) extends OvpdhSeeder {
            protected function environmentName(): string
            {
                return 'production';
            }
        };
        $extra = new class (config(Database::class), $this->db) extends NovasCredenciaisSeeder {
            protected function environmentName(): string
            {
                return 'production';
            }
        };
        foreach ([$main, $extra] as $seeder) {
            $this->assertStopsWithoutWriting($seeder, 'produção');
        }
    }

    public function testAccountsUseCurrentProfilesAndPasswordIsNotPrinted(): void
    {
        $password = bin2hex(random_bytes(12));
        $_ENV[self::VARIABLE] = $password;

        // Os dados demonstrativos usam IDs fixos e pressupõem um banco recém-criado.
        // O reinício dos contadores é desfeito com a transação do teste.
        foreach (['users', 'ocorrencias'] as $table) {
            $sequence = $this->db->query("SELECT pg_get_serial_sequence('{$table}', 'id') AS name")->getRow('name');
            $this->db->query("ALTER SEQUENCE {$sequence} RESTART WITH 1");
        }

        ob_start();
        try {
            $this->seeder(OvpdhSeeder::class)->run();
            $this->seeder(NovasCredenciaisSeeder::class)->run();
        } finally {
            $output = (string) ob_get_clean();
        }
        self::assertStringNotContainsString($password, $output);

        $expected = [
            'admin' => 'administrador', 'superadmin' => 'superadministrador', 'colaborador1' => 'curador', 'voluntario1' => 'usuario',
            'teste_admin' => 'administrador', 'teste_superadmin' => 'superadministrador', 'teste_colaborador' => 'curador', 'teste_academico' => 'usuario',
        ];
        foreach ($expected as $username => $group) {
            $user = model(UserModel::class)->where('username', $username)->first();
            self::assertNotNull($user, $username);
            self::assertSame([$group], $user->getGroups(), $username);
            self::assertTrue(service('passwords')->verify($password, $user->getPasswordHash()), $username);
        }
    }

    /**
     * @param class-string<Seeder> $class
     */
    private function seeder(string $class): Seeder
    {
        return new $class(config(Database::class), $this->db);
    }

    private function assertStopsWithoutWriting(Seeder $seeder, string $message): void
    {
        $before = $this->db->table('users')->countAllResults();
        try {
            $seeder->run();
            self::fail('O seeder deveria ter sido interrompido.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString($message, $exception->getMessage());
        }
        self::assertSame($before, $this->db->table('users')->countAllResults());
    }

    private function clearVariable(): void
    {
        unset($_ENV[self::VARIABLE], $_SERVER[self::VARIABLE]);
        putenv(self::VARIABLE);
    }
}
