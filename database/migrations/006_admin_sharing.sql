-- Econ View - los administradores también comparten, reciben datos y usan proyectos.
-- Se puede ejecutar más de una vez. No da acceso a datos que nadie haya compartido con ellos.

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
JOIN permissions p ON p.code IN ('projects.manage', 'datasets.share', 'datasets.view_shared')
WHERE r.code = 'admin';
