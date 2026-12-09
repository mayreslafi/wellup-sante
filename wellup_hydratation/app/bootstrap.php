<?php
/**
 * Démarrage commun à chaque page (une page = une URL, comme Vibesphere).
 * $espace : 'front' (utilisateur) ou 'back' (administrateur) => deux sessions séparées.
 */
function demarrer(string $espace): void
{
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');

    session_name($espace === 'back' ? 'WELLUP_HYD_ADMIN' : 'WELLUP_HYD_PATIENT');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
    session_start();

    require_once __DIR__ . '/Controllers/Controller.php';

    // Tout formulaire POST doit porter le jeton CSRF de la session.
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !verifierCsrf($_POST['csrf'] ?? null)) {
        $_SESSION['flash'] = ['type' => 'erreur', 'message' => 'Session expirée, veuillez réessayer.'];
        header('Location: ' . basename($_SERVER['SCRIPT_NAME']));
        exit;
    }

    // Erreur base de données => message clair au lieu d'une page blanche.
    set_exception_handler(function (Throwable $ex) {
        http_response_code(500);
        error_log('[WellUp hydratation] ' . $ex->getMessage());
        $bd = $ex instanceof PDOException;
        echo '<!DOCTYPE html><html lang="fr"><meta charset="utf-8"><title>WellUp — erreur</title>'
           . '<body style="font-family:system-ui;background:#f8fbf9;color:#1f2a24;padding:40px">'
           . '<h1 style="color:#14532d">WELL<span style="color:#2f9e5b">UP</span></h1><p>'
           . ($bd ? 'Base de données inaccessible : démarrez MySQL dans XAMPP et importez <b>database/hydratation.sql</b>.'
                  : 'Une erreur inattendue est survenue.')
           . '</p></body></html>';
    });
}
