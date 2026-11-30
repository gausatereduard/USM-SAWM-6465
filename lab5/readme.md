# Universitatea de Stat din Moldova

## Course: Securitatea Aplicaţiilor Web și Mobile

Student: `Gausater Eduard` · Group: `I2402(ru)` · Speciality: `Informatica`

### Lab 5 — Access control for a PHP application

I replaced the shared restricted page with separate workspaces for administrators and managers. Public registration always creates a manager. The server checks the session before opening a workspace and checks the required permission before acting on an account.

| Visitor | Access |
|---|---|
| Signed out | Home page, registration and login. A restricted page redirects to login. |
| Manager | Reports (`reports.view`) and their own profile (`profile.update`). Changing a password requires the current password. |
| Administrator | Account list (`users.view`), editing (`users.update`) and deletion (`users.delete`). An administrator cannot delete their own account or remove their own administrator role. |

A signed-in user without the required role or permission gets HTTP 403. The [access checks](helper/auth.helper.php) run even when a page is opened directly. Login, registration, profile changes and administrative edits check a CSRF token; deletion also requires POST. Logout in this version does not require POST.

#### What happens to an existing session

Login regenerates the session ID, reads permissions from `role_permissions` and creates a record in SQLite. The [session check](helper/session.helper.php) enforces a 30-minute idle timeout and an eight-hour maximum lifetime. Cookies are `HttpOnly` and `SameSite=Lax`, with `Secure` added under HTTPS. Logout removes the session record. A password change revokes the affected account's other sessions. A role-only edit does not refresh another user's active session, so its cached permissions can remain until the session ends.

#### Local setup and verification

The lab uses PHP 8.1+ with `pdo_sqlite` and no Composer dependencies. From a working copy of `lab5`, `php -S localhost:8000` starts the local site. On first setup, the application seeds two demo accounts. When it rebuilds an older `users` table, it skips rows without a recognised password-hash prefix. Only the exact role `administrator` keeps administrator access; the old `admin` spelling becomes `manager`.

I checked the role mapping, page guards and session handling in the source. The recorded guest, manager and administrator checks on a database copy apply to the [combined Labs 6–7](../lab6-7/readme.md); I did not repeat them against this version.
