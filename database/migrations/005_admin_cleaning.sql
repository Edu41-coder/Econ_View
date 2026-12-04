-- Econ View - los administradores también limpian sus propios conjuntos.
-- Se puede ejecutar más de una vez. No da acceso a datos de otros usuarios.

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
JOIN permissions p ON p.code = 'datasets.process'
WHERE r.code = 'admin';
