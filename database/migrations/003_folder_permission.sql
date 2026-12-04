-- Econ View - carpetas propias para investigadores y administradores.
-- Se puede ejecutar más de una vez.

SET NAMES utf8mb4;

INSERT INTO permissions (code, description)
VALUES ('folders.manage', 'Crear y administrar carpetas propias.')
ON DUPLICATE KEY UPDATE description = VALUES(description);

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
JOIN permissions p ON p.code = 'folders.manage'
WHERE r.code IN ('admin', 'researcher');
