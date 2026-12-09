<?php
/**
 * Configuration du module WellUp — Suivi de l'hydratation.
 * Sur un autre PC, seules ces constantes sont à adapter (valeurs XAMPP par défaut).
 */
date_default_timezone_set('Africa/Tunis');

class config
{
    const DB_HOST = 'localhost';
    const DB_PORT = '3306';
    const DB_NAME = 'sante_hydratation';
    const DB_USER = 'root';
    const DB_PASS = '';

    // Compte administrateur (BackOffice). Le mot de passe n'est JAMAIS stocké en clair :
    // seule son empreinte password_hash() est ici. Pour le changer :
    //   C:\xampp\php\php.exe -r "echo password_hash('NouveauMotDePasse', PASSWORD_DEFAULT);"
    const ADMIN_LOGIN         = 'repondeur';
    const ADMIN_PASSWORD_HASH = '$2y$10$j/QjZY3tZ3p0JoYwRXW.AuhCatkptlYYebfEb8IIEzbOZvP09plga';

    // Anti force brute : 5 échecs => blocage 15 min.
    const MAX_TENTATIVES = 5;
    const DUREE_BLOCAGE  = 900;

    private static $pdo = null;

    /** Connexion PDO unique (Singleton). */
    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            $dsn = 'mysql:host=' . self::DB_HOST . ';port=' . self::DB_PORT
                 . ';dbname=' . self::DB_NAME . ';charset=utf8mb4';
            self::$pdo = new PDO($dsn, self::DB_USER, self::DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }
}
