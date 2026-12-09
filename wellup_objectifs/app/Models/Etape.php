<?php
require_once __DIR__ . '/Model.php';

/** Accès aux tables etapes_objectif et suivis_objectif. */
class Etape extends Model
{
    public function parObjectif(int $objectifId): array
    {
        $req = $this->db->prepare(
            "SELECT * FROM etapes_objectif WHERE objectif_id = :o
             ORDER BY est_terminee ASC, date_limite IS NULL, date_limite ASC, id ASC"
        );
        $req->execute(['o' => $objectifId]);
        return $req->fetchAll();
    }

    public function trouver(int $id, int $objectifId): ?array
    {
        $req = $this->db->prepare("SELECT * FROM etapes_objectif WHERE id = :id AND objectif_id = :o");
        $req->execute(['id' => $id, 'o' => $objectifId]);
        return $req->fetch() ?: null;
    }

    /** ['total' => n, 'terminees' => n] */
    public function compteurs(int $objectifId): array
    {
        $req = $this->db->prepare(
            "SELECT COUNT(*) AS total, COALESCE(SUM(est_terminee), 0) AS terminees
             FROM etapes_objectif WHERE objectif_id = :o"
        );
        $req->execute(['o' => $objectifId]);
        return array_map('intval', $req->fetch());
    }

    /**
     * Ajoute une étape en respectant la limite de 10 (transaction + verrou
     * FOR UPDATE : deux ajouts simultanés ne peuvent pas dépasser la limite).
     */
    public function ajouter(int $objectifId, string $titre, ?string $dateLimite): bool
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare("SELECT id FROM objectifs WHERE id = :o FOR UPDATE")->execute(['o' => $objectifId]);
            $req = $this->db->prepare("SELECT COUNT(*) FROM etapes_objectif WHERE objectif_id = :o");
            $req->execute(['o' => $objectifId]);
            if ((int) $req->fetchColumn() >= RegleObjectif::MAX_ETAPES) {
                $this->db->rollBack();
                return false;
            }
            $this->db->prepare(
                "INSERT INTO etapes_objectif (objectif_id, titre, date_limite) VALUES (:o, :t, :d)"
            )->execute(['o' => $objectifId, 't' => $titre, 'd' => $dateLimite]);
            $this->db->commit();
            return true;
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    public function modifier(int $id, string $titre, ?string $dateLimite): void
    {
        $this->db->prepare("UPDATE etapes_objectif SET titre = :t, date_limite = :d WHERE id = :id")
            ->execute(['t' => $titre, 'd' => $dateLimite, 'id' => $id]);
    }

    public function basculer(int $id): void
    {
        $this->db->prepare("UPDATE etapes_objectif SET est_terminee = 1 - est_terminee WHERE id = :id")
            ->execute(['id' => $id]);
    }

    public function supprimer(int $id): void
    {
        $this->db->prepare("DELETE FROM etapes_objectif WHERE id = :id")->execute(['id' => $id]);
    }

    /** Nombre d'étapes dont la date limite sort de [debut, fin] (contrôle lors d'une modification de dates). */
    public function horsPeriode(int $objectifId, string $debut, string $fin): int
    {
        $req = $this->db->prepare(
            "SELECT COUNT(*) FROM etapes_objectif
             WHERE objectif_id = :o AND date_limite IS NOT NULL AND (date_limite < :d OR date_limite > :f)"
        );
        $req->execute(['o' => $objectifId, 'd' => $debut, 'f' => $fin]);
        return (int) $req->fetchColumn();
    }

    /** Étapes avec date limite dans [debut, fin] (calendrier). */
    public function pourPeriode(int $userId, string $debut, string $fin): array
    {
        $req = $this->db->prepare(
            "SELECT e.id, e.titre, e.est_terminee, e.date_limite, o.id AS objectif_id, o.titre AS objectif
             FROM etapes_objectif e INNER JOIN objectifs o ON o.id = e.objectif_id
             WHERE o.user_id = :u AND e.date_limite BETWEEN :d AND :f
             ORDER BY e.date_limite, e.id"
        );
        $req->execute(['u' => $userId, 'd' => $debut, 'f' => $fin]);
        return $req->fetchAll();
    }

    // ------------------ suivis_objectif (historique) ------------------

    public function ajouterSuivi(int $objectifId, int $pourcentage, string $note): void
    {
        $this->db->prepare(
            "INSERT INTO suivis_objectif (objectif_id, date_suivi, pourcentage, note) VALUES (:o, CURDATE(), :p, :n)"
        )->execute(['o' => $objectifId, 'p' => max(0, min(100, $pourcentage)), 'n' => mb_substr($note, 0, 255)]);
    }

    public function suivis(int $objectifId): array
    {
        $req = $this->db->prepare(
            "SELECT * FROM suivis_objectif WHERE objectif_id = :o ORDER BY date_suivi DESC, id DESC LIMIT 12"
        );
        $req->execute(['o' => $objectifId]);
        return $req->fetchAll();
    }
}
