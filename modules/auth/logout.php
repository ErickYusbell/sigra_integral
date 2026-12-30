<?php
require_once __DIR__ . '/../../includes/functions.php';

if (isset($_SESSION['user_id'])) {
    try {
        getDB()->prepare("UPDATE usuario SET sesion_token = NULL WHERE id_usuario = ?")
            ->execute([(int)$_SESSION['user_id']]);
    } catch (Throwable $e) {
        // El cierre de sesión continúa aunque falle la limpieza del token
    }
}

session_unset();
session_destroy();
header('Location: ' . BASE_URL . '/modules/auth/login.php');
exit;
