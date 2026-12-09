<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../Models/Objectif.php';
require_once __DIR__ . '/../Models/Etape.php';
require_once __DIR__ . '/../Models/CategorieObjectif.php';
require_once __DIR__ . '/../Models/User.php';

/**
 * BackOffice (rôle admin uniquement) : catégories (CRUD), objectifs de tous
 * les utilisateurs (consultation, export CSV) et statistiques.
 */
class AdminController extends Controller
{
    private Objectif $objectifs;
    private CategorieObjectif $categories;

    public function __construct()
    {
        $this->exigerAdmin();
        $this->objectifs = new Objectif();
        $this->categories = new CategorieObjectif();
    }

    // ------------------------------ Tableau de bord ------------------------------
    public function tableauDeBord(): void
    {
        $resume = $this->objectifs->resume();
        $nbUtilisateurs = (new User())->compterUtilisateurs();
        $nbCategories = $this->categories->compter();
        $derniers = $this->objectifs->lister([], 'recent', 5, 0);
        $parCategorie = $this->objectifs->parCategorie();
        $retards = $this->objectifs->enRetard();
        $inactifs = $this->objectifs->inactifs(7);
        $this->render('admin/dashboard', compact('resume', 'nbUtilisateurs', 'nbCategories', 'derniers', 'parCategorie', 'retards', 'inactifs'), 'back');
    }

    // ------------------------------ Objectifs (tous) ------------------------------
    private function filtres(): array
    {
        return [
            'q'            => mb_substr($this->texte($_GET, 'q'), 0, 100),
            'statut'       => $this->texte($_GET, 'statut'),
            'categorie_id' => $this->lireId($_GET, 'categorie'),
        ];
    }

    private function tri(): string
    {
        return isset(RegleObjectif::TRIS[$_GET['tri'] ?? '']) ? $_GET['tri'] : 'recent';
    }

    public function objectifs(): void
    {
        $f = $this->filtres();
        $tri = $this->tri();
        $pg = $this->pagination($this->objectifs->compter($f), 8);
        $liste = $this->objectifs->lister($f, $tri, $pg['parPage'], $pg['offset']);
        $categories = $this->categories->toutes();
        $this->render('admin/admin_objectifs', compact('liste', 'f', 'tri', 'pg', 'categories'), 'back');
    }

    public function voirObjectif(): void
    {
        $o = $this->objectifs->trouver($this->lireId($_GET));
        if (!$o) {
            $this->flash('erreur', 'Objectif introuvable.');
            $this->redirect('admin_objectifs.php');
        }
        $etapesM = new Etape();
        $etapes = $etapesM->parObjectif((int) $o['id']);
        $suivis = $etapesM->suivis((int) $o['id']);
        $this->render('admin/voir_objectif', compact('o', 'etapes', 'suivis'), 'back');
    }

    /** Export CSV (séparateur « ; » + BOM UTF-8 : s'ouvre directement dans Excel). */
    public function exportCsv(): void
    {
        $lignes = $this->objectifs->tousPourExport($this->filtres(), $this->tri());
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="wellup_objectifs_' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['ID', 'Utilisateur', 'Catégorie', 'Titre', 'Début', 'Fin', 'Statut', 'Étapes', 'Terminées', 'Progression %'], ';');
        foreach ($lignes as $o) {
            $titre = preg_match('/^[=+\-@]/', $o['titre']) ? "'" . $o['titre'] : $o['titre']; // anti injection de formule
            fputcsv($out, [$o['id'], $o['user_nom'], $o['categorie'], $titre, dateFr($o['date_debut']), dateFr($o['date_fin']),
                           RegleObjectif::STATUTS[$o['statut']], $o['nb_etapes'], $o['nb_terminees'], $o['progression']], ';');
        }
        fclose($out);
        exit;
    }

    // ------------------------------ Catégories (CRUD) ------------------------------
    public function categories(): void
    {
        $q = mb_substr($this->texte($_GET, 'q'), 0, 60);
        $tri = in_array($_GET['tri'] ?? '', ['nom', 'nom_desc', 'nb_desc', 'id'], true) ? $_GET['tri'] : 'nom';
        $pg = $this->pagination($this->categories->compter($q), 8);
        $liste = $this->categories->lister($q, $tri, $pg['parPage'], $pg['offset']);
        $this->render('admin/categories', compact('liste', 'q', 'tri', 'pg'), 'back');
    }

    private function validerCategorie(string $nom, int $exclure = 0): ?string
    {
        $l = RegleObjectif::longueur($nom);
        if ($l < 2 || $l > RegleObjectif::CATEGORIE_MAX) {
            return 'Le nom doit contenir entre 2 et 60 caractères.';
        }
        if (!preg_match("/^[\p{L}0-9][\p{L}0-9 '&\-]*$/u", $nom)) {
            return 'Le nom contient des caractères non autorisés.';
        }
        if ($this->categories->nomExiste($nom, $exclure)) {
            return 'Cette catégorie existe déjà.';
        }
        return null;
    }

    public function ajouterCategorie(): void
    {
        $nom = '';
        $erreur = null;
        if ($this->estPost()) {
            $nom = $this->propre($_POST, 'nom');
            $erreur = $this->validerCategorie($nom);
            if (!$erreur) {
                $this->categories->creer($nom);
                $this->flash('succes', 'Catégorie « ' . $nom . ' » ajoutée.');
                $this->redirect('categories.php');
            }
        }
        $mode = 'ajouter';
        $this->render('admin/categorie_form', compact('nom', 'erreur', 'mode'), 'back');
    }

    public function modifierCategorie(): void
    {
        $id = $this->lireId($_GET) ?: $this->lireId($_POST);
        $c = $id ? $this->categories->trouver($id) : null;
        if (!$c) {
            $this->flash('erreur', 'Catégorie introuvable.');
            $this->redirect('categories.php');
        }
        $nom = $c['nom'];
        $erreur = null;
        if ($this->estPost()) {
            $nom = $this->propre($_POST, 'nom');
            $erreur = $this->validerCategorie($nom, $id);
            if (!$erreur) {
                $this->categories->modifier($id, $nom);
                $this->flash('succes', 'Catégorie modifiée.');
                $this->redirect('categories.php');
            }
        }
        $mode = 'modifier';
        $nbObjectifs = $this->categories->nbObjectifs($id);
        $this->render('admin/categorie_form', compact('nom', 'erreur', 'mode', 'id', 'nbObjectifs'), 'back');
    }

    /** Une catégorie utilisée par des objectifs ne peut pas être supprimée (FK RESTRICT). */
    public function supprimerCategorie(): void
    {
        $id = $this->estPost() ? $this->lireId($_POST) : 0;
        $c = $id ? $this->categories->trouver($id) : null;
        if (!$c) {
            $this->flash('erreur', 'Catégorie introuvable.');
        } elseif (($n = $this->categories->nbObjectifs($id)) > 0) {
            $this->flash('erreur', "Impossible de supprimer « {$c['nom']} » : $n objectif(s) l'utilisent.");
        } else {
            $this->categories->supprimer($id);
            $this->flash('succes', 'Catégorie « ' . $c['nom'] . ' » supprimée.');
        }
        $this->redirect('categories.php');
    }

    // ------------------------------ Statistiques ------------------------------
    public function statistiques(): void
    {
        $resume = $this->objectifs->resume();
        $parCategorie = $this->objectifs->parCategorie();
        $parMois = $this->objectifs->creationsParMois();
        $classement = $this->objectifs->classementUtilisateurs();
        $this->render('admin/statistiques', compact('resume', 'parCategorie', 'parMois', 'classement'), 'back');
    }
}
