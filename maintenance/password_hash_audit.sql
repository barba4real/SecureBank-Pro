-- Identify suspicious password hashes (non-bcrypt or too short)
SELECT user_id, LENGTH(password_hash) AS len, password_hash
FROM users
WHERE password_hash NOT LIKE '$2y$%'
   OR LENGTH(password_hash) < 55; -- bcrypt hashes typically 60 chars

-- Count plaintext-looking (no bcrypt prefix) entries
SELECT COUNT(*) AS non_bcrypt_count FROM users WHERE password_hash NOT LIKE '$2y$%';

-- (Optional) Backup table before migrations
-- CREATE TABLE users_password_backup AS SELECT * FROM users;
