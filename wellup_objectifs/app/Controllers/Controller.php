<?php
require_once __DIR__ . '/../Models/RegleObjectif.php';

/* ======================= Fonctions d'affichage ======================= */

/** Échappement HTML (anti-XSS). */
function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

/** AAAA-MM-JJ -> JJ/MM/AAAA */
function dateFr($d): string
{
    $x = DateTime::createFromFormat('Y-m-d', substr((string) $d, 0, 10));
    return $x ? $x->format('d/m/Y') : (string) $d;
}

const MOIS_FR = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

/** Lien vers la page courante en gardant les paramètres GET (tri, recherche, filtres) et en modifiant certains. */
function qs(array $changements): string
{
    $p = array_merge($_GET, $changements);
    $p = array_filter($p, fn($v) => $v !== null && $v !== '');
    return '?' . http_build_query($p);
}

/** Icônes SVG intégrées (aucun CDN, fonctionne hors ligne). */
function icone(string $nom, int $t = 16): string
{
    $tr = [
        'cible'      => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
        'plus'       => '<path d="M12 5v14M5 12h14"/>',
        'crayon'     => '<path d="M4 20h4L19 9l-4-4L4 16v4z"/>',
        'corbeille'  => '<path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/>',
        'oeil'       => '<path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/>',
        'check'      => '<path d="M20 6 9 17l-5-5"/>',
        'chercher'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'calendrier' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'accueil'    => '<path d="M3 11 12 4l9 7v9h-6v-6H9v6H3z"/>',
        'stats'      => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'tag'        => '<path d="M20 12 12 20 3 11V3h8z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'liste'      => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'sortie'     => '<path d="M9 21H4V3h5M16 17l5-5-5-5M21 12H9"/>',
        'drapeau'    => '<path d="M4 21V4h12l-2 4 2 4H4"/>',
        'alerte'     => '<path d="M12 3 2 21h20L12 3z"/><path d="M12 10v5M12 18h.01"/>',
        'stop'       => '<circle cx="12" cy="12" r="9"/><path d="M8 8l8 8"/>',
        'export'     => '<path d="M12 3v12M7 10l5 5 5-5M4 21h16"/>',
        'utilisateur'=> '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'gauche'     => '<path d="m15 18-6-6 6-6"/>',
        'droite'     => '<path d="m9 18 6-6-6-6"/>',
    ];
    return '<svg class="ico" viewBox="0 0 24 24" width="' . $t . '" height="' . $t . '" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($tr[$nom] ?? '') . '</svg>';
}

/** Logo WellUp (identique au PDF : « WELL » vert foncé + « UP » vert, Inter ExtraBold). */
function logo(string $classe = ''): string
{
    return '<span class="logo ' . e($classe) . '"><span class="logo-well">WELL</span><span class="logo-up">UP</span></span>';
}

/** Badge de statut. */
function badgeStatut(string $s): string
{
    return '<span class="badge badge-' . e($s) . '">' . e(RegleObjectif::STATUTS[$s] ?? $s) . '</span>';
}

/** Barre de progression. */
function barre(int $pct, string $statut = 'en_cours'): string
{
    return '<div class="barre ' . ($statut === 'abandonne' ? 'barre-grise' : '') . '" role="progressbar" aria-valuenow="' . $pct
        . '" aria-valuemin="0" aria-valuemax="100"><span style="width:' . $pct . '%"></span></div>';
}

/* ============================== CSRF ============================== */

function jetonCsrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function champCsrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(jetonCsrf()) . '">';
}

function verifierCsrf($j): bool
{
    return is_string($j) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $j);
}

/* ======================= Contrôleur de base ======================= */

abstract class Controller
{
    /** $gabarit : 'front', 'back' ou null (page seule, ex. connexion). */
    protected function render(string $vue, array $donnees = [], ?string $gabarit = 'front'): void
    {
        $titres = [
            'objectifs/accueil' => 'Accueil', 'objectifs/objectifs' => 'Mes objectifs',
            'objectifs/ajouter_objectif' => 'Nouvel objectif', 'objectifs/modifier_objectif' => "Modifier l'objectif",
            'objectifs/detail_objectif' => 'Détail de l\'objectif', 'objectifs/calendrier' => 'Calendrier',
            'admin/dashboard' => 'Tableau de bord', 'admin/admin_objectifs' => 'Tous les objectifs',
            'admin/voir_objectif' => 'Détail objectif', 'admin/categories' => 'Catégories',
            'admin/categorie_form' => 'Catégorie', 'admin/statistiques' => 'Statistiques',
        ];
        $donnees['titrePage'] = $donnees['titrePage'] ?? ($titres[$vue] ?? 'WellUp');
        // Métier avancé : notifications (cloche) dans la barre du FrontOffice
        if ($gabarit === 'front' && !empty($_SESSION['user']['id'])) {
            require_once __DIR__ . '/../Models/Objectif.php';
            $donnees['alertes'] = (new Objectif())->alertes((int) $_SESSION['user']['id']);
        }
        $donnees['flash'] = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        extract($donnees, EXTR_SKIP);
        $base = __DIR__ . '/../Views/';
        if ($gabarit) {
            require $base . "layout/{$gabarit}_header.php";
        }
        require $base . $vue . '.php';
        if ($gabarit) {
            require $base . "layout/{$gabarit}_footer.php";
        }
    }

    protected function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }

    protected function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    protected function estPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    protected function lireId(array $src, string $cle = 'id'): int
    {
        $v = filter_var($src[$cle] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $v ? (int) $v : 0;
    }

    /** Texte reçu, nettoyé (chaîne vide si absent ou si l'encodage UTF-8 est invalide). */
    protected function texte(array $src, string $cle): string
    {
        $v = $src[$cle] ?? null;
        return is_string($v) && mb_check_encoding($v, 'UTF-8') ? trim($v) : '';
    }

    /** Comme texte(), en réduisant les espaces multiples à un seul (titres, noms). */
    protected function propre(array $src, string $cle): string
    {
        return $this->normaliser($src[$cle] ?? null);
    }

    protected function normaliser($v): string
    {
        if (!is_string($v) || !mb_check_encoding($v, 'UTF-8')) {
            return '';
        }
        return trim((string) preg_replace('/\s+/u', ' ', $v));
    }

    /** Numéro de page + offset pour une liste paginée. */
    protected function pagination(int $total, int $parPage = RegleObjectif::PAR_PAGE): array
    {
        $pages = max(1, (int) ceil($total / $parPage));
        $page = $this->lireId($_GET, 'page') ?: 1;
        $page = min($page, $pages);
        return ['page' => $page, 'pages' => $pages, 'total' => $total, 'offset' => ($page - 1) * $parPage, 'parPage' => $parPage];
    }

    /** Utilisateur de la session, ou null. Compte supprimé entre-temps => session fermée proprement. */
    protected function utilisateurConnecte(): ?array
    {
        if (empty($_SESSION['user']['id'])) {
            return null;
        }
        require_once __DIR__ . '/../Models/User.php';
        if (!(new User())->trouver((int) $_SESSION['user']['id'])) {
            unset($_SESSION['user']);
            return null;
        }
        return $_SESSION['user'];
    }

    /** FrontOffice : utilisateur connecté obligatoire. */
    protected function exigerUtilisateur(): array
    {
        if (!$this->utilisateurConnecte()) {
            $this->flash('erreur', 'Veuillez vous connecter pour accéder à vos objectifs.');
            $this->redirect('connexion.php');
        }
        return $_SESSION['user'];
    }

    /** BackOffice : rôle admin obligatoire. */
    protected function exigerAdmin(): array
    {
        if (($_SESSION['admin']['role'] ?? '') !== 'admin') {
            $this->flash('erreur', "Accès réservé à l'administrateur.");
            $this->redirect('connexion.php');
        }
        return $_SESSION['admin'];
    }
}
