<?php
require_once '../includes/functions.php';

// Détruire toutes les variables de session
$_SESSION = array();

// Détruire le cookie de session
if (isset($_COOKIE[session_name()])) {
    setSecureCookie(session_name(), '', time() - 3600);
}

// Détruire le cookie remember me
if (isset($_COOKIE['remember_token'])) {
    setSecureCookie('remember_token', '', time() - 3600);
}

// Détruire la session
session_destroy();

redirect('login.php');
?>