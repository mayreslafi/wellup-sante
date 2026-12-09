<?php
require_once __DIR__ . '/../../app/bootstrap.php';
demarrer('front');
require_once __DIR__ . '/../../app/Controllers/AuthController.php';
(new AuthController())->deconnexion('patient', 'index.php');
