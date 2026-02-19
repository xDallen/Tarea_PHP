# 🔐 Sistema de Autenticación OTP — PHP + MySQL

> **Tecnología:** PHP Puro · MySQL (InnoDB) · PHPMailer · Gmail SMTP  
> **Sin frameworks** — Vanilla PHP, sin Composer.

---

## 📁 Estructura del Proyecto

```
Tarea1_PHP/
├── api/
│   ├── register.php       # RF-01/02/11 — Registro de usuario
│   ├── login.php          # RF-03/04/05/06/07/11/12 — Login + envío OTP
│   ├── verify_otp.php     # RF-08/09/10/11 — Verificación OTP
│   ├── dashboard.php      # RF-10 — Área protegida
│   └── logout.php         # Cierre de sesión
├── assets/
│   ├── css/style.css      # Diseño oscuro moderno
│   └── js/auth.js         # Helpers fetch API
├── config/
│   ├── database.php       # ⚙️ Conexión PDO — EDITAR CREDENCIALES
│   └── mailer.php         # ⚙️ Config Gmail SMTP — EDITAR CREDENCIALES
├── database/
│   └── schema.sql         # CREATE DATABASE + 3 tablas
├── includes/
│   ├── functions.php      # generateOTP, logAudit, checkBruteForce
│   └── session.php        # session seguro + requireAuth()
├── lib/
│   └── PHPMailer/         # PHPMailer.php · SMTP.php · Exception.php
├── index.html             # Página de login
├── register.html          # Página de registro
├── verify_otp.html        # Página verificación OTP
├── dashboard.html         # Dashboard protegido
├── README.md              # Este archivo
└── EJECUTAR.md            # Guía rápida de ejecución
```

---

## 🗄️ Paso 1 — Crear la Base de Datos

1. Abre tu navegador y ve a `http://localhost/phpmyadmin`.
2. Haz clic en la pestaña **SQL** (barra superior).
3. Copia **todo** el contenido de `database/schema.sql` y pégalo en el campo de texto.
4. Haz clic en **Continuar**.  
   Esto crea la base de datos `otp_auth` con las 3 tablas:

| Tabla | Descripción |
|---|---|
| `users` | Usuarios registrados (id, email, password_hash, created_at) |
| `otp_codes` | Códigos OTP temporales (code, expires_at, used) |
| `audit_logs` | Log de todas las acciones críticas |

---

## ⚙️ Paso 2 — Configurar la Conexión a la BD

Abre `config/database.php` y edita:

```php
define('DB_HOST', '127.0.0.1');   // host de MySQL
define('DB_NAME', 'otp_auth');    // nombre de la BD (ya creada)
define('DB_USER', 'root');        // ← tu usuario MySQL
define('DB_PASS', '');            // ← tu contraseña (vacía en XAMPP por defecto)
```

---

## 📧 Paso 3 — Configurar Gmail SMTP

### 3.1 Obtener una "Contraseña de Aplicación" de Gmail

> ⚠️ **No uses tu contraseña normal de Gmail.** Debes generar una Contraseña de Aplicación específica.

1. Ve a [myaccount.google.com](https://myaccount.google.com).
2. **Seguridad** → activa **Verificación en 2 pasos** (si no está activa).
3. **Contraseñas de aplicación** → selecciona "Otra (nombre personalizado)" → `OTP Auth`.
4. Google genera una clave de 16 caracteres como `abcd efgh ijkl mnop`.

### 3.2 Editar `config/mailer.php`

```php
define('SMTP_USER', 'tucorreo@gmail.com');    // ← tu Gmail
define('SMTP_PASS', 'abcd efgh ijkl mnop');   // ← App Password (16 chars)
define('SMTP_FROM', 'tucorreo@gmail.com');    // ← misma dirección
```

---

## 🌐 Paso 4 — Colocar el Proyecto en XAMPP

1. Copia la carpeta `Tarea1_PHP/` completa dentro de:
   ```
   C:\xampp\htdocs\Tarea1_PHP\
   ```
2. Inicia **Apache** y **MySQL** desde el panel XAMPP.

---

## ▶️ Paso 5 — Acceder desde el Navegador

| URL | Descripción |
|---|---|
| `http://localhost/Tarea1_PHP/` | Pantalla de Login |
| `http://localhost/Tarea1_PHP/register.html` | Registro de usuario |
| `http://localhost/Tarea1_PHP/verify_otp.html` | Verificación OTP |
| `http://localhost/Tarea1_PHP/dashboard.html` | Dashboard (protegido) |

---

## 🔁 Flujo Completo de Autenticación

```
[register.html] → POST /api/register.php
      ↓ (cuenta creada)
[index.html]    → POST /api/login.php
      ↓ (credenciales OK → OTP generado → email enviado)
[verify_otp.html] → POST /api/verify_otp.php
      ↓ (OTP correcto → sesión autenticada)
[dashboard.html] ← GET /api/dashboard.php (cookie de sesión)
```

---

## 🔒 Medidas de Seguridad Implementadas

| Requerimiento | Implementación |
|---|---|
| RF-02 · Contraseñas | `password_hash()` con `PASSWORD_BCRYPT` |
| RF-03 · Verificación | `password_verify()` + PDO prepared statements |
| RF-05 · Caducidad OTP | `expires_at = NOW() + 5 min` en MySQL |
| RF-08 · Comparación | `hash_equals()` — timing-safe, previene timing attacks |
| RF-09 · Un solo uso | `used = 1` tras validación, invalida OTPs anteriores |
| RF-10 · Session fixation | `session_regenerate_id(true)` tras login exitoso |
| RF-11 · Auditoría | Tabla `audit_logs` con IP, acción y timestamp |
| RF-12 · Fuerza bruta | 5 intentos fallidos / 15 min → bloqueo por IP |
| RNF-02 · XSS | `session.cookie_httponly = 1` |
| RNF-02 · SQLi | PDO + Prepared Statements en todas las queries |

---

## 🐛 Solución de Problemas Comunes

| Error | Causa | Solución |
|---|---|---|
| `Error de conexión a la BD` | Credenciales incorrectas | Revisar `config/database.php` |
| `Error al enviar el correo OTP` | App Password incorrecto | Regenerar en Google Cuenta |
| `Class 'PHPMailer\PHPMailer\PHPMailer' not found` | Archivos lib faltantes | Verificar `lib/PHPMailer/*.php` |
| `OTP expirado` al instante | Zona horaria desfasada | Agregar `date_default_timezone_set('America/Mexico_City')` en `functions.php` |
| Dashboard redirige al login | Sin sesión activa | El flujo OTP completo debe completarse |
