<?php
require_once __DIR__ . '/Model.php';

/** CRUD de la table categories_objectif (BackOffice). */
class CategorieObjectif extends Model
{
    public function toutes(): array
    {
        return $this->db->query("SELECT id, nom FROM categories_objectif ORDER BY nom")->fetchAll();
    }

    /** Liste avec recherche, tri et pagination + nombre d'objectifs par catégorie (JOINTURE). */
    public function lister(string $q, string $tri, int $limite, int $offset): array
    {
        $ordre = [
            'nom'     => 'c.nom ASC',
            'nom_desc'=> 'c.nom DESC',
            'nb_desc' => 'nb_objectifs DESC, c.nom ASC',
            'id'      => 'c.id ASC',
        ][$tri] ?? 'c.nom ASC';
        $sql = "SELECT c.id, c.nom, COUNT(o.id) AS nb_objectifs
                FROM categories_objectif c
                LEFT JOIN objectifs o ON o.categorie_id = c.id
                WHERE c.nom LIKE :q
                GROUP BY c.id, c.nom
                ORDER BY $ordre
                LIMIT $limite OFFSET $offset";
        $req = $this->db->prepare($sql);
        $req->execute(['q' => self::like($q)]);
        return $req->fetchAll();
    }

    public function compter(string $q = ''): int
    {
        $req = $this->db->prepare("SELECT COUNT(*) FROM categories_objectif WHERE nom LIKE :q");
        $req->execute(['q' => self::like($q)]);
        return (int) $req->fetchColumn();
    }

    public function trouver(int $id): ?array
    {
        $req = $this->db->prepare("SELECT id, nom FROM categories_objectif WHERE id = :id");
        $req->execute(['id' => $id]);
        return $req->fetch() ?: null;
    }

    public function nomExiste(string $nom, int $exclure = 0): bool
    {
        $req = $this->db->prepare("SELECT COUNT(*) FROM categories_objectif WHERE nom = :n AND id <> :x");
        $req->execute(['n' => $nom, 'x' => $exclure]);
        return (int) $req->fetchColumn() > 0;
    }

    public function creer(string $nom): int
    {
        $req = $this->db->prepare("INSERT INTO categories_objectif (nom) VALUES (:n)");
        $req->execute(['n' => $nom]);
        return (int) $this->db->lastInsertId();
    }

    public function modifier(int $id, string $nom): void
    {
        $req = $this->db->prepare("UPDATE categories_objectif SET nom = :n WHERE id = :id");
        $req->execute(['n' => $nom, 'id' => $id]);
    }

    public function nbObjectifs(int $id): int
    {
        $req = $this->db->prepare("SELECT COUNT(*) FROM objectifs WHERE categorie_id = :id");
        $req->execute(['id' => $id]);
        return (int) $req->fetchColumn();
    }

    public function supprimer(int $id): bool
    {
        $req = $this->db->prepare("DELETE FROM categories_objectif WHERE id = :id");
        $req->execute(['id' => $id]);
        return $req->rowCount() > 0;
    }
}
