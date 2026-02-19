<?php
/**
 * includes/session.php
 * Inicialización segura de sesiones PHP (RNF-02).
 */

// Cookie httponly: previene acceso desde JavaScript (mitiga XSS)
ini_set('session.cookie_httponly', '1');
// No exponer el ID de sesión en la URL
ini_set('session.use_only_cookies', '1');
// Modo estricto: rechaza IDs de sesión no iniciados por el servidor
ini_set('session.use_strict_mode', '1');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Protege un endpoint: si no hay sesión autenticada devuelve 401 JSON.
 * RF-10: Solo tras validar OTP se establece $_SESSION['user_id'].
 */
function requireAuth(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'No autenticado. Por favor inicia sesión.',
        ]);
        exit;
    }
}

/**
 * Destruye la sesión de forma completa y segura.
 */
function destroySession(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}
