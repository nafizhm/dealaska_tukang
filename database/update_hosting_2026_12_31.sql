-- Update MySQL/MariaDB: perubahan 31 Desember 2026.
-- Pilih database aplikasi di phpMyAdmin sebelum menjalankan SQL ini.
-- Backup database terlebih dahulu. Migrasi sebelum 31 Desember harus sudah terpasang.
-- SQL ini tidak mengubah nominal transaksi atau menghapus data potongan lama.
-- Upload kode aplikasi terbaru beserta public/build agar perilaku aplikasi ikut berubah.

SET @schema_name = DATABASE();

-- 1. Nomor rekening/DANA tukang.
SET @sql = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @schema_name AND TABLE_NAME = 'tukangs' AND COLUMN_NAME = 'no_rek_dana'),
    'SELECT ''no_rek_dana sudah tersedia'' AS info',
    'ALTER TABLE `tukangs` ADD COLUMN `no_rek_dana` VARCHAR(100) NULL AFTER `phone`'
);
PREPARE update_statement FROM @sql;
EXECUTE update_statement;
DEALLOCATE PREPARE update_statement;

-- 2. Kode proyek.
SET @sql = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @schema_name AND TABLE_NAME = 'proyeks' AND COLUMN_NAME = 'kode_proyek'),
    'SELECT ''kode_proyek sudah tersedia'' AS info',
    'ALTER TABLE `proyeks` ADD COLUMN `kode_proyek` VARCHAR(40) NULL AFTER `id`'
);
PREPARE update_statement FROM @sql;
EXECUTE update_statement;
DEALLOCATE PREPARE update_statement;

UPDATE `proyeks`
SET `kode_proyek` = CONCAT(
    'PRJ-', DATE_FORMAT(`tgl_mulai`, '%Y%m%d'), '-',
    LPAD(CAST(`id` AS CHAR), GREATEST(5, CHAR_LENGTH(CAST(`id` AS CHAR))), '0')
)
WHERE `kode_proyek` IS NULL OR `kode_proyek` = '';

SET @sql = IF(
    EXISTS(SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = @schema_name AND TABLE_NAME = 'proyeks'
            AND INDEX_NAME = 'proyeks_kode_proyek_unique'),
    'SELECT ''indeks kode_proyek sudah tersedia'' AS info',
    'ALTER TABLE `proyeks` ADD UNIQUE KEY `proyeks_kode_proyek_unique` (`kode_proyek`)'
);
PREPARE update_statement FROM @sql;
EXECUTE update_statement;
DEALLOCATE PREPARE update_statement;

-- 3. Log aktivitas.
CREATE TABLE IF NOT EXISTS `activity_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `created_at` DATETIME NOT NULL,
    `user_id` BIGINT UNSIGNED NULL,
    `actor` TEXT NOT NULL,
    `action` VARCHAR(255) NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `successful` TINYINT(1) NOT NULL,
    `details` LONGTEXT NOT NULL,
    `ip` VARCHAR(45) NULL,
    PRIMARY KEY (`id`),
    KEY `activity_logs_created_at_index` (`created_at`),
    KEY `activity_logs_user_id_index` (`user_id`),
    KEY `activity_logs_action_index` (`action`)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 4. Satuan jenis pekerjaan.
SET @sql = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @schema_name AND TABLE_NAME = 'jenis_pekerjaans' AND COLUMN_NAME = 'satuan'),
    'SELECT ''satuan sudah tersedia'' AS info',
    'ALTER TABLE `jenis_pekerjaans` ADD COLUMN `satuan` VARCHAR(4) NULL AFTER `jenis`'
);
PREPARE update_statement FROM @sql;
EXECUTE update_statement;
DEALLOCATE PREPARE update_statement;

-- 5. Kasbon dan pembayaran berdiri sendiri.
-- Total uang diambil = jumlah seluruh transaksi tanpa mengurangi potongan_kasbon.
-- Persentase dibatasi 99,99 jika belum lunas; proyek bernilai nol tetap 0.
START TRANSACTION;

UPDATE `proyeks` AS p
LEFT JOIN (
    SELECT `proyek_id`, SUM(`jumlah`) AS total_diambil
    FROM `proyek_payments`
    GROUP BY `proyek_id`
) AS pembayaran ON pembayaran.`proyek_id` = p.`id`
SET p.`pembayaran_persen` = CASE
    WHEN p.`nilai_proyek` = 0 THEN 0
    WHEN COALESCE(pembayaran.total_diambil, 0) >= p.`nilai_proyek` THEN 100
    ELSE LEAST(99.99, ROUND(COALESCE(pembayaran.total_diambil, 0) / p.`nilai_proyek` * 100, 2))
END;

-- Catat migrasi yang diterapkan manual agar php artisan migrate tidak mengulanginya.
SET @migration_batch = (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT daftar.migration, @migration_batch
FROM (
    SELECT '2026_12_31_061323_add_no_rek_dana_to_tukangs_table' AS migration
    UNION ALL SELECT '2026_12_31_061636_add_kode_proyek_to_proyeks_table'
    UNION ALL SELECT '2026_12_31_063805_create_activity_logs_table'
    UNION ALL SELECT '2026_12_31_064519_add_satuan_to_jenis_pekerjaans_table'
    UNION ALL SELECT '2026_12_31_143600_recalculate_project_payment_percentages_without_kasbon_deductions'
) AS daftar
WHERE NOT EXISTS (
    SELECT 1 FROM `migrations` AS m WHERE m.`migration` = daftar.migration
);

COMMIT;

-- Tampilkan status migrasi hari ini.
SELECT `migration`, `batch`
FROM `migrations`
WHERE `migration` LIKE '2026_12_31_%'
ORDER BY `migration`;
