<?php
/**
 * Règles métier du module 05 (centralisées, utilisées par contrôleurs et vues).
 */
class RegleObjectif
{
    const TITRE_MIN       = 3;
    const TITRE_MAX       = 150;
    const DESCRIPTION_MAX = 2000;
    const MAX_ETAPES      = 10;
    const CATEGORIE_MAX   = 60;
    const JOURS_ALERTE    = 3;   // échéance proche : date_fin dans 3 jours ou moins
    const PAR_PAGE        = 6;

    const STATUTS = [
        'en_cours'  => 'En cours',
        'atteint'   => 'Atteint',
        'abandonne' => 'Abandonné',
    ];

    /** Tris autorisés (liste blanche => aucune injection SQL possible). */
    const TRIS = [
        'fin_asc'    => ['Échéance la plus proche', 'o.date_fin ASC, o.id DESC'],
        'fin_desc'   => ['Échéance la plus lointaine', 'o.date_fin DESC, o.id DESC'],
        'recent'     => ['Plus récents', 'o.date_creation DESC, o.id DESC'],
        'ancien'     => ['Plus anciens', 'o.date_creation ASC, o.id ASC'],
        'titre'      => ['Titre (A → Z)', 'o.titre ASC, o.id ASC'],
        'prog_desc'  => ['Progression (haute → basse)', 'progression DESC, o.id DESC'],
        'prog_asc'   => ['Progression (basse → haute)', 'progression ASC, o.id DESC'],
    ];

    // ---------------- Métier avancé : suggestions d'étapes par catégorie ----------------
    const SUGGESTIONS = [
        'Sommeil'   => ['Se coucher à heure fixe', "Pas d'écran 30 min avant le coucher", 'Chambre sombre et fraîche', 'Éviter la caféine après 16h', '7 nuits de 7 à 8 heures'],
        'Nutrition' => ['Préparer une liste de courses saine', 'Un fruit au petit-déjeuner', '5 fruits et légumes par jour', 'Cuisiner maison 3 fois par semaine', 'Réduire les boissons sucrées'],
        'Mental'    => ['Méditer 5 minutes', 'Tenir un journal de gratitude', 'Une pause sans téléphone par jour', 'Parler à un proche', 'Méditer 7 jours de suite'],
        'Habitude'  => ['Choisir un rappel quotidien', 'Faire la tâche 3 jours de suite', 'Noter chaque réussite', 'Tenir 21 jours', 'Faire le bilan de la semaine'],
        'Général'   => ['Définir pourquoi cet objectif compte', 'Fixer la première petite action', 'Faire un point à mi-parcours', 'Célébrer la réussite'],
    ];

    /** Suggestions pour une catégorie (celles de « Général » si la catégorie est nouvelle). */
    public static function suggestions(string $categorie): array
    {
        return self::SUGGESTIONS[$categorie] ?? self::SUGGESTIONS['Général'];
    }

    // ---------------- Métier avancé : gamification (points, niveau, badges) ----------------
    const POINTS_ETAPE    = 10;
    const POINTS_ATTEINT  = 50;
    const POINTS_PAR_NIVEAU = 100;

    /** Calcule points, niveau et badges à partir des compteurs de l'utilisateur. */
    public static function gamification(array $s): array
    {
        $points = $s['etapes_terminees'] * self::POINTS_ETAPE + $s['atteint'] * self::POINTS_ATTEINT;
        $badges = [
            ['🎯', 'Premier pas', 'Créer un premier objectif', $s['total'] >= 1],
            ['✅', 'Persévérant', 'Terminer 5 étapes', $s['etapes_terminees'] >= 5],
            ['🏆', 'Objectif atteint', 'Atteindre un objectif', $s['atteint'] >= 1],
            ['🌟', 'Champion', 'Atteindre 3 objectifs', $s['atteint'] >= 3],
            ['🧭', 'Polyvalent', 'Objectifs dans 3 catégories', $s['nb_categories'] >= 3],
            ['⏱️', 'Ponctuel', 'Au moins un objectif atteint et aucun en retard', $s['atteint'] >= 1 && $s['en_retard'] === 0],
        ];
        return [
            'points'  => $points,
            'niveau'  => intdiv($points, self::POINTS_PAR_NIVEAU) + 1,
            'reste'   => self::POINTS_PAR_NIVEAU - $points % self::POINTS_PAR_NIVEAU,
            'pct'     => (int) round(($points % self::POINTS_PAR_NIVEAU) * 100 / self::POINTS_PAR_NIVEAU),
            'badges'  => $badges,
            'obtenus' => count(array_filter($badges, fn($b) => $b[3])),
        ];
    }

    public static function longueur(string $s): int
    {
        return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen(utf8_decode($s));
    }

    public static function dateValide($d): bool
    {
        if (!is_string($d) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
            return false;
        }
        $x = DateTime::createFromFormat('!Y-m-d', $d);
        return $x && $x->format('Y-m-d') === $d;
    }

    /** Un objectif atteint ou abandonné ne peut plus être modifié. */
    public static function estModifiable(array $objectif): bool
    {
        return ($objectif['statut'] ?? '') === 'en_cours';
    }

    public static function pourcentage(int $terminees, int $total): int
    {
        return $total > 0 ? (int) round($terminees * 100 / $total) : 0;
    }

    /**
     * Indicateur d'échéance d'un objectif en cours :
     * ['retard', 'En retard de N j'] | ['proche', 'J-N'] | ['ok', 'N j restants'] | null.
     */
    public static function echeance(array $o): ?array
    {
        if (($o['statut'] ?? '') !== 'en_cours') {
            return null;
        }
        $auj = new DateTime('today');
        $fin = new DateTime($o['date_fin']);
        $j = (int) $auj->diff($fin)->format('%r%a');
        if ($j < 0) {
            return ['retard', 'En retard de ' . (-$j) . ' j'];
        }
        if ($j <= self::JOURS_ALERTE) {
            return ['proche', $j === 0 ? "Échéance aujourd'hui" : 'J-' . $j];
        }
        return ['ok', $j . ' j restants'];
    }
}
