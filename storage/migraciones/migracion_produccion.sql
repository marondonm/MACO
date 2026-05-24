-- =====================================================================
-- MIGRACIÓN A PRODUCCIÓN — Rediseño de Comisiones (F1 a F5)
-- =====================================================================
-- Fecha de generación: 2026-05-23
-- Generado por: Miguel Rondón (asistido por Claude)
--
-- ESTE SCRIPT ES IDEMPOTENTE: puede ejecutarse varias veces sin romper data.
-- Usa CREATE TABLE IF NOT EXISTS, INSERT IGNORE y verificación previa de columnas.
--
-- INSTRUCCIONES:
-- 1. ANTES de ejecutar, haga BACKUP COMPLETO de la BD de producción.
-- 2. En Navicat: abrir la BD de producción → botón derecho → Ejecutar archivo SQL...
--    o copiar/pegar este script en el "Query Editor" y ejecutar.
-- 3. Revisar la salida: no debe haber errores rojos.
-- 4. Si algo falla, restaurar el backup.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- =====================================================================
-- PARTE 1 — CREAR TABLAS NUEVAS (idempotente con IF NOT EXISTS)
-- =====================================================================

-- so_inv_tiendas (migración 2025_07_10)
CREATE TABLE IF NOT EXISTS `so_inv_tiendas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_producto` bigint(20) unsigned NOT NULL,
  `inventario` int(11) NOT NULL,
  `cod_tienda` varchar(255) NOT NULL,
  `cod_consultor` varchar(255) DEFAULT NULL,
  `fecha` date NOT NULL,
  `id_coor_reg` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- so_categoria_gr (F1)
CREATE TABLE IF NOT EXISTS `so_categoria_gr` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `so_categoria_gr_nombre_unique` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- so_categoria_gr_marca (F1)
CREATE TABLE IF NOT EXISTS `so_categoria_gr_marca` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_categoria_gr` int(10) unsigned NOT NULL,
  `id_marca` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_cat_marca` (`id_categoria_gr`,`id_marca`),
  KEY `so_categoria_gr_marca_id_marca_index` (`id_marca`),
  CONSTRAINT `so_categoria_gr_marca_id_categoria_gr_foreign` FOREIGN KEY (`id_categoria_gr`) REFERENCES `so_categoria_gr` (`id`) ON DELETE CASCADE,
  CONSTRAINT `so_categoria_gr_marca_id_marca_foreign` FOREIGN KEY (`id_marca`) REFERENCES `so_marca` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- so_segmento (F1)
CREATE TABLE IF NOT EXISTS `so_segmento` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `id_marca` int(11) NOT NULL,
  `fecha_desde` date DEFAULT NULL,
  `fecha_hasta` date DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_marca_segmento` (`id_marca`,`nombre`),
  KEY `so_segmento_id_marca_index` (`id_marca`),
  CONSTRAINT `so_segmento_id_marca_foreign` FOREIGN KEY (`id_marca`) REFERENCES `so_marca` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- so_incentivo_marca (F1)
CREATE TABLE IF NOT EXISTS `so_incentivo_marca` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_marca` int(11) NOT NULL,
  `id_segmento` int(10) unsigned NOT NULL,
  `valor_und` decimal(10,2) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_incentivo_marca_seg` (`id_marca`,`id_segmento`),
  KEY `so_incentivo_marca_id_segmento_index` (`id_segmento`),
  CONSTRAINT `so_incentivo_marca_id_marca_foreign` FOREIGN KEY (`id_marca`) REFERENCES `so_marca` (`id`) ON DELETE CASCADE,
  CONSTRAINT `so_incentivo_marca_id_segmento_foreign` FOREIGN KEY (`id_segmento`) REFERENCES `so_segmento` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- so_cuota_tienda (F1)
CREATE TABLE IF NOT EXISTS `so_cuota_tienda` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_tienda` int(11) NOT NULL,
  `id_categoria_gr` int(10) unsigned NOT NULL,
  `mes` tinyint(3) unsigned NOT NULL,
  `anio` smallint(5) unsigned NOT NULL,
  `cuota_und` int(10) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_cuota_tienda_cat_periodo` (`id_tienda`,`id_categoria_gr`,`mes`,`anio`),
  KEY `so_cuota_tienda_anio_mes_index` (`anio`,`mes`),
  KEY `so_cuota_tienda_id_categoria_gr_foreign` (`id_categoria_gr`),
  CONSTRAINT `so_cuota_tienda_id_categoria_gr_foreign` FOREIGN KEY (`id_categoria_gr`) REFERENCES `so_categoria_gr` (`id`) ON DELETE CASCADE,
  CONSTRAINT `so_cuota_tienda_id_tienda_foreign` FOREIGN KEY (`id_tienda`) REFERENCES `so_tiendas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- so_comision_v2 (F4)
CREATE TABLE IF NOT EXISTS `so_comision_v2` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_sellout` bigint(20) unsigned NOT NULL,
  `mes` tinyint(3) unsigned NOT NULL,
  `anio` smallint(5) unsigned NOT NULL,
  `comision_base_s` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `comision_incentivo_s` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `comision_total_s` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `tasa_aplicada` decimal(10,4) NOT NULL DEFAULT 0.0000,
  `comision_total_bs` decimal(14,2) NOT NULL DEFAULT 0.00,
  `cumple_cuota` tinyint(1) NOT NULL DEFAULT 0,
  `id_categoria_gr` int(10) unsigned DEFAULT NULL,
  `calculado_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `so_comision_v2_id_sellout_unique` (`id_sellout`),
  KEY `so_comision_v2_anio_mes_index` (`anio`,`mes`),
  KEY `so_comision_v2_id_categoria_gr_index` (`id_categoria_gr`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- PARTE 2 — AGREGAR COLUMNAS A TABLAS EXISTENTES (idempotente)
-- =====================================================================

-- so_products.id_segmento (solo agrega si no existe)
SET @col_exists = (SELECT COUNT(*) FROM information_schema.columns
                   WHERE table_schema = DATABASE()
                     AND table_name = 'so_products'
                     AND column_name = 'id_segmento');
SET @sql = IF(@col_exists = 0,
   'ALTER TABLE so_products ADD COLUMN id_segmento INT(10) UNSIGNED NULL AFTER id_linea, ADD INDEX so_products_id_segmento_index (id_segmento), ADD CONSTRAINT so_products_id_segmento_foreign FOREIGN KEY (id_segmento) REFERENCES so_segmento(id) ON DELETE SET NULL',
   'SELECT ''Columna id_segmento ya existe en so_products'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- so_marca.tiene_incentivo (solo agrega si no existe)
SET @col_exists = (SELECT COUNT(*) FROM information_schema.columns
                   WHERE table_schema = DATABASE()
                     AND table_name = 'so_marca'
                     AND column_name = 'tiene_incentivo');
SET @sql = IF(@col_exists = 0,
   'ALTER TABLE so_marca ADD COLUMN tiene_incentivo TINYINT(1) NOT NULL DEFAULT 0 AFTER companiaim_id',
   'SELECT ''Columna tiene_incentivo ya existe en so_marca'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- =====================================================================
-- PARTE 3 — REGISTRAR MIGRACIONES EN LA TABLA `migrations`
-- (para que Laravel sepa que ya están aplicadas si algún día corren artisan migrate)
-- =====================================================================

INSERT IGNORE INTO `migrations` (`migration`, `batch`) VALUES
('2025_07_10_080625_create_so_inv_tiendas_table', 2),
('2026_05_21_161801_create_so_categoria_gr_table', 2),
('2026_05_21_161802_create_so_categoria_gr_marca_table', 2),
('2026_05_21_161803_create_so_segmento_table', 2),
('2026_05_21_161804_create_so_incentivo_marca_table', 2),
('2026_05_21_161805_create_so_cuota_tienda_table', 2),
('2026_05_21_161806_add_segmento_and_incentivo_columns', 2),
('2026_05_23_120000_create_so_comision_v2_table', 2);

-- =====================================================================
-- PARTE 4 — DATOS INICIALES (categorías, segmentos, tarifas, marcas faltantes)
-- =====================================================================

-- 4.1 — Marcas faltantes (BURBERRY COTY id 77 y CHLOE COTY id 78)
INSERT IGNORE INTO `so_marca` (`id`, `marca`, `compania_id`, `companiaim_id`, `tiene_incentivo`)
SELECT 77, 'BURBERRY COTY', sc.id, sc.id, 0
FROM so_compania sc WHERE sc.compania LIKE 'MACOSARTO PRESTIGE%' LIMIT 1;

INSERT IGNORE INTO `so_marca` (`id`, `marca`, `compania_id`, `companiaim_id`, `tiene_incentivo`)
SELECT 78, 'CHLOE COTY', sc.id, sc.id, 0
FROM so_compania sc WHERE sc.compania LIKE 'MACOSARTO PRESTIGE%' LIMIT 1;

-- 4.2 — Categorías Gerente Regional
INSERT IGNORE INTO `so_categoria_gr` (`nombre`, `activo`, `created_at`, `updated_at`) VALUES
('FRAGANCIAS MACOSARTO', 1, NOW(), NOW()),
('FRAGANCIAS PUIG PRESTIGE', 1, NOW(), NOW()),
('FRAGANCIAS PUIG LIFE STYLE', 1, NOW(), NOW()),
('FRAGANCIAS MACOSARTO PRESTIGE', 1, NOW(), NOW()),
('FRAGANCIAS MACOSARTO PRESTIGE SUC MGTA', 1, NOW(), NOW()),
('CLINIQUE', 1, NOW(), NOW()),
('ESTEE LAUDER', 1, NOW(), NOW()),
('OLLE', 1, NOW(), NOW());

-- 4.3 — Asignación marca → categoría (61 vínculos)
-- Se usan los NOMBRES (no IDs) para que sea portable a cualquier BD donde los IDs varíen

-- FRAGANCIAS PUIG LIFE STYLE
INSERT IGNORE INTO so_categoria_gr_marca (id_categoria_gr, id_marca, created_at, updated_at)
SELECT c.id, m.id, NOW(), NOW()
FROM so_categoria_gr c, so_marca m
WHERE c.nombre = 'FRAGANCIAS PUIG LIFE STYLE'
  AND m.marca IN ('ADOLFO DOMINGUEZ','AGATHA RUIZ DE LA PRADA','ANTONIO BANDERAS','BENETTON','SHAKIRA');

-- FRAGANCIAS PUIG PRESTIGE
INSERT IGNORE INTO so_categoria_gr_marca (id_categoria_gr, id_marca, created_at, updated_at)
SELECT c.id, m.id, NOW(), NOW()
FROM so_categoria_gr c, so_marca m
WHERE c.nombre = 'FRAGANCIAS PUIG PRESTIGE'
  AND m.marca IN ('CAROLINA HERRERA','JEAN PAUL GAULTIER','NINA RICCI','PACO RABANNE','VALENTINO');

-- FRAGANCIAS MACOSARTO (37 marcas)
INSERT IGNORE INTO so_categoria_gr_marca (id_categoria_gr, id_marca, created_at, updated_at)
SELECT c.id, m.id, NOW(), NOW()
FROM so_categoria_gr c, so_marca m
WHERE c.nombre = 'FRAGANCIAS MACOSARTO'
  AND m.marca IN (
    'AIRVALL','ARMAND BASSI','BEYONCE','BOAST','BOURJOIS','BURBERRY','CANDY CRUSH','CARS','CHLOE',
    'COLLISTAR','CUSTO BARCELONA','DECLARE','DESIGUAL','DISNEY','DONNA KARAN','ENMANUEL UNGARO',
    'GUESS','HALLOWEN','HERMES','JOAQUIN CORTES','JUVENA','LOEWE','MANDARINA DUCK','MARLIES MULLER',
    'NAUTICA','PRADA','RIMMEL','ROBERTO CAVALLI','SALVATORE FERRAGAMO','SWISS  ARMY','TOMMY HILFIGER',
    'TOUS','TRUSSARDI','WOMENS SECRET','AIR VAL','REEBOK','MAC'
  );

-- FRAGANCIAS MACOSARTO PRESTIGE
INSERT IGNORE INTO so_categoria_gr_marca (id_categoria_gr, id_marca, created_at, updated_at)
SELECT c.id, m.id, NOW(), NOW()
FROM so_categoria_gr c, so_marca m
WHERE c.nombre = 'FRAGANCIAS MACOSARTO PRESTIGE'
  AND m.marca IN ('VICTORINOX','BURBERRY COTY','CHLOE COTY');

-- FRAGANCIAS MACOSARTO PRESTIGE SUC MGTA
INSERT IGNORE INTO so_categoria_gr_marca (id_categoria_gr, id_marca, created_at, updated_at)
SELECT c.id, m.id, NOW(), NOW()
FROM so_categoria_gr c, so_marca m
WHERE c.nombre = 'FRAGANCIAS MACOSARTO PRESTIGE SUC MGTA'
  AND m.marca IN ('CHANEL','HUGO BOSS','CALVIN KLEIN','GUCCI','DAVIDOFF','MARC JACOBS','LACOSTE','TIFFANY');

-- CLINIQUE
INSERT IGNORE INTO so_categoria_gr_marca (id_categoria_gr, id_marca, created_at, updated_at)
SELECT c.id, m.id, NOW(), NOW() FROM so_categoria_gr c, so_marca m
WHERE c.nombre = 'CLINIQUE' AND m.marca = 'CLINIQUE';

-- ESTEE LAUDER
INSERT IGNORE INTO so_categoria_gr_marca (id_categoria_gr, id_marca, created_at, updated_at)
SELECT c.id, m.id, NOW(), NOW() FROM so_categoria_gr c, so_marca m
WHERE c.nombre = 'ESTEE LAUDER' AND m.marca = 'ESTEE LAUDER';

-- OLLE
INSERT IGNORE INTO so_categoria_gr_marca (id_categoria_gr, id_marca, created_at, updated_at)
SELECT c.id, m.id, NOW(), NOW() FROM so_categoria_gr c, so_marca m
WHERE c.nombre = 'OLLE' AND m.marca = 'OLLE';

-- 4.4 — Marcar OLLE con incentivo activo
UPDATE so_marca SET tiene_incentivo = 1 WHERE marca = 'OLLE';

-- 4.5 — Segmentos OLLE
INSERT IGNORE INTO so_segmento (nombre, id_marca, fecha_desde, fecha_hasta, activo, created_at, updated_at)
SELECT 'FRAGANCIAS', m.id, NULL, NULL, 1, NOW(), NOW() FROM so_marca m WHERE m.marca='OLLE';
INSERT IGNORE INTO so_segmento (nombre, id_marca, fecha_desde, fecha_hasta, activo, created_at, updated_at)
SELECT 'COSMETICA/TRATAMIENTOS', m.id, NULL, NULL, 1, NOW(), NOW() FROM so_marca m WHERE m.marca='OLLE';
INSERT IGNORE INTO so_segmento (nombre, id_marca, fecha_desde, fecha_hasta, activo, created_at, updated_at)
SELECT 'MAKEUP', m.id, NULL, NULL, 1, NOW(), NOW() FROM so_marca m WHERE m.marca='OLLE';
INSERT IGNORE INTO so_segmento (nombre, id_marca, fecha_desde, fecha_hasta, activo, created_at, updated_at)
SELECT 'ESMALTES', m.id, NULL, NULL, 1, NOW(), NOW() FROM so_marca m WHERE m.marca='OLLE';
INSERT IGNORE INTO so_segmento (nombre, id_marca, fecha_desde, fecha_hasta, activo, created_at, updated_at)
SELECT 'KIT XMAS 2024', m.id, '2024-11-01', '2024-12-31', 1, NOW(), NOW() FROM so_marca m WHERE m.marca='OLLE';
INSERT IGNORE INTO so_segmento (nombre, id_marca, fecha_desde, fecha_hasta, activo, created_at, updated_at)
SELECT 'KIT MISS NOEL', m.id, NULL, '2026-05-31', 1, NOW(), NOW() FROM so_marca m WHERE m.marca='OLLE';
INSERT IGNORE INTO so_segmento (nombre, id_marca, fecha_desde, fecha_hasta, activo, created_at, updated_at)
SELECT 'KIT MADRES ESTANDAR', m.id, NULL, '2026-05-31', 1, NOW(), NOW() FROM so_marca m WHERE m.marca='OLLE';
INSERT IGNORE INTO so_segmento (nombre, id_marca, fecha_desde, fecha_hasta, activo, created_at, updated_at)
SELECT 'KIT MADRES PREMIUM', m.id, NULL, '2026-05-31', 1, NOW(), NOW() FROM so_marca m WHERE m.marca='OLLE';
INSERT IGNORE INTO so_segmento (nombre, id_marca, fecha_desde, fecha_hasta, activo, created_at, updated_at)
SELECT 'KIT PADRES 2024', m.id, '2024-05-01', '2024-06-30', 1, NOW(), NOW() FROM so_marca m WHERE m.marca='OLLE';

-- 4.6 — Tarifas $/und OLLE (incentivos por segmento)
INSERT IGNORE INTO so_incentivo_marca (id_marca, id_segmento, valor_und, activo, created_at, updated_at)
SELECT m.id, s.id, 3.00, 1, NOW(), NOW() FROM so_marca m JOIN so_segmento s ON s.id_marca=m.id
WHERE m.marca='OLLE' AND s.nombre='FRAGANCIAS';
INSERT IGNORE INTO so_incentivo_marca (id_marca, id_segmento, valor_und, activo, created_at, updated_at)
SELECT m.id, s.id, 3.00, 1, NOW(), NOW() FROM so_marca m JOIN so_segmento s ON s.id_marca=m.id
WHERE m.marca='OLLE' AND s.nombre='COSMETICA/TRATAMIENTOS';
INSERT IGNORE INTO so_incentivo_marca (id_marca, id_segmento, valor_und, activo, created_at, updated_at)
SELECT m.id, s.id, 2.00, 1, NOW(), NOW() FROM so_marca m JOIN so_segmento s ON s.id_marca=m.id
WHERE m.marca='OLLE' AND s.nombre='MAKEUP';
INSERT IGNORE INTO so_incentivo_marca (id_marca, id_segmento, valor_und, activo, created_at, updated_at)
SELECT m.id, s.id, 1.00, 1, NOW(), NOW() FROM so_marca m JOIN so_segmento s ON s.id_marca=m.id
WHERE m.marca='OLLE' AND s.nombre='ESMALTES';
INSERT IGNORE INTO so_incentivo_marca (id_marca, id_segmento, valor_und, activo, created_at, updated_at)
SELECT m.id, s.id, 7.00, 1, NOW(), NOW() FROM so_marca m JOIN so_segmento s ON s.id_marca=m.id
WHERE m.marca='OLLE' AND s.nombre='KIT XMAS 2024';
INSERT IGNORE INTO so_incentivo_marca (id_marca, id_segmento, valor_und, activo, created_at, updated_at)
SELECT m.id, s.id, 5.00, 1, NOW(), NOW() FROM so_marca m JOIN so_segmento s ON s.id_marca=m.id
WHERE m.marca='OLLE' AND s.nombre='KIT MISS NOEL';
INSERT IGNORE INTO so_incentivo_marca (id_marca, id_segmento, valor_und, activo, created_at, updated_at)
SELECT m.id, s.id, 3.00, 1, NOW(), NOW() FROM so_marca m JOIN so_segmento s ON s.id_marca=m.id
WHERE m.marca='OLLE' AND s.nombre='KIT MADRES ESTANDAR';
INSERT IGNORE INTO so_incentivo_marca (id_marca, id_segmento, valor_und, activo, created_at, updated_at)
SELECT m.id, s.id, 5.00, 1, NOW(), NOW() FROM so_marca m JOIN so_segmento s ON s.id_marca=m.id
WHERE m.marca='OLLE' AND s.nombre='KIT MADRES PREMIUM';
INSERT IGNORE INTO so_incentivo_marca (id_marca, id_segmento, valor_und, activo, created_at, updated_at)
SELECT m.id, s.id, 3.00, 1, NOW(), NOW() FROM so_marca m JOIN so_segmento s ON s.id_marca=m.id
WHERE m.marca='OLLE' AND s.nombre='KIT PADRES 2024';

-- =====================================================================
-- FINALIZAR
-- =====================================================================
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- VERIFICACIÓN POST-MIGRACIÓN (puede correr esto manualmente después)
-- =====================================================================
-- SELECT '8 categorías:', COUNT(*) FROM so_categoria_gr;
-- SELECT '61 marcas asignadas:', COUNT(*) FROM so_categoria_gr_marca;
-- SELECT '9 segmentos OLLE:', COUNT(*) FROM so_segmento;
-- SELECT '9 incentivos OLLE:', COUNT(*) FROM so_incentivo_marca;
-- SELECT 'OLLE tiene_incentivo=1:', id, marca, tiene_incentivo FROM so_marca WHERE marca='OLLE';
-- SELECT 'Marcas 77 y 78:', id, marca FROM so_marca WHERE id IN (77,78);
