<?php
require_once __DIR__ . '/Model.php';

/** Table reponse (enfant) : réponse de l'administrateur à une consommation. */
class Reponse extends Model
{
    private function where(array $f, array &$p): string
    {
        $w = ['1 = 1'];
        if (($f['q'] ?? '') !== '') {
            $w[] = '(r.message LIKE :q1 OR c.utilisateur LIKE :q2)';
            $p['q1'] = $p['q2'] = self::like($f['q']);
        }
        if (isset(RegleHydratation::STATUTS[$f['statut'] ?? ''])) {
            $w[] = 'r.statut = :s';
            $p['s'] = $f['statut'];
        }
        return implode(' AND ', $w);
    }

    /** JOINTURE (INNER JOIN) : chaque réponse avec sa consommation. */
    public function lister(array $f, string $tri, int $limite, int $offset): array
    {
        $p = [];
        $ordre = $tri === 'ancien' ? 'r.date_reponse ASC, r.id_reponse ASC' : 'r.date_reponse DESC, r.id_reponse DESC';
        $req = $this->db->prepare(
            "SELECT r.*, c.utilisateur, c.quantite, c.type_boisson, c.date_consommation, c.heure_consommation
             FROM reponse r INNER JOIN consommation_eau c ON c.id_consommation = r.id_consommation
             WHERE " . $this->where($f, $p) . " ORDER BY $ordre LIMIT " . (int) $limite . ' OFFSET ' . (int) $offset
        );
        $req->execute($p);
        return $req->fetchAll();
    }

    public function compter(array $f): int
    {
        $p = [];
        $req = $this->db->prepare("SELECT COUNT(*) FROM reponse r INNER JOIN consommation_eau c ON c.id_consommation = r.id_consommation WHERE "
            . $this->where($f, $p));
        $req->execute($p);
        return (int) $req->fetchColumn();
    }

    public function trouver(int $id): ?array
    {
        $req = $this->db->prepare(
            "SELECT r.*, c.utilisateur, c.quantite, c.type_boisson, c.date_consommation, c.heure_consommation, c.remarque
             FROM reponse r INNER JOIN consommation_eau c ON c.id_consommation = r.id_consommation WHERE r.id_reponse = :id"
        );
        $req->execute(['id' => $id]);
        return $req->fetch() ?: null;
    }

    /** Règle métier : une seule réponse par consommation (UNIQUE en base aussi). */
    public function existePour(int $idConsommation): bool
    {
        $req = $this->db->prepare("SELECT COUNT(*) FROM reponse WHERE id_consommation = :id");
        $req->execute(['id' => $idConsommation]);
        return (int) $req->fetchColumn() > 0;
    }

    public function creer(int $idConsommation, string $statut, string $message): int
    {
        $this->db->prepare("INSERT INTO reponse (id_consommation, statut, message) VALUES (:c, :s, :m)")
            ->execute(['c' => $idConsommation, 's' => $statut, 'm' => $message]);
        return (int) $this->db->lastInsertId();
    }

    public function modifier(int $id, string $statut, string $message): void
    {
        $this->db->prepare("UPDATE reponse SET statut = :s, message = :m, date_reponse = NOW() WHERE id_reponse = :id")
            ->execute(['s' => $statut, 'm' => $message, 'id' => $id]);
    }

    public function supprimer(int $id): bool
    {
        $req = $this->db->prepare("DELETE FROM reponse WHERE id_reponse = :id");
        $req->execute(['id' => $id]);
        return $req->rowCount() > 0;
    }
}
