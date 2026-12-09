# WellUp — Module 02 : Suivi de l'hydratation

Même démarche que le module « Gestion des objectifs » : PHP 8 orienté objet, MVC, PDO (requêtes préparées), FrontOffice / BackOffice, même charte (vert #14532d / #2f9e5b, blanc cassé #f8fbf9) et même logo **WELL**UP.

## Installation (XAMPP)
1. Copier le dossier `wellup_hydratation` dans `C:\xampp\htdocs\`.
2. Démarrer **Apache** et **MySQL** dans XAMPP.
3. phpMyAdmin → onglet **Importer** → `database/hydratation.sql` (crée la base `sante_hydratation`).
4. Ouvrir :
   - FrontOffice (patient) : http://localhost/wellup_hydratation/view/FrontOffice/index.php
   - BackOffice (admin) : http://localhost/wellup_hydratation/view/BackOffice/index.php

Connexion patient : un nom + un objectif journalier (500 à 6000 ml).
Connexion admin : identifiant `repondeur`, mot de passe communiqué séparément (seul son **hash** bcrypt est dans `config/config.php`).

## Base de données (2 tables)
| Table | Rôle |
|---|---|
| `consommation_eau` | prises d'eau du patient (quantité 1–2000 ml, date, heure, type de boisson, remarque) |
| `reponse` | réponse de l'admin/médecin (acceptée / refusée + message), 1 seule par consommation, `ON DELETE CASCADE` |

## Structure MVC
```
app/Controllers   Controller, AuthController, HydratationController, AdminController
app/Models        Model, Consommation, Reponse, RegleHydratation, Notification
app/Views         hydratation/ (Front), admin/ (Back), layout/
view/FrontOffice  une page PHP par écran → appelle un contrôleur
view/BackOffice   idem pour l'administration
assets/           wellup.css, controle.js, favicon
```

## Fonctionnalités
**CRUD** : consommations (patient + admin), réponses (admin).

**Métiers simples** : recherche, filtres (état, type, date), tri (récent, ancien, quantité, patient), pagination, calendrier mensuel (total par jour, objectif atteint).

**2 métiers avancés**
1. **Notifications 🔔** (`Notification.php`) : réponses du médecin des dernières 48 h, rappel si rien bu aujourd'hui ou dernière prise il y a plus de 3 h (8h–22h), quantité restante après 18h, félicitations quand l'objectif est atteint.
2. **Réponse suggérée** (`RegleHydratation::suggestion`) : pour chaque consommation, l'admin voit une décision proposée selon des règles (total du jour > 4 L → refus, prise ≥ 1,5 L → refus, nuit + ≥ 500 ml → refus, jus → accepté avec conseil, < 100 ml → accepté avec conseil, sinon accepté). Bouton « Utiliser la suggestion » ; l'admin garde la décision finale.

**Règles métier** : quantité 1–2000 ml, total ≤ 10 L / jour, date et heure jamais dans le futur, une consommation ayant une réponse n'est plus modifiable par le patient.

## Contrôle de saisie
- **JavaScript** (`assets/js/controle.js`, sans attributs HTML5 `required`) : règles `data-requis`, `data-entier`, `data-vmin/vmax`, `data-pas-futur`, `data-heure`, `data-heure-de`, `data-choix`, `data-min/max`, `data-nom`.
- **PHP** : les mêmes contrôles sont refaits côté serveur.

## Sécurité
Requêtes préparées PDO, échappement `htmlspecialchars`, jeton CSRF sur tous les POST, mot de passe admin haché (bcrypt), blocage après 5 essais (15 min), sessions patient/admin séparées, `app/`, `config/`, `database/` interdits en accès direct (`.htaccess`).

## Tests effectués
Script curl automatique : 82 vérifications réussies (accès, contrôles de saisie, CRUD, isolation entre patients, CSRF, suggestions, notifications, statistiques, absence d'erreur PHP). Vérification visuelle dans le navigateur. Les données de test ont été supprimées : les 11 consommations et 2 réponses existantes sont intactes.
