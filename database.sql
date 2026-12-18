CREATE DATABASE IF NOT EXISTS temple_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE temple_db;

CREATE TABLE IF NOT EXISTS accounts (
    id VARCHAR(64) PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    username VARCHAR(64) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'manager', 'staff', 'viewer') NOT NULL DEFAULT 'viewer',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    perm_dashboard TINYINT(1) NOT NULL DEFAULT 1,
    perm_register TINYINT(1) NOT NULL DEFAULT 0,
    perm_master_list TINYINT(1) NOT NULL DEFAULT 1,
    perm_kutis TINYINT(1) NOT NULL DEFAULT 1,
    perm_monthly_report TINYINT(1) NOT NULL DEFAULT 1,
    perm_attendance TINYINT(1) NOT NULL DEFAULT 1,
    perm_staff TINYINT(1) NOT NULL DEFAULT 1,
    perm_accounts TINYINT(1) NOT NULL DEFAULT 0,
    can_create TINYINT(1) NOT NULL DEFAULT 0,
    can_edit TINYINT(1) NOT NULL DEFAULT 0,
    can_delete TINYINT(1) NOT NULL DEFAULT 0,
    can_export TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kuts (
    id VARCHAR(64) PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    master VARCHAR(150) DEFAULT 'មិនទាន់កំណត់',
    capacity INT NOT NULL DEFAULT 12,
    sort_order INT NOT NULL DEFAULT 99,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS residents (
    id VARCHAR(64) PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    latin_name VARCHAR(150) DEFAULT '',
    role ENUM('ភិក្ខុ', 'សាមណេរ', 'សិស្ស', 'និស្សិត') NOT NULL,
    gender ENUM('ប្រុស', 'ស្រី') NOT NULL DEFAULT 'ប្រុស',
    dob DATE NULL,
    pob VARCHAR(255) DEFAULT '',
    ordain_date DATE NULL,
    dharma_name VARCHAR(150) DEFAULT '',
    ordain_place VARCHAR(255) DEFAULT '',
    id_number VARCHAR(100) DEFAULT '',
    school VARCHAR(255) DEFAULT '',
    major VARCHAR(255) DEFAULT '',
    father_name VARCHAR(150) DEFAULT '',
    father_job VARCHAR(150) DEFAULT '',
    mother_name VARCHAR(150) DEFAULT '',
    mother_job VARCHAR(150) DEFAULT '',
    siblings_total INT NULL,
    siblings_male INT NULL,
    siblings_female INT NULL,
    phone VARCHAR(50) DEFAULT '',
    kut_id VARCHAR(64) NULL,
    year_joined VARCHAR(10) DEFAULT '',
    status ENUM('កំពុងស្នាក់នៅ', 'ឈប់ស្នាក់នៅ') NOT NULL DEFAULT 'កំពុងស្នាក់នៅ',
    address TEXT,
    rank_title VARCHAR(255) DEFAULT '',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_residents_kut FOREIGN KEY (kut_id) REFERENCES kuts(id) ON DELETE SET NULL,
    INDEX idx_residents_role (role),
    INDEX idx_residents_status (status),
    INDEX idx_residents_kut (kut_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff (
    id VARCHAR(64) PRIMARY KEY,
    category ENUM('ព្រឹទ្ធាចារ្យ', 'អាចារ្យ', 'គណៈកម្មការ') NOT NULL,
    name VARCHAR(150) NOT NULL,
    gender ENUM('ប្រុស', 'ស្រី') NOT NULL DEFAULT 'ប្រុស',
    position VARCHAR(150) NOT NULL,
    dob DATE NULL,
    pob VARCHAR(255) DEFAULT '',
    id_card VARCHAR(100) DEFAULT '',
    phone VARCHAR(50) DEFAULT '',
    address TEXT,
    status ENUM('កំពុងបម្រើការ', 'ឈប់សម្រាក') NOT NULL DEFAULT 'កំពុងបម្រើការ',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_staff_category (category),
    INDEX idx_staff_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS attendance (
    id VARCHAR(128) PRIMARY KEY,
    att_date DATE NOT NULL,
    resident_id VARCHAR(64) NOT NULL,
    status ENUM('PRESENT', 'LEAVE', 'ABSENT') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_date_resident (att_date, resident_id),
    CONSTRAINT fk_att_resident FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE CASCADE,
    INDEX idx_att_date (att_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default Super Admin: Username = admin | Password = password
INSERT IGNORE INTO accounts (
    id, full_name, username, password_hash, role, is_active,
    perm_dashboard, perm_register, perm_master_list, perm_kutis,
    perm_monthly_report, perm_attendance, perm_staff, perm_accounts,
    can_create, can_edit, can_delete, can_export
) VALUES (
    'acc-super-admin',
    'អ្នកគ្រប់គ្រងធំ (Super Admin)',
    'admin',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'admin', 1,
    1, 1, 1, 1, 1, 1, 1, 1,
    1, 1, 1, 1
);
