<?php
require_once __DIR__ . '/Model.php';

/** Accès à la table users (module 1). */
class User extends Model
{
    public function trouverParEmail(string $email): ?array
    {
        $req = $this->db->prepare("SELECT * FROM users WHERE email = :e");
        $req->execute(['e' => $email]);
        return $req->fetch() ?: null;
    }

    public function trouver(int $id): ?array
    {
        $req = $this->db->prepare("SELECT id, nom, email, role FROM users WHERE id = :id");
        $req->execute(['id' => $id]);
        return $req->fetch() ?: null;
    }

    public function creer(string $nom, string $email, string $motDePasse): int
    {
        $req = $this->db->prepare(
            "INSERT INTO users (nom, email, mot_de_passe, role) VALUES (:n, :e, :p, 'user')"
        );
        $req->execute(['n' => $nom, 'e' => $email, 'p' => password_hash($motDePasse, PASSWORD_DEFAULT)]);
        return (int) $this->db->lastInsertId();
    }

    public function compterUtilisateurs(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
    }
}
