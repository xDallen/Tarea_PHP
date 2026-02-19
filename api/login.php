<?php
/**
 * api/login.php
 * RF-03 Validación de Credenciales
 * RF-04 Generación de OTP
 * RF-05 Caducidad del OTP (5 minutos)
 * RF-06 Almacenamiento en otp_codes
 * RF-07 Envío de Correo (PHPMailer + Gmail SMTP)
 * RF-11 Auditoría (LOGIN_ATTEMPT_SUCCESS / LOGIN_ATTEMPT_FAILED)
 * RF-12 Bloqueo por Fuerza Bruta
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
require_once __DIR__ . '/../config/mailer.php';

// PHPMailer (descargado manualmente)
require_once __DIR__ . '/../lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../lib/PHPMailer/SMTP.php';
require_once __DIR__ . '/../lib/PHPMailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception as MailException;

// ── Solo POST ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(false, 'Método no permitido.', [], 405);
}

// ── Decodificar body JSON ──────────────────────────────────────────────
$body  = json_decode(file_get_contents('php://input'), true) ?? [];
$email = trim($body['email'] ?? '');
$pass  = $body['password'] ?? '';
$ip    = getClientIP();
$pdo   = getDB();

// ── RF-12 Bloqueo por Fuerza Bruta ────────────────────────────────────
if (checkBruteForce($pdo, $ip)) {
    sendJson(false, 'Demasiados intentos fallidos. Espera 15 minutos.', [], 429);
}

// ── Validaciones básicas ───────────────────────────────────────────────
if (empty($email) || empty($pass)) {
    sendJson(false, 'Email y contraseña son obligatorios.', [], 400);
}

// ── Buscar usuario ─────────────────────────────────────────────────────
$stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = :email LIMIT 1');
$stmt->execute([':email' => $email]);
$user = $stmt->fetch();

// ── RF-03 Verificar contraseña ─────────────────────────────────────────
if (!$user || !password_verify($pass, $user['password_hash'])) {
    $userId = $user['id'] ?? null;
    logAudit($pdo, $userId, 'LOGIN_ATTEMPT_FAILED', $ip, "email:{$email}");
    sendJson(false, 'Credenciales incorrectas.', [], 401);
}

$userId = (int) $user['id'];

// ── RF-04 Generar OTP ──────────────────────────────────────────────────
$otp = generateOTP();

// ── RF-05 Fecha de expiración (+5 minutos) ─────────────────────────────
$expiresAt = date('Y-m-d H:i:s', strtotime('+5 minutes'));

// ── RF-06 Guardar OTP en BD ────────────────────────────────────────────
// Invalidar OTPs anteriores no usados de este usuario
$pdo->prepare('UPDATE otp_codes SET used = 1 WHERE user_id = :uid AND used = 0')
    ->execute([':uid' => $userId]);

$stmtOtp = $pdo->prepare(
    'INSERT INTO otp_codes (user_id, code, expires_at) VALUES (:uid, :code, :exp)'
);
$stmtOtp->execute([':uid' => $userId, ':code' => $otp, ':exp' => $expiresAt]);

// ── Guardar user_id pendiente en sesión (aún NO autenticado) ───────────
$_SESSION['pending_user_id'] = $userId;

// ── RF-07 Enviar OTP por correo (PHPMailer) ────────────────────────────
$mail = new PHPMailer(true);
try {
    // Configuración servidor SMTP
    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USER;
    $mail->Password   = SMTP_PASS;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = SMTP_PORT;
    $mail->CharSet    = 'UTF-8';

    // Remitente y destinatario
    $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
    $mail->addAddress($email);

    // Contenido del correo
    $mail->isHTML(true);
    $mail->Subject = 'Tu código OTP de verificación';
    $mail->Body    = "
        <div style='font-family:Arial,sans-serif;max-width:480px;margin:auto;
                    background:#1a1a2e;color:#eee;padding:32px;border-radius:12px;'>
            <h2 style='color:#7b5ea7;margin-top:0;'>🔐 Código de Verificación</h2>
            <p>Tu código OTP de acceso es:</p>
            <div style='font-size:42px;font-weight:bold;letter-spacing:12px;
                        color:#e94560;text-align:center;padding:16px;
                        background:#16213e;border-radius:8px;'>
                {$otp}
            </div>
            <p style='margin-top:20px;font-size:13px;color:#aaa;'>
                Válido por <strong>5 minutos</strong>. No lo compartas con nadie.
            </p>
        </div>
    ";
    $mail->AltBody = "Tu código OTP es: {$otp}. Válido por 5 minutos.";

    $mail->send();
} catch (MailException $e) {
    // Si falla el envío de correo loguea el error pero no revela el OTP al cliente
    error_log('PHPMailer Error: ' . $e->getMessage());
    sendJson(false, 'Error al enviar el correo OTP. Verifica la configuración SMTP.', [], 500);
}

// ── RF-11 Auditoría éxito ──────────────────────────────────────────────
logAudit($pdo, $userId, 'LOGIN_ATTEMPT_SUCCESS', $ip, "email:{$email}");

sendJson(true, 'Credenciales correctas. Revisa tu correo e ingresa el código OTP.');
