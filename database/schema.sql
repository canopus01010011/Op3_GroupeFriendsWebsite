-- OP3 database schema
-- Import into an empty database, then create at least one password-hashed user.
-- Runtime secrets belong in .env, never in this file.

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) DEFAULT NULL,
    password_hash VARCHAR(255) DEFAULT NULL,
    profile_picture VARCHAR(255) DEFAULT 'default-avatar.jpg',
    bio TEXT DEFAULT NULL,
    birth_date DATE DEFAULT NULL,
    last_seen DATETIME DEFAULT CURRENT_TIMESTAMP,
    full_name VARCHAR(100) DEFAULT NULL,
    nickname VARCHAR(50) DEFAULT NULL,
    gender ENUM('male', 'female') DEFAULT NULL,
    likes TEXT DEFAULT NULL,
    dislikes TEXT DEFAULT NULL,
    mbti VARCHAR(10) DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS anime (
    id INT NOT NULL AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    member VARCHAR(255) NOT NULL,
    category VARCHAR(255) NOT NULL,
    uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(255) DEFAULT NULL,
    poster VARCHAR(255) DEFAULT NULL,
    user_id INT UNSIGNED DEFAULT NULL,
    PRIMARY KEY (id),
    KEY anime_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS books (
    id INT NOT NULL AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    member VARCHAR(50) NOT NULL,
    category VARCHAR(100) NOT NULL,
    uploaded_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    user_id INT UNSIGNED DEFAULT NULL,
    PRIMARY KEY (id),
    KEY books_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS movies (
    id INT NOT NULL AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    member VARCHAR(50) NOT NULL,
    category VARCHAR(100) NOT NULL,
    uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    user_id INT UNSIGNED DEFAULT NULL,
    PRIMARY KEY (id),
    KEY movies_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS album (
    id INT NOT NULL AUTO_INCREMENT,
    filename VARCHAR(255) NOT NULL,
    uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    user_id INT UNSIGNED DEFAULT NULL,
    PRIMARY KEY (id),
    KEY album_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS games (
    game_id INT NOT NULL AUTO_INCREMENT,
    game_name VARCHAR(100) NOT NULL,
    souheil_score INT NOT NULL DEFAULT 0,
    lilya_score INT NOT NULL DEFAULT 0,
    nazim_score INT NOT NULL DEFAULT 0,
    soumeya_score INT DEFAULT NULL,
    younesd_score INT NOT NULL DEFAULT 0,
    wassim_score INT NOT NULL DEFAULT 0,
    younes0_score INT NOT NULL DEFAULT 0,
    PRIMARY KEY (game_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS members (
    ID INT NOT NULL AUTO_INCREMENT,
    fullname VARCHAR(255) DEFAULT NULL,
    nickname VARCHAR(255) DEFAULT NULL,
    gender VARCHAR(50) DEFAULT NULL,
    birthday DATE DEFAULT NULL,
    age INT DEFAULT NULL,
    likes TEXT DEFAULT NULL,
    dislikes TEXT DEFAULT NULL,
    mbti VARCHAR(50) DEFAULT NULL,
    photo VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS suggestions (
    id INT NOT NULL AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT DEFAULT NULL,
    created_by INT UNSIGNED DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY suggestions_created_by (created_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS votes (
    id INT NOT NULL AUTO_INCREMENT,
    suggestion_id INT NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    vote ENUM('yes', 'no') NOT NULL,
    voted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY suggestion_user_vote (suggestion_id, user_id),
    KEY votes_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scores (
    id INT NOT NULL AUTO_INCREMENT,
    game_id INT DEFAULT NULL,
    member_id INT DEFAULT NULL,
    played_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    score INT DEFAULT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conversations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conversation_users (
    conversation_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (conversation_id, user_id),
    KEY conversation_users_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    sender_id INT UNSIGNED NOT NULL,
    conversation_id INT UNSIGNED NOT NULL,
    content TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    type VARCHAR(20) NOT NULL DEFAULT 'text',
    file_path VARCHAR(255) DEFAULT NULL,
    original_filename VARCHAR(255) DEFAULT NULL,
    file_size INT UNSIGNED DEFAULT NULL,
    reply_to_id INT UNSIGNED DEFAULT NULL,
    delivered_at DATETIME DEFAULT NULL,
    seen_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    KEY messages_conversation_id (conversation_id),
    KEY messages_sender_id (sender_id),
    KEY messages_reply_to_id (reply_to_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS message_reactions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    message_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    reaction VARCHAR(10) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY message_user (message_id, user_id),
    KEY message_reactions_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS meme_sounds (
    id INT NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    label VARCHAR(60) NOT NULL,
    filename VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY meme_sounds_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_stickers (
    id INT NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    filename VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY user_stickers_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dm_folders (
    id INT NOT NULL AUTO_INCREMENT,
    conversation_id INT UNSIGNED NOT NULL,
    created_by INT UNSIGNED NOT NULL,
    name VARCHAR(80) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY dm_folders_conversation_id (conversation_id),
    KEY dm_folders_created_by (created_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dm_folder_items (
    id INT NOT NULL AUTO_INCREMENT,
    folder_id INT NOT NULL,
    message_id INT UNSIGNED NOT NULL,
    added_by INT UNSIGNED NOT NULL,
    added_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY unique_folder_message (folder_id, message_id),
    KEY dm_folder_items_message_id (message_id),
    KEY dm_folder_items_added_by (added_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wheels (
    id INT NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(255) DEFAULT NULL,
    options TEXT DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY wheels_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wheel_votes (
    id INT NOT NULL AUTO_INCREMENT,
    wheel_id INT NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    option_index INT DEFAULT NULL,
    voted_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY wheel_votes_wheel_id (wheel_id),
    KEY wheel_votes_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO conversations (id, name)
VALUES (1, 'General')
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Add foreign keys after importing legacy data and confirming all IDs match.
-- The application enforces ownership and membership in its PHP endpoints.
