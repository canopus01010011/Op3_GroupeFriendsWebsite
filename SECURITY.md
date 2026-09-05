# Security and Publication Checklist

## Before the first push

1. Copy `.env.example` to `.env` locally and fill in local or deployment-only values.
2. Confirm `.env`, `uploads/`, `uploades/`, `profiles/`, `sounds/`, `stickers/user_*`, `rate_limits/`, and logs are ignored.
3. Run `git status --ignored` and inspect the staged file list before committing.
4. Search the staged diff for passwords, tokens, private emails, IP addresses, and personal media.
5. Rotate any credential that was previously stored in the old local `.env` file. Treat it as compromised.

## Runtime controls already present

- Prepared SQL statements are used throughout the main data paths.
- Session cookies are configured as HTTP-only, secure, SameSite Strict, and strict-mode sessions.
- CSRF tokens protect state-changing requests.
- File uploads use size and MIME checks in the upload handlers.
- Rate-limit state is stored outside the public source and ignored by Git.
- `.htaccess` disables directory listing and blocks dotfiles and common log/archive extensions.
- User-visible output is generally escaped with `htmlspecialchars()`.

## Deployment requirements

- Use HTTPS. `session.cookie_secure` intentionally requires HTTPS.
- Set `APP_DEBUG=false` in production.
- Keep `.env` outside public version control and use a unique database password.
- Configure the web server so `.env`, logs, uploads metadata, and backups cannot be downloaded.
- Review file permissions: the web process needs write access only to upload/runtime directories.
- Configure a database backup policy outside this repository.
- Review all bundled images and audio before publishing; this repository ignores user-generated media but cannot determine ownership of existing static assets automatically.

## Known publication notes

- GIPHY keys are client-side values and are therefore public. The application reads `GIPHY_API_KEY` from local environment configuration and disables GIF search when it is empty. Use a restricted key and monitor its quota.
- Legacy game database columns contain neutralized historical identifiers in code because changing them would require a database migration. Their visible labels are now generic member labels.
- This project has no automated test suite or database migration system in the repository. Perform a manual smoke test against a disposable database before production deployment.
