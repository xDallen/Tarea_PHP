<?php
/**
 * api/verify_otp.php
 * RF-08 Verificación de OTP
 * RF-09 Consumo de OTP (marked as used = 1)
 * RF-10 Inicio de Sesión (establece $_SESSION['user_id'])
 * RF-11 Auditoría (OTP_VERIFICATION_SUCCESS)
 *
 * Espera: POST { otp_code }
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

// ── Verificar sesión pendiente ─────────────────────────────────────────
if (empty($_SESSION['pending_user_id'])) {
    sendJson(false, 'Sesión inválida. Por favor inicia sesión primero.', [], 401);
}

$userId = (int) $_SESSION['pending_user_id'];

// ── Decodificar body JSON ──────────────────────────────────────────────
$body    = json_decode(file_get_contents('php://input'), true) ?? [];
$otpCode = trim($body['otp_code'] ?? '');

if (empty($otpCode) || !ctype_digit($otpCode) || strlen($otpCode) !== 6) {
    sendJson(false, 'Código OTP inválido. Debe ser un número de 6 dígitos.', [], 400);
}

$pdo = getDB();
$ip  = getClientIP();

// ── RF-08 Buscar OTP válido (no expirado, no usado) ───────────────────
$stmt = $pdo->prepare(
    "SELECT id, code
       FROM otp_codes
      WHERE user_id  = :uid
        AND used     = 0
        AND expires_at > NOW()
      ORDER BY id DESC
      LIMIT 1"
);
$stmt->execute([':uid' => $userId]);
$otpRow = $stmt->fetch();

if (!$otpRow) {
    sendJson(false, 'El código OTP ha expirado o ya fue utilizado. Solicita uno nuevo.', [], 401);
}

// ── Comparación segura ─────────────────────────────────────────────────
if (!hash_equals($otpRow['code'], $otpCode)) {
    sendJson(false, 'Código OTP incorrecto.', [], 401);
}

// ── RF-09 Marcar OTP como usado ────────────────────────────────────────
$pdo->prepare('UPDATE otp_codes SET used = 1 WHERE id = :id')
    ->execute([':id' => $otpRow['id']]);

// ── RF-10 Establecer sesión autenticada ────────────────────────────────
unset($_SESSION['pending_user_id']);
$_SESSION['user_id'] = $userId;
// Regenerar ID de sesión para prevenir session fixation
session_regenerate_id(true);

// ── RF-11 Auditoría ────────────────────────────────────────────────────
logAudit($pdo, $userId, 'OTP_VERIFICATION_SUCCESS', $ip, "otp_id:{$otpRow['id']}");

sendJson(true, 'Verificación exitosa. ¡Bienvenido!');
