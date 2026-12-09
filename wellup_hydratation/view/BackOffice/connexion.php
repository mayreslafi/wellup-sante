<?php
require_once __DIR__ . '/../../app/bootstrap.php';
demarrer('back');
require_once __DIR__ . '/../../app/Controllers/AuthController.php';
(new AuthController())->connexionAdmin();
