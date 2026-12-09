<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../Models/User.php';

/** Inscription / connexion (FrontOffice) et connexion admin (BackOffice). */
class AuthController extends Controller
{
    /* ---- anti force brute : compteur d'échecs par e-mail + IP, stocké hors du site ---- */
    private function fichierTentatives(string $cle): string
    {
        return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'wellup_obj_' . hash('sha256', $cle . '|' . ($_SERVER['REMOTE_ADDR'] ?? '')) . '.json';
    }

    private function lireTentatives(string $cle): array
    {
        $f = $this->fichierTentatives($cle);
        $d = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
        if (!is_array($d) || ($d['jusqua'] ?? 0) && $d['jusqua'] < time()) {
            $d = ['nb' => 0, 'jusqua' => 0];
        }
        return $d;
    }

    private function echec(string $cle): int
    {
        $d = $this->lireTentatives($cle);
        $d['nb']++;
        if ($d['nb'] >= config::MAX_TENTATIVES) {
            $d['jusqua'] = time() + config::DUREE_BLOCAGE;
        }
        file_put_contents($this->fichierTentatives($cle), json_encode($d), LOCK_EX);
        return max(0, config::MAX_TENTATIVES - $d['nb']);
    }

    private function reussite(string $cle): void
    {
        @unlink($this->fichierTentatives($cle));
    }

    /** Vérifie e-mail + mot de passe ; retourne l'utilisateur ou un message d'erreur. */
    private function authentifier(string $email, string $mdp, ?string $roleExige)
    {
        $cle = strtolower($email);
        $t = $this->lireTentatives($cle);
        if ($t['jusqua'] > time()) {
            return 'Trop de tentatives. Réessayez dans ' . ceil(($t['jusqua'] - time()) / 60) . ' min.';
        }
        $u = filter_var($email, FILTER_VALIDATE_EMAIL) ? (new User())->trouverParEmail($email) : null;
        if (!$u || !password_verify($mdp, $u['mot_de_passe']) || ($roleExige && $u['role'] !== $roleExige)) {
            $reste = $this->echec($cle);
            return $reste > 0 ? "Identifiants incorrects. Tentative(s) restante(s) : $reste."
                              : 'Trop de tentatives. Connexion bloquée 15 min.';
        }
        $this->reussite($cle);
        return $u;
    }

    // ============================ FrontOffice ============================

    public function connexion(): void
    {
        if (!empty($_SESSION['user'])) {
            $this->redirect('objectifs.php');
        }
        $email = '';
        $erreur = null;
        if ($this->estPost()) {
            $email = $this->texte($_POST, 'email');
            $r = $this->authentifier($email, (string) ($_POST['mot_de_passe'] ?? ''), null);
            if (is_array($r)) {
                session_regenerate_id(true);
                $_SESSION['user'] = ['id' => (int) $r['id'], 'nom' => $r['nom'], 'email' => $r['email'], 'role' => $r['role']];
                $this->flash('succes', 'Bienvenue ' . $r['nom'] . ' !');
                $this->redirect('index.php');
            }
            $erreur = $r;
        }
        $this->render('objectifs/connexion', compact('email', 'erreur'), null);
    }

    public function inscription(): void
    {
        if (!empty($_SESSION['user'])) {
            $this->redirect('objectifs.php');
        }
        $v = ['nom' => '', 'email' => ''];
        $erreurs = [];
        if ($this->estPost()) {
            $v['nom'] = $this->texte($_POST, 'nom');
            $v['email'] = strtolower($this->texte($_POST, 'email'));
            $mdp = (string) ($_POST['mot_de_passe'] ?? '');
            $conf = (string) ($_POST['confirmation'] ?? '');
            $users = new User();
            $l = RegleObjectif::longueur($v['nom']);
            if ($l < 2 || $l > 80 || !preg_match("/^[\p{L}][\p{L} '\-]*$/u", $v['nom'])) {
                $erreurs['nom'] = 'Nom : 2 à 80 lettres (espaces, apostrophe et tiret autorisés).';
            }
            if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 150) {
                $erreurs['email'] = 'Adresse e-mail invalide.';
            } elseif ($users->trouverParEmail($v['email'])) {
                $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
            }
            if (strlen($mdp) < 8 || !preg_match('/[A-Za-z]/', $mdp) || !preg_match('/\d/', $mdp)) {
                $erreurs['mot_de_passe'] = 'Mot de passe : 8 caractères minimum, avec au moins une lettre et un chiffre.';
            } elseif ($mdp !== $conf) {
                $erreurs['confirmation'] = 'Les deux mots de passe ne correspondent pas.';
            }
            if (!$erreurs) {
                $id = $users->creer($v['nom'], $v['email'], $mdp);
                session_regenerate_id(true);
                $_SESSION['user'] = ['id' => $id, 'nom' => $v['nom'], 'email' => $v['email'], 'role' => 'user'];
                $this->flash('succes', 'Compte créé. Créez votre premier objectif !');
                $this->redirect('ajouter_objectif.php');
            }
        }
        $this->render('objectifs/inscription', compact('v', 'erreurs'), null);
    }

    public function deconnexion(string $cle, string $vers): void
    {
        unset($_SESSION[$cle]);
        session_regenerate_id(true);
        $this->flash('succes', 'Vous êtes déconnecté.');
        $this->redirect($vers);
    }

    // ============================ BackOffice ============================

    public function connexionAdmin(): void
    {
        if (($_SESSION['admin']['role'] ?? '') === 'admin') {
            $this->redirect('index.php');
        }
        $email = '';
        $erreur = null;
        if ($this->estPost()) {
            $email = $this->texte($_POST, 'email');
            $r = $this->authentifier($email, (string) ($_POST['mot_de_passe'] ?? ''), 'admin');
            if (is_array($r)) {
                session_regenerate_id(true);
                $_SESSION['admin'] = ['id' => (int) $r['id'], 'nom' => $r['nom'], 'email' => $r['email'], 'role' => 'admin'];
                $this->redirect('index.php');
            }
            $erreur = $r;
        }
        $this->render('admin/connexion', compact('email', 'erreur'), null);
    }
}
