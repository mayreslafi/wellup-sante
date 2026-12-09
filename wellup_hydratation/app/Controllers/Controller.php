<?php
require_once __DIR__ . '/../Models/RegleHydratation.php';

/* ======================= Fonctions d'affichage ======================= */

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function dateFr($d): string
{
    $x = DateTime::createFromFormat('Y-m-d', substr((string) $d, 0, 10));
    return $x ? $x->format('d/m/Y') : (string) $d;
}

function heure($h): string
{
    return substr((string) $h, 0, 5);
}

const MOIS_FR = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

/** Lien vers la page courante en gardant les paramètres GET (tri, recherche, filtres). */
function qs(array $changements): string
{
    $p = array_filter(array_merge($_GET, $changements), fn($v) => $v !== null && $v !== '');
    return '?' . http_build_query($p);
}

/** Icônes SVG intégrées (aucun CDN). */
function icone(string $nom, int $t = 16): string
{
    $tr = [
        'goutte'     => '<path d="M12 3s6 7 6 11a6 6 0 0 1-12 0c0-4 6-11 6-11z"/>',
        'plus'       => '<path d="M12 5v14M5 12h14"/>',
        'crayon'     => '<path d="M4 20h4L19 9l-4-4L4 16v4z"/>',
        'corbeille'  => '<path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/>',
        'oeil'       => '<path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/>',
        'check'      => '<path d="M20 6 9 17l-5-5"/>',
        'chercher'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'calendrier' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'accueil'    => '<path d="M3 11 12 4l9 7v9h-6v-6H9v6H3z"/>',
        'stats'      => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'liste'      => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'sortie'     => '<path d="M9 21H4V3h5M16 17l5-5-5-5M21 12H9"/>',
        'cible'      => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
        'repondre'   => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 6 6v4"/>',
        'message'    => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'ampoule'    => '<path d="M9 18h6M10 22h4M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z"/>',
        'gauche'     => '<path d="m15 18-6-6 6-6"/>',
        'droite'     => '<path d="m9 18 6-6-6-6"/>',
        'utilisateur'=> '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
    ];
    return '<svg class="ico" viewBox="0 0 24 24" width="' . $t . '" height="' . $t . '" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($tr[$nom] ?? '') . '</svg>';
}

/** Logo WellUp (identique au module objectifs / PDF). */
function logo(string $classe = ''): string
{
    return '<span class="logo ' . e($classe) . '"><span class="logo-well">WELL</span><span class="logo-up">UP</span></span>';
}

/** Badge du statut de réponse (En attente / Acceptée / Refusée). */
function badgeStatut(?string $s): string
{
    $st = RegleHydratation::statut($s);
    $cls = ['attente' => 'badge-proche', 'acceptee' => 'badge-atteint', 'refusee' => 'badge-retard'][$st['code']];
    return '<span class="badge ' . $cls . '">' . e($st['libelle']) . '</span>';
}

function barre(int $pct): string
{
    return '<div class="barre" role="progressbar" aria-valuenow="' . $pct . '" aria-valuemin="0" aria-valuemax="100"><span style="width:' . min(100, $pct) . '%"></span></div>';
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
    protected function render(string $vue, array $donnees = [], ?string $gabarit = 'front'): void
    {
        $titres = [
            'hydratation/accueil' => 'Accueil', 'hydratation/consommations' => 'Mes consommations',
            'hydratation/ajouter_consommation' => 'Nouvelle consommation', 'hydratation/modifier_consommation' => 'Modifier la consommation',
            'hydratation/detail_consommation' => 'Détail de la consommation', 'hydratation/calendrier' => 'Calendrier',
            'hydratation/objectif' => 'Mon objectif',
            'admin/dashboard' => 'Tableau de bord', 'admin/consommations' => 'Consommations', 'admin/voir_consommation' => 'Consommation',
            'admin/reponses' => 'Réponses', 'admin/modifier_reponse' => 'Modifier la réponse', 'admin/statistiques' => 'Statistiques',
        ];
        $donnees['titrePage'] = $donnees['titrePage'] ?? ($titres[$vue] ?? 'WellUp');
        // MÉTIER AVANCÉ n°1 : notifications (cloche) dans la barre du FrontOffice
        if ($gabarit === 'front' && !empty($_SESSION['patient']['nom'])) {
            require_once __DIR__ . '/../Models/Notification.php';
            $donnees['alertes'] = (new Notification())->pour($_SESSION['patient']['nom'], (int) $_SESSION['patient']['objectif']);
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

    /** Texte reçu, nettoyé (vide si absent ou encodage UTF-8 invalide). */
    protected function texte(array $src, string $cle): string
    {
        $v = $src[$cle] ?? null;
        return is_string($v) && mb_check_encoding($v, 'UTF-8') ? trim((string) preg_replace('/\s+/u', ' ', $v)) : '';
    }

    protected function pagination(int $total, int $parPage = RegleHydratation::PAR_PAGE): array
    {
        $pages = max(1, (int) ceil($total / $parPage));
        $page = min($this->lireId($_GET, 'page') ?: 1, $pages);
        return ['page' => $page, 'pages' => $pages, 'total' => $total, 'offset' => ($page - 1) * $parPage, 'parPage' => $parPage];
    }

    /** FrontOffice : patient connecté obligatoire. */
    protected function exigerPatient(): array
    {
        if (empty($_SESSION['patient']['nom'])) {
            $this->flash('erreur', 'Veuillez vous connecter pour suivre votre hydratation.');
            $this->redirect('connexion.php');
        }
        return $_SESSION['patient'];
    }

    /** BackOffice : administrateur connecté obligatoire. */
    protected function exigerAdmin(): void
    {
        if (empty($_SESSION['admin'])) {
            $this->flash('erreur', "Accès réservé à l'administrateur.");
            $this->redirect('connexion.php');
        }
    }
}
