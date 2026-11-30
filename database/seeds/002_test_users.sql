-- Development-only test accounts for Econ View.
-- Run against the econ_view database. Never execute this seed in production.
-- Password for both accounts: user123

USE econ_view;

START TRANSACTION;

INSERT INTO users (name, email, password_hash, locale, status, deleted_at)
VALUES
    (
        'Administrador de prueba',
        'admin.test@econview.local',
        '$2y$10$Nd/xSFY5J5gq3u9B1GW/Ne2oWi6F5rjSyqU1TOlYf5AEaDwQMLpZK',
        'es',
        'active',
        NULL
    ),
    (
        'Investigador de prueba',
        'user.test@econview.local',
        '$2y$10$Nd/xSFY5J5gq3u9B1GW/Ne2oWi6F5rjSyqU1TOlYf5AEaDwQMLpZK',
        'es',
        'active',
        NULL
    )
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    password_hash = VALUES(password_hash),
    locale = VALUES(locale),
    status = VALUES(status),
    deleted_at = VALUES(deleted_at);

DELETE user_roles
FROM user_roles
INNER JOIN users ON users.id = user_roles.user_id
WHERE users.email IN (
    'admin.test@econview.local',
    'user.test@econview.local'
);

INSERT INTO user_roles (user_id, role_id)
SELECT users.id, roles.id
FROM users
INNER JOIN roles ON roles.code = 'admin'
WHERE users.email = 'admin.test@econview.local';

INSERT INTO user_roles (user_id, role_id)
SELECT users.id, roles.id
FROM users
INNER JOIN roles ON roles.code = 'researcher'
WHERE users.email = 'user.test@econview.local';

COMMIT;

