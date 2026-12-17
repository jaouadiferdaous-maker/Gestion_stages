<?php
// Point d'entrée public du projet : délègue à includes/index.php.
// Visiteur non connecté -> page de présentation (landing) ;
// utilisateur connecté -> redirection vers son tableau de bord.
require_once __DIR__ . '/includes/index.php';
