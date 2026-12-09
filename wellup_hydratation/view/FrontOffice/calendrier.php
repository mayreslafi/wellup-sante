<?php
require_once __DIR__ . '/../../app/bootstrap.php';
demarrer('front');
require_once __DIR__ . '/../../app/Controllers/HydratationController.php';
(new HydratationController())->calendrier();
