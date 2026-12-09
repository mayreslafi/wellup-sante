<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../Models/Consommation.php';
require_once __DIR__ . '/../Models/Reponse.php';

/**
 * BackOffice (administrateur) : consommations de tous les patients,
 * réponses (CRUD) avec suggestion automatique, statistiques.
 */
class AdminController extends Controller
{
    private Consommation $consommations;
    private Reponse $reponses;

    public function __construct()
    {
        $this->exigerAdmin();
        $this->consommations = new Consommation();
        $this->reponses = new Reponse();
    }

    // ------------------------------ Tableau de bord ------------------------------
    public function tableauDeBord(): void
    {
        $resume = $this->consommations->resume();
        $enAttente = $this->consommations->lister(['statut' => 'attente'], 'recent', 6, 0);
        $semaine = $this->consommations->volume7Jours();
        $this->render('admin/dashboard', compact('resume', 'enAttente', 'semaine'), 'back');
    }

    // ------------------------------ Consommations ------------------------------
    public function consommations(): void
    {
        $f = [
            'q'      => mb_substr($this->texte($_GET, 'q'), 0, 50),
            'statut' => RegleHydratation::filtreStatut($_GET['statut'] ?? ''),
            'type'   => $this->texte($_GET, 'type'),
            'date'   => $this->texte($_GET, 'date'),
        ];
        $tri = isset(RegleHydratation::TRIS[$_GET['tri'] ?? '']) ? $_GET['tri'] : 'recent';
        $pg = $this->pagination($this->consommations->compter($f), 8);
        $liste = $this->consommations->lister($f, $tri, $pg['parPage'], $pg['offset']);
        $this->render('admin/consommations', compact('liste', 'f', 'tri', 'pg'), 'back');
    }

    /** Détail + formulaire de réponse avec la suggestion automatique (métier avancé n°2). */
    public function voirConsommation(): void
    {
        $id = $this->lireId($_GET) ?: $this->lireId($_POST);
        $c = $id ? $this->consommations->trouver($id) : null;
        if (!$c) {
            $this->flash('erreur', 'Consommation introuvable.');
            $this->redirect('consommations.php');
        }
        $totalJour = $this->consommations->totalJour($c['utilisateur'], $c['date_consommation']);
        $suggestion = RegleHydratation::suggestion($c, $totalJour);
        $v = ['statut' => '', 'message' => ''];
        $erreurs = [];
        if ($this->estPost()) {
            if (!empty($c['id_reponse']) || $this->reponses->existePour($id)) {
                $this->flash('erreur', 'Cette consommation a déjà une réponse : modifiez-la depuis « Réponses ».');
                $this->redirect('voir_consommation.php?id=' . $id);
            }
            [$v, $erreurs] = $this->validerReponse($_POST);
            if (!$erreurs) {
                $this->reponses->creer($id, $v['statut'], $v['message']);
                $this->flash('succes', 'Réponse envoyée au patient ' . $c['utilisateur'] . '.');
                $this->redirect('voir_consommation.php?id=' . $id);
            }
        }
        $this->render('admin/voir_consommation', compact('c', 'totalJour', 'suggestion', 'v', 'erreurs'), 'back');
    }

    private function validerReponse(array $src): array
    {
        $v = ['statut' => $this->texte($src, 'statut'), 'message' => $this->texte($src, 'message')];
        $er = [];
        if (!isset(RegleHydratation::STATUTS[$v['statut']])) {
            $er['statut'] = 'Choisissez une décision : Acceptée ou Refusée.';
        }
        $l = RegleHydratation::longueur($v['message']);
        if ($l < RegleHydratation::MESSAGE_MIN || $l > RegleHydratation::MESSAGE_MAX) {
            $er['message'] = 'Le message doit contenir entre 2 et 500 caractères.';
        }
        return [$v, $er];
    }

    public function supprimerConsommation(): void
    {
        if ($this->estPost() && $this->consommations->supprimer($this->lireId($_POST))) {
            $this->flash('succes', 'Consommation supprimée (sa réponse aussi : ON DELETE CASCADE).');
        } else {
            $this->flash('erreur', 'Suppression impossible.');
        }
        $this->redirect('consommations.php');
    }

    // ------------------------------ Réponses (CRUD) ------------------------------
    public function reponses(): void
    {
        $f = ['q' => mb_substr($this->texte($_GET, 'q'), 0, 50), 'statut' => $this->texte($_GET, 'statut')];
        $tri = ($_GET['tri'] ?? '') === 'ancien' ? 'ancien' : 'recent';
        $pg = $this->pagination($this->reponses->compter($f), 8);
        $liste = $this->reponses->lister($f, $tri, $pg['parPage'], $pg['offset']);
        $this->render('admin/reponses', compact('liste', 'f', 'tri', 'pg'), 'back');
    }

    public function modifierReponse(): void
    {
        $id = $this->lireId($_GET) ?: $this->lireId($_POST);
        $r = $id ? $this->reponses->trouver($id) : null;
        if (!$r) {
            $this->flash('erreur', 'Réponse introuvable.');
            $this->redirect('reponses.php');
        }
        $v = ['statut' => $r['statut'], 'message' => $r['message']];
        $erreurs = [];
        if ($this->estPost()) {
            [$v, $erreurs] = $this->validerReponse($_POST);
            if (!$erreurs) {
                $this->reponses->modifier($id, $v['statut'], $v['message']);
                $this->flash('succes', 'Réponse modifiée.');
                $this->redirect('reponses.php');
            }
        }
        $totalJour = $this->consommations->totalJour($r['utilisateur'], $r['date_consommation']);
        $suggestion = RegleHydratation::suggestion($r, $totalJour);
        $this->render('admin/modifier_reponse', compact('r', 'v', 'erreurs', 'suggestion'), 'back');
    }

    public function supprimerReponse(): void
    {
        if ($this->estPost() && $this->reponses->supprimer($this->lireId($_POST))) {
            $this->flash('succes', 'Réponse supprimée : la consommation repasse « En attente ».');
        } else {
            $this->flash('erreur', 'Suppression impossible.');
        }
        $this->redirect('reponses.php');
    }

    // ------------------------------ Statistiques ------------------------------
    public function statistiques(): void
    {
        $resume = $this->consommations->resume();
        $parType = $this->consommations->parType();
        $semaine = $this->consommations->volume7Jours();
        $classement = $this->consommations->classementPatients();
        $this->render('admin/statistiques', compact('resume', 'parType', 'semaine', 'classement'), 'back');
    }
}
