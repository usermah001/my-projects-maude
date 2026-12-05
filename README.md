# Maude International School Academy – School Portal

PHP 8.1+ / MySQL school portal starter, styled to follow the supplied blue-and-white reference board.

## Included
- Public homepage with latest announcements
- Separate student, staff and admin login screens
- Role-based student, teacher and admin portals
- Student results, fees, comments, announcements and profile
- Teacher subjects, score entry and AI-assisted subject/principal comments
- Admin student/staff management, result review/publishing, fee records, announcements and revenue overview
- Remita invoice creation + server-side RRR verification integration points
- OpenAI Responses API integration for draft comments
- SQL schema, sample accounts, configuration template and setup instructions

## Requirements
- PHP 8.1+ with `pdo_mysql`, `curl`, `openssl`, `mbstring` enabled
- MySQL 8+ or MariaDB 10.5+
- Apache (XAMPP/WAMP/LAMP) or PHP built-in server for local testing

## Install on XAMPP
1. Extract this folder into `C:\xampp\htdocs\` (or your web root).
2. Create a MySQL database named `maude_school` using phpMyAdmin.
3. Import `database/schema.sql`.
4. Copy `.env.example` to `.env` and update database values. Keep `.env` private; never upload it to public GitHub.
5. Open `http://localhost/Maude-International-School-Academy/setup.php` once. It creates the first administrator. Delete or rename `setup.php` after successful setup.
6. Open `http://localhost/Maude-International-School-Academy/`.

## First administrator
There is no preconfigured administrator username or password. Open `http://localhost/Maude-International-School-Academy/setup.php`, enter the administrator full name, choose your own username, and create a strong password of at least 12 characters. Then sign in at `http://localhost/Maude-International-School-Academy/admin-login.php`. Delete `setup.php` immediately after the account is created.

## API setup
### OpenAI
1. Create/sign in to an OpenAI developer platform account: https://platform.openai.com/api-keys
2. Create an API key and add it to `.env` as `OPENAI_API_KEY=...`.
3. Set `OPENAI_MODEL` to a model available to your account. The key is called only from PHP on the server; never put it in JavaScript.
4. AI comments are drafts. A teacher/admin must review and approve them before publication. AI output is not an official decision.

Official guide: https://developers.openai.com/api/docs/quickstart

### Remita
1. Register the school as a merchant/biller with Remita and request access to the payment gateway / invoice generation product.
2. Use Remita's developer documentation: https://api.remita.net/ and https://devs.remita.net/.
3. Obtain the merchant ID, service type ID and API key for the school's approved service. Request test credentials first; production credentials follow Remita's KYC/UAT/activation process.
4. Put the credentials in `.env`: `REMITA_MERCHANT_ID`, `REMITA_SERVICE_TYPE_ID`, `REMITA_API_KEY`, and `REMITA_ENV=demo`.
5. Confirm the correct environment URLs and integration mode with Remita before go-live. This project uses the documented first-generation RRR invoice flow and server-side status verification. Remita can change endpoints or merchant-specific requirements.
6. Test using Remita-issued test credentials. Do not accept a browser redirect as proof of payment. The application verifies the RRR on the server and only then records payment.

The code defaults to demo URLs. Set `REMITA_ENV=live` only after Remita has approved the merchant and supplied live credentials. Never put secret credentials in the frontend.

## Important operational notes
- Demo student/staff records can be created from the admin portal. Create a school session, class, student, staff member and subject before entering results.
- Results are hidden until the student's fee balance for the active session/term is zero and the admin publishes the result.
- The sample app is a foundation for deployment, not a substitute for a security review, Remita UAT, privacy review, backups, or school policy approval.
- Configure HTTPS, strong passwords, database backups, mail transport, CSRF/session settings and rate limiting before production.
- PHPMailer is optional and not bundled. If you want email delivery, install it with Composer (`composer require phpmailer/phpmailer`) and configure SMTP in `.env`.

## Main folders
- `app/` – configuration, auth, helpers, integrations
- `public/` – styles, scripts and temporary crest
- `student/`, `staff/`, `admin/` – role-specific screens/actions
- `database/schema.sql` – schema and initial sample academic setup
- `storage/` – private uploads/logs (deny web access in production)
