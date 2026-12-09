<?php
/**
 * Règles métier du module Hydratation (centralisées : modèles, contrôleurs et vues).
 */
final class RegleHydratation
{
    const QUANTITE_MIN    = 1;
    const QUANTITE_MAX    = 2000;   // ml pour une seule prise
    const TOTAL_JOUR_MAX  = 10000;  // ml enregistrables sur une journée
    const OBJECTIF_MIN    = 500;
    const OBJECTIF_MAX    = 6000;
    const OBJECTIF_DEFAUT = 2000;
    const REMARQUE_MAX    = 255;
    const MESSAGE_MIN     = 2;
    const MESSAGE_MAX     = 500;
    const PAR_PAGE        = 6;

    const STATUTS  = ['acceptee' => 'Acceptée', 'refusee' => 'Refusée'];
    const BOISSONS = ['eau' => 'Eau', 'the' => 'Thé', 'tisane' => 'Tisane', 'jus' => 'Jus de fruit', 'lait' => 'Lait', 'soupe' => 'Soupe'];
    const BOISSON_DEFAUT = 'eau';

    /** Tris autorisés (liste blanche => aucune injection SQL possible). */
    const TRIS = [
        'recent'   => ['Plus récentes', 'c.date_consommation DESC, c.heure_consommation DESC, c.id_consommation DESC'],
        'ancien'   => ['Plus anciennes', 'c.date_consommation ASC, c.heure_consommation ASC, c.id_consommation ASC'],
        'qte_desc' => ['Quantité (haute → basse)', 'c.quantite DESC, c.id_consommation DESC'],
        'qte_asc'  => ['Quantité (basse → haute)', 'c.quantite ASC, c.id_consommation DESC'],
        'patient'  => ['Patient (A → Z)', 'c.utilisateur ASC, c.date_consommation DESC'],
    ];

    public static function boisson($code): string
    {
        return self::BOISSONS[(string) $code] ?? self::BOISSONS[self::BOISSON_DEFAUT];
    }

    /** Statut affiché : « En attente » tant qu'il n'y a pas de réponse. */
    public static function statut(?string $s): array
    {
        return isset(self::STATUTS[$s]) ? ['code' => $s, 'libelle' => self::STATUTS[$s]] : ['code' => 'attente', 'libelle' => 'En attente'];
    }

    public static function filtreStatut($v): string
    {
        return is_string($v) && ($v === 'attente' || isset(self::STATUTS[$v])) ? $v : '';
    }

    /** Une consommation qui a reçu une réponse ne peut plus être modifiée par le patient. */
    public static function estModifiable(array $c): bool
    {
        return empty($c['id_reponse']);
    }

    public static function pourcentage(int $total, int $objectif): int
    {
        return $objectif > 0 ? (int) round($total * 100 / $objectif) : 0;
    }

    public static function statutJour(int $total, int $objectif): array
    {
        $p = self::pourcentage($total, $objectif);
        if ($total === 0) return ['code' => 'aucun', 'libelle' => 'Aucune consommation'];
        if ($p >= 100)    return ['code' => 'atteint', 'libelle' => 'Objectif atteint'];
        if ($p >= 50)     return ['code' => 'en_cours', 'libelle' => 'En bonne voie'];
        return ['code' => 'insuffisant', 'libelle' => 'Insuffisant'];
    }

    public static function bilan(int $total, int $objectif): array
    {
        return ['total' => $total, 'objectif' => $objectif, 'pourcentage' => self::pourcentage($total, $objectif),
                'restant' => max(0, $objectif - $total), 'statut' => self::statutJour($total, $objectif)];
    }

    public static function longueur(string $s): int
    {
        return mb_strlen($s, 'UTF-8');
    }

    /** Nom de patient : 2 à 50 lettres (espaces, apostrophe et tiret autorisés). */
    public static function nomValide($nom): bool
    {
        return is_string($nom) && preg_match("/^\p{L}[\p{L} '\-]{1,49}$/u", $nom) === 1;
    }

    public static function dateValide($d): bool
    {
        if (!is_string($d) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) return false;
        $x = DateTime::createFromFormat('!Y-m-d', $d);
        return $x && $x->format('Y-m-d') === $d;
    }

    public static function heureValide($h): bool
    {
        if (!is_string($h) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $h)) return false;
        $f = strlen($h) === 5 ? 'H:i' : 'H:i:s';
        $x = DateTime::createFromFormat('!' . $f, $h);
        return $x && $x->format($f) === $h;
    }

    /* =====================================================================
       MÉTIER AVANCÉ n°2 — Réponse suggérée automatiquement (BackOffice)
       Aide à la décision : à partir de la consommation et du total du jour
       du patient, le système propose un statut et un message. L'administrateur
       garde la décision finale (il peut appliquer ou modifier la suggestion).
       ===================================================================== */
    public static function suggestion(array $c, int $totalJour): array
    {
        $q = (int) $c['quantite'];
        $h = (int) substr((string) $c['heure_consommation'], 0, 2);
        $type = (string) $c['type_boisson'];

        if ($totalJour > 4000) {
            return ['statut' => 'refusee', 'regle' => 'Total du jour > 4 L',
                    'message' => "Votre total du jour atteint {$totalJour} ml : c'est trop. Au-delà de 4 L par jour il existe un risque d'hyperhydratation, répartissez mieux vos apports."];
        }
        if ($q >= 1500) {
            return ['statut' => 'refusee', 'regle' => 'Prise ≥ 1,5 L',
                    'message' => "{$q} ml en une seule prise, c'est trop d'un coup. Fractionnez en verres de 200 à 300 ml répartis dans la journée."];
        }
        if (($h >= 23 || $h < 5) && $q >= 500) {
            return ['statut' => 'refusee', 'regle' => 'Nuit (23h–5h) et ≥ 500 ml',
                    'message' => 'Boire une grande quantité la nuit perturbe le sommeil. Buvez plutôt régulièrement pendant la journée.'];
        }
        if ($type === 'jus') {
            return ['statut' => 'acceptee', 'regle' => 'Boisson sucrée (jus)',
                    'message' => "Prise acceptée, mais le jus de fruit est riche en sucre : limitez-vous à un verre par jour et privilégiez l'eau."];
        }
        if ($q < 100) {
            return ['statut' => 'acceptee', 'regle' => 'Petite prise (< 100 ml)',
                    'message' => 'Prise acceptée. Pensez à boire des verres un peu plus grands (200 à 250 ml) pour atteindre votre objectif.'];
        }
        return ['statut' => 'acceptee', 'regle' => 'Prise normale',
                'message' => 'Très bonne prise ! Continuez à boire régulièrement tout au long de la journée.'];
    }
}
