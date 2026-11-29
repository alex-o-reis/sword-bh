<?php

require_once __DIR__ . '/../../kore/Controller.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Controller administrativo de equipe interna. Restrito exclusivamente ao perfil 'admin'.
 */
class Adminusers extends Controller
{
    protected array $middleware = ['AuthMiddleware'];

    public function get()
    {
        SwordHelper::requireAdmin($this->request);

        $users = Model::query(
            "SELECT id, name, username, email, role, active, created_at
             FROM users
             WHERE deleted_at IS NULL
             ORDER BY id ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        return $this->json(['users' => $users]);
    }

    public function post()
    {
        SwordHelper::requireAdmin($this->request);

        $name = trim((string) $this->request->input('name'));
        $username = trim((string) $this->request->input('username'));
        $email = trim((string) $this->request->input('email', ''));
        $password = (string) $this->request->input('password', '');
        $role = (string) $this->request->input('role', 'moderator') === 'admin' ? 'admin' : 'moderator';

        if ($name === '' || $username === '' || strlen($password) < 6)
        {
            return $this->error('Nome, usuario e senha (minimo 6 caracteres) sao obrigatorios.', 400);
        }

        $dup = Model::query(
            "SELECT id FROM users WHERE username = ? OR (email IS NOT NULL AND email = ?) LIMIT 1",
            [$username, $email !== '' ? $email : '__none__']
        )->fetch(PDO::FETCH_ASSOC);

        if ($dup)
        {
            return $this->error('Ja existe um usuario com esse login ou e-mail.', 409);
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        Model::query(
            "INSERT INTO users (name, username, email, password, role, active) VALUES (?, ?, ?, ?, ?, 1)",
            [$name, $username, $email !== '' ? $email : null, $hash, $role]
        );

        $newId = (int) Model::getPdo()->lastInsertId();
        AuditService::log((int) $this->request->user['id'], $this->request->user['name'], "Usuario interno criado: {$username} ({$role})", 'user', $newId);

        return $this->json(['message' => 'Usuario criado com sucesso.', 'id' => $newId], 201);
    }

    public function put($id = null)
    {
        SwordHelper::requireAdmin($this->request);

        $userId = (int) $id;
        $existing = Model::query("SELECT * FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1", [$userId])->fetch(PDO::FETCH_ASSOC);
        if (!$existing)
        {
            return $this->error('Usuario nao encontrado.', 404);
        }

        $name = trim((string) $this->request->input('name', $existing['name']));
        $email = trim((string) $this->request->input('email', (string) $existing['email']));
        $role = (string) $this->request->input('role', $existing['role']);
        $role = in_array($role, ['admin', 'moderator'], true) ? $role : $existing['role'];
        $active = $this->request->input('active', $existing['active']) ? 1 : 0;
        $newPassword = (string) $this->request->input('password', '');

        if ($userId === (int) $this->request->user['id'] && ($active === 0 || $role !== 'admin'))
        {
            return $this->error('Voce nao pode desativar nem rebaixar seu proprio usuario administrador.', 400);
        }

        if ($newPassword !== '')
        {
            if (strlen($newPassword) < 6)
            {
                return $this->error('A nova senha deve ter no minimo 6 caracteres.', 400);
            }
            $hash = password_hash($newPassword, PASSWORD_BCRYPT);
            Model::query(
                "UPDATE users SET name = ?, email = ?, role = ?, active = ?, password = ? WHERE id = ?",
                [$name, $email !== '' ? $email : null, $role, $active, $hash, $userId]
            );
        }
        else
        {
            Model::query(
                "UPDATE users SET name = ?, email = ?, role = ?, active = ? WHERE id = ?",
                [$name, $email !== '' ? $email : null, $role, $active, $userId]
            );
        }

        AuditService::log((int) $this->request->user['id'], $this->request->user['name'], "Usuario atualizado: {$existing['username']}", 'user', $userId);
        return $this->json(['message' => 'Usuario atualizado com sucesso.']);
    }

    public function delete($id = null)
    {
        SwordHelper::requireAdmin($this->request);

        $userId = (int) $id;
        if ($userId === (int) $this->request->user['id'])
        {
            return $this->error('Voce nao pode excluir seu proprio usuario.', 400);
        }

        $existing = Model::query("SELECT id, username FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1", [$userId])->fetch(PDO::FETCH_ASSOC);
        if (!$existing)
        {
            return $this->error('Usuario nao encontrado.', 404);
        }

        Model::query("UPDATE users SET active = 0, token = NULL, deleted_at = ? WHERE id = ?", [SwordHelper::now(), $userId]);
        AuditService::log((int) $this->request->user['id'], $this->request->user['name'], "Usuario removido: {$existing['username']}", 'user', $userId);

        return $this->json(['message' => 'Usuario removido com sucesso.']);
    }
}
