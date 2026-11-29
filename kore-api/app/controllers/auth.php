<?php

require_once __DIR__ . '/../../kore/Controller.php';
require_once __DIR__ . '/../../kore/Model.php';
require_once __DIR__ . '/../../kore/TenantContext.php';

/**
 * Controller responsavel pela autenticacao dos operadores internos (admin e moderadores).
 */
class Auth extends Controller
{
    /**
     * Realiza login por username ou e-mail e gera token Bearer.
     */
    public function post_login()
    {
        $username = trim((string) $this->request->input('username'));
        $password = (string) $this->request->input('password');

        if ($username === '' || $password === '')
        {
            return $this->error('Usuario e senha sao obrigatorios.', 400);
        }

        try
        {
            $stmt = Model::query(
                "SELECT * FROM users WHERE (username = ? OR email = ?) AND active = 1 AND deleted_at IS NULL LIMIT 1",
                [$username, $username]
            );
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password']))
            {
                $token = bin2hex(random_bytes(32));
                Model::query("UPDATE users SET token = ? WHERE id = ?", [$token, $user['id']]);

                AuditService::log((int) $user['id'], $user['name'], 'Login administrativo realizado', 'user', (int) $user['id']);

                unset($user['password'], $user['token']);
                return $this->json([
                    'message' => 'Login realizado com sucesso.',
                    'token' => $token,
                    'tenant' => TenantContext::id(),
                    'user' => $user
                ]);
            }
        }
        catch (Exception $e)
        {
            return $this->error('Erro interno ao autenticar.', 500);
        }

        return $this->error('Usuario ou senha invalidos.', 401);
    }

    /**
     * Invalida o token Bearer atual no banco de dados.
     */
    public function post_logout()
    {
        $token = $this->request->bearerToken();
        if ($token)
        {
            Model::query("UPDATE users SET token = NULL WHERE token = ?", [$token]);
        }

        return $this->json(['message' => 'Sessao encerrada com sucesso.']);
    }

    /**
     * Retorna os dados do usuario autenticado pelo token Bearer.
     */
    public function get_me()
    {
        $token = $this->request->bearerToken();
        if (!$token)
        {
            return $this->error('Nao autenticado.', 401);
        }

        try
        {
            $stmt = Model::query(
                "SELECT id, name, username, email, role, avatar, active, created_at
                 FROM users
                 WHERE token = ? AND active = 1 AND deleted_at IS NULL
                 LIMIT 1",
                [$token]
            );
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user)
            {
                return $this->json([
                    'user' => $user,
                    'tenant' => TenantContext::id()
                ]);
            }
        }
        catch (Exception $e)
        {
            return $this->error('Erro ao consultar sessao.', 500);
        }

        return $this->error('Sessao expirada ou invalida.', 401);
    }
}
