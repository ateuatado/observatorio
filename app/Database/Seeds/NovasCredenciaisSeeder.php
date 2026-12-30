<?php

namespace App\Database\Seeds;

use App\Database\Seeds\Concerns\UsesDemoPassword;
use CodeIgniter\Database\Seeder;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;

/**
 * Cria usuários adicionais de teste alinhados aos grupos oficiais do OVPDH.
 * 
 * Requer ovpdh.senhaDemonstracao no ambiente e não executa em produção.
 *
 * Uso: php spark db:seed NovasCredenciaisSeeder
 */
class NovasCredenciaisSeeder extends Seeder
{
    use UsesDemoPassword;

    public function run(): void
    {
        $password = $this->demoPassword();

        $users = new UserModel();

        // Lista de novos usuários de teste
        $novosUsuarios = [
            [
                'username' => 'teste_superadmin',
                'email'    => 'superadmin@teste.ovp',
                'group'    => 'superadministrador',
            ],
            [
                'username' => 'teste_admin',
                'email'    => 'admin@teste.ovp',
                'group'    => 'administrador',
            ],
            [
                'username' => 'teste_voluntario',
                'email'    => 'voluntario@teste.ovp',
                'group'    => 'usuario',
            ],
            [
                'username' => 'teste_colaborador',
                'email'    => 'colaborador@teste.ovp',
                'group'    => 'curador',
            ],
            [
                'username' => 'teste_advogado',
                'email'    => 'advogado@teste.ovp',
                'group'    => 'usuario',
            ],
            [
                'username' => 'teste_academico',
                'email'    => 'academico@teste.ovp',
                'group'    => 'usuario',
            ],
        ];

        echo "\n🧪 Gerando Usuários de Teste Alinhados aos Grupos do OVPDH...\n";

        foreach ($novosUsuarios as $dados) {
            // Verifica se o usuário já existe pelo username
            $existente = $users->where('username', $dados['username'])->first();
            
            if ($existente) {
                echo "⚠️  [{$dados['group']}] '{$dados['username']}' já existe. Pulando...\n";
                continue;
            }

            $user = new User([
                'username' => $dados['username'],
                'active'   => 1,
            ]);

            $users->save($user);
            $userId = $users->getInsertID();

            $user = $users->findById($userId);
            $user->createEmailIdentity([
                'email'    => $dados['email'],
                'password' => $password,
            ]);

            $user->addGroup($dados['group']);

            echo "✅ [{$dados['group']}] {$dados['username']} criado!\n";
            echo "   📧 {$dados['email']}\n";
        }
    }
}
