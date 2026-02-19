# ⚡ EJECUTAR.md — Guía Rápida de Inicio

> Sigue estos pasos **en orden** para que el proyecto arranque correctamente.

---

## ✅ Requisitos Previos

Antes de empezar, asegúrate de tener instalado:

- [ ] **XAMPP** (Apache + MySQL) → [descargar](https://www.apachefriends.org/es/index.html)
- [ ] **PHP 8.0+** (incluido en XAMPP)
- [ ] **MySQL 5.7+** (incluido en XAMPP)
- [ ] Una cuenta de **Gmail** con verificación en 2 pasos activada
- [ ] Acceso a **phpMyAdmin** → `http://localhost/phpmyadmin` (incluido en XAMPP)

---

## 🚀 Pasos para Arrancar el Proyecto

### Paso 1 — Copiar el proyecto a XAMPP

```
C:\xampp\htdocs\Tarea1_PHP\
```

Copia **toda** la carpeta `Tarea1_PHP` dentro de `htdocs`.

---

### Paso 2 — Importar la Base de Datos con phpMyAdmin

1. Abre `http://localhost/phpmyadmin` en tu navegador.
2. Haz clic en la pestaña **SQL** en la barra superior.
3. Copia el **contenido completo** del archivo `database/schema.sql` y pégalo en el campo de texto.
4. Haz clic en **Continuar**.

Resultado esperado: base de datos `otp_auth` con 3 tablas creadas.

---

### Paso 3 — Editar credenciales de BD

Abre `config/database.php`:

```php
define('DB_USER', 'root');   // Tu usuario MySQL
define('DB_PASS', '');       // Tu contraseña (en XAMPP suele ser vacía)
```

---

### Paso 4 — Configurar Gmail (contraseña de aplicación)

1. Entra a → [https://myaccount.google.com/apppasswords](https://myaccount.google.com/apppasswords)
2. Nombre: `OTP Auth` → clic en **Crear**
3. Copia la clave de 16 caracteres generada

Abre `config/mailer.php`:

```php
define('SMTP_USER', 'TU_EMAIL@gmail.com');
define('SMTP_PASS', 'XXXX XXXX XXXX XXXX');  // ← pega aquí la clave
define('SMTP_FROM', 'TU_EMAIL@gmail.com');
```

---

### Paso 5 — Iniciar XAMPP

1. Abre el **Panel de Control de XAMPP**.
2. Haz clic en **Start** junto a **Apache**.
3. Haz clic en **Start** junto a **MySQL**.
4. Ambos deben aparecer en **verde**.

---

### Paso 6 — Abrir en el navegador

```
http://localhost/Tarea1_PHP/
```

---

## 🧪 Verificación Rápida (Checklist)

```
[ ] La BD 'otp_auth' existe y tiene 3 tablas
[ ] config/database.php tiene las credenciales correctas
[ ] config/mailer.php tiene el Gmail y App Password correctos
[ ] Apache y MySQL están corriendo en XAMPP
[ ] lib/PHPMailer/ contiene PHPMailer.php, SMTP.php y Exception.php
```

---

## 🗺️ URLs del Sistema

| Página | URL |
|--------|-----|
| Login | `http://localhost/Tarea1_PHP/index.html` |
| Registro | `http://localhost/Tarea1_PHP/register.html` |
| Verificar OTP | `http://localhost/Tarea1_PHP/verify_otp.html` |
| Dashboard | `http://localhost/Tarea1_PHP/dashboard.html` |

---

## ❗ Errores Frecuentes al Arrancar

| Error | Solución |
|-------|----------|
| Puerto 80 en uso | En XAMPP → Config Apache → cambia a puerto `8080` |
| Puerto 3306 en uso | MySQL → Config → cambia a `3307` y actualiza `DB_PORT` |
| `No se puede enviar el correo` | Verifica que el App Password sea correcto y Gmail tenga 2FA |
| Página en blanco | Revisa errores PHP en `C:\xampp\php\logs\php_error_log` |
| `Access denied for user 'root'` | Verifica la contraseña en `config/database.php` |

---

## 🔄 Flujo de Prueba Completo

```
1. Ir a /register.html → registrar usuario
2. Ir a /index.html → iniciar sesión con ese usuario
3. Revisar el correo → copiar el código OTP de 6 dígitos
4. Ir a /verify_otp.html → ingresar el código OTP
5. Automáticamente redirige a /dashboard.html
6. En dashboard → clic en "Cerrar Sesión"
7. Verificar en phpMyAdmin → tabla `audit_logs` → debe tener 3 filas
```
