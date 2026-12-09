<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../Models/Objectif.php';
require_once __DIR__ . '/../Models/Etape.php';
require_once __DIR__ . '/../Models/CategorieObjectif.php';

/**
 * FrontOffice : l'utilisateur gère SES objectifs et leurs étapes.
 */
class ObjectifController extends Controller
{
    private Objectif $objectifs;
    private Etape $etapes;
    private CategorieObjectif $categories;

    public function __construct()
    {
        $this->objectifs = new Objectif();
        $this->etapes = new Etape();
        $this->categories = new CategorieObjectif();
    }

    // ------------------------------ Accueil ------------------------------
    public function accueil(): void
    {
        $user = $this->utilisateurConnecte();
        $resume = $prochains = $jeu = null;
        if ($user) {
            $stats = $this->objectifs->statsGamification($user['id']);
            $resume = $stats;
            $jeu = RegleObjectif::gamification($stats);
            $prochains = $this->objectifs->lister(['user_id' => $user['id'], 'statut' => 'en_cours'], 'fin_asc', 3, 0);
        }
        $this->render('objectifs/accueil', compact('user', 'resume', 'prochains', 'jeu'));
    }

    // ------------------- Liste : recherche, filtres, tri, pagination -------------------
    public function liste(): void
    {
        $user = $this->exigerUtilisateur();
        $f = [
            'user_id'      => $user['id'],
            'q'            => mb_substr($this->texte($_GET, 'q'), 0, 100),
            'statut'       => $this->texte($_GET, 'statut'),
            'categorie_id' => $this->lireId($_GET, 'categorie'),
        ];
        $tri = isset(RegleObjectif::TRIS[$_GET['tri'] ?? '']) ? $_GET['tri'] : 'fin_asc';
        $pg = $this->pagination($this->objectifs->compter($f));
        $liste = $this->objectifs->lister($f, $tri, $pg['parPage'], $pg['offset']);
        $categories = $this->categories->toutes();
        $resume = $this->objectifs->resume($user['id']);
        $this->render('objectifs/objectifs', compact('liste', 'f', 'tri', 'pg', 'categories', 'resume'));
    }

    // ------------------------------ Validation ------------------------------
    /** Retourne [donnees, erreurs] pour un formulaire d'objectif. */
    private function valider(array $src, int $userId, int $exclure = 0, bool $creation = true): array
    {
        $d = [
            'user_id'      => $userId,
            'titre'        => $this->propre($src, 'titre'),
            'description'  => $this->texte($src, 'description'),
            'categorie_id' => $this->lireId($src, 'categorie_id'),
            'date_debut'   => $this->texte($src, 'date_debut'),
            'date_fin'     => $this->texte($src, 'date_fin'),
        ];
        $er = [];
        $l = RegleObjectif::longueur($d['titre']);
        if ($l < RegleObjectif::TITRE_MIN || $l > RegleObjectif::TITRE_MAX) {
            $er['titre'] = 'Le titre doit contenir entre 3 et 150 caractères.';
        } elseif ($this->objectifs->titreEnCoursExiste($userId, $d['titre'], $exclure)) {
            $er['titre'] = 'Vous avez déjà un objectif « en cours » avec ce titre.';
        }
        if (RegleObjectif::longueur($d['description']) > RegleObjectif::DESCRIPTION_MAX) {
            $er['description'] = 'La description ne doit pas dépasser 2000 caractères.';
        }
        if (!$d['categorie_id'] || !$this->categories->trouver($d['categorie_id'])) {
            $er['categorie_id'] = 'Choisissez une catégorie.';
        }
        if (!RegleObjectif::dateValide($d['date_debut'])) {
            $er['date_debut'] = 'Date de début invalide.';
        }
        if (!RegleObjectif::dateValide($d['date_fin'])) {
            $er['date_fin'] = 'Date de fin invalide.';
        } elseif (!isset($er['date_debut']) && $d['date_fin'] <= $d['date_debut']) {
            $er['date_fin'] = 'La date de fin doit être postérieure à la date de début.';
        } elseif ($creation && $d['date_fin'] < date('Y-m-d')) {
            $er['date_fin'] = 'La date de fin ne peut pas être déjà passée.';
        }
        return [$d, $er];
    }

    // ------------------------------ Ajouter ------------------------------
    public function ajouter(): void
    {
        $user = $this->exigerUtilisateur();
        $d = ['titre' => '', 'description' => '', 'categorie_id' => 0,
              'date_debut' => date('Y-m-d'), 'date_fin' => date('Y-m-d', strtotime('+30 days'))];
        $erreurs = [];
        $etapesSaisies = [];
        if ($this->estPost()) {
            [$d, $erreurs] = $this->valider($_POST, $user['id']);
            // Étapes optionnelles saisies dès la création
            foreach ((array) ($_POST['etapes'] ?? []) as $t) {
                $t = $this->normaliser($t);
                if ($t !== '') {
                    $etapesSaisies[] = $t;
                }
            }
            if (count($etapesSaisies) > RegleObjectif::MAX_ETAPES) {
                $erreurs['etapes'] = 'Maximum 10 étapes par objectif.';
            }
            foreach ($etapesSaisies as $t) {
                $l = RegleObjectif::longueur($t);
                if ($l < 3 || $l > 150) {
                    $erreurs['etapes'] = 'Chaque étape doit contenir entre 3 et 150 caractères.';
                }
            }
            if (!$erreurs) {
                $id = $this->objectifs->creer($d);
                foreach ($etapesSaisies as $t) {
                    $this->etapes->ajouter($id, $t, null);
                }
                $this->etapes->ajouterSuivi($id, 0, 'Objectif créé');
                $this->flash('succes', 'Objectif créé. Ajoutez ou cochez ses étapes ici.');
                $this->redirect('detail_objectif.php?id=' . $id);
            }
        }
        $categories = $this->categories->toutes();
        $this->render('objectifs/ajouter_objectif', compact('d', 'erreurs', 'categories', 'etapesSaisies'));
    }

    /** Charge un objectif de l'utilisateur connecté, sinon retour à la liste. */
    private function chargerObjectif(array $user, int $id): array
    {
        $o = $id ? $this->objectifs->trouver($id, $user['id']) : null;
        if (!$o) {
            $this->flash('erreur', 'Objectif introuvable.');
            $this->redirect('objectifs.php');
        }
        return $o;
    }

    // ------------------------------ Modifier ------------------------------
    public function modifier(): void
    {
        $user = $this->exigerUtilisateur();
        $id = $this->lireId($_GET) ?: $this->lireId($_POST);
        $o = $this->chargerObjectif($user, $id);
        if (!RegleObjectif::estModifiable($o)) {
            $this->flash('erreur', 'Un objectif ' . mb_strtolower(RegleObjectif::STATUTS[$o['statut']]) . ' ne peut plus être modifié.');
            $this->redirect('detail_objectif.php?id=' . $id);
        }
        $d = $o;
        $erreurs = [];
        if ($this->estPost()) {
            [$d, $erreurs] = $this->valider($_POST, $user['id'], $id, false);
            if (!$erreurs && ($n = $this->etapes->horsPeriode($id, $d['date_debut'], $d['date_fin'])) > 0) {
                $erreurs['date_fin'] = "$n étape(s) ont une date limite hors de cette nouvelle période.";
            }
            if (!$erreurs) {
                $this->objectifs->modifier($id, $user['id'], $d);
                $this->flash('succes', 'Objectif modifié.');
                $this->redirect('detail_objectif.php?id=' . $id);
            }
            $d['id'] = $id;
        }
        $categories = $this->categories->toutes();
        $this->render('objectifs/modifier_objectif', compact('d', 'o', 'erreurs', 'categories'));
    }

    // ------------------------------ Supprimer ------------------------------
    public function supprimer(): void
    {
        $user = $this->exigerUtilisateur();
        if ($this->estPost() && $this->objectifs->supprimer($this->lireId($_POST), $user['id'])) {
            $this->flash('succes', 'Objectif supprimé (ses étapes et son suivi aussi).');
        } else {
            $this->flash('erreur', 'Suppression impossible.');
        }
        $this->redirect('objectifs.php');
    }

    // ------------------- Détail : étapes, coche, suivi, abandon -------------------
    public function detail(): void
    {
        $user = $this->exigerUtilisateur();
        $id = $this->lireId($_GET) ?: $this->lireId($_POST);
        $o = $this->chargerObjectif($user, $id);
        $erreurs = [];
        $saisie = ['titre' => '', 'date_limite' => ''];

        if ($this->estPost()) {
            $action = $this->texte($_POST, 'action');
            // Relancer / dupliquer : autorisé quel que soit le statut (l'original n'est pas modifié).
            if ($action === 'dupliquer') {
                $titre = $o['titre'];
                if ($this->objectifs->titreEnCoursExiste($user['id'], $titre)) {
                    $titre = mb_substr($titre, 0, RegleObjectif::TITRE_MAX - 10) . ' (relance)';
                }
                if ($this->objectifs->titreEnCoursExiste($user['id'], $titre)) {
                    $this->flash('erreur', 'Un objectif en cours porte déjà ce titre : terminez-le avant de le relancer à nouveau.');
                    $this->redirect('detail_objectif.php?id=' . $id);
                }
                $nouveau = $this->objectifs->dupliquer($o, $titre);
                $this->etapes->ajouterSuivi($nouveau, 0, 'Relancé depuis l\'objectif #' . $id);
                $this->flash('succes', 'Objectif relancé : nouvelle période à partir d\'aujourd\'hui, étapes remises à zéro.');
                $this->redirect('detail_objectif.php?id=' . $nouveau);
            }
            if (!RegleObjectif::estModifiable($o)) {
                $this->flash('erreur', 'Cet objectif est ' . mb_strtolower(RegleObjectif::STATUTS[$o['statut']]) . ' : il ne peut plus être modifié.');
                $this->redirect('detail_objectif.php?id=' . $id);
            }
            switch ($action) {
                case 'ajouter_etape':
                    $saisie = ['titre' => $this->propre($_POST, 'titre'),
                               'date_limite' => $this->texte($_POST, 'date_limite')];
                    $erreurs = $this->validerEtape($o, $saisie);
                    if (!$erreurs) {
                        if ($this->etapes->ajouter($id, $saisie['titre'], $saisie['date_limite'] ?: null)) {
                            $this->apresChangement($o, 'Étape ajoutée : ' . $saisie['titre']);
                            $this->flash('succes', 'Étape ajoutée.');
                        } else {
                            $this->flash('erreur', 'Maximum 10 étapes par objectif.');
                        }
                        $this->redirect('detail_objectif.php?id=' . $id);
                    }
                    break;

                case 'modifier_etape':
                    $et = $this->etapes->trouver($this->lireId($_POST, 'etape_id'), $id);
                    $s = ['titre' => $this->propre($_POST, 'titre'),
                          'date_limite' => $this->texte($_POST, 'date_limite')];
                    $er = $et ? $this->validerEtape($o, $s, (int) $et['id']) : ['titre' => 'Étape introuvable.'];
                    if ($er) {
                        $this->flash('erreur', implode(' ', $er));
                    } else {
                        $this->etapes->modifier((int) $et['id'], $s['titre'], $s['date_limite'] ?: null);
                        $this->flash('succes', 'Étape modifiée.');
                    }
                    $this->redirect('detail_objectif.php?id=' . $id);
                    // no break (redirect)

                case 'cocher':
                    $et = $this->etapes->trouver($this->lireId($_POST, 'etape_id'), $id);
                    if ($et) {
                        $this->etapes->basculer((int) $et['id']);
                        $this->apresChangement($o, ($et['est_terminee'] ? 'Étape décochée : ' : 'Étape terminée : ') . $et['titre']);
                    }
                    $this->redirect('detail_objectif.php?id=' . $id);
                    // no break

                case 'supprimer_etape':
                    $et = $this->etapes->trouver($this->lireId($_POST, 'etape_id'), $id);
                    if ($et) {
                        $this->etapes->supprimer((int) $et['id']);
                        $this->apresChangement($o, 'Étape supprimée : ' . $et['titre']);
                        $this->flash('succes', 'Étape supprimée.');
                    }
                    $this->redirect('detail_objectif.php?id=' . $id);
                    // no break

                case 'note':
                    $note = $this->propre($_POST, 'note');
                    $l = RegleObjectif::longueur($note);
                    if ($l < 3 || $l > 255) {
                        $this->flash('erreur', 'La note de suivi doit contenir entre 3 et 255 caractères.');
                    } else {
                        $c = $this->etapes->compteurs($id);
                        $this->etapes->ajouterSuivi($id, RegleObjectif::pourcentage($c['terminees'], $c['total']), $note);
                        $this->flash('succes', 'Note ajoutée au journal de suivi.');
                    }
                    $this->redirect('detail_objectif.php?id=' . $id);
                    // no break

                case 'abandonner':
                    $this->objectifs->changerStatut($id, 'abandonne');
                    $c = $this->etapes->compteurs($id);
                    $this->etapes->ajouterSuivi($id, RegleObjectif::pourcentage($c['terminees'], $c['total']), 'Objectif abandonné');
                    $this->flash('succes', 'Objectif marqué comme abandonné.');
                    $this->redirect('detail_objectif.php?id=' . $id);
                    // no break

                default:
                    $this->redirect('detail_objectif.php?id=' . $id);
            }
        }
        $etapes = $this->etapes->parObjectif($id);
        $suivis = $this->etapes->suivis($id);
        // Suggestions de la catégorie, sans celles déjà présentes
        $existants = array_map(fn($e) => mb_strtolower($e['titre']), $etapes);
        $suggestions = array_values(array_filter(RegleObjectif::suggestions($o['categorie']),
            fn($s) => !in_array(mb_strtolower($s), $existants, true)));
        $this->render('objectifs/detail_objectif', compact('o', 'etapes', 'suivis', 'erreurs', 'saisie', 'suggestions'));
    }

    private function validerEtape(array $o, array $s, int $exclure = 0): array
    {
        $er = [];
        $l = RegleObjectif::longueur($s['titre']);
        if ($l < 3 || $l > 150) {
            $er['titre'] = "Le titre de l'étape doit contenir entre 3 et 150 caractères.";
        } else {
            foreach ($this->etapes->parObjectif((int) $o['id']) as $e) {
                if ((int) $e['id'] !== $exclure && mb_strtolower($e['titre']) === mb_strtolower($s['titre'])) {
                    $er['titre'] = 'Cette étape existe déjà dans cet objectif.';
                }
            }
        }
        if ($s['date_limite'] !== '') {
            if (!RegleObjectif::dateValide($s['date_limite'])) {
                $er['date_limite'] = 'Date limite invalide.';
            } elseif ($s['date_limite'] < $o['date_debut'] || $s['date_limite'] > $o['date_fin']) {
                $er['date_limite'] = 'La date limite doit être entre le ' . dateFr($o['date_debut']) . ' et le ' . dateFr($o['date_fin']) . '.';
            }
        }
        return $er;
    }

    /**
     * Après chaque changement d'étapes : enregistre la progression dans suivis_objectif
     * et passe automatiquement l'objectif à « atteint » si toutes les étapes sont terminées.
     */
    private function apresChangement(array $o, string $note): void
    {
        $c = $this->etapes->compteurs((int) $o['id']);
        $pct = RegleObjectif::pourcentage($c['terminees'], $c['total']);
        $this->etapes->ajouterSuivi((int) $o['id'], $pct, $note);
        if ($c['total'] > 0 && $c['terminees'] === $c['total']) {
            $this->objectifs->changerStatut((int) $o['id'], 'atteint');
            $this->etapes->ajouterSuivi((int) $o['id'], 100, 'Objectif atteint automatiquement');
            $this->flash('succes', 'Bravo ! Toutes les étapes sont terminées : objectif atteint.');
        }
    }

    // ------------------------------ Calendrier ------------------------------
    public function calendrier(): void
    {
        $user = $this->exigerUtilisateur();
        $mois = $this->texte($_GET, 'mois');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mois)) {
            $mois = date('Y-m');
        }
        $debut = $mois . '-01';
        $fin = date('Y-m-t', strtotime($debut));
        $jours = [];
        foreach ($this->objectifs->pourPeriode($user['id'], $debut, $fin) as $o) {
            if ($o['date_fin'] >= $debut && $o['date_fin'] <= $fin) {
                $jours[$o['date_fin']][] = ['type' => 'fin', 'titre' => $o['titre'], 'id' => $o['id'], 'statut' => $o['statut']];
            }
            if ($o['date_debut'] >= $debut && $o['date_debut'] <= $fin) {
                $jours[$o['date_debut']][] = ['type' => 'debut', 'titre' => $o['titre'], 'id' => $o['id'], 'statut' => $o['statut']];
            }
        }
        foreach ($this->etapes->pourPeriode($user['id'], $debut, $fin) as $e) {
            $jours[$e['date_limite']][] = ['type' => 'etape', 'titre' => $e['titre'], 'id' => $e['objectif_id'],
                                           'statut' => $e['est_terminee'] ? 'fait' : 'afaire', 'objectif' => $e['objectif']];
        }
        $actifs = $this->objectifs->pourPeriode($user['id'], $debut, $fin);
        $this->render('objectifs/calendrier', compact('mois', 'debut', 'fin', 'jours', 'actifs'));
    }
}
