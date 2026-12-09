# WellUp — Santé

Deux modules PHP (MVC, PDO, FrontOffice / BackOffice) :

| Dossier | Module | Base de données |
|---|---|---|
| `wellup_objectifs/` | Module 05 — Gestion des objectifs | `database/objectifs.sql` |
| `wellup_hydratation/` | Module 02 — Suivi de l'hydratation | `database/hydratation.sql` |

## Installation (XAMPP)
1. Copier les deux dossiers dans `C:\xampp\htdocs\`.
2. Démarrer Apache et MySQL.
3. Importer le fichier `.sql` de chaque module dans phpMyAdmin.
4. Ouvrir `http://localhost/<dossier>/view/FrontOffice/index.php` (patient) ou `.../view/BackOffice/index.php` (admin).

Chaque dossier contient son propre `README.md` et un guide de test en arabe (`GUIDE_TEST_AR.md`).
