<?php
/**
 * Configuration du module WellUp — Gestion des objectifs.
 * Sur un autre PC, seules ces constantes sont à adapter (valeurs XAMPP par défaut).
 */
date_default_timezone_set('Africa/Tunis');

class config
{
    const DB_HOST = 'localhost';
    const DB_PORT = '3306';
    const DB_NAME = 'wellup_objectifs';
    const DB_USER = 'root';
    const DB_PASS = '';

    // Anti force brute (connexion admin et utilisateur) : 5 échecs => blocage 15 min.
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
