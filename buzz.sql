-- Select or create the target database in your database manager before importing this schema.

CREATE TABLE IF NOT EXISTS users (
    id CHAR(16) NOT NULL,
    name VARCHAR(80) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'reporter', 'writer', 'editor', 'publisher') NOT NULL,
    profile_image VARCHAR(255) NULL,
    profile_bio VARCHAR(300) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY users_email_unique (email)
) ENGINE=InnoDB
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_roles (
    user_id CHAR(16) NOT NULL,
    role ENUM('admin', 'reporter', 'writer', 'editor', 'publisher') NOT NULL,
    PRIMARY KEY (user_id, role),
    CONSTRAINT user_roles_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

INSERT IGNORE INTO user_roles (user_id, role)
SELECT id, role FROM users;

CREATE TABLE IF NOT EXISTS user_role_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id CHAR(16) NOT NULL,
    role ENUM('reporter', 'writer', 'editor', 'publisher') NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    requested_at DATETIME NOT NULL,
    reviewed_at DATETIME NULL,
    reviewed_by CHAR(16) NULL,
    PRIMARY KEY (id),
    KEY user_role_requests_user_status_index (user_id, status),
    KEY user_role_requests_status_requested_index (status, requested_at),
    CONSTRAINT user_role_requests_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT user_role_requests_reviewer_fk FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS news_categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(80) NOT NULL,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(500) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY news_categories_slug_unique (slug)
) ENGINE=InnoDB
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

INSERT IGNORE INTO news_categories (slug, name, description) VALUES
    ('campus', 'Campus', 'Ideas, questions and conversations from around Mzuzu University.'),
    ('student-life', 'Student Life', 'Perspectives on learning, community and everyday campus life.'),
    ('voices', 'Voices', 'Opinion, reflection and ideas from the campus community.');

CREATE TABLE IF NOT EXISTS articles (
    id CHAR(32) NOT NULL,
    author_id CHAR(16) NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    slug VARCHAR(190) NOT NULL,
    title VARCHAR(180) NOT NULL,
    excerpt VARCHAR(500) NOT NULL,
    body MEDIUMTEXT NOT NULL,
    featured_image VARCHAR(255) NULL,
    status ENUM('draft', 'review', 'approved', 'published') NOT NULL DEFAULT 'draft',
    review_note VARCHAR(1000) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    published_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY articles_slug_unique (slug),
    KEY articles_status_published_at_index (status, published_at),
    KEY articles_author_updated_index (author_id, updated_at),
    CONSTRAINT articles_author_fk FOREIGN KEY (author_id) REFERENCES users (id),
    CONSTRAINT articles_category_fk FOREIGN KEY (category_id) REFERENCES news_categories (id)
) ENGINE=InnoDB
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS custom_pages (
    id CHAR(32) NOT NULL,
    title VARCHAR(160) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    body MEDIUMTEXT NOT NULL,
    status ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
    created_by CHAR(16) NULL,
    updated_by CHAR(16) NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    published_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY custom_pages_slug_unique (slug),
    KEY custom_pages_status_updated_at_index (status, updated_at),
    CONSTRAINT custom_pages_created_by_fk FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT custom_pages_updated_by_fk FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_sessions (
    id VARCHAR(128) NOT NULL,
    data MEDIUMBLOB NOT NULL,
    expires_at INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY app_sessions_expires_at_index (expires_at)
) ENGINE=InnoDB
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pending_media_uploads (
    token CHAR(32) NOT NULL,
    owner_id CHAR(16) NOT NULL,
    purpose ENUM('profile', 'featured') NOT NULL,
    object_key VARCHAR(255) NOT NULL,
    mime_type VARCHAR(64) NOT NULL,
    size_bytes BIGINT UNSIGNED NOT NULL,
    expires_at DATETIME NOT NULL,
    PRIMARY KEY (token),
    KEY pending_media_uploads_owner_expiry_index (owner_id, expires_at),
    CONSTRAINT pending_media_uploads_owner_fk
        FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
