<?php

require_once __DIR__ . '/../config/config/db.php';
require_once __DIR__ . '/../models/User.php';

class AuthController
{
    private User $users;

    public function __construct(PDO $pdo)
    {
        $this->users = new User($pdo);
    }

    public function login(string $username, string $password): array
    {
        $user = $this->users->findByUsername($username);

        if ($user === null) {
            return ['success' => false, 'message' => 'Username or password incorrect.'];
        }

        if (!password_verify($password, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Username or password incorrect.'];
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION['user_id']   = (int) $user['user_id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['role']      = $user['role'];

        return [
            'success' => true,
            'message' => 'Login successful.',
            'user'    => [
                'user_id'  => (int) $user['user_id'],
                'username' => $user['username'],
                'role'     => $user['role'],
            ],
        ];
    }

    public function logout(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION = [];
        session_destroy();
    }
}

?>
