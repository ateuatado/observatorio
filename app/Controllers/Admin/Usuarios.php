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
 
        $db = db_connect();
        if (! $db->transBegin()) {
            throw new RuntimeException('Não foi possível iniciar a operação.');
        }
        try {
            // Serializa atualizações dos grupos da mesma conta.
            $db->query('SELECT id FROM users WHERE id = ? FOR UPDATE', [$id]);
            $current = array_column($db->table('auth_groups_users')->select('group')->where('user_id', $id)->get()->getResultArray(), 'group');
            $known = array_keys(config('AuthGroups')->groups);
            if ($this->request->getPost('versao_grupos') === '2') {
                $requested = $this->request->getPost('groups');
                $shown = $this->request->getPost('grupos_atuais') ?? [];
                if (! is_array($requested) || $requested === [] || ! is_array($shown) || count($requested) > count($known) || count($shown) > 100) {
                    $db->transRollback();
                    return redirect()->back()->with('errors', ['group' => 'Selecione ao menos um perfil válido.']);
                }
                foreach ($requested as $group) {
                    if (! is_string($group) || ! in_array($group, $known, true)) {
                        $db->transRollback();
                        return redirect()->back()->with('errors', ['group' => 'Selecione apenas perfis válidos.']);
                    }
                }
                foreach ($shown as $group) {
                    if (! is_string($group)) {
                        $db->transRollback();
                        return redirect()->back()->with('errors', ['group' => 'Os perfis foram alterados. Reabra a página e tente novamente.']);
                    }
                }
                sort($current); sort($shown);
                if ($current !== $shown) {
                    $db->transRollback();
                    return redirect()->back()->with('errors', ['group' => 'Os perfis foram alterados. Reabra a página e tente novamente.']);
                }
                // Perfis legados não exibidos permanecem associados à conta.
                $groups = array_values(array_unique(array_merge($requested, array_diff($current, $known))));
            } else {
                // Um cliente antigo de seleção única não pode apagar perfis adicionais.
                if (count($current) > 1 || array_diff($current, $known) !== [] || ! $this->validateData($this->request->getPost(), ['group' => $this->groupRules()])) {
                    $db->transRollback();
                    return redirect()->back()->with('errors', ['group' => 'Reabra a edição e selecione os perfis desejados.']);
                }
                $groups = [$this->validator->getValidated()['group']];
            }
            $removed = array_values(array_diff($current, $groups));
            $added = array_values(array_diff($groups, $current));
            if ($removed !== []) $usuario->removeGroup(...$removed);
            if ($added !== []) $usuario->addGroup(...$added);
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
