<?php
session_start();

if (!function_exists('getTotalNotificacoesNaoLidas')) {
    include_once 'functions.php';
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['tipo']) && $_SESSION['tipo'] === 'Adm';
    header(header: "Location: ../admin/painel.php");
        exit;
}

function isDentista() {
    return isset($_SESSION['tipo']) && $_SESSION['tipo'] === 'Dentista';
}

function isPaciente() {
    return isset($_SESSION['tipo']) && $_SESSION['tipo'] === 'Paciente';
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header('Location: ../perfil.php');
        exit();
    }
}

function redirectIfNotAdmin() {
    if (!isAdmin()) {
        header('Location: ../index.php');
        exit();
    }
}

function validateSession() {
    if (isset($_SESSION['user_id']) && !isset($_SESSION['tipo'])) {
        session_destroy();
        header('Location: perfil.php');
        exit();
    }
}
?>