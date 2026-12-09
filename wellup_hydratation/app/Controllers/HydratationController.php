<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/../Models/Consommation.php';

/**
 * FrontOffice : le patient gère SES consommations et lit les réponses du médecin.
 */
class HydratationController extends Controller
{
    private Consommation $consommations;

    public function __construct()
    {
        $this->consommations = new Consommation();
    }

    // ------------------------------ Accueil ------------------------------
    public function accueil(): void
    {
        $patient = $_SESSION['patient'] ?? null;
        $bilan = $resume = $semaine = $dernieres = null;
        if ($patient) {
            $auj = date('Y-m-d');
            $bilan = RegleHydratation::bilan($this->consommations->totalJour($patient['nom'], $auj), $patient['objectif']);
            $resume = $this->consommations->resume($patient['nom']);
            $semaine = $this->consommations->totauxParJour($patient['nom'], date('Y-m-d', strtotime('-6 days')), $auj);
            $dernieres = $this->consommations->lister(['utilisateur' => $patient['nom']], 'recent', 3, 0);
        }
        $this->render('hydratation/accueil', compact('patient', 'bilan', 'resume', 'semaine', 'dernieres'));
    }

    // ------------------- Liste : recherche, filtres, tri, pagination -------------------
    public function liste(): void
    {
        $p = $this->exigerPatient();
        $f = [
            'utilisateur' => $p['nom'],
            'q'      => mb_substr($this->texte($_GET, 'q'), 0, 50),
            'statut' => RegleHydratation::filtreStatut($_GET['statut'] ?? ''),
            'type'   => $this->texte($_GET, 'type'),
            'date'   => $this->texte($_GET, 'date'),
        ];
        $tri = isset(RegleHydratation::TRIS[$_GET['tri'] ?? '']) && ($_GET['tri'] ?? '') !== 'patient' ? $_GET['tri'] : 'recent';
        $pg = $this->pagination($this->consommations->compter($f));
        $liste = $this->consommations->lister($f, $tri, $pg['parPage'], $pg['offset']);
        $resume = $this->consommations->resume($p['nom']);
        $this->render('hydratation/consommations', compact('liste', 'f', 'tri', 'pg', 'resume'));
    }

    // ------------------------------ Validation ------------------------------
    /** Retourne [donnees, erreurs]. */
    private function valider(array $src, string $nom, int $exclure = 0): array
    {
        $d = [
            'utilisateur'        => $nom,
            'quantite'           => $this->texte($src, 'quantite'),
            'date_consommation'  => $this->texte($src, 'date_consommation'),
            'heure_consommation' => $this->texte($src, 'heure_consommation'),
            'type_boisson'       => $this->texte($src, 'type_boisson'),
            'remarque'           => $this->texte($src, 'remarque'),
        ];
        $er = [];
        if ($d['quantite'] === '') {
            $er['quantite'] = 'La quantité est obligatoire.';
        } elseif (filter_var($d['quantite'], FILTER_VALIDATE_INT) === false
            || (int) $d['quantite'] < RegleHydratation::QUANTITE_MIN || (int) $d['quantite'] > RegleHydratation::QUANTITE_MAX) {
            $er['quantite'] = 'La quantité doit être un nombre entier entre 1 et 2000 ml.';
        }
        if (!RegleHydratation::dateValide($d['date_consommation'])) {
            $er['date_consommation'] = 'Date invalide.';
        } elseif ($d['date_consommation'] > date('Y-m-d')) {
            $er['date_consommation'] = 'La date ne peut pas être dans le futur.';
        }
        if (!RegleHydratation::heureValide($d['heure_consommation'])) {
            $er['heure_consommation'] = 'Heure invalide.';
        } elseif (!isset($er['date_consommation']) && $d['date_consommation'] === date('Y-m-d')
            && substr($d['heure_consommation'], 0, 5) > date('H:i')) {
            $er['heure_consommation'] = "L'heure ne peut pas être dans le futur.";
        }
        if (!isset(RegleHydratation::BOISSONS[$d['type_boisson']])) {
            $er['type_boisson'] = 'Choisissez un type de boisson.';
        }
        if (RegleHydratation::longueur($d['remarque']) > RegleHydratation::REMARQUE_MAX) {
            $er['remarque'] = 'La remarque ne doit pas dépasser 255 caractères.';
        }
        // Règle métier : 10 L maximum enregistrés par jour
        if (!$er) {
            $total = $this->consommations->totalJour($nom, $d['date_consommation'], $exclure) + (int) $d['quantite'];
            if ($total > RegleHydratation::TOTAL_JOUR_MAX) {
                $er['quantite'] = 'Total du jour limité à 10 000 ml (déjà ' . ($total - (int) $d['quantite']) . ' ml ce jour-là).';
            }
        }
        $d['quantite'] = $er ? $d['quantite'] : (int) $d['quantite'];
        return [$d, $er];
    }

    // ------------------------------ Ajouter ------------------------------
    public function ajouter(): void
    {
        $p = $this->exigerPatient();
        $d = ['quantite' => '', 'date_consommation' => date('Y-m-d'), 'heure_consommation' => date('H:i'),
              'type_boisson' => RegleHydratation::BOISSON_DEFAUT, 'remarque' => ''];
        $erreurs = [];
        if ($this->estPost()) {
            [$d, $erreurs] = $this->valider($_POST, $p['nom']);
            if (!$erreurs) {
                $id = $this->consommations->creer($d);
                $this->flash('succes', 'Consommation de ' . $d['quantite'] . ' ml enregistrée.');
                $this->redirect('detail_consommation.php?id=' . $id);
            }
        }
        $this->render('hydratation/ajouter_consommation', compact('d', 'erreurs'));
    }

    private function charger(array $p, int $id): array
    {
        $c = $id ? $this->consommations->trouver($id, $p['nom']) : null;
        if (!$c) {
            $this->flash('erreur', 'Consommation introuvable.');
            $this->redirect('consommations.php');
        }
        return $c;
    }

    // ------------------------------ Modifier ------------------------------
    public function modifier(): void
    {
        $p = $this->exigerPatient();
        $id = $this->lireId($_GET) ?: $this->lireId($_POST);
        $c = $this->charger($p, $id);
        if (!RegleHydratation::estModifiable($c)) {
            $this->flash('erreur', 'Le médecin a déjà répondu à cette consommation : elle ne peut plus être modifiée.');
            $this->redirect('detail_consommation.php?id=' . $id);
        }
        $d = $c;
        $d['heure_consommation'] = heure($c['heure_consommation']);
        $erreurs = [];
        if ($this->estPost()) {
            [$d, $erreurs] = $this->valider($_POST, $p['nom'], $id);
            if (!$erreurs) {
                $this->consommations->modifier($id, $p['nom'], $d);
                $this->flash('succes', 'Consommation modifiée.');
                $this->redirect('detail_consommation.php?id=' . $id);
            }
        }
        $this->render('hydratation/modifier_consommation', compact('d', 'c', 'erreurs'));
    }

    // ------------------------------ Supprimer ------------------------------
    public function supprimer(): void
    {
        $p = $this->exigerPatient();
        if ($this->estPost() && $this->consommations->supprimer($this->lireId($_POST), $p['nom'])) {
            $this->flash('succes', 'Consommation supprimée (et la réponse du médecin associée).');
        } else {
            $this->flash('erreur', 'Suppression impossible.');
        }
        $this->redirect('consommations.php');
    }

    // ------------------------------ Détail ------------------------------
    public function detail(): void
    {
        $p = $this->exigerPatient();
        $c = $this->charger($p, $this->lireId($_GET));
        $totalJour = $this->consommations->totalJour($p['nom'], $c['date_consommation']);
        $this->render('hydratation/detail_consommation', compact('c', 'totalJour', 'p'));
    }

    // ------------------------------ Calendrier ------------------------------
    public function calendrier(): void
    {
        $p = $this->exigerPatient();
        $mois = $this->texte($_GET, 'mois');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mois)) {
            $mois = date('Y-m');
        }
        $debut = $mois . '-01';
        $fin = date('Y-m-t', strtotime($debut));
        $jours = $this->consommations->totauxParJour($p['nom'], $debut, $fin);
        $objectif = (int) $p['objectif'];
        $atteints = count(array_filter($jours, fn($j) => $j['total'] >= $objectif));
        $this->render('hydratation/calendrier', compact('mois', 'debut', 'fin', 'jours', 'objectif', 'atteints'));
    }

    // ------------------------------ Objectif journalier ------------------------------
    public function objectif(): void
    {
        $p = $this->exigerPatient();
        $valeur = (string) $p['objectif'];
        $erreurs = [];
        if ($this->estPost()) {
            $valeur = $this->texte($_POST, 'objectif');
            $erreurs = (new AuthController())->validerObjectif($valeur);
            if (!$erreurs) {
                $_SESSION['patient']['objectif'] = (int) $valeur;
                $this->flash('succes', 'Objectif journalier mis à jour : ' . (int) $valeur . ' ml.');
                $this->redirect('index.php');
            }
        }
        $this->render('hydratation/objectif', compact('valeur', 'erreurs'));
    }
}
