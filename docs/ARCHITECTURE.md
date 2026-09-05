# OP3 Architecture

This document describes the boundaries an engineer needs when modifying or deploying OP3. The maintained chat implementation is under `messages/`; root-level chat copies were removed during repository preparation.

## Runtime flow

The application is a server-rendered PHP site. Browser pages submit forms or use `fetch()` to PHP endpoints. Endpoints open a MySQL connection through `config.php`, use helpers from `includes/security.php`, and return HTML, JSON, or redirects.

```mermaid
flowchart LR
    Browser[Web browser] --> Pages[PHP pages]
    Browser --> JS[Page JavaScript]
    JS --> Endpoints[PHP AJAX endpoints]
    Pages --> Security[includes/security.php]
    Endpoints --> Security
    Pages --> Config[config.php]
    Endpoints --> Config
    Config --> Env[.env local only]
    Config --> DB[(MySQL database)]
    Endpoints --> Storage[Ignored uploads / profiles / sounds / stickers]
```

## Main modules

| Area | Entry points | Responsibility |
|---|---|---|
| Authentication | `index.php`, `logout.php` | Login and session lifecycle |
| Catalogues | `animePage.php`, `booksPage.php`, `moviePage.php`, `gamesPage.php` | Display and manage content |
| Social features | `suggestionsPage.php`, `vote.php`, `albumPage.php` | Suggestions, votes, and photos |
| Chat | `messages/index.php`, `messages/ch0at.js` | General/private chat, replies, reactions, files, GIFs, stickers, sounds, folders |
| Security | `includes/security.php`, `includes/env.php`, `.htaccess` | CSRF, sessions, rate limits, input checks, environment loading |

`messages/` is the only maintained chat implementation. Its JavaScript uses polling rather than a WebSocket server: messages refresh every few seconds and presence is updated separately.

## Catalogue request flow

```mermaid
sequenceDiagram
    actor Member
    participant Page as Catalogue page
    participant Action as add/edit/delete endpoint
    participant Guard as security.php
    participant DB as MySQL

    Member->>Page: Submit a catalogue form
    Page->>Action: POST form data + CSRF token
    Action->>Guard: Start session and validate request
    Guard-->>Action: Authenticated, authorized request
    Action->>DB: Prepared INSERT, UPDATE, or DELETE
    DB-->>Action: Result
    Action-->>Member: Redirect or validation error
```

## Chat feature map

| Feature | Browser surface | Server endpoints | Persistence |
|---|---|---|---|
| General/private messages | `messages/index.php`, `messages/ch0at.js` | `send_message.php`, `load_messages.php` | `messages`, `conversations`, membership table |
| Replies and reactions | message action controls | `edit_message.php`, `react_message.php` | message columns and `message_reactions` |
| Attachments and voice notes | input bar and recorder | `send_message.php` | message metadata plus ignored upload directories |
| GIFs | GIF picker | GIPHY client API, then `send_message.php` | stored URL in message metadata |
| Stickers | sticker picker and maker | `list_stickers.php`, `save_sticker.php` | filesystem directories and message metadata |
| Meme sounds | soundboard and recorder | `list_sounds.php`, `save_sound.php`, `send_message.php` | `meme_sounds` plus `sounds/` |
| Conversation folders | folder picker | `list_folders.php`, `save_to_folder.php`, `remove_from_folder.php` | folder and folder-item tables |

## Security boundary

```mermaid
flowchart TD
    Request[HTTP request] --> Session[Secure PHP session]
    Session --> Auth{Authenticated?}
    Auth -- no --> Reject[Redirect or reject]
    Auth -- yes --> CSRF{CSRF valid for state change?}
    CSRF -- no --> Reject
    CSRF -- yes --> Input[Validate and sanitize input]
    Input --> Rate[Rate-limit sensitive actions]
    Rate --> SQL[Prepared database query]
    Rate --> Files[Validated file storage]
    SQL --> Escape[Escape output at render boundary]
    Files --> Escape
    Escape --> Response[HTML or JSON response]
```

## Chat message sequence

```mermaid
sequenceDiagram
    actor User
    participant UI as messages/index.php
    participant JS as messages/ch0at.js
    participant API as messages/send_message.php
    participant DB as MySQL
    participant Store as File storage

    User->>UI: Open chat
    UI->>JS: Load CSRF and optional GIF config
    JS->>API: POST message + CSRF token
    API->>DB: Validate and insert message metadata
    API->>Store: Save uploaded file when present
    API-->>JS: Success or error
    JS->>API: GET load_messages.php
    API->>DB: Read authorized conversation messages
    API-->>JS: Rendered message HTML
    JS-->>User: Update message list
```

## Authentication and request protection

```mermaid
sequenceDiagram
    actor User
    participant Login as index.php
    participant Session as PHP session
    participant Endpoint as Protected endpoint
    participant Guard as includes/security.php

    User->>Login: Submit credentials
    Login->>Guard: Start secure session and validate input
    Guard->>Session: Store authenticated user ID
    User->>Endpoint: Request with session and CSRF token
    Endpoint->>Guard: Validate session, CSRF, rate limit, and input
    Guard-->>Endpoint: Allow or reject
    Endpoint-->>User: Response
```

## Data model used by the code

The repository includes a baseline schema in `database/schema.sql`. The deployed database must provide at least these tables and relationships:

- `users`: accounts, profile pictures, online status, and profile fields.
- `anime`, `books`, `movies`, `games`: catalogue records. `games` currently retains legacy score column names for compatibility with existing data.
- `suggestions` and `votes`: suggestion voting workflow.
- `photos`: album uploads.
- `messages`: general/private messages and file metadata.
- `conversations` and conversation membership records: private chats.
- `message_reactions`: one reaction per user/message relationship.
- `meme_sounds`: soundboard labels and stored filenames.
- Sticker records or filesystem directories used by `messages/save_sticker.php`.
- Folder tables and folder item relationships used by the chat save-to-folder endpoints.

Before production deployment, create a least-privilege database user and import the baseline schema after reviewing it against any existing data.

## MCD: relational data model

The diagram below is the conceptual data model represented by the supplied schema. `album`, catalogue tables, and legacy `members`/`scores` records are shown even where the current PHP pages use only part of their data.

```mermaid
erDiagram
    USERS ||--o{ CONVERSATION_USERS : joins
    CONVERSATIONS ||--o{ CONVERSATION_USERS : contains
    USERS ||--o{ MESSAGES : sends
    CONVERSATIONS ||--o{ MESSAGES : contains
    MESSAGES ||--o{ MESSAGE_REACTIONS : receives
    USERS ||--o{ MESSAGE_REACTIONS : creates
    MESSAGES ||--o{ MESSAGES : replies_to
    USERS ||--o{ MEME_SOUNDS : owns
    USERS ||--o{ USER_STICKERS : owns
    CONVERSATIONS ||--o{ DM_FOLDERS : has
    USERS ||--o{ DM_FOLDERS : creates
    DM_FOLDERS ||--o{ DM_FOLDER_ITEMS : contains
    MESSAGES ||--o{ DM_FOLDER_ITEMS : saved_as
    USERS ||--o{ DM_FOLDER_ITEMS : adds
    USERS ||--o{ ALBUM : uploads
    USERS ||--o{ ANIME : adds
    USERS ||--o{ BOOKS : adds
    USERS ||--o{ MOVIES : adds
    USERS ||--o{ SUGGESTIONS : creates
    SUGGESTIONS ||--o{ VOTES : receives
    USERS ||--o{ VOTES : casts
    USERS ||--o{ WHEELS : creates
    WHEELS ||--o{ WHEEL_VOTES : receives
    USERS ||--o{ WHEEL_VOTES : casts

    USERS {
        int id PK
        varchar username UK
        varchar password_hash
        varchar profile_picture
        datetime last_seen
    }
    CONVERSATIONS {
        int id PK
        varchar name
        datetime created_at
    }
    MESSAGES {
        int id PK
        int sender_id FK
        int conversation_id FK
        text content
        varchar type
        varchar file_path
        int reply_to_id FK
    }
    DM_FOLDERS {
        int id PK
        int conversation_id FK
        int created_by FK
        varchar name
    }
```

## Class diagram: application responsibilities

The PHP code is procedural, so this is a responsibility-oriented class diagram rather than a claim that these classes already exist in source. It documents the abstractions that must remain coherent when the application is extended.

```mermaid
classDiagram
    class EnvLoader {
        +get(key, default)
        +load()
    }
    class Security {
        +secure_session_start()
        +generate_csrf_token()
        +validate_csrf_token(token)
        +validate_int(value, min, max)
        +rate_limit(key, max, window)
        +validate_any_file_upload(file, maxSize)
    }
    class DatabaseConfig {
        +connect()
        +mysqli conn
    }
    class PageController {
        +renderPage()
        +requireAuthentication()
    }
    class CatalogueController {
        +listItems()
        +createItem()
        +editItem()
        +deleteItem()
    }
    class ChatController {
        +loadMessages()
        +sendMessage()
        +editMessage()
        +deleteMessage()
        +reactToMessage()
    }
    class MediaController {
        +uploadPhoto()
        +uploadProfile()
        +saveSticker()
        +saveSound()
    }
    class ConversationService {
        +findOrCreateConversation()
        +verifyMembership()
        +markSeen()
    }
    class StorageService {
        +storeUpload()
        +deleteUpload()
        +validateMimeType()
    }

    DatabaseConfig ..> EnvLoader : reads
    PageController ..> Security : protects
    CatalogueController ..> DatabaseConfig : queries
    CatalogueController ..> Security : validates
    ChatController ..> ConversationService : uses
    ChatController ..> DatabaseConfig : queries
    ChatController ..> Security : validates
    ChatController ..> StorageService : stores media
    MediaController ..> StorageService : stores media
    MediaController ..> Security : validates
    ConversationService ..> DatabaseConfig : queries
```
