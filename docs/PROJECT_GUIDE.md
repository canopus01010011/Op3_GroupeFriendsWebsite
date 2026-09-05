# OP3 Project Guide

## 1. Purpose and scope

OP3 is a small community platform for a fixed group of members. It provides authenticated access to entertainment catalogues, suggestions, voting, photos, profiles, games, and direct or general chat. The application is intentionally conventional: PHP renders pages and handles form actions, JavaScript adds interactive controls, MySQL stores structured data, and the filesystem stores user media.

This guide is written for a developer taking ownership of the repository. It documents behavior visible in the source as of the publication cleanup. It does not invent a database schema that is not present in the repository.

## 2. User-facing features

### Authentication and navigation

- Login is handled by `index.php`; logout is handled by `logout.php`.
- Authenticated pages use a server-side session and redirect unauthenticated visitors.
- The navigation links the home page, catalogues, suggestions, album, games, anime, movies, books, about page, and chat.
- Profiles expose profile information and profile-picture upload/update flows.

### Catalogues

Anime, books, movies, and games each have a page, create action, edit action, and delete action. Pages read from MySQL and escape values before rendering. Game score helpers are exposed by `getGame.php` and `getScores.php`.

### Suggestions and voting

Members can submit suggestions and vote on them. The relevant pages and actions are `suggestionsPage.php`, `addSuggestion.php`, `deleteSuggestion.php`, and `vote.php`. State-changing requests must include the session CSRF token.

### Album and profiles

`albumPage.php` displays member photos. `uploadPhoto.php` and `deletePhoto.php` manage album media. `uploadProfile.php`, `updateProfile.php`, `editProfile.php`, and `profilePage.php` manage profile data and profile images. Uploaded content is runtime data and is excluded from Git.

### Decision wheel

`decisionWheel.php` provides the interactive wheel page. It is primarily browser-side behavior and uses the static assets associated with the page.

### Chat

The supported chat entry point is `messages/index.php`. It provides:

- a general conversation and private conversations;
- polling-based message refresh and last-seen status;
- message editing and deletion;
- replies and emoji reactions;
- image, video, audio, and generic file messages;
- browser voice-note recording through `MediaRecorder`;
- GIF search through the optional public GIPHY API key;
- built-in and user-created stickers;
- a soundboard with uploaded or recorded clips;
- conversation folders for saving supported message attachments.

The chat browser code is `messages/ch0at.js`. The server endpoints live beside it in `messages/`. The chat does not require a WebSocket service.

## 3. Repository map

| Path | Role |
|---|---|
| `index.php` | Login page and login POST handler |
| `*Page.php` | Server-rendered feature pages |
| `add*.php`, `edit*.php`, `delete*.php` | Catalogue and content mutations |
| `includes/env.php` | Minimal `.env` loader |
| `includes/security.php` | Sessions, CSRF, validation, rate limits, upload helpers, security logging |
| `config.php` | MySQL connection using `.env` values |
| `messages/` | Maintained chat page, scripts, styles, and endpoints |
| `uploads/`, `uploades/`, `profiles/`, `sounds/`, `stickers/` | Runtime media directories |
| `rate_limits/` | Runtime rate-limit JSON files |
| `docs/` | Architecture and this handoff guide |
| `.env.example` | Safe configuration template, never a live configuration |
| `.gitignore`, `.htaccess`, `.gitattributes` | Publication and web-server boundaries |

## 4. Runtime model

1. A visitor submits credentials to `index.php`.
2. The security helper starts a strict session and the login handler verifies a password hash from `users`.
3. Protected pages check the session before loading data.
4. Forms submit to PHP actions; JavaScript uses `fetch()` for chat and interactive controls.
5. State-changing requests carry a CSRF token and are validated before database or filesystem changes.
6. SQL uses prepared statements in the main application paths.
7. HTML output is escaped at the rendering boundary.
8. User media is written to ignored runtime directories and served through protected paths.

## 5. Installation

### Prerequisites

- PHP 8.0 or newer.
- PHP extensions: `mysqli`, `fileinfo`, sessions, and normal upload support.
- MySQL 8 or MariaDB.
- Apache with `.htaccess` support, or equivalent web-server rules.
- HTTPS outside local development.
- A modern browser with Fetch and MediaRecorder support for the full chat feature set.

### Steps

1. Clone the repository into a web-server document root.
2. Create an empty database and a dedicated application user with only the required privileges.
3. Copy `.env.example` to `.env`.
4. Set `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, and `DB_NAME`.
5. Set `APP_DEBUG=false` for any shared or production environment.
6. Set `GIPHY_API_KEY` only when GIF search is desired. It is a client-visible key; use a restricted key and monitor quota.
7. Import a reviewed schema from the project owner. No schema dump is included intentionally.
8. Give the web process write access only to runtime directories: `uploads/`, `uploades/`, `profiles/`, `sounds/`, `stickers/`, and `rate_limits/`.
9. Ensure PHP files, `.env`, and the repository itself are not writable by the web process.
10. Open `http(s)://host/index.php` and create or provision test accounts.

## 6. Configuration reference

| Variable | Required | Meaning |
|---|---:|---|
| `DB_HOST` | yes | MySQL host |
| `DB_USERNAME` | yes | Application database user |
| `DB_PASSWORD` | yes | Application database password |
| `DB_NAME` | yes | Database name |
| `GIPHY_API_KEY` | no | Public browser-side GIF API key; empty disables GIF search |
| `RATE_LIMIT_MAX_ATTEMPTS` | no | Login/rate-limit threshold |
| `RATE_LIMIT_TIME_WINDOW` | no | Rate-limit window in seconds |
| `MAX_FILE_SIZE` | no | Application upload size limit |
| `ALLOWED_IMAGE_TYPES` | no | Allowed image MIME list |
| `ALLOWED_DOCUMENT_TYPES` | no | Allowed document MIME list |
| `APP_DEBUG` | no | Development diagnostics; must be `false` in production |

## 7. Database contract

The code expects tables for users, anime, books, movies, games, suggestions, votes, photos, messages, conversations and membership, message reactions, meme sounds, stickers or sticker ownership, wheels, and chat folders/items. A reviewed baseline is provided in [database/schema.sql](../database/schema.sql). Treat the deployment schema as a separately versioned artifact and review it before changing queries.

Legacy game score column names remain in code for compatibility with existing data. Rename them only as part of a deliberate database migration.

## 8. Manual acceptance test

Run this against a disposable database and non-production media directories:

1. Log in with two test members and verify logout.
2. Create, edit, and delete one item in each catalogue.
3. Add a suggestion and cast/remove a vote.
4. Upload and delete a test album image and profile image.
5. Open general chat, send text, image, audio, and generic file messages.
6. Open a private conversation and verify replies, edits, deletion, reactions, and last-seen updates.
7. Open GIFs with and without a GIPHY key.
8. Create a sticker and a sound, then send each through the picker.
9. Create a folder, save a supported attachment, open the folder, and remove the item.
10. Verify unauthenticated requests are rejected and `.env` cannot be downloaded.

## 9. Troubleshooting

| Symptom | Checks |
|---|---|
| Configuration error | Confirm `.env` exists, has all four database values, and is readable by PHP. |
| Login always fails | Check the `users` schema, password hashes, session storage, and HTTPS/cookie settings. |
| Upload fails | Check MIME/size limits, PHP upload settings, directory permissions, and the target runtime directory. |
| Chat does not load | Open the browser console, inspect `messages/load_messages.php`, verify the session, CSRF token, and conversation tables. |
| Sounds or stickers are empty | Confirm the maintained `messages/` endpoints, runtime directories, and database rows. |
| GIF search is unavailable | Set `GIPHY_API_KEY`, check browser network policy, and verify the key quota. |
| Production errors are hidden | Read the server/PHP logs; keep `APP_DEBUG=false` and never enable it publicly. |

## 10. Release and maintenance

Before every release, review the staged file list, run syntax checks, run the manual acceptance test, back up the database outside the repository, and rotate any credential that may have appeared in local files. Keep user media and rate-limit state outside Git. Changes to security helpers, upload validation, authentication, or database queries require a focused review.

The project has no declared license. Add one before public distribution and verify the rights to every bundled image, font, sound, and external-service integration.