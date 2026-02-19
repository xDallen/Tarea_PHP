<?php
/**
 * includes/functions.php
 * Funciones de utilidad compartidas por todos los endpoints.
 */

require_once __DIR__ . '/../config/database.php';

// ─────────────────────────────────────────────────────────────────────
// Respuesta JSON estándar
// ─────────────────────────────────────────────────────────────────────

/**
 * Envía una respuesta JSON y termina la ejecución.
 *
 * @param bool   $success
 * @param string $message
 * @param array  $extra   Datos adicionales a incluir en la respuesta
 * @param int    $code    HTTP status code
 */
function sendJson(bool $success, string $message, array $extra = [], int $code = 200): void
{
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($code);
    echo json_encode(array_merge(
        ['success' => $success, 'message' => $message],
        $extra
    ));
    exit;
}

// ─────────────────────────────────────────────────────────────────────
// OTP
// ─────────────────────────────────────────────────────────────────────

/**
 * Genera un OTP de 6 dígitos con relleno de ceros (RF-04).
 *
 * @return string e.g. "007341"
 */
function generateOTP(): string
{
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

// ─────────────────────────────────────────────────────────────────────
// Auditoría (RF-11)
// ─────────────────────────────────────────────────────────────────────

/**
 * Registra un evento en audit_logs.
 *
 * @param PDO        $pdo
 * @param int|null   $userId    NULL cuando el usuario no existe
 * @param string     $action    Ej: 'LOGIN_ATTEMPT_FAILED'
 * @param string     $ip        IP del cliente
 * @param string     $details   Información adicional (JSON, mensaje, etc.)
 */
function logAudit(PDO $pdo, ?int $userId, string $action, string $ip, string $details = ''): void
{
    $sql = 'INSERT INTO audit_logs (user_id, action, ip_address, details)
            VALUES (:user_id, :action, :ip, :details)';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':user_id' => $userId,
        ':action'  => $action,
        ':ip'      => $ip,
        ':details' => $details,
    ]);
}

// ─────────────────────────────────────────────────────────────────────
// Fuerza Bruta (RF-12)
// ─────────────────────────────────────────────────────────────────────

/**
 * Comprueba si la IP tiene 5 o más intentos fallidos en los últimos 15 minutos.
 *
 * @param PDO    $pdo
 * @param string $ip
 * @return bool  true = cuenta bloqueada
 */
function checkBruteForce(PDO $pdo, string $ip): bool
{
    $sql = "SELECT COUNT(*) AS total
              FROM audit_logs
             WHERE ip_address = :ip
               AND action     = 'LOGIN_ATTEMPT_FAILED'
               AND created_at >= NOW() - INTERVAL 15 MINUTE";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':ip' => $ip]);
    $row = $stmt->fetch();

    return (int)$row['total'] >= 5;
}

// ─────────────────────────────────────────────────────────────────────
// IP del cliente
// ─────────────────────────────────────────────────────────────────────

/**
 * Retorna la IP más confiable disponible en el contexto actual.
 *
 * @return string
 */
function getClientIP(): string
{
    $keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($keys as $k) {
        if (!empty($_SERVER[$k])) {
            // X_FORWARDED_FOR puede ser una lista; tomar la primera
            return explode(',', $_SERVER[$k])[0];
        }
    }
    return '0.0.0.0';
}
