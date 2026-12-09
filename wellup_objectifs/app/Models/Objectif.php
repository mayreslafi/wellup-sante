<?php
require_once __DIR__ . '/Model.php';

/**
 * Accès à la table objectifs.
 * La progression est calculée en SQL : étapes terminées ÷ total × 100 (JOINTURE + GROUP BY).
 */
class Objectif extends Model
{
    private const SELECT = "SELECT o.*, c.nom AS categorie, u.nom AS user_nom, u.email AS user_email,
               COUNT(e.id) AS nb_etapes,
               COALESCE(SUM(e.est_terminee), 0) AS nb_terminees,
               CASE WHEN COUNT(e.id) = 0 THEN 0
                    ELSE ROUND(SUM(e.est_terminee) * 100 / COUNT(e.id)) END AS progression
        FROM objectifs o
        INNER JOIN categories_objectif c ON c.id = o.categorie_id
        INNER JOIN users u ON u.id = o.user_id
        LEFT JOIN etapes_objectif e ON e.objectif_id = o.id";

    /** Construit la clause WHERE à partir des filtres (tous en paramètres préparés). */
    private function where(array $f, array &$p): string
    {
        $w = ['1 = 1'];
        if (!empty($f['user_id'])) {
            $w[] = 'o.user_id = :uid';
            $p['uid'] = (int) $f['user_id'];
        }
        if (($f['q'] ?? '') !== '') {
            $w[] = '(o.titre LIKE :q1 OR o.description LIKE :q2 OR u.nom LIKE :q3)';
            $p['q1'] = $p['q2'] = $p['q3'] = self::like($f['q']);
        }
        $statut = $f['statut'] ?? '';
        if (isset(RegleObjectif::STATUTS[$statut])) {
            $w[] = 'o.statut = :statut';
            $p['statut'] = $statut;
        } elseif ($statut === 'retard') {
            $w[] = "o.statut = 'en_cours' AND o.date_fin < CURDATE()";
        }
        if (!empty($f['categorie_id'])) {
            $w[] = 'o.categorie_id = :cat';
            $p['cat'] = (int) $f['categorie_id'];
        }
        return implode(' AND ', $w);
    }

    public function lister(array $filtres, string $tri, int $limite, int $offset): array
    {
        $p = [];
        $ordre = (RegleObjectif::TRIS[$tri] ?? RegleObjectif::TRIS['fin_asc'])[1];
        $sql = self::SELECT . ' WHERE ' . $this->where($filtres, $p)
             . " GROUP BY o.id ORDER BY $ordre LIMIT " . (int) $limite . ' OFFSET ' . (int) $offset;
        $req = $this->db->prepare($sql);
        $req->execute($p);
        return $req->fetchAll();
    }

    public function compter(array $filtres): int
    {
        $p = [];
        $req = $this->db->prepare(
            "SELECT COUNT(*) FROM objectifs o INNER JOIN users u ON u.id = o.user_id WHERE " . $this->where($filtres, $p)
        );
        $req->execute($p);
        return (int) $req->fetchColumn();
    }

    /** Un objectif (avec progression). Si $userId est donné, il doit lui appartenir. */
    public function trouver(int $id, ?int $userId = null): ?array
    {
        $p = ['id' => $id];
        $sql = self::SELECT . ' WHERE o.id = :id';
        if ($userId !== null) {
            $sql .= ' AND o.user_id = :uid';
            $p['uid'] = $userId;
        }
        $req = $this->db->prepare($sql . ' GROUP BY o.id');
        $req->execute($p);
        return $req->fetch() ?: null;
    }

    /** Règle : pas deux objectifs « en cours » avec le même titre pour un utilisateur. */
    public function titreEnCoursExiste(int $userId, string $titre, int $exclure = 0): bool
    {
        $req = $this->db->prepare(
            "SELECT COUNT(*) FROM objectifs
             WHERE user_id = :u AND statut = 'en_cours' AND LOWER(titre) = LOWER(:t) AND id <> :x"
        );
        $req->execute(['u' => $userId, 't' => $titre, 'x' => $exclure]);
        return (int) $req->fetchColumn() > 0;
    }

    public function creer(array $d): int
    {
        $req = $this->db->prepare(
            "INSERT INTO objectifs (user_id, categorie_id, titre, description, date_debut, date_fin)
             VALUES (:u, :c, :t, :d, :dd, :df)"
        );
        $req->execute([
            'u' => $d['user_id'], 'c' => $d['categorie_id'], 't' => $d['titre'],
            'd' => $d['description'] !== '' ? $d['description'] : null,
            'dd' => $d['date_debut'], 'df' => $d['date_fin'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Modification autorisée seulement si l'objectif est encore en cours (contrôle aussi en SQL). */
    public function modifier(int $id, int $userId, array $d): bool
    {
        $req = $this->db->prepare(
            "UPDATE objectifs SET categorie_id = :c, titre = :t, description = :d, date_debut = :dd, date_fin = :df
             WHERE id = :id AND user_id = :u AND statut = 'en_cours'"
        );
        $req->execute([
            'c' => $d['categorie_id'], 't' => $d['titre'],
            'd' => $d['description'] !== '' ? $d['description'] : null,
            'dd' => $d['date_debut'], 'df' => $d['date_fin'], 'id' => $id, 'u' => $userId,
        ]);
        return $req->rowCount() > 0;
    }

    public function changerStatut(int $id, string $statut): void
    {
        $req = $this->db->prepare("UPDATE objectifs SET statut = :s WHERE id = :id");
        $req->execute(['s' => $statut, 'id' => $id]);
    }

    public function supprimer(int $id, int $userId): bool
    {
        $req = $this->db->prepare("DELETE FROM objectifs WHERE id = :id AND user_id = :u");
        $req->execute(['id' => $id, 'u' => $userId]);
        return $req->rowCount() > 0;
    }

    /** Objectifs dont la période recoupe [debut, fin] (calendrier). */
    public function pourPeriode(int $userId, string $debut, string $fin): array
    {
        $req = $this->db->prepare(
            "SELECT o.id, o.titre, o.statut, o.date_debut, o.date_fin, c.nom AS categorie
             FROM objectifs o INNER JOIN categories_objectif c ON c.id = o.categorie_id
             WHERE o.user_id = :u AND o.date_debut <= :f AND o.date_fin >= :d
             ORDER BY o.date_fin"
        );
        $req->execute(['u' => $userId, 'd' => $debut, 'f' => $fin]);
        return $req->fetchAll();
    }

    // ------------------------- Statistiques -------------------------

    /** Compteurs globaux ou d'un utilisateur. */
    public function resume(?int $userId = null): array
    {
        $w = $userId ? 'WHERE user_id = :u' : '';
        $req = $this->db->prepare(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(statut = 'en_cours'), 0)  AS en_cours,
                    COALESCE(SUM(statut = 'atteint'), 0)   AS atteint,
                    COALESCE(SUM(statut = 'abandonne'), 0) AS abandonne,
                    COALESCE(SUM(statut = 'en_cours' AND date_fin < CURDATE()), 0) AS en_retard
             FROM objectifs $w"
        );
        $req->execute($userId ? ['u' => $userId] : []);
        $r = array_map('intval', $req->fetch());
        $termines = $r['atteint'] + $r['abandonne'];
        $r['taux_reussite'] = $termines > 0 ? (int) round($r['atteint'] * 100 / $termines) : null;
        $r['progression_moyenne'] = $this->progressionMoyenne($userId);
        return $r;
    }

    private function progressionMoyenne(?int $userId): int
    {
        $w = $userId ? 'AND o.user_id = :u' : '';
        $req = $this->db->prepare(
            "SELECT ROUND(AVG(p)) FROM (
               SELECT CASE WHEN COUNT(e.id) = 0 THEN 0 ELSE SUM(e.est_terminee) * 100 / COUNT(e.id) END AS p
               FROM objectifs o LEFT JOIN etapes_objectif e ON e.objectif_id = o.id
               WHERE o.statut = 'en_cours' $w GROUP BY o.id) t"
        );
        $req->execute($userId ? ['u' => $userId] : []);
        return (int) $req->fetchColumn();
    }

    /** Nombre d'objectifs par catégorie (toutes les catégories, même vides) + détail par statut. */
    public function parCategorie(): array
    {
        return $this->db->query(
            "SELECT c.nom, COUNT(o.id) AS total,
                    COALESCE(SUM(o.statut = 'en_cours'), 0)  AS en_cours,
                    COALESCE(SUM(o.statut = 'atteint'), 0)   AS atteint,
                    COALESCE(SUM(o.statut = 'abandonne'), 0) AS abandonne
             FROM categories_objectif c LEFT JOIN objectifs o ON o.categorie_id = c.id
             GROUP BY c.id, c.nom ORDER BY total DESC, c.nom"
        )->fetchAll();
    }

    /** Créations d'objectifs sur les 6 derniers mois. */
    public function creationsParMois(): array
    {
        $rows = $this->db->query(
            "SELECT DATE_FORMAT(date_creation, '%Y-%m') AS mois, COUNT(*) AS nb
             FROM objectifs WHERE date_creation >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
             GROUP BY mois"
        )->fetchAll(PDO::FETCH_KEY_PAIR);
        $res = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = date('Y-m', strtotime("first day of -$i month"));
            $res[$m] = (int) ($rows[$m] ?? 0);
        }
        return $res;
    }

    /** Utilisateurs les plus actifs (objectifs atteints). */
    public function classementUtilisateurs(int $n = 5): array
    {
        return $this->db->query(
            "SELECT u.nom, COUNT(o.id) AS total, COALESCE(SUM(o.statut = 'atteint'), 0) AS atteints
             FROM users u INNER JOIN objectifs o ON o.user_id = u.id
             GROUP BY u.id, u.nom ORDER BY atteints DESC, total DESC, u.nom LIMIT " . (int) $n
        )->fetchAll();
    }

    // ------------------------- Métiers avancés -------------------------

    /** Compteurs utilisés pour les points / niveaux / badges. */
    public function statsGamification(int $userId): array
    {
        $r = $this->resume($userId);
        $req = $this->db->prepare(
            "SELECT COALESCE(SUM(e.est_terminee), 0) AS etapes_terminees, COUNT(DISTINCT o.categorie_id) AS nb_categories
             FROM objectifs o LEFT JOIN etapes_objectif e ON e.objectif_id = o.id WHERE o.user_id = :u"
        );
        $req->execute(['u' => $userId]);
        return $r + array_map('intval', $req->fetch());
    }

    /**
     * Notifications : objectifs en cours en retard ou à échéance dans 3 jours,
     * et étapes non terminées dont la date limite est passée ou aujourd'hui.
     */
    public function alertes(int $userId): array
    {
        $req = $this->db->prepare(
            "SELECT 'objectif' AS type, o.id, o.titre, o.date_fin AS date_ref, NULL AS objectif
             FROM objectifs o
             WHERE o.user_id = :u1 AND o.statut = 'en_cours' AND o.date_fin <= DATE_ADD(CURDATE(), INTERVAL :j DAY)
             UNION ALL
             SELECT 'etape', o.id, e.titre, e.date_limite, o.titre
             FROM etapes_objectif e INNER JOIN objectifs o ON o.id = e.objectif_id
             WHERE o.user_id = :u2 AND o.statut = 'en_cours' AND e.est_terminee = 0 AND e.date_limite <= CURDATE()
             ORDER BY date_ref LIMIT 10"
        );
        $req->execute(['u1' => $userId, 'u2' => $userId, 'j' => RegleObjectif::JOURS_ALERTE]);
        return $req->fetchAll();
    }

    /**
     * Relancer / dupliquer un objectif : nouvelle copie « en cours » qui démarre aujourd'hui
     * avec la même durée et les mêmes étapes (non cochées). L'original n'est pas modifié.
     */
    public function dupliquer(array $o, string $titre): int
    {
        $duree = (int) (new DateTime($o['date_debut']))->diff(new DateTime($o['date_fin']))->format('%a');
        $this->db->beginTransaction();
        try {
            $id = $this->creer([
                'user_id' => (int) $o['user_id'], 'categorie_id' => (int) $o['categorie_id'], 'titre' => $titre,
                'description' => (string) $o['description'], 'date_debut' => date('Y-m-d'),
                'date_fin' => date('Y-m-d', strtotime('+' . max(1, $duree) . ' days')),
            ]);
            $this->db->prepare(
                "INSERT INTO etapes_objectif (objectif_id, titre) SELECT :n, titre FROM etapes_objectif WHERE objectif_id = :o ORDER BY id"
            )->execute(['n' => $id, 'o' => (int) $o['id']]);
            $this->db->commit();
            return $id;
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    /** BackOffice : objectifs en cours sans aucune activité (suivi) depuis $jours jours. */
    public function inactifs(int $jours = 7, int $n = 8): array
    {
        $req = $this->db->prepare(
            "SELECT o.id, o.titre, o.date_fin, u.nom AS user_nom, MAX(s.date_suivi) AS derniere_activite
             FROM objectifs o INNER JOIN users u ON u.id = o.user_id
             LEFT JOIN suivis_objectif s ON s.objectif_id = o.id
             WHERE o.statut = 'en_cours'
             GROUP BY o.id, o.titre, o.date_fin, u.nom
             HAVING derniere_activite IS NULL OR derniere_activite < DATE_SUB(CURDATE(), INTERVAL :j DAY)
             ORDER BY derniere_activite ASC LIMIT " . (int) $n
        );
        $req->execute(['j' => $jours]);
        return $req->fetchAll();
    }

    /** BackOffice : objectifs en cours dont l'échéance est dépassée. */
    public function enRetard(int $n = 8): array
    {
        return $this->db->query(
            "SELECT o.id, o.titre, o.date_fin, u.nom AS user_nom, DATEDIFF(CURDATE(), o.date_fin) AS jours
             FROM objectifs o INNER JOIN users u ON u.id = o.user_id
             WHERE o.statut = 'en_cours' AND o.date_fin < CURDATE() ORDER BY o.date_fin LIMIT " . (int) $n
        )->fetchAll();
    }

    /** Export CSV (BackOffice) : tous les objectifs filtrés, sans pagination. */
    public function tousPourExport(array $filtres, string $tri): array
    {
        return $this->lister($filtres, $tri, 100000, 0);
    }
}
