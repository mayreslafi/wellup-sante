<?php
require_once __DIR__ . '/Model.php';

/**
 * Table consommation_eau (parente). Chaque ligne est lue avec sa réponse
 * éventuelle (LEFT JOIN reponse) : pas de réponse = « en attente ».
 */
class Consommation extends Model
{
    private const SELECT = "SELECT c.*, r.id_reponse, r.statut, r.message, r.date_reponse
        FROM consommation_eau c LEFT JOIN reponse r ON r.id_consommation = c.id_consommation";

    private function where(array $f, array &$p): string
    {
        $w = ['1 = 1'];
        if (($f['utilisateur'] ?? '') !== '') {
            $w[] = 'c.utilisateur = :u';
            $p['u'] = $f['utilisateur'];
        }
        if (($f['q'] ?? '') !== '') {
            $w[] = '(c.remarque LIKE :q1 OR c.utilisateur LIKE :q2)';
            $p['q1'] = $p['q2'] = self::like($f['q']);
        }
        $s = $f['statut'] ?? '';
        if ($s === 'attente') {
            $w[] = 'r.id_reponse IS NULL';
        } elseif (isset(RegleHydratation::STATUTS[$s])) {
            $w[] = 'r.statut = :s';
            $p['s'] = $s;
        }
        if (isset(RegleHydratation::BOISSONS[$f['type'] ?? ''])) {
            $w[] = 'c.type_boisson = :t';
            $p['t'] = $f['type'];
        }
        if (RegleHydratation::dateValide($f['date'] ?? '')) {
            $w[] = 'c.date_consommation = :d';
            $p['d'] = $f['date'];
        }
        return implode(' AND ', $w);
    }

    public function lister(array $f, string $tri, int $limite, int $offset): array
    {
        $p = [];
        $ordre = (RegleHydratation::TRIS[$tri] ?? RegleHydratation::TRIS['recent'])[1];
        $req = $this->db->prepare(self::SELECT . ' WHERE ' . $this->where($f, $p)
            . " ORDER BY $ordre LIMIT " . (int) $limite . ' OFFSET ' . (int) $offset);
        $req->execute($p);
        return $req->fetchAll();
    }

    public function compter(array $f): int
    {
        $p = [];
        $req = $this->db->prepare("SELECT COUNT(*) FROM consommation_eau c LEFT JOIN reponse r ON r.id_consommation = c.id_consommation WHERE "
            . $this->where($f, $p));
        $req->execute($p);
        return (int) $req->fetchColumn();
    }

    /** Une consommation (avec sa réponse). Si $utilisateur est donné, elle doit lui appartenir. */
    public function trouver(int $id, ?string $utilisateur = null): ?array
    {
        $p = ['id' => $id];
        $sql = self::SELECT . ' WHERE c.id_consommation = :id';
        if ($utilisateur !== null) {
            $sql .= ' AND c.utilisateur = :u';
            $p['u'] = $utilisateur;
        }
        $req = $this->db->prepare($sql);
        $req->execute($p);
        return $req->fetch() ?: null;
    }

    public function creer(array $d): int
    {
        $this->db->prepare(
            "INSERT INTO consommation_eau (utilisateur, quantite, date_consommation, heure_consommation, remarque, type_boisson)
             VALUES (:u, :q, :d, :h, :r, :t)"
        )->execute(['u' => $d['utilisateur'], 'q' => $d['quantite'], 'd' => $d['date_consommation'],
                    'h' => $d['heure_consommation'], 'r' => $d['remarque'] !== '' ? $d['remarque'] : null, 't' => $d['type_boisson']]);
        return (int) $this->db->lastInsertId();
    }

    /** Modification autorisée seulement sans réponse (contrôle aussi en SQL). */
    public function modifier(int $id, string $utilisateur, array $d): bool
    {
        $req = $this->db->prepare(
            "UPDATE consommation_eau SET quantite = :q, date_consommation = :d, heure_consommation = :h, remarque = :r, type_boisson = :t
             WHERE id_consommation = :id AND utilisateur = :u
               AND NOT EXISTS (SELECT 1 FROM reponse WHERE reponse.id_consommation = :id2)"
        );
        $req->execute(['q' => $d['quantite'], 'd' => $d['date_consommation'], 'h' => $d['heure_consommation'],
                       'r' => $d['remarque'] !== '' ? $d['remarque'] : null, 't' => $d['type_boisson'],
                       'id' => $id, 'u' => $utilisateur, 'id2' => $id]);
        return $req->rowCount() > 0;
    }

    /** Suppression (sa réponse est supprimée par ON DELETE CASCADE). $utilisateur null = admin. */
    public function supprimer(int $id, ?string $utilisateur = null): bool
    {
        $sql = "DELETE FROM consommation_eau WHERE id_consommation = :id";
        $p = ['id' => $id];
        if ($utilisateur !== null) {
            $sql .= ' AND utilisateur = :u';
            $p['u'] = $utilisateur;
        }
        $req = $this->db->prepare($sql);
        $req->execute($p);
        return $req->rowCount() > 0;
    }

    /** Total bu par un patient un jour donné (en excluant éventuellement une consommation). */
    public function totalJour(string $utilisateur, string $date, int $exclure = 0): int
    {
        $req = $this->db->prepare(
            "SELECT COALESCE(SUM(quantite), 0) FROM consommation_eau
             WHERE utilisateur = :u AND date_consommation = :d AND id_consommation <> :x"
        );
        $req->execute(['u' => $utilisateur, 'd' => $date, 'x' => $exclure]);
        return (int) $req->fetchColumn();
    }

    /** Totaux par jour sur une période (calendrier et graphique 7 jours). */
    public function totauxParJour(string $utilisateur, string $debut, string $fin): array
    {
        $req = $this->db->prepare(
            "SELECT date_consommation, SUM(quantite) AS total, COUNT(*) AS nb FROM consommation_eau
             WHERE utilisateur = :u AND date_consommation BETWEEN :d AND :f GROUP BY date_consommation"
        );
        $req->execute(['u' => $utilisateur, 'd' => $debut, 'f' => $fin]);
        $res = [];
        foreach ($req->fetchAll() as $l) {
            $res[$l['date_consommation']] = ['total' => (int) $l['total'], 'nb' => (int) $l['nb']];
        }
        return $res;
    }

    /** Compteurs d'un patient (ou de tous si null). */
    public function resume(?string $utilisateur = null): array
    {
        $w = $utilisateur !== null ? 'WHERE c.utilisateur = :u' : '';
        $req = $this->db->prepare(
            "SELECT COUNT(*) AS total, COALESCE(SUM(c.quantite), 0) AS volume,
                    COALESCE(SUM(r.id_reponse IS NULL), 0) AS attente,
                    COALESCE(SUM(r.statut = 'acceptee'), 0) AS acceptee,
                    COALESCE(SUM(r.statut = 'refusee'), 0) AS refusee,
                    COUNT(DISTINCT c.utilisateur) AS patients
             FROM consommation_eau c LEFT JOIN reponse r ON r.id_consommation = c.id_consommation $w"
        );
        $req->execute($utilisateur !== null ? ['u' => $utilisateur] : []);
        return array_map('intval', $req->fetch());
    }

    /** Statistiques : quantité et nombre par type de boisson. */
    public function parType(): array
    {
        return $this->db->query(
            "SELECT type_boisson, COUNT(*) AS nb, SUM(quantite) AS volume FROM consommation_eau
             GROUP BY type_boisson ORDER BY volume DESC"
        )->fetchAll();
    }

    /** Statistiques : volume total des 7 derniers jours (tous patients). */
    public function volume7Jours(): array
    {
        $rows = $this->db->query(
            "SELECT date_consommation, SUM(quantite) FROM consommation_eau
             WHERE date_consommation >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY date_consommation"
        )->fetchAll(PDO::FETCH_KEY_PAIR);
        $res = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i days"));
            $res[$d] = (int) ($rows[$d] ?? 0);
        }
        return $res;
    }

    /** Statistiques : patients les plus actifs. */
    public function classementPatients(int $n = 5): array
    {
        return $this->db->query(
            "SELECT utilisateur, COUNT(*) AS nb, SUM(quantite) AS volume FROM consommation_eau
             GROUP BY utilisateur ORDER BY volume DESC LIMIT " . (int) $n
        )->fetchAll();
    }

    /** Notifications : heure de la dernière boisson du jour (null si aucune). */
    public function derniereHeure(string $utilisateur, string $date): ?string
    {
        $req = $this->db->prepare(
            "SELECT MAX(heure_consommation) FROM consommation_eau WHERE utilisateur = :u AND date_consommation = :d"
        );
        $req->execute(['u' => $utilisateur, 'd' => $date]);
        return $req->fetchColumn() ?: null;
    }

    /** Notifications : réponses reçues par le patient depuis $heures heures. */
    public function reponsesRecentes(string $utilisateur, int $heures = 48): array
    {
        $req = $this->db->prepare(
            "SELECT c.id_consommation, c.quantite, c.date_consommation, r.statut, r.date_reponse
             FROM reponse r INNER JOIN consommation_eau c ON c.id_consommation = r.id_consommation
             WHERE c.utilisateur = :u AND r.date_reponse >= DATE_SUB(NOW(), INTERVAL :h HOUR)
             ORDER BY r.date_reponse DESC LIMIT 5"
        );
        $req->execute(['u' => $utilisateur, 'h' => $heures]);
        return $req->fetchAll();
    }
}
