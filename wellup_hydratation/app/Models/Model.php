<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/RegleHydratation.php';

/** Classe mère des modèles : connexion PDO partagée. */
abstract class Model
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = config::getConnexion();
    }

    /** Échappe % et _ pour un LIKE. */
    protected static function like(string $s): string
    {
        return '%' . addcslashes($s, '%_\\') . '%';
    }
}
