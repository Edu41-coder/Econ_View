-- Econ View - los administradores también gestionan sus propios conjuntos.
-- Se puede ejecutar más de una vez. No da acceso a datos de otros usuarios.

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
JOIN permissions p ON p.code = 'datasets.manage'
WHERE r.code = 'admin';
