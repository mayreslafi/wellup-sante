# WELLUP — Module 05 · Gestion des objectifs

L'utilisateur crée un objectif personnel (sommeil, nutrition, mental, habitudes…), le découpe en petites étapes, coche les étapes terminées et voit sa progression en pourcentage. L'administrateur gère les catégories et consulte les statistiques.
Ce module ne touche ni à l'eau (module 2) ni à l'activité physique.

Stack : PHP 8 (POO, MVC), PDO avec requêtes préparées, MariaDB/MySQL (XAMPP), HTML/CSS sans framework ni CDN.
Couleurs du PDF : vert `#14532d` / `#2f9e5b` et blanc cassé `#f8fbf9`. Logo WELL**UP** en Inter ExtraBold, comme dans le PDF.

---

## 1. Installation (XAMPP)

1. Copier le dossier `wellup_objectifs` dans `C:\xampp\htdocs\`.
2. XAMPP Control Panel : démarrer **Apache** et **MySQL**.
3. phpMyAdmin (http://localhost/phpmyadmin) → **Importer** → `database/objectifs.sql` → Exécuter.
   - Le script crée la base `wellup_objectifs`, les tables, les 5 catégories et le compte admin.
   - On peut le réimporter sans rien perdre (`IF NOT EXISTS` / `INSERT IGNORE`).
4. Si MySQL a un mot de passe, modifier `config/config.php`.

## 2. URLs (une page = une URL)

| Espace | URL |
|---|---|
| **FrontOffice** (utilisateur) | http://localhost/wellup_objectifs/view/FrontOffice/index.php |
| **BackOffice** (admin) | http://localhost/wellup_objectifs/view/BackOffice/index.php |

**Admin** : e-mail `admin@wellup.tn`. Le mot de passe est donné à part : il n'est écrit dans aucun fichier, la base ne contient que son empreinte `password_hash`.
**Utilisateur** : créer un compte sur `inscription.php`.

Les deux espaces ont des sessions séparées (`WELLUP_USER` / `WELLUP_ADMIN`).

## 3. Base de données (`database/objectifs.sql`)

| Table | Rôle |
|---|---|
| `categories_objectif` | id, nom (UNIQUE) : catégories gérées par l'admin |
| `objectifs` | user_id, categorie_id, titre, description, date_debut, date_fin, statut (`en_cours` / `atteint` / `abandonne`), date_creation |
| `etapes_objectif` | objectif_id, titre, est_terminee, date_limite |
| `suivis_objectif` (optionnelle) | objectif_id, date_suivi, pourcentage, note : historique de progression |
| `users` | table du module 1 (`IF NOT EXISTS` : réutilisée si elle existe déjà). Même `user_id`, rôle `user` / `admin` |

Contraintes et relations :
- `fk_obj_categorie` (RESTRICT : une catégorie utilisée ne peut pas être supprimée).
- `fk_obj_user`.
- `fk_etape_obj` et `fk_suivi_obj` en **ON DELETE CASCADE**.
- CHECK : `date_fin > date_debut`, longueur du titre entre 3 et 150.

## 4. Fonctionnalités

### FrontOffice
- **Accueil** : hero, indicateurs personnels, prochaines échéances, bloc Processus.
- **Mes objectifs** (`objectifs.php`) :
  - **recherche** dans le titre et la description ;
  - **filtres** par statut (en cours / atteint / abandonné / en retard) et par catégorie ;
  - **tri** par échéance, date, titre ou progression ;
  - **pagination** (6 par page).
- **Nouvel objectif** : formulaire avec ses premières étapes. **Modifier** et **Supprimer** (suppression en cascade).
- **Détail** :
  - ajouter, modifier et supprimer des étapes, avec une date limite optionnelle ;
  - cocher ou décocher les étapes ; barre et anneau de **progression = terminées ÷ total × 100** ;
  - journal de suivi, bouton Abandonner.
- **Calendrier** (`calendrier.php`) : vue mensuelle des débuts, des échéances et des dates limites des étapes, avec navigation de mois en mois.

### BackOffice (rôle admin uniquement)
- **Tableau de bord** : indicateurs, derniers objectifs, objectifs par catégorie.
- **Tous les objectifs** : recherche (y compris par utilisateur), filtres, tri, pagination, détail en lecture seule, **export CSV** (lisible par Excel).
- **Catégories** : CRUD complet avec recherche, tri et pagination. Une catégorie utilisée est protégée contre la suppression.
- **Statistiques** :
  - objectifs **par catégorie** (détail par statut) et **par statut** (graphique en anneau) ;
  - créations sur les 6 derniers mois ;
  - taux de réussite et classement des utilisateurs.

## 5. Règles métier

**Simples (demandées dans le PDF)**
- `date_fin` doit être après `date_debut`.
- Titre de 3 à 150 caractères.
- Un utilisateur ne peut pas avoir deux objectifs « en cours » avec le même titre (sans tenir compte des majuscules).
- 10 étapes maximum par objectif. La limite est garantie même si deux ajouts arrivent en même temps (transaction avec `SELECT … FOR UPDATE`).
- Un objectif passe **automatiquement à « atteint »** quand toutes ses étapes sont terminées.
- Un objectif atteint ou abandonné **ne peut plus être modifié** : ni l'objectif, ni ses étapes.
- Le BackOffice est réservé au rôle admin.

**Avancées (ajoutées)**
- Alertes d'échéance : « En retard de N j » si la date de fin est passée et l'objectif encore en cours, « J-N » quand il reste 3 jours ou moins, sinon « N j restants ». Filtre « En retard ».
- La date limite d'une étape doit tomber dans la période de l'objectif. Changer les dates d'un objectif est refusé si une de ses étapes sortirait de la nouvelle période.
- Pas de doublon d'étape dans un même objectif. Pas de date de fin déjà passée à la création.
- Historique automatique dans `suivis_objectif` : création, chaque coche, objectif atteint, abandon, notes libres.
- Indicateurs : progression moyenne, taux de réussite (atteints ÷ terminés), classement des utilisateurs.
- Une catégorie qui contient des objectifs ne peut pas être supprimée.
- Export CSV protégé contre l'injection de formules Excel.
- **Notifications** : une cloche dans la barre du FrontOffice, avec un compteur. Elle signale les objectifs en retard ou à échéance dans 3 jours et les étapes dont la date limite est passée.
- **Gamification** (page d'accueil) :
  - +10 points par étape terminée, +50 par objectif atteint ;
  - un niveau tous les 100 points ;
  - 6 badges à débloquer : Premier pas, Persévérant, Objectif atteint, Champion, Polyvalent, Ponctuel.
- **Suggestions d'étapes** selon la catégorie (Sommeil, Nutrition, Mental…) : un clic ajoute l'étape. Les règles s'appliquent toujours : 10 étapes maximum, pas de doublon. Les suggestions déjà ajoutées disparaissent.
- **Relancer un objectif** (même atteint ou abandonné) :
  - une copie « en cours » démarre aujourd'hui, avec la même durée et les mêmes étapes, toutes décochées ;
  - l'original n'est pas modifié ;
  - pour la 2ᵉ relance, « (relance) » est ajouté au titre ; la 3ᵉ est refusée tant qu'un objectif en cours porte ce titre.
- **Fiche objectif imprimable / PDF** : bouton « Imprimer / PDF » et feuille de style d'impression dédiée.
- **BackOffice « À surveiller »** : liste des objectifs en retard et des objectifs en cours sans aucune activité depuis 7 jours.
- Si le compte d'un utilisateur est supprimé, sa session est fermée proprement.

## 6. Contrôle de saisie
Il y a deux niveaux de contrôle.

1. **JavaScript** (`assets/js/controle.js`)
   - Il porte sur tous les formulaires, sans l'attribut HTML5 `required` (les formulaires sont en `novalidate`).
   - Le message d'erreur s'affiche sous le champ fautif, à la sortie du champ et à l'envoi.
   - L'envoi est bloqué tant qu'il reste une erreur.
   - Les règles sont déclarées sur chaque champ avec des attributs `data-*` :
     - `data-requis`, `data-min` / `data-max` (longueur) ;
     - `data-nom` (lettres uniquement), `data-email`, `data-mdp` (8 caractères avec au moins une lettre et un chiffre), `data-pareil` (confirmation) ;
     - pour les dates : `data-date`, `data-apres` (fin > début), `data-pas-passe`, `data-entre` (date d'étape comprise dans la période de l'objectif).
2. **PHP**
   - Les contrôleurs refont **tous** ces contrôles, et en ajoutent d'autres qui ont besoin de la base de données : e-mail déjà utilisé, titre « en cours » en double, 10 étapes maximum, catégorie existante.
   - Le serveur reste donc protégé même si le JavaScript est désactivé.

## 7. Sécurité
- Architecture MVC ; PDO avec requêtes préparées partout. Tris et filtres passent par des listes blanches.
- `password_hash` / `password_verify`.
- Après 5 échecs de connexion, blocage de 15 minutes.
- Jeton **CSRF** sur chaque formulaire POST.
- Échappement XSS (`e()`).
- Sessions séparées, cookies `HttpOnly` et `SameSite`.
- Chaque utilisateur ne voit et ne modifie que ses propres objectifs.
- `.htaccess Require all denied` sur `app/`, `config/` et `database/`.

## 8. Structure (proposée dans le PDF)
```
app/Controllers/  ObjectifController.php, AdminController.php, AuthController.php, Controller.php
app/Models/       Objectif.php, Etape.php, CategorieObjectif.php, User.php, RegleObjectif.php
app/Views/        objectifs/ (objectifs, ajouter_objectif, modifier_objectif, detail, calendrier…)
                  admin/ (admin_objectifs, categories, statistiques…), layout/
view/FrontOffice/ pages publiques (une URL par page)
view/BackOffice/  pages admin (une URL par page)
database/         objectifs.sql
assets/           css/wellup.css, img/favicon.svg
```

## 9. Lien avec les autres modules
- Pour brancher le module 1, importer ce module dans la même base que la table `users`.
  - La table doit avoir les colonnes `id`, `nom`, `email`, `mot_de_passe` et `role`.
  - Sinon, adapter `app/Models/User.php`.
- La colonne optionnelle `conseil_id` (lien vers le module 6) n'est pas créée. On peut l'ajouter par la suite avec `ALTER TABLE objectifs ADD conseil_id INT UNSIGNED NULL`.
