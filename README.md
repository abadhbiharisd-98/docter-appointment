# 🏥 Doctor's Appointment Management System

> Production-ready Doctor's Appointment Management System containerized with Docker for **Render** and integrated with **Aiven Cloud MySQL** via secure SSL.

---

## 🚀 Quick Access & Credentials

| Resource | Path / URL |
| :--- | :--- |
| **Website Home** | `https://<your-render-subdomain>.onrender.com/` |
| **Admin Panel** | `https://<your-render-subdomain>.onrender.com/admin/login.php` |
| **1-Click DB Setup & Health** | `https://<your-render-subdomain>.onrender.com/db_setup.php` |

### 🔐 Default Login Credentials

* **Administrator:**
  * **Username:** `admin`
  * **Password:** `admin123`
* **Doctors (Sample):**
  * `jsmith@sample.com` / `jsmith123`
  * `cblake@sample.com` / `blake123`
* **Patient (Sample):**
  * `gwilson@sample.com` / `admin123`

---

## 🌐 Aiven Cloud MySQL Setup & Environment Variables

Aiven MySQL strictly enforces SSL encryption (`require_secure_transport=ON`) and operates on custom 5-digit ports. Configure the following environment variables in your **Render Web Service** dashboard:

| Environment Variable | Example Value | Description |
| :--- | :--- | :--- |
| `DB_SERVER` | `mysql-xxxx.aivencloud.com` | Aiven MySQL Hostname / Service URI host |
| `DB_PORT` | `26284` | Aiven 5-digit custom port |
| `DB_USERNAME` | `avnadmin` | Aiven MySQL Master User |
| `DB_PASSWORD` | `AVNS_xxxxxxxxxxxx` | Aiven MySQL Master Password |
| `DB_NAME` | `defaultdb` | Target database name |
| `DB_SSL` | `true` | Enables `MYSQLI_CLIENT_SSL` flag |
| `PORT` | `10000` | Port assigned by Render (handled dynamically) |

> 💡 **Tip:** You can also pass the full URI via `DATABASE_URL` or `MYSQL_URL` (e.g. `mysql://avnadmin:pass@host:26284/defaultdb?ssl-mode=REQUIRED`).

---

## ⚡ 1-Click Database Setup (`db_setup.php`)

This project includes a dedicated web-based diagnostic and installer utility at **`/db_setup.php`**:

1. **Live Health Check:** Verifies PHP 8.2 runtime, OpenSSL, and establishes an SSL handshake with Aiven Cloud MySQL.
2. **1-Click SQL Import:** Parses `database/doctors_appointment_db.sql` with foreign key checks safely disabled, creates all 7 tables, seeds medical specialties, and registers the administrator.
3. **Admin Verification:** Confirms database integrity and provides direct one-click buttons to access the Admin Panel or Website.

---

## 🛠️ Key Compatibility & Infrastructure Fixes

### 1. PHP 8.2 Compatibility
* Replaced outdated procedural connection logic with robust `mysqli_init()` + `real_connect()` handling.
* Wrapped all database queries with `if ($qry && $qry instanceof mysqli_result)` and safe null checks to eliminate fatal crashes on empty tables.
* Resolved class property initialization restrictions in `admin_class.php`.
* Fixed unclosed quote syntax in `admin_class.php` doctor registration queries.

### 2. Render Reverse Proxy & Port 10000 Fix (CRITICAL)
* **Problem:** Apache's default directory redirects attach the internal container port (`:10000`), making Render public URLs hang or fail with `ERR_CONNECTION_TIMED_OUT`.
* **Solution:**
  * Configured `UseCanonicalName Off`, `UseCanonicalPhysicalPort Off`, and `ServerName localhost` in Apache.
  * Added smart `.htaccess` rewrite rules that strip `:10000` from public redirects.
  * Enforced direct file routing (`admin/login.php`, `admin/index.php`) across application redirects.
  * Dynamically bound Apache to Render's `$PORT` in `start.sh`.

### 3. File Safety & Integrity
* Original files are fully preserved with `.original` extension backups prior to any modifications.

---

## 🚢 Render Deployment Guide

### Option 1: Automatic Blueprint (Recommended)
1. Fork or push this repository to GitHub: `https://github.com/abadhbiharisd-98/docter-appointment`
2. Open [Render Dashboard](https://dashboard.render.com/) -> **New** -> **Blueprint**.
3. Connect this repository. Render will automatically detect `render.yaml`.
4. Enter your Aiven MySQL credentials (`DB_SERVER`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, `DB_NAME`).
5. Click **Apply**.
6. Once deployed, open `https://<your-service>.onrender.com/db_setup.php` and click **1-Click Import Database**.

### Option 2: Manual Web Service
1. **New** -> **Web Service** -> Connect GitHub repo.
2. **Environment:** Docker
3. **Region:** Oregon (or closest to your Aiven MySQL cluster)
4. **Environment Variables:**
   * `DB_SERVER` = Your Aiven Host
   * `DB_PORT` = Your Aiven Port (e.g. 26284)
   * `DB_USERNAME` = `avnadmin`
   * `DB_PASSWORD` = Your Aiven Password
   * `DB_NAME` = `defaultdb`
   * `DB_SSL` = `true`
5. Click **Deploy Web Service**.

---

## 🐳 Local Docker Testing

```bash
# Build Docker image
docker build -t doctors-appointment .

# Run container with environment variables
docker run -p 10000:10000 \
  -e DB_SERVER="mysql-xxxx.aivencloud.com" \
  -e DB_PORT="26284" \
  -e DB_USERNAME="avnadmin" \
  -e DB_PASSWORD="your-password" \
  -e DB_NAME="defaultdb" \
  -e DB_SSL="true" \
  doctors-appointment
```

Visit `http://localhost:10000/` in your browser.

---

## 📂 Project Structure

```text
├── Dockerfile                  # Production Docker container definition (PHP 8.2 Apache)
├── start.sh                    # Dynamic port binding & Apache reverse proxy startup script
├── .htaccess                   # Port-stripping & security rewrite rules
├── render.yaml                 # Render infrastructure-as-code blueprint
├── db_setup.php                # 1-Click visual Aiven MySQL importer & diagnostic tool
├── index.php                   # Public patient landing & booking portal
├── login.php                   # Patient login modal
├── signup.php                  # Patient account registration
├── doctors.php                 # Browse doctors & filter by specialty
├── home.php                    # Featured specialties & quick booking
├── set_appointment.php         # Schedule doctor appointments
├── view_doctor_schedule.php    # Doctor availability schedule modal
├── admin/                      # Administration control panel
│   ├── index.php               # Admin dashboard router
│   ├── login.php               # Admin authentication screen
│   ├── admin_class.php         # Core business logic & PHP 8.2 Action handler
│   ├── ajax.php                # Asynchronous API router
│   ├── db_connect.php          # SSL-enabled Aiven MySQL connection handler
│   ├── appointments.php        # Appointment management & status updating
│   ├── doctors.php             # Doctor profile & specialty management
│   ├── categories.php          # Medical specialty manager
│   ├── users.php               # User role & account management
│   ├── site_settings.php       # System title, contact & about settings
│   └── navbar.php              # Sidebar navigation
├── database/
│   └── doctors_appointment_db.sql # Full database schema & seed data
└── assets/                     # CSS, JS, Bootstrap, and media assets
```
