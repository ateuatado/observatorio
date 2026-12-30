<?php

declare(strict_types=1);

namespace App\Database\Seeds\Concerns;

use RuntimeException;

/**
 * Senha das contas de demonstração, lida do ambiente e nunca gravada no código.
 */
trait UsesDemoPassword
{
    protected function demoPassword(): string
    {
        if ($this->environmentName() === 'production') {
            throw new RuntimeException('Contas de demonstração não podem ser criadas em produção.');
        }

        $password = env('ovpdh.senhaDemonstracao');
        if (! is_string($password) || mb_strlen($password) < 12) {
            throw new RuntimeException('Defina ovpdh.senhaDemonstracao no ambiente, com pelo menos 12 caracteres, antes de executar este seeder.');
        }

        return $password;
    }

    protected function environmentName(): string
    {
        return ENVIRONMENT;
    }
}
