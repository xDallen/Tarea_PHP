# 🔐 Sistema de Autenticación OTP y Auditoría

**Proyecto académico — Seguridad Informática**  
Tecnología: PHP Puro · MySQL · PHPMailer · Gmail SMTP  
Sin frameworks, sin Composer.

---

## ¿Qué hace este sistema?

Implementa un inicio de sesión en **dos pasos**:

1. El usuario ingresa su email y contraseña *(Factor 1 — algo que sabe)*.
2. Si son correctos, el sistema genera un código de 6 dígitos, lo almacena en la BD con vencimiento de 5 minutos y lo envía al correo del usuario.
3. El usuario ingresa ese código *(Factor 2 — algo que recibe)*.
4. Recién en ese momento se establece la sesión y se permite el acceso al Dashboard.

---

## ✅ Funcionalidades Implementadas

| # | Funcionalidad | Detalle |
|---|---|---|
| 1 | Registro de usuarios | Email + contraseña hasheada con `bcrypt` |
| 2 | Login seguro | `password_verify()` + bloqueo por fuerza bruta |
| 3 | Generación de OTP | `random_int()` → 6 dígitos, relleno con `str_pad()` |
| 4 | Envío por correo | PHPMailer + Gmail SMTP (puerto 587, TLS) |
| 5 | Validación de OTP | Comprobación de vigencia, uso único, comparación segura |
| 6 | Sesiones seguras | Cookie HttpOnly, `session_regenerate_id()`, modo estricto |
| 7 | Auditoría completa | Tabla `audit_logs` — cada acción crítica queda registrada |
| 8 | Protección fuerza bruta | 5 intentos fallidos / 15 min → HTTP 429 |
| 9 | Dashboard protegido | Solo accesible con sesión OTP verificada |

---

## 🛡️ Medidas de Seguridad

```
✅ Contraseñas: password_hash() con PASSWORD_BCRYPT
✅ SQL Injection: PDO + Prepared Statements en el 100% de las queries
✅ Timing Attack: hash_equals() para comparar el código OTP
✅ Session Fixation: session_regenerate_id(true) al autenticar
✅ XSS: session.cookie_httponly = 1
✅ OTP replay: used = 1 después de validar + OTPs previos invalidados
✅ Fuerza bruta: bloqueo por IP tras 5 intentos fallidos en 15 min
```

---

## 📁 Estructura de Archivos

```
Tarea1_PHP/
│
├── api/                        ← Endpoints JSON (todo es POST / GET)
│   ├── register.php            ← Registro + bcrypt + auditoría
│   ├── login.php               ← Credenciales + OTP + PHPMailer
│   ├── verify_otp.php          ← Valida OTP, eleva sesión
│   ├── dashboard.php           ← Área protegida
│   └── logout.php              ← Destruye sesión
│
├── config/
│   ├── database.php            ← Conexión PDO ← EDITAR AQUÍ
│   └── mailer.php              ← Config SMTP  ← EDITAR AQUÍ
│
├── includes/
│   ├── functions.php           ← generateOTP, logAudit, checkBruteForce
│   └── session.php             ← session seguro, requireAuth()
│
├── lib/PHPMailer/              ← Librería de correo (sin Composer)
│
├── database/
│   └── schema.sql              ← Script SQL → crea BD y 3 tablas
│
├── index.html                  ← Login
├── register.html               ← Registro
├── verify_otp.html             ← Ingreso del código OTP
├── dashboard.html              ← Panel de usuario
├── assets/css/style.css        ← Diseño oscuro + animaciones
└── assets/js/auth.js           ← Llamadas fetch al backend
```

---

## 🗄️ Base de Datos

Tres tablas que cumplen con el SRS:

**`users`**
| Campo | Tipo | Nota |
|---|---|---|
| id | INT UNSIGNED | PK auto-increment |
| email | VARCHAR(255) | UNIQUE |
| password_hash | VARCHAR(255) | bcrypt |
| created_at | DATETIME | AUTO |

**`otp_codes`**
| Campo | Tipo | Nota |
|---|---|---|
| id | INT UNSIGNED | PK |
| user_id | INT UNSIGNED | FK → users |
| code | CHAR(6) | 6 dígitos |
| expires_at | DATETIME | NOW + 5 min |
| used | TINYINT(1) | 0=libre / 1=consumido |

**`audit_logs`**
| Campo | Tipo | Acciones registradas |
|---|---|---|
| action | VARCHAR(100) | `USER_REGISTRATION`, `LOGIN_ATTEMPT_SUCCESS`, `LOGIN_ATTEMPT_FAILED`, `OTP_VERIFICATION_SUCCESS` |
| ip_address | VARCHAR(45) | IPv4 e IPv6 |
| details | TEXT | JSON con contexto |

---

## 🔁 Flujo Completo

```
[register.html]
      │  POST {email, password}
      ▼
  api/register.php ──► Guarda usuario + auditoría
      │
[index.html]
      │  POST {email, password}
      ▼
  api/login.php ──► Verifica bcrypt
                ──► Genera OTP + guarda en otp_codes
                ──► Envía correo (PHPMailer / Gmail)
                ──► Guarda pending_user_id en sesión
      │
[verify_otp.html]
      │  POST {otp_code}
      ▼
  api/verify_otp.php ──► Compara con hash_equals()
                     ──► Marca used = 1
                     ──► session_regenerate_id()
                     ──► $_SESSION['user_id'] = ✅
      │
[dashboard.html] ──► GET api/dashboard.php (cookie sesión)
```

---

## ⚙️ Configuración Rápida

**Solo hay 2 archivos que tocar antes de usar el sistema:**

**`config/database.php`**
```php
define('DB_USER', 'root');    // usuario MySQL (root en XAMPP)
define('DB_PASS', '');        // contraseña (vacía por defecto)
```

**`config/mailer.php`**
```php
define('SMTP_USER', 'tu@gmail.com');
define('SMTP_PASS', 'xxxx xxxx xxxx xxxx');  // Contraseña de Aplicación de Google
define('SMTP_FROM', 'tu@gmail.com');
```

> La **Contraseña de Aplicación** se genera en:  
> Google Account → Seguridad → Verificación en 2 pasos → Contraseñas de aplicación

---

## 🚀 Pasos para Ejecutar

```
1. Copiar Tarea1_PHP/ → C:\xampp\htdocs\Tarea1_PHP\
2. Abrir phpMyAdmin → pestaña SQL → pegar schema.sql → Continuar
3. Editar config/database.php y config/mailer.php
4. XAMPP: iniciar Apache y MySQL
5. Abrir http://localhost/Tarea1_PHP/
```

---

## 🧑‍💻 Información del Proyecto

| Campo | Detalle |
|---|---|
| Materia | Seguridad en Tecnologías de la Información |
| Stack | PHP 8+ · MySQL (InnoDB) · PHPMailer · HTML/CSS/JS Vanilla |
| Patrón | MVC simplificado — config / includes / api / frontend |
| Fecha | Febrero 2026 |
