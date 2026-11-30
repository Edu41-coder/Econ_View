-- Econ View - initial relational metadata schema
-- Target: MySQL 8+ / MariaDB 10.5+

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS roles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_roles_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(100) NOT NULL,
    description VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_permissions_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
    role_id BIGINT UNSIGNED NOT NULL,
    permission_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_role_permissions_role
        FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    CONSTRAINT fk_role_permissions_permission
        FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(254) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    locale VARCHAR(10) NOT NULL DEFAULT 'es',
    status ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    email_verified_at DATETIME NULL,
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_roles (
    user_id BIGINT UNSIGNED NOT NULL,
    role_id BIGINT UNSIGNED NOT NULL,
    granted_by BIGINT UNSIGNED NULL,
    granted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, role_id),
    CONSTRAINT fk_user_roles_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_user_roles_role
        FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    CONSTRAINT fk_user_roles_granter
        FOREIGN KEY (granted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_resets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_password_resets_token (token_hash),
    KEY idx_password_resets_user (user_id),
    CONSTRAINT fk_password_resets_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS projects (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    owner_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL,
    description TEXT NULL,
    status ENUM('active', 'archived') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    UNIQUE KEY uq_projects_owner_slug (owner_id, slug),
    KEY idx_projects_owner (owner_id),
    CONSTRAINT fk_projects_owner
        FOREIGN KEY (owner_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS project_members (
    project_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    permission ENUM('viewer', 'editor') NOT NULL DEFAULT 'viewer',
    invited_by BIGINT UNSIGNED NULL,
    accepted_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (project_id, user_id),
    KEY idx_project_members_user (user_id),
    CONSTRAINT fk_project_members_project
        FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    CONSTRAINT fk_project_members_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_project_members_inviter
        FOREIGN KEY (invited_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS countries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    iso2 CHAR(2) NOT NULL,
    iso3 CHAR(3) NOT NULL,
    name_en VARCHAR(120) NOT NULL,
    name_es VARCHAR(120) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_countries_iso2 (iso2),
    UNIQUE KEY uq_countries_iso3 (iso3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS data_sources (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(80) NOT NULL,
    name VARCHAR(160) NOT NULL,
    base_url VARCHAR(1000) NULL,
    connector_code VARCHAR(100) NULL,
    requires_credentials TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_data_sources_code (code),
    UNIQUE KEY uq_data_sources_connector (connector_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS datasets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    owner_id BIGINT UNSIGNED NOT NULL,
    project_id BIGINT UNSIGNED NULL,
    country_id BIGINT UNSIGNED NULL,
    source_id BIGINT UNSIGNED NOT NULL,
    current_version_id BIGINT UNSIGNED NULL,
    title VARCHAR(250) NOT NULL,
    slug VARCHAR(280) NOT NULL,
    description TEXT NULL,
    year_from SMALLINT UNSIGNED NULL,
    year_to SMALLINT UNSIGNED NULL,
    visibility ENUM('private', 'project', 'shared') NOT NULL DEFAULT 'private',
    status ENUM('draft', 'ready', 'archived') NOT NULL DEFAULT 'draft',
    source_reference VARCHAR(1000) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    UNIQUE KEY uq_datasets_owner_slug (owner_id, slug),
    KEY idx_datasets_project (project_id),
    KEY idx_datasets_country_year (country_id, year_from, year_to),
    KEY idx_datasets_source (source_id),
    KEY idx_datasets_visibility (visibility),
    CONSTRAINT fk_datasets_owner
        FOREIGN KEY (owner_id) REFERENCES users(id),
    CONSTRAINT fk_datasets_project
        FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
    CONSTRAINT fk_datasets_country
        FOREIGN KEY (country_id) REFERENCES countries(id),
    CONSTRAINT fk_datasets_source
        FOREIGN KEY (source_id) REFERENCES data_sources(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dataset_shares (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    dataset_id BIGINT UNSIGNED NOT NULL,
    shared_with_id BIGINT UNSIGNED NOT NULL,
    permission ENUM('viewer', 'editor') NOT NULL DEFAULT 'viewer',
    shared_by_id BIGINT UNSIGNED NOT NULL,
    expires_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    revoked_at DATETIME NULL,
    UNIQUE KEY uq_dataset_shares_active_target (dataset_id, shared_with_id),
    KEY idx_dataset_shares_recipient (shared_with_id),
    CONSTRAINT fk_dataset_shares_dataset
        FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE,
    CONSTRAINT fk_dataset_shares_recipient
        FOREIGN KEY (shared_with_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_dataset_shares_granter
        FOREIGN KEY (shared_by_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS dataset_versions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    dataset_id BIGINT UNSIGNED NOT NULL,
    created_by_id BIGINT UNSIGNED NOT NULL,
    version_number INT UNSIGNED NOT NULL,
    parent_version_id BIGINT UNSIGNED NULL,
    source_job_id BIGINT UNSIGNED NULL,
    label VARCHAR(200) NULL,
    storage_path VARCHAR(1000) NOT NULL,
    original_filename VARCHAR(255) NULL,
    format_code ENUM('csv', 'json', 'xlsx', 'xls', 'sql', 'parquet', 'xml') NOT NULL,
    mime_type VARCHAR(150) NULL,
    size_bytes BIGINT UNSIGNED NOT NULL,
    checksum_sha256 CHAR(64) NOT NULL,
    row_count BIGINT UNSIGNED NULL,
    column_count INT UNSIGNED NULL,
    schema_json JSON NULL,
    profile_json JSON NULL,
    stage ENUM('original', 'cleaned', 'derived') NOT NULL DEFAULT 'original',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_dataset_versions_number (dataset_id, version_number),
    UNIQUE KEY uq_dataset_versions_dataset_path (dataset_id, storage_path),
    UNIQUE KEY uq_dataset_versions_dataset_id (dataset_id, id),
    KEY idx_dataset_versions_checksum (checksum_sha256),
    CONSTRAINT fk_dataset_versions_dataset
        FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE,
    CONSTRAINT fk_dataset_versions_creator
        FOREIGN KEY (created_by_id) REFERENCES users(id),
    CONSTRAINT fk_dataset_versions_parent
        FOREIGN KEY (parent_version_id) REFERENCES dataset_versions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE datasets
    ADD CONSTRAINT fk_datasets_current_version
        FOREIGN KEY (current_version_id)
        REFERENCES dataset_versions(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS ingestion_jobs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    dataset_id BIGINT UNSIGNED NULL,
    created_by_id BIGINT UNSIGNED NOT NULL,
    source_id BIGINT UNSIGNED NOT NULL,
    country_id BIGINT UNSIGNED NULL,
    mode ENUM('upload', 'remote') NOT NULL,
    format_code ENUM('csv', 'json', 'xlsx', 'xls', 'sql', 'parquet', 'xml') NOT NULL,
    request_json JSON NULL,
    status ENUM('queued', 'running', 'completed', 'failed', 'cancelled') NOT NULL DEFAULT 'queued',
    output_version_id BIGINT UNSIGNED NULL,
    progress SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    error_code VARCHAR(80) NULL,
    error_message VARCHAR(1000) NULL,
    started_at DATETIME NULL,
    finished_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_ingestion_jobs_creator_status (created_by_id, status),
    KEY idx_ingestion_jobs_source (source_id),
    CONSTRAINT fk_ingestion_jobs_dataset
        FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE SET NULL,
    CONSTRAINT fk_ingestion_jobs_creator
        FOREIGN KEY (created_by_id) REFERENCES users(id),
    CONSTRAINT fk_ingestion_jobs_source
        FOREIGN KEY (source_id) REFERENCES data_sources(id),
    CONSTRAINT fk_ingestion_jobs_country
        FOREIGN KEY (country_id) REFERENCES countries(id),
    CONSTRAINT fk_ingestion_jobs_output
        FOREIGN KEY (output_version_id)
        REFERENCES dataset_versions(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE dataset_versions
    ADD CONSTRAINT fk_dataset_versions_source_job
        FOREIGN KEY (source_job_id) REFERENCES ingestion_jobs(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS processing_jobs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    dataset_id BIGINT UNSIGNED NOT NULL,
    input_version_id BIGINT UNSIGNED NOT NULL,
    output_version_id BIGINT UNSIGNED NULL,
    created_by_id BIGINT UNSIGNED NOT NULL,
    operation ENUM('profile', 'clean', 'convert') NOT NULL,
    requested_options_json JSON NULL,
    result_manifest_json JSON NULL,
    status ENUM(
        'queued',
        'running',
        'awaiting_confirmation',
        'completed',
        'failed',
        'cancelled'
    ) NOT NULL DEFAULT 'queued',
    progress SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    error_code VARCHAR(80) NULL,
    error_message VARCHAR(1000) NULL,
    python_version VARCHAR(50) NULL,
    started_at DATETIME NULL,
    finished_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_processing_jobs_dataset_status (dataset_id, status),
    KEY idx_processing_jobs_creator (created_by_id),
    CONSTRAINT fk_processing_jobs_dataset
        FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE,
    CONSTRAINT fk_processing_jobs_input
        FOREIGN KEY (input_version_id) REFERENCES dataset_versions(id),
    CONSTRAINT fk_processing_jobs_output
        FOREIGN KEY (output_version_id)
        REFERENCES dataset_versions(id) ON DELETE SET NULL,
    CONSTRAINT fk_processing_jobs_creator
        FOREIGN KEY (created_by_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cleaning_findings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    processing_job_id BIGINT UNSIGNED NOT NULL,
    finding_type ENUM(
        'missing_values',
        'duplicate_rows',
        'high_missing_column',
        'invalid_type',
        'invalid_column_name'
    ) NOT NULL,
    scope_type ENUM('dataset', 'column', 'row') NOT NULL,
    column_name VARCHAR(255) NULL,
    row_reference VARCHAR(255) NULL,
    affected_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
    details_json JSON NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cleaning_findings_id_job (id, processing_job_id),
    KEY idx_cleaning_findings_job_type (processing_job_id, finding_type),
    CONSTRAINT fk_cleaning_findings_job
        FOREIGN KEY (processing_job_id) REFERENCES processing_jobs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cleaning_decisions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    finding_id BIGINT UNSIGNED NOT NULL,
    processing_job_id BIGINT UNSIGNED NOT NULL,
    decided_by_id BIGINT UNSIGNED NOT NULL,
    action ENUM(
        'keep',
        'drop_rows',
        'drop_column',
        'keep_first_duplicate',
        'keep_last_duplicate',
        'fill_value',
        'fill_mean',
        'fill_median',
        'fill_mode',
        'fill_forward',
        'fill_backward'
    ) NOT NULL,
    value_json JSON NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    applied_at DATETIME NULL,
    UNIQUE KEY uq_cleaning_decisions_finding (finding_id),
    KEY idx_cleaning_decisions_job (processing_job_id),
    CONSTRAINT fk_cleaning_decisions_finding
        FOREIGN KEY (finding_id, processing_job_id)
        REFERENCES cleaning_findings(id, processing_job_id) ON DELETE CASCADE,
    CONSTRAINT fk_cleaning_decisions_user
        FOREIGN KEY (decided_by_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS visualizations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    dataset_id BIGINT UNSIGNED NOT NULL,
    version_id BIGINT UNSIGNED NOT NULL,
    created_by_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(250) NOT NULL,
    chart_type ENUM('line', 'bar', 'scatter', 'histogram') NOT NULL,
    configuration_json JSON NOT NULL,
    storage_path VARCHAR(1000) NULL,
    mime_type VARCHAR(100) NULL,
    status ENUM('queued', 'running', 'completed', 'failed', 'cancelled') NOT NULL DEFAULT 'queued',
    error_code VARCHAR(80) NULL,
    error_message VARCHAR(1000) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_visualizations_dataset (dataset_id),
    KEY idx_visualizations_version (version_id),
    CONSTRAINT fk_visualizations_dataset
        FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE,
    CONSTRAINT fk_visualizations_version
        FOREIGN KEY (version_id) REFERENCES dataset_versions(id),
    CONSTRAINT fk_visualizations_creator
        FOREIGN KEY (created_by_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_id BIGINT UNSIGNED NULL,
    action VARCHAR(120) NOT NULL,
    entity_type VARCHAR(80) NOT NULL,
    entity_id BIGINT UNSIGNED NULL,
    metadata_json JSON NULL,
    ip_address VARBINARY(16) NULL,
    user_agent VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_events_actor (actor_id),
    KEY idx_audit_events_entity (entity_type, entity_id),
    KEY idx_audit_events_created (created_at),
    CONSTRAINT fk_audit_events_actor
        FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO roles (code, name, description)
VALUES
    ('admin', 'Administrador', 'Gestiona cuentas y configuración de la plataforma.'),
    ('researcher', 'Investigador', 'Crea proyectos e investiga con conjuntos de datos.')
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description);

INSERT INTO permissions (code, description)
VALUES
    ('users.view', 'Consultar usuarios.'),
    ('users.create', 'Crear usuarios.'),
    ('users.update', 'Editar usuarios.'),
    ('users.suspend', 'Suspender o reactivar usuarios.'),
    ('roles.assign', 'Asignar roles a usuarios.'),
    ('projects.manage', 'Crear y administrar proyectos propios.'),
    ('datasets.manage', 'Crear, importar y administrar conjuntos propios.'),
    ('datasets.share', 'Compartir conjuntos propios.'),
    ('datasets.process', 'Solicitar limpieza y visualización.'),
    ('datasets.view_shared', 'Consultar conjuntos compartidos con el usuario.')
ON DUPLICATE KEY UPDATE description = VALUES(description);

INSERT INTO data_sources (code, name, connector_code)
VALUES
    ('manual-upload', 'Carga manual', 'manual'),
    ('world-bank', 'Banco Mundial', 'world_bank'),
    ('imf', 'Fondo Monetario Internacional', 'imf'),
    ('eurostat', 'Eurostat', 'eurostat'),
    ('iadb', 'Banco Interamericano de Desarrollo', 'iadb'),
    ('ine-bolivia', 'Instituto Nacional de Estadística de Bolivia', 'ine_bolivia'),
    ('bcb-bolivia', 'Banco Central de Bolivia', 'bcb_bolivia')
ON DUPLICATE KEY UPDATE name = VALUES(name), connector_code = VALUES(connector_code);

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
JOIN permissions p
WHERE
    (r.code = 'admin' AND p.code IN (
        'users.view',
        'users.create',
        'users.update',
        'users.suspend',
        'roles.assign'
    ))
    OR (r.code = 'researcher' AND p.code IN (
        'projects.manage',
        'datasets.manage',
        'datasets.share',
        'datasets.process',
        'datasets.view_shared'
    ))
ON DUPLICATE KEY UPDATE role_id = VALUES(role_id);

INSERT INTO countries (iso2, iso3, name_en, name_es)
VALUES ('BO', 'BOL', 'Bolivia', 'Bolivia')
ON DUPLICATE KEY UPDATE name_en = VALUES(name_en), name_es = VALUES(name_es);

SET FOREIGN_KEY_CHECKS = 1;

