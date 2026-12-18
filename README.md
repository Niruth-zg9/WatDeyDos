# Temple Management System (PHP + MySQL)

## Quick Setup in VS Code + XAMPP / Laragon
1. Extract this folder into your web server root:
   - XAMPP: `C:/xampp/htdocs/temple-system/`
   - Laragon: `C:/laragon/www/temple-system/`
2. Open the folder in **VS Code**.
3. Open **phpMyAdmin** and import `database.sql`.
4. Update `DB_USER` and `DB_PASS` in `config/db.php` if your MySQL server uses a password.
5. Visit `http://localhost/temple-system/index.html`.
6. Log in with:
   - **Username:** `admin`
   - **Password:** `password`
   - Change this password immediately after first login.
