-- Econ View - carpetas personales. Ejecutar una sola vez, después de 001.

SET NAMES utf8mb4;

CREATE TABLE folders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    owner_id BIGINT UNSIGNED NOT NULL,
    parent_id BIGINT UNSIGNED NULL,
    name VARCHAR(100) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_folders_owner (owner_id),
    KEY idx_folders_parent (parent_id),
    CONSTRAINT fk_folders_owner
        FOREIGN KEY (owner_id) REFERENCES users(id),
    CONSTRAINT fk_folders_parent
        FOREIGN KEY (parent_id) REFERENCES folders(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sin folder_id, el conjunto está en la raíz de su propietario.
ALTER TABLE datasets
    ADD COLUMN folder_id BIGINT UNSIGNED NULL AFTER project_id,
    ADD KEY idx_datasets_folder (folder_id),
    ADD CONSTRAINT fk_datasets_folder
        FOREIGN KEY (folder_id) REFERENCES folders(id);
