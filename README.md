# OP3 Community Web App

OP3 is a server-rendered PHP/MySQL community application. It combines media catalogues, voting, profiles, an album, a decision wheel, and a private/general messaging system in one small web application.

The complete project guide is in [docs/PROJECT_GUIDE.md](docs/PROJECT_GUIDE.md). It covers the feature set, code map, request flows, data model, setup, operations, troubleshooting, and smoke testing. The UML diagrams and ownership boundaries are in [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md). The importable database contract is [database/schema.sql](database/schema.sql).

## Quick start

1. Install PHP 8+, MySQL or MariaDB, Apache, and the PHP `mysqli`, `fileinfo`, and session extensions.
2. Create a database and a least-privilege database user.
3. Copy `.env.example` to `.env` and set the database values.
4. Import [database/schema.sql](database/schema.sql) into the new database, then review it against your deployment data.
5. Point Apache at the project directory and open `index.php` through HTTP. Do not use a static preview.
6. Use `messages/index.php` for the maintained chat implementation.

```text
copy .env.example .env
php -l index.php
```

The application writes only to runtime directories such as `uploads/`, `profiles/`, `sounds/`, `stickers/`, and `rate_limits/`. Those directories are protected by `.gitignore` and placeholder files so local content is never pushed accidentally.

Before publishing or deploying, read [SECURITY.md](SECURITY.md). Never commit `.env`, credentials, database dumps, logs, runtime JSON, or user media.

## Project status

There is no automated test suite or migration system in this repository. A disposable database and the manual smoke test in the project guide are required before a production release. No license is declared; review the ownership of bundled images and media before making the repository public.
