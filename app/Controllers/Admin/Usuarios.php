<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Validation\ValidationRules;
use RuntimeException;
use Throwable;

class Usuarios extends BaseController
{
    public function index(): string
    {
        $userModel = model(UserModel::class);
        $usuarios  = $userModel->findAll();
        $db        = \Config\Database::connect();
 
         // Enriquecer com grupos
         foreach ($usuarios as &$u) {
             $groups = $db->table('auth_groups_users')
                 ->select('group')
                 ->where('user_id', $u->id)
                 ->get()->getResultArray();
             $u->grupos = array_column($groups, 'group');
         }

        return view('admin/usuarios/index', [
            'title'    => 'Usuários — OVPDH',
            'usuarios' => $usuarios,
            'user'     => auth()->user(),
        ]);
    }

    public function create(): string
    {
        return view('admin/usuarios/create', [
            'title' => 'Novo Usuário — OVPDH',
            'perfis' => config('AuthGroups')->groups,
            'user'  => auth()->user(),
        ]);
    }

    public function store()
    {
        $shieldRules = new ValidationRules();
        $rules = $shieldRules->getRegistrationRules();
        unset($rules['password_confirm']);
        // A regra strong_password do Shield compara a senha com quem está logado.
        // Aqui a força é conferida abaixo, com os dados da conta que será criada.
        $rules['password'] = $shieldRules->getPasswordRules();
        $rules['group']    = $this->groupRules();
        if (! $this->validateData($this->request->getPost(), $rules)) {
            return $this->backToCreateForm($this->validator->getErrors());
        }

        $data    = $this->validator->getValidated();
        $newUser = new \CodeIgniter\Shield\Entities\User([
            'username' => $data['username'],
            'email'    => $data['email'],
            'password' => $data['password'],
            'active'   => 1,
        ]);
        $strength = service('passwords')->check($data['password'], $newUser);
        if (! $strength->isOK()) {
            return $this->backToCreateForm(['password' => $strength->reason()]);
        }

        $userModel = model(UserModel::class);
        $db        = db_connect();
        if (! $db->transBegin()) {
            throw new RuntimeException('Não foi possível iniciar a operação.');
        }
        try {
            $userModel->save($newUser);
            $userModel->findById($userModel->getInsertID())->syncGroups($data['group']);
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new RuntimeException('Não foi possível criar o usuário.');
            }
        } catch (Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return redirect()->to('/painel/usuarios')->with('success', 'Usuário criado com sucesso.');
    }

    public function edit(int $id): string
    {
        $userModel = model(UserModel::class);
        $usuario   = $userModel->findById($id);
        if (! $usuario) throw new \CodeIgniter\Exceptions\PageNotFoundException();

        $db = \Config\Database::connect();
        $groups = $db->table('auth_groups_users')
            ->select('group')
            ->where('user_id', $id)
            ->get()->getResultArray();
        $usuario->grupos = array_column($groups, 'group');

        return view('admin/usuarios/edit', [
            'title'   => 'Editar Usuário — OVPDH',
            'usuario' => $usuario,
            'perfis'  => config('AuthGroups')->groups,
            'user'    => auth()->user(),
        ]);
    }

    public function update(int $id)
    {
        $userModel = model(UserModel::class);
        $usuario   = $userModel->findById($id);
        if (! $usuario) throw new \CodeIgniter\Exceptions\PageNotFoundException();
 
        // O perfil é validado antes de qualquer alteração: um valor desconhecido
        // não pode remover o acesso atual.
        if (! $this->validateData($this->request->getPost(), ['group' => $this->groupRules()])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $db = db_connect();
        if (! $db->transBegin()) {
            throw new RuntimeException('Não foi possível iniciar a operação.');
        }
        try {
            $usuario->syncGroups($this->validator->getValidated()['group']);
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new RuntimeException('Não foi possível atualizar o usuário.');
            }
        } catch (Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return redirect()->to('/painel/usuarios')->with('success', 'Usuário atualizado.');
    }
 
    public function toggleStatus(int $id)
    {
        $userModel = model(UserModel::class);
        $usuario   = $userModel->findById($id);
        if (! $usuario) throw new \CodeIgniter\Exceptions\PageNotFoundException();
 
        $db = \Config\Database::connect();
        $newActive = $usuario->active ? 0 : 1;
        $db->table('users')->where('id', $id)->update(['active' => $newActive]);
 
        $msg = $newActive ? 'Usuário ativado.' : 'Usuário desativado.';
        return redirect()->to('/painel/usuarios')->with('success', $msg);
    }

    /**
     * @return array{label: string, rules: string, errors: array<string, string>}
     */
    private function groupRules(): array
    {
        return [
            'label'  => 'Perfil',
            'rules'  => 'required|in_list[' . implode(',', array_keys(config('AuthGroups')->groups)) . ']',
            'errors' => [
                'required' => 'Selecione um perfil de acesso.',
                'in_list'  => 'Selecione um perfil de acesso válido.',
            ],
        ];
    }

    /**
     * Volta ao formulário com os dados digitados; a senha nunca é guardada na sessão.
     *
     * @param array<string, string> $errors
     */
    private function backToCreateForm(array $errors): RedirectResponse
    {
        $input = [];
        foreach (['username', 'email', 'group'] as $field) {
            $value = $this->request->getPost($field);
            if (is_string($value)) {
                $input[$field] = $value;
            }
        }

        return redirect()->back()
            ->with('_ci_old_input', ['get' => [], 'post' => $input])
            ->with('errors', $errors);
    }
}
