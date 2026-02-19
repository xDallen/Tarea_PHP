<?php
/**
 * config/database.php
 * Conexión PDO singleton a MySQL.
 * ─────────────────────────────────────────────────────────────────────
 * ⚠ EDITA estas constantes antes de usar el sistema:
 */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'otp_auth');
define('DB_USER', 'root');        // ← tu usuario MySQL
define('DB_PASS', '');            // ← tu contraseña MySQL (vacía en XAMPP por defecto)
define('DB_CHARSET', 'utf8mb4');

/**
 * Devuelve el objeto PDO (crea la conexión solo una vez por request).
 *
 * @return PDO
 */
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // En producción nunca exponer el mensaje real del error
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error de conexión a la base de datos.',
        ]);
        exit;
    }

    return $pdo;
}
