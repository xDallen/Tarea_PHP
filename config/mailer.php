<?php
/**
 * config/mailer.php
 * Configuración SMTP para PHPMailer (Gmail).
 * ─────────────────────────────────────────────────────────────────────
 * ⚠ EDITA estas constantes antes de usar el sistema:
 *
 *  1. Cambia SMTP_USER por tu dirección @gmail.com.
 *  2. Cambia SMTP_PASS por tu "Contraseña de Aplicación" de Gmail
 *     (NO es tu contraseña normal).
 *     Cómo obtenerla:
 *       Google → Cuenta → Seguridad → Verificación en 2 pasos →
 *       Contraseñas de aplicación → Generar.
 */

define('SMTP_HOST',     'smtp.gmail.com');
define('SMTP_PORT',     587);
define('SMTP_SECURE',   'tls');                   // TLS en puerto 587
define('SMTP_USER',     'tucorreo@gmail.com');    // ← tu Gmail
define('SMTP_PASS',     'xxxx xxxx xxxx xxxx');   // ← App Password (16 chars)
define('SMTP_FROM',     'tucorreo@gmail.com');    // ← misma dirección
define('SMTP_FROM_NAME','Sistema OTP Auth');
