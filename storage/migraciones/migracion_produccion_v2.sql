-- =====================================================================
-- Migración de Producción v2 — MACO SellOut
-- =====================================================================
-- Fecha: 2026-05-29
-- Autor: Miguel Rondón (con asistencia de Claude)
--
-- Incluye TODO lo desarrollado desde el despliegue F6 (23-may-2026):
--
--   1. Tabla so_forma_pago + datos
--   2. Columnas en so_consultores: id_forma_pago, banco, cuenta, telefono, ciudad
--   3. Datos de 75 consultores (forma de pago, ciudad, banco, cuenta, teléfono)
--   4. Columnas alternas en so_products: cod_barra2..5 + sus índices
--   5. Columna so_categoria_gr.orden + índice
--   6. 3 categorías nuevas (FRAGANCIAS VICTORINOX, CHANEL, COTY)
--   7. Reasignación de 12 marcas a las nuevas categorías
--   8. Eliminar 2 categorías obsoletas
--
-- IDEMPOTENTE: puede ejecutarse varias veces sin romper data.
-- Requiere MariaDB 10.0+ o MySQL 8.0+ (usa IF NOT EXISTS en ADD COLUMN).
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- =====================================================================
-- BLOQUE 1: Tabla so_forma_pago
-- =====================================================================
CREATE TABLE IF NOT EXISTS so_forma_pago (
  id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(150) NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY so_forma_pago_nombre_unique (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Datos base de formas de pago (4 entradas)
INSERT IGNORE INTO so_forma_pago (id, nombre, activo, created_at, updated_at) VALUES
(1, 'TEBCA MACOSARTO',                  1, NOW(), NOW()),
(2, 'TEBCA MACOSARTO ISLA',             1, NOW(), NOW()),
(3, 'TRANSFERENCIA TESORERIA',          1, NOW(), NOW()),
(4, 'TRANSFERENCIA TESORERIA MARGARITA',1, NOW(), NOW());

-- =====================================================================
-- BLOQUE 2: Columnas nuevas en so_consultores
-- =====================================================================
ALTER TABLE so_consultores
  ADD COLUMN IF NOT EXISTS id_forma_pago INT(10) UNSIGNED NULL AFTER compania_id,
  ADD COLUMN IF NOT EXISTS banco         VARCHAR(100)     NULL AFTER id_forma_pago,
  ADD COLUMN IF NOT EXISTS cuenta        VARCHAR(50)      NULL AFTER banco,
  ADD COLUMN IF NOT EXISTS telefono      VARCHAR(50)      NULL AFTER cuenta,
  ADD COLUMN IF NOT EXISTS ciudad        VARCHAR(100)     NULL AFTER telefono;

-- Índice + FK a so_forma_pago (envuelto en procedure para que no falle si ya existen)
DROP PROCEDURE IF EXISTS _maco_add_consultor_idx;
DELIMITER $$
CREATE PROCEDURE _maco_add_consultor_idx()
BEGIN
  IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'so_consultores' AND INDEX_NAME = 'so_consultores_id_forma_pago_index') THEN
    ALTER TABLE so_consultores ADD INDEX so_consultores_id_forma_pago_index (id_forma_pago);
  END IF;
  IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'so_consultores' AND CONSTRAINT_NAME = 'so_consultores_id_forma_pago_foreign') THEN
    ALTER TABLE so_consultores ADD CONSTRAINT so_consultores_id_forma_pago_foreign
      FOREIGN KEY (id_forma_pago) REFERENCES so_forma_pago(id) ON DELETE SET NULL;
  END IF;
END$$
DELIMITER ;
CALL _maco_add_consultor_idx();
DROP PROCEDURE IF EXISTS _maco_add_consultor_idx;

-- =====================================================================
-- BLOQUE 3: Columnas cod_barra2..5 en so_products
-- =====================================================================
ALTER TABLE so_products
  ADD COLUMN IF NOT EXISTS cod_barra2 VARCHAR(20) NULL AFTER cod_barra,
  ADD COLUMN IF NOT EXISTS cod_barra3 VARCHAR(20) NULL AFTER cod_barra2,
  ADD COLUMN IF NOT EXISTS cod_barra4 VARCHAR(20) NULL AFTER cod_barra3,
  ADD COLUMN IF NOT EXISTS cod_barra5 VARCHAR(20) NULL AFTER cod_barra4;

DROP PROCEDURE IF EXISTS _maco_add_codbarra_idx;
DELIMITER $$
CREATE PROCEDURE _maco_add_codbarra_idx()
BEGIN
  IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'so_products' AND INDEX_NAME = 'so_products_cod_barra2_index') THEN
    ALTER TABLE so_products ADD INDEX so_products_cod_barra2_index (cod_barra2);
  END IF;
  IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'so_products' AND INDEX_NAME = 'so_products_cod_barra3_index') THEN
    ALTER TABLE so_products ADD INDEX so_products_cod_barra3_index (cod_barra3);
  END IF;
  IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'so_products' AND INDEX_NAME = 'so_products_cod_barra4_index') THEN
    ALTER TABLE so_products ADD INDEX so_products_cod_barra4_index (cod_barra4);
  END IF;
  IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'so_products' AND INDEX_NAME = 'so_products_cod_barra5_index') THEN
    ALTER TABLE so_products ADD INDEX so_products_cod_barra5_index (cod_barra5);
  END IF;
END$$
DELIMITER ;
CALL _maco_add_codbarra_idx();
DROP PROCEDURE IF EXISTS _maco_add_codbarra_idx;

-- =====================================================================
-- BLOQUE 4: Columna orden en so_categoria_gr
-- =====================================================================
ALTER TABLE so_categoria_gr
  ADD COLUMN IF NOT EXISTS orden SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER nombre;

DROP PROCEDURE IF EXISTS _maco_add_categoria_idx;
DELIMITER $$
CREATE PROCEDURE _maco_add_categoria_idx()
BEGIN
  IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'so_categoria_gr' AND INDEX_NAME = 'so_categoria_gr_orden_index') THEN
    ALTER TABLE so_categoria_gr ADD INDEX so_categoria_gr_orden_index (orden);
  END IF;
END$$
DELIMITER ;
CALL _maco_add_categoria_idx();
DROP PROCEDURE IF EXISTS _maco_add_categoria_idx;

-- =====================================================================
-- BLOQUE 5: Reorganización de categorías
-- =====================================================================
-- 5a. Crear las 3 categorías nuevas (si no existen)
INSERT IGNORE INTO so_categoria_gr (nombre, activo, orden, created_at, updated_at) VALUES
('FRAGANCIAS VICTORINOX', 1, 7, NOW(), NOW()),
('CHANEL',                1, 8, NOW(), NOW()),
('COTY',                  1, 9, NOW(), NOW());

-- 5b. Asignar orden a las categorías existentes
UPDATE so_categoria_gr SET orden = 1 WHERE nombre = 'FRAGANCIAS MACOSARTO';
UPDATE so_categoria_gr SET orden = 2 WHERE nombre = 'FRAGANCIAS PUIG PRESTIGE';
UPDATE so_categoria_gr SET orden = 3 WHERE nombre = 'FRAGANCIAS PUIG LIFE STYLE';
UPDATE so_categoria_gr SET orden = 4 WHERE nombre = 'OLLE';
UPDATE so_categoria_gr SET orden = 5 WHERE nombre = 'ESTEE LAUDER';
UPDATE so_categoria_gr SET orden = 6 WHERE nombre = 'CLINIQUE';
UPDATE so_categoria_gr SET orden = 7 WHERE nombre = 'FRAGANCIAS VICTORINOX';
UPDATE so_categoria_gr SET orden = 8 WHERE nombre = 'CHANEL';
UPDATE so_categoria_gr SET orden = 9 WHERE nombre = 'COTY';

-- 5c. Borrar asignaciones actuales de las 12 marcas que vamos a re-categorizar
DELETE cm FROM so_categoria_gr_marca cm
JOIN so_marca m ON m.id = cm.id_marca
WHERE m.marca IN ('VICTORINOX', 'CHANEL', 'HUGO BOSS', 'CALVIN KLEIN', 'GUCCI',
                  'DAVIDOFF', 'MARC JACOBS', 'LACOSTE', 'TIFFANY',
                  'BURBERRY COTY', 'CHLOE COTY', 'MAC');

-- 5d. Reasignar marcas
-- VICTORINOX → FRAGANCIAS VICTORINOX
INSERT INTO so_categoria_gr_marca (id_categoria_gr, id_marca, created_at, updated_at)
SELECT c.id, m.id, NOW(), NOW()
FROM so_categoria_gr c, so_marca m
WHERE c.nombre = 'FRAGANCIAS VICTORINOX' AND m.marca = 'VICTORINOX';

-- CHANEL → CHANEL
INSERT INTO so_categoria_gr_marca (id_categoria_gr, id_marca, created_at, updated_at)
SELECT c.id, m.id, NOW(), NOW()
FROM so_categoria_gr c, so_marca m
WHERE c.nombre = 'CHANEL' AND m.marca = 'CHANEL';

-- 9 marcas → COTY
INSERT INTO so_categoria_gr_marca (id_categoria_gr, id_marca, created_at, updated_at)
SELECT c.id, m.id, NOW(), NOW()
FROM so_categoria_gr c, so_marca m
WHERE c.nombre = 'COTY'
  AND m.marca IN ('HUGO BOSS', 'CALVIN KLEIN', 'GUCCI', 'DAVIDOFF',
                  'MARC JACOBS', 'LACOSTE', 'TIFFANY', 'BURBERRY COTY', 'CHLOE COTY');

-- MAC → FRAGANCIAS MACOSARTO
INSERT INTO so_categoria_gr_marca (id_categoria_gr, id_marca, created_at, updated_at)
SELECT c.id, m.id, NOW(), NOW()
FROM so_categoria_gr c, so_marca m
WHERE c.nombre = 'FRAGANCIAS MACOSARTO' AND m.marca = 'MAC';

-- 5e. Eliminar las 2 categorías obsoletas (si quedaran)
DELETE cm FROM so_categoria_gr_marca cm
JOIN so_categoria_gr c ON c.id = cm.id_categoria_gr
WHERE c.nombre IN ('FRAGANCIAS MACOSARTO PRESTIGE', 'FRAGANCIAS MACOSARTO PRESTIGE SUC MGTA');

DELETE FROM so_categoria_gr
WHERE nombre IN ('FRAGANCIAS MACOSARTO PRESTIGE', 'FRAGANCIAS MACOSARTO PRESTIGE SUC MGTA');

-- =====================================================================
-- BLOQUE 6: Datos de 75 consultores (forma_pago, banco, cuenta, telefono, ciudad)
-- =====================================================================
-- Idempotente: cada UPDATE busca por CI; si la cédula no existe simplemente no hace nada.
-- Nota: las celdas NULL son las que están vacías en el cuadro de la gerente.

UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=29584848;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Maracay' WHERE ci=9648396;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Punto Fijo' WHERE ci=24621423;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=17185924;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=5454821;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=6210200;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=11943429;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=11691705;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=6303720;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=8034791;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=10525970;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Maracay' WHERE ci=7264670;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Porlamar' WHERE ci=6507798;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Porlamar' WHERE ci=21324438;
UPDATE so_consultores SET id_forma_pago=3, banco='Mercantil', cuenta='0105-0749-9217-4906-2208', telefono='0424.571.76.38', ciudad='Barquisimeto' WHERE ci=14877032;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Punto Fijo' WHERE ci=10972497;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Maracaibo' WHERE ci=7804512;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=998713;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=9164814;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=9119961;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=15581590;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=6792816;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Valencia' WHERE ci=8796138;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Maracay' WHERE ci=12957606;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Porlamar' WHERE ci=4653620;
UPDATE so_consultores SET id_forma_pago=2, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Porlamar' WHERE ci=12921130;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Punto Fijo' WHERE ci=18698301;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Valencia' WHERE ci=6902058;
UPDATE so_consultores SET id_forma_pago=2, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Porlamar' WHERE ci=15005940;
UPDATE so_consultores SET id_forma_pago=2, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Porlamar' WHERE ci=19317879;
UPDATE so_consultores SET id_forma_pago=2, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Porlamar' WHERE ci=20113963;
UPDATE so_consultores SET id_forma_pago=2, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Porlamar' WHERE ci=22890540;
UPDATE so_consultores SET id_forma_pago=2, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Porlamar' WHERE ci=12776482;
UPDATE so_consultores SET id_forma_pago=4, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Porlamar' WHERE ci=6895904;
UPDATE so_consultores SET id_forma_pago=2, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Porlamar' WHERE ci=14841674;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=12395872;
UPDATE so_consultores SET id_forma_pago=3, banco='Banesco', cuenta='0134-0874-20-8743015159', telefono=NULL, ciudad='Caracas' WHERE ci=9967642;
UPDATE so_consultores SET id_forma_pago=4, banco='Banesco', cuenta='0134-0563-83-5631038107', telefono='0426-288.25.05', ciudad='Porlamar' WHERE ci=7816585;
UPDATE so_consultores SET id_forma_pago=4, banco='Venezuela', cuenta='0102-0668-54-0000053895', telefono=NULL, ciudad='Porlamar' WHERE ci=14572723;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Porlamar' WHERE ci=9422324;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Porlamar' WHERE ci=12315707;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=14897076;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=12294050;
UPDATE so_consultores SET id_forma_pago=4, banco='Banesco', cuenta='0134-1079-83-0001001347', telefono=NULL, ciudad='Porlamar' WHERE ci=18776081;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Maturin' WHERE ci=4986784;
UPDATE so_consultores SET id_forma_pago=2, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Porlamar' WHERE ci=13827869;
UPDATE so_consultores SET id_forma_pago=3, banco='Mercantil', cuenta='0105-0114-8911-1425-4762', telefono='0412-.204.84.24', ciudad='Caracas' WHERE ci=12113759;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=11464881;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=13433640;
UPDATE so_consultores SET id_forma_pago=2, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Porlamar' WHERE ci=6767741;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=12069570;
UPDATE so_consultores SET id_forma_pago=3, banco='Mercantil', cuenta='0105-0231-4312-3104-2060', telefono='0412.686.21.37', ciudad='Puerto Ordaz' WHERE ci=11561175;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Maracaibo' WHERE ci=11451502;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Porlamar' WHERE ci=13812927;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=20614168;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Valencia' WHERE ci=21019493;
UPDATE so_consultores SET id_forma_pago=3, banco='Banesco', cuenta='0134-0946-3900-0150-3742', telefono='0414-210.95.48', ciudad='Caracas' WHERE ci=12115444;
UPDATE so_consultores SET id_forma_pago=3, banco='Venezuela', cuenta='0102-0133-1801-0005-1658', telefono='0412-970.30.12', ciudad='Caracas' WHERE ci=11165760;
UPDATE so_consultores SET id_forma_pago=4, banco='Venezuela', cuenta='0102-0144-61-0006790521', telefono=NULL, ciudad='Porlamar' WHERE ci=9912046;
UPDATE so_consultores SET id_forma_pago=3, banco='Banesco', cuenta='0134-0218-39-2182045597', telefono=NULL, ciudad='Barquisimeto' WHERE ci=16795181;
UPDATE so_consultores SET id_forma_pago=3, banco='Mercantil', cuenta='0105-0114-81-1114254797', telefono=NULL, ciudad='Caracas' WHERE ci=13715383;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=21328116;
UPDATE so_consultores SET id_forma_pago=1, banco='Venezuela', cuenta='0102-0383-01-0000305776', telefono=NULL, ciudad='Caracas' WHERE ci=27788578;
UPDATE so_consultores SET id_forma_pago=3, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=19010699;
UPDATE so_consultores SET id_forma_pago=1, banco='Provincial', cuenta='0108-0016-1115-00020486', telefono=NULL, ciudad='Caracas' WHERE ci=11405872;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=29537761;
UPDATE so_consultores SET id_forma_pago=1, banco='Banesco', cuenta='0134-0339-28-3391113489', telefono=NULL, ciudad='Caracas' WHERE ci=18162752;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=16764022;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Valencia' WHERE ci=19860867;
UPDATE so_consultores SET id_forma_pago=3, banco='Venezuela', cuenta='0102-0102-17-0000233660', telefono=NULL, ciudad='Caracas' WHERE ci=17239850;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=11313496;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=26337255;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Caracas' WHERE ci=30115912;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Valencia' WHERE ci=11086124;
UPDATE so_consultores SET id_forma_pago=1, banco=NULL, cuenta=NULL, telefono=NULL, ciudad='Porlamar' WHERE ci=16809678;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- VERIFICACIONES (no son obligatorias, solo para validar)
-- =====================================================================
SELECT '=== Categorías finales ===' AS info;
SELECT id, nombre, orden, activo FROM so_categoria_gr ORDER BY orden;

SELECT '=== Conteo marcas por categoría ===' AS info;
SELECT c.nombre, c.orden, COUNT(cm.id_marca) AS marcas
FROM so_categoria_gr c
LEFT JOIN so_categoria_gr_marca cm ON cm.id_categoria_gr = c.id
GROUP BY c.id, c.nombre, c.orden ORDER BY c.orden;

SELECT '=== Formas de pago ===' AS info;
SELECT id, nombre, activo FROM so_forma_pago ORDER BY id;

SELECT '=== Consultores con datos cargados ===' AS info;
SELECT COUNT(*) AS total,
       COUNT(id_forma_pago) AS con_forma_pago,
       COUNT(banco) AS con_banco,
       COUNT(cuenta) AS con_cuenta,
       COUNT(telefono) AS con_telefono,
       COUNT(ciudad) AS con_ciudad
FROM so_consultores;

SELECT '=== Columnas alternas en so_products ===' AS info;
SELECT COUNT(*) AS productos_con_cod_barra2 FROM so_products WHERE cod_barra2 IS NOT NULL;
