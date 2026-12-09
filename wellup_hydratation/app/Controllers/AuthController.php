<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config/config.php';

/**
 * Connexion patient (nom + objectif journalier, gardés en session : le module
 * est limité à 2 tables) et connexion administrateur (mot de passe haché).
 */
class AuthController extends Controller
{
    // ============================ FrontOffice ============================
    public function connexionPatient(): void
    {
        if (!empty($_SESSION['patient'])) {
            $this->redirect('index.php');
        }
        $v = ['nom' => '', 'objectif' => (string) RegleHydratation::OBJECTIF_DEFAUT];
        $erreurs = [];
        if ($this->estPost()) {
            $v['nom'] = $this->texte($_POST, 'nom');
            $v['objectif'] = $this->texte($_POST, 'objectif');
            if (!RegleHydratation::nomValide($v['nom'])) {
                $erreurs['nom'] = 'Nom : 2 à 50 lettres (espaces, apostrophe et tiret autorisés).';
            }
            $erreurs += $this->validerObjectif($v['objectif']);
            if (!$erreurs) {
                session_regenerate_id(true);
                $_SESSION['patient'] = ['nom' => $v['nom'], 'objectif' => (int) $v['objectif']];
                $this->flash('succes', 'Bienvenue ' . $v['nom'] . ' ! Objectif du jour : ' . (int) $v['objectif'] . ' ml.');
                $this->redirect('index.php');
            }
        }
        $this->render('hydratation/connexion', compact('v', 'erreurs'), null);
    }

    public function validerObjectif(string $o): array
    {
        if ($o === '') {
            return ['objectif' => "L'objectif journalier est obligatoire."];
        }
        if (filter_var($o, FILTER_VALIDATE_INT) === false
            || (int) $o < RegleHydratation::OBJECTIF_MIN || (int) $o > RegleHydratation::OBJECTIF_MAX) {
            return ['objectif' => "L'objectif doit être un nombre entier entre 500 et 6000 ml."];
        }
        return [];
    }

    public function deconnexion(string $cle, string $vers): void
    {
        unset($_SESSION[$cle]);
        session_regenerate_id(true);
        $this->flash('succes', 'Vous êtes déconnecté.');
        $this->redirect($vers);
    }

    // ============================ BackOffice ============================
    private function fichier(): string
    {
        return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'wellup_hyd_' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '') . '.json';
    }

    private function tentatives(): array
    {
        $d = is_file($this->fichier()) ? json_decode((string) file_get_contents($this->fichier()), true) : null;
        if (!is_array($d) || (($d['jusqua'] ?? 0) && $d['jusqua'] < time())) {
            $d = ['nb' => 0, 'jusqua' => 0];
        }
        return $d;
    }

    public function connexionAdmin(): void
    {
        if (!empty($_SESSION['admin'])) {
            $this->redirect('index.php');
        }
        $login = '';
        $erreur = null;
        if ($this->estPost()) {
            $login = $this->texte($_POST, 'login');
            $t = $this->tentatives();
            if ($t['jusqua'] > time()) {
                $erreur = 'Trop de tentatives. Réessayez dans ' . ceil(($t['jusqua'] - time()) / 60) . ' min.';
            } elseif (hash_equals(config::ADMIN_LOGIN, $login) && password_verify((string) ($_POST['mot_de_passe'] ?? ''), config::ADMIN_PASSWORD_HASH)) {
                @unlink($this->fichier());
                session_regenerate_id(true);
                $_SESSION['admin'] = ['login' => $login];
                $this->redirect('index.php');
            } else {
                $t['nb']++;
                if ($t['nb'] >= config::MAX_TENTATIVES) {
                    $t['jusqua'] = time() + config::DUREE_BLOCAGE;
                }
                file_put_contents($this->fichier(), json_encode($t), LOCK_EX);
                $reste = max(0, config::MAX_TENTATIVES - $t['nb']);
                $erreur = $reste > 0 ? "Identifiant ou mot de passe incorrect. Tentative(s) restante(s) : $reste."
                                     : 'Trop de tentatives. Connexion bloquée 15 min.';
            }
        }
        $this->render('admin/connexion', compact('login', 'erreur'), null);
    }
}
