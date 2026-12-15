# EstateHub — Real Estate / Property System (PHP 8 + MySQL)

A complete property listing web app with three roles: **Agent**, **Owner** and **Buyer**.

## 1. Requirements
- PHP 8.1+ with the `pdo_mysql` and `gd` extensions
- MySQL 8 / MariaDB 10.6+
- Any PHP server (XAMPP, WAMP, Laragon, or PHP's built-in server)

## 2. Database setup (simple steps)
1. Start MySQL.
2. Open phpMyAdmin (or a terminal) and import `database/schema.sql`.
   It creates the database `estatehub`, all tables and sample data.
   In phpMyAdmin: **Import → choose database/schema.sql → Go**.
3. Copy `config/.env.example` to `config/.env` and set your MySQL username/password.

## 3. Run the app
Option A (built-in server):
```
php -S localhost:8000
```
Then open http://localhost:8000

Option B (XAMPP): put the folder in `htdocs/estatehub` and open
http://localhost/estatehub/

> The uploaded `uploads/` folder must be writable by PHP (it is created automatically).

## 4. Default test accounts (password for all: `Password123!`)
| Role  | Email              |
|-------|--------------------|
| Agent | agent@estatehub.test |
| Owner | owner@estatehub.test |
| Buyer | buyer@estatehub.test |

## 5. Feature walkthrough
- **Home** (`index.php`): hero + quick search, featured listings.
- **Search** (`properties.php`): filters for city, price range, size range, type, purpose, bedrooms — combined with AND logic, paginated.
- **Property detail** (`property.php`): photo gallery, full details, inquiry form (guests allowed), visit request for buyers.
- **Login / Register** (`login.php`, `register.php`): bcrypt-hashed passwords, sessions, role choice at registration.
- **Dashboard** (`dashboard.php`): role-specific stat cards + inquiry/visit status chart.
- **My listings** (`my_properties.php`): add / edit / delete properties, upload photos, set primary photo, delete photos.
- **Inquiries** (`inquiries.php`): agents/owners manage inquiries on their listings (status: new / contacted / closed); buyers see inquiries they sent. Search included.
- **Visits** (`visits.php`): buyers request visits; agents/owners confirm, reschedule or cancel. Search included.
- **Report** (`report.php`): date-range printable report with a Print button.

## 6. Security notes
- All queries use PDO prepared statements.
- All output is escaped (`e()` helper) to prevent XSS.
- CSRF tokens on every POST form.
- Uploads validated by real MIME type and size; thumbnails generated with GD.
- Server-side ownership checks on every edit/delete (users only access their own data).

## 7. Static demo
`index.html` is a browser-only demo of the same UI with sample data (localStorage) so the app can be previewed without PHP. The PHP files are the real application.