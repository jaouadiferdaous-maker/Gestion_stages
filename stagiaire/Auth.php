<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/connexion.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "/includes/login.php");
    exit;
}

function checkRole($rolesAutorises) {
    if (!isset($_SESSION['role'])) {
        header("Location: " . BASE_URL . "/includes/login.php");
        exit;
    }
    $rolesAutorises = is_array($rolesAutorises) ? $rolesAutorises : [$rolesAutorises];
    if (!in_array($_SESSION['role'], $rolesAutorises)) {
        redirectToDashboard();
    }
}

function redirectToDashboard() {
    switch ($_SESSION['role'] ?? null) {
        case 'admin':
        case 'rh':
            header('Location: ' . ADMIN_URL . '/accueil.php');
            break;
        case 'stagiaire':
            header('Location: ' . STAGIAIRE_URL . '/dashboard_stagiaire.php');
            break;
        case 'encadrant':
            header('Location: ' . ENCADRANT_URL . '/dashboard_encadrant.php');
            break;
        default:
            header('Location: ' . BASE_URL . '/includes/login.php');
    }
    exit;
}