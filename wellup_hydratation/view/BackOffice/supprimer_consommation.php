<?php
require_once __DIR__ . '/../../app/bootstrap.php';
demarrer('back');
require_once __DIR__ . '/../../app/Controllers/AdminController.php';
(new AdminController())->supprimerConsommation();
