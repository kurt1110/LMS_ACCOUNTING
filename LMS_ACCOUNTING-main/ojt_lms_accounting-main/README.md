# LMS & Accounting System

Maikling gabay para patakbuhin ang project sa XAMPP.

## Para simulan

1. Buksan ang **XAMPP Control Panel** at i-start ang **Apache** at **MySQL**.
2. Siguraduhing nasa `.env` ang tamang database settings:

   ```env
   DB_HOST=127.0.0.1
   DB_NAME=lms_accounting
   DB_USER=root
   DB_PASS=
   SESSION_TIMEOUT=1800
   ```

3. Buksan ang project sa terminal at patakbuhin:

   ```powershell
   C:\xampp\php\php.exe -S 127.0.0.1:8000 router.php
   ```

4. Buksan ang browser sa <http://127.0.0.1:8000/>.
5. Mag-sign in gamit ang kasalukuyang Super Admin account.

## Mahalagang paalala

- May database at tables na ang XAMPP database na `lms_accounting`. **Huwag i-import ulit ang `database/schema.sql`** sa kasalukuyang database.
- Fresh installation lang ginagamit ang `database/schema.sql`.
- Para sa kasalukuyang database, patakbuhin nang isang beses ang mga migration:

  ```powershell
  & 'C:\xampp\mysql\bin\mysql.exe' -u root lms_accounting -e (Get-Content 'database\migrations\20261130_add_user_profile_picture.sql' -Raw)
  & 'C:\xampp\mysql\bin\mysql.exe' -u root lms_accounting -e (Get-Content 'database\migrations\20261130_add_client_branding.sql' -Raw)
  ```

- Kung wala pang Super Admin sa bagong database, gumawa nito nang isang beses:

  ```powershell
  C:\xampp\php\php.exe scripts\create_super_admin.php
  ```

- Huwag i-share o i-commit ang `.env`; nandito ang database credentials.
- Ang `portal.php` na ang application entry point. Sa XAMPP Apache, siguraduhing pinapahintulutan ang `.htaccess` at naka-enable ang `mod_rewrite`; ito ang nagse-set ng `portal.php` bilang default page at humaharang sa direktang web access sa internal project folders.
- Ang pagpapalit ng entry filename ay hindi kapalit ng authentication. Huwag i-publish ang development server; gumamit ng Apache/XAMPP configuration para sa production.

## Pag-setup ng bagong kumpanya

1. Mag-login bilang **Super Admin**.
2. Sa **Client Companies**, idagdag ang kumpanyang bumili ng website.
3. Sa **System Settings → Client module access**, piliin ang kumpanya at i-enable ang **LMS**, **Accounting**, o pareho.
4. Sa **Users & Roles**, gumawa ng account para sa kumpanyang admin at italaga ito sa tamang kumpanya.

Si Super Admin lang ang puwedeng magbago ng LMS/Accounting access. Nakalagay sa **Audit Logs** ang mga pagbabago.

## Security checks

- Gumagamit ang session cookie ng `HttpOnly`, `SameSite=Lax`, at `Secure` kapag HTTPS ang koneksyon.
- Tinatanggihan ng server ang maling company field lengths, invalid na `MM-DD` fiscal date, at malformed na trial expiration.
- Nililinis ang login-attempt records na lampas 24 oras tuwing may bagong failed login attempt.
