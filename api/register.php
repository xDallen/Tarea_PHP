<?php
/**
 * api/register.php
 * RF-01 Registro de Usuario
 * RF-02 Encriptación de Contraseña (PASSWORD_BCRYPT)
 * RF-11 Registro de Eventos (USER_REGISTRATION)
 *
 * Espera: POST { email, password }
 * Responde: JSON { success, message }
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/session.php';

// ── Solo POST ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(false, 'Método no permitido.', [], 405);
}

// ── Decodificar body JSON ──────────────────────────────────────────────
$body  = json_decode(file_get_contents('php://input'), true) ?? [];
$email = trim($body['email'] ?? '');
$pass  = $body['password'] ?? '';

// ── Validaciones básicas ───────────────────────────────────────────────
if (empty($email) || empty($pass)) {
    sendJson(false, 'Email y contraseña son obligatorios.', [], 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJson(false, 'Formato de email inválido.', [], 400);
}

if (strlen($pass) < 6) {
    sendJson(false, 'La contraseña debe tener al menos 6 caracteres.', [], 400);
}

// ── Conexión DB ────────────────────────────────────────────────────────
$pdo = getDB();

// ── Verificar email duplicado ──────────────────────────────────────────
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
$stmt->execute([':email' => $email]);
if ($stmt->fetch()) {
    sendJson(false, 'Este email ya está registrado.', [], 409);
}

// ── Hash de contraseña (RF-02) ─────────────────────────────────────────
$hash = password_hash($pass, PASSWORD_BCRYPT);

// ── Insertar usuario ───────────────────────────────────────────────────
$stmt = $pdo->prepare('INSERT INTO users (email, password_hash) VALUES (:email, :hash)');
$stmt->execute([':email' => $email, ':hash' => $hash]);
$newId = (int) $pdo->lastInsertId();

// ── Auditoría (RF-11) ──────────────────────────────────────────────────
logAudit($pdo, $newId, 'USER_REGISTRATION', getClientIP(), "email:{$email}");

// ── Respuesta exitosa ──────────────────────────────────────────────────
sendJson(true, 'Usuario registrado correctamente. Ya puedes iniciar sesión.');
