<?php
/**
 * api/dashboard.php
 * RF-10 Inicio de Sesión — área protegida, solo accesible tras OTP.
 *
 * Espera: GET (con sesión válida)
 * Responde: JSON { success, user }
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/session.php';

// Verifica $_SESSION['user_id'] — si no existe devuelve 401
requireAuth();

$pdo = getDB();

// Obtener datos del usuario autenticado
$stmt = $pdo->prepare('SELECT id, email, created_at FROM users WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user) {
    destroySession();
    sendJson(false, 'Usuario no encontrado. Sesión finalizada.', [], 404);
}

// Último evento exitoso de este usuario
$stmt2 = $pdo->prepare(
    "SELECT created_at FROM audit_logs
      WHERE user_id = :id AND action = 'OTP_VERIFICATION_SUCCESS'
      ORDER BY created_at DESC
      LIMIT 1"
);
$stmt2->execute([':id' => $user['id']]);
$lastLogin = $stmt2->fetchColumn();

sendJson(true, 'Bienvenido al Dashboard.', [
    'user' => [
        'id'         => $user['id'],
        'email'      => $user['email'],
        'created_at' => $user['created_at'],
        'last_login' => $lastLogin ?: 'Primera vez',
    ],
]);
