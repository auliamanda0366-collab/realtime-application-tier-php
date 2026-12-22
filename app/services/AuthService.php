
<?php

class AuthService {

    private $user;

    public function __construct(User $user) {
        $this->user = $user;
    }

    public function login(array $input): array {

        $username = trim($input['username'] ?? '');
        $password = $input['password'] ?? '';

        if ($username === '' || !is_string($password) || $password === '') {
            throw new InvalidArgumentException(
                "Username dan password wajib diisi."
            );
        }

        $account = $this->user->getByUsername($username);

        if (!$account || !password_verify($password, $account['password'])) {
            throw new Exception("Username atau password salah.");
        }

        if ($account['status'] !== 'Aktif') {
            throw new Exception("Akun tidak aktif.");
        }

        if ((int) $account['id_role'] !== 1) {
            throw new Exception("Akun bukan akun petugas.");
        }

        return [
            'id_user' => $account['id_user'],
            'id_role' => $account['id_role'],
            'id_petugas' => $account['id_petugas'],
            'username' => $account['username'],
            'email' => $account['email']
        ];
    }
}
