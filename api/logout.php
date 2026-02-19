<?php
/**
 * api/logout.php
 * Destruye la sesión y responde JSON.
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../includes/session.php';

destroySession();

echo json_encode(['success' => true, 'message' => 'Sesión cerrada correctamente.']);
exit;
