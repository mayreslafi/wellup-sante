<?php
require_once __DIR__ . '/Consommation.php';

/**
 * MÉTIER AVANCÉ n°1 — Notifications intelligentes (FrontOffice).
 * Aucune table supplémentaire : les notifications sont calculées à chaque
 * page à partir des 2 tables (consommation_eau + reponse) et de l'heure actuelle.
 *   1. Nouvelle réponse de l'administrateur (dernières 48 h).
 *   2. Rappel « pensez à boire » : rien bu aujourd'hui, ou dernière boisson il y a plus de 3 h (entre 8h et 22h).
 *   3. Objectif du jour pas encore atteint en fin de journée (après 18h), avec la quantité restante.
 *   4. Félicitations quand l'objectif du jour est atteint.
 */
class Notification
{
    const HEURE_DEBUT   = 8;
    const HEURE_FIN     = 22;
    const HEURE_SOIR    = 18;
    const DELAI_RAPPEL  = 3;   // heures sans boire avant le rappel

    private Consommation $consommations;

    public function __construct()
    {
        $this->consommations = new Consommation();
    }

    /** $maintenant permet de tester les règles à une heure précise. */
    public function pour(string $nom, int $objectif, ?DateTime $maintenant = null): array
    {
        $now = $maintenant ?? new DateTime();
        $jour = $now->format('Y-m-d');
        $h = (int) $now->format('G');
        $res = [];

        foreach ($this->consommations->reponsesRecentes($nom) as $r) {
            $res[] = ['type' => $r['statut'] === 'refusee' ? 'alerte' : 'succes',
                      'texte' => 'Réponse du médecin : consommation de ' . $r['quantite'] . ' ml du ' . dateFr($r['date_consommation'])
                               . ' ' . mb_strtolower(RegleHydratation::STATUTS[$r['statut']]),
                      'lien' => 'detail_consommation.php?id=' . $r['id_consommation']];
        }

        $total = $this->consommations->totalJour($nom, $jour);
        if ($total >= $objectif) {
            $res[] = ['type' => 'succes', 'texte' => "Objectif du jour atteint ({$total} ml) : bravo !", 'lien' => 'index.php'];
            return $res;
        }
        if ($h >= self::HEURE_DEBUT && $h < self::HEURE_FIN) {
            $derniere = $this->consommations->derniereHeure($nom, $jour);
            if ($derniere === null) {
                $res[] = ['type' => 'alerte', 'texte' => "Vous n'avez encore rien bu aujourd'hui : pensez à boire un verre d'eau.", 'lien' => 'ajouter_consommation.php'];
            } else {
                $ecart = ($now->getTimestamp() - strtotime($jour . ' ' . $derniere)) / 3600;
                if ($ecart >= self::DELAI_RAPPEL) {
                    $res[] = ['type' => 'alerte', 'texte' => 'Dernière boisson il y a ' . floor($ecart) . ' h : pensez à boire.', 'lien' => 'ajouter_consommation.php'];
                }
            }
        }
        if ($h >= self::HEURE_SOIR) {
            $res[] = ['type' => 'info', 'texte' => 'Il vous reste ' . ($objectif - $total) . " ml pour atteindre votre objectif d'aujourd'hui.", 'lien' => 'ajouter_consommation.php'];
        }
        return $res;
    }
}
