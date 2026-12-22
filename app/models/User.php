<?php

class User extends Model {

    public function __construct($db) {
        parent::__construct($db);
        $this->table = "users";
    }

    public function getByUsername(string $username) {
        $query = "SELECT 
                    id_user,
                    id_role,
                    id_petugas,
                    username,
                    password,
                    email,
                    status
                  FROM users
                  WHERE username = :username
                  LIMIT 1";

        $stmt = $this->executeQuery($query, [
            ':username' => $username
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}