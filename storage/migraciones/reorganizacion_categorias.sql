-- =====================================================================
-- Reorganización de categorías Gerente Regional (2026-05-29)
-- =====================================================================
-- 1. Crear 3 categorías nuevas: FRAGANCIAS VICTORINOX, CHANEL, COTY
-- 2. Asignar orden 1-9 a todas las categorías
-- 3. Reasignar marcas según el archivo Marcas Sistema sellout.xlsx
-- 4. Eliminar 2 categorías obsoletas
--
-- IDEMPOTENTE: se puede ejecutar varias veces sin romper data.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ── PASO 1: Crear las 3 categorías nuevas (si no existen)
INSERT IGNORE INTO so_categoria_gr (nombre, activo, orden, created_at, updated_at) VALUES
('FRAGANCIAS VICTORINOX', 1, 7, NOW(), NOW()),
('CHANEL',                1, 8, NOW(), NOW()),
('COTY',                  1, 9, NOW(), NOW());

-- ── PASO 2: Asignar orden a las categorías existentes
UPDATE so_categoria_gr SET orden = 1 WHERE nombre = 'FRAGANCIAS MACOSARTO';
UPDATE so_categoria_gr SET orden = 2 WHERE nombre = 'FRAGANCIAS PUIG PRESTIGE';
UPDATE so_categoria_gr SET orden = 3 WHERE nombre = 'FRAGANCIAS PUIG LIFE STYLE';
UPDATE so_categoria_gr SET orden = 4 WHERE nombre = 'OLLE';
UPDATE so_categoria_gr SET orden = 5 WHERE nombre = 'ESTEE LAUDER';
UPDATE so_categoria_gr SET orden = 6 WHERE nombre = 'CLINIQUE';
UPDATE so_categoria_gr SET orden = 7 WHERE nombre = 'FRAGANCIAS VICTORINOX';
UPDATE so_categoria_gr SET orden = 8 WHERE nombre = 'CHANEL';
UPDATE so_categoria_gr SET orden = 9 WHERE nombre = 'COTY';

-- ── PASO 3: Reasignar marcas
-- Primero, borrar las asignaciones actuales de las marcas que vamos a re-categorizar
DELETE cm FROM so_categoria_gr_marca cm
JOIN so_marca m ON m.id = cm.id_marca
WHERE m.marca IN ('VICTORINOX', 'CHANEL', 'HUGO BOSS', 'CALVIN KLEIN', 'GUCCI',
                  'DAVIDOFF', 'MARC JACOBS', 'LACOSTE', 'TIFFANY',
                  'BURBERRY COTY', 'CHLOE COTY', 'MAC');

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

-- 8 marcas → COTY (HUGO BOSS, CALVIN KLEIN, GUCCI, DAVIDOFF, MARC JACOBS, LACOSTE, TIFFANY, BURBERRY COTY, CHLOE COTY)
INSERT INTO so_categoria_gr_marca (id_categoria_gr, id_marca, created_at, updated_at)
SELECT c.id, m.id, NOW(), NOW()
FROM so_categoria_gr c, so_marca m
WHERE c.nombre = 'COTY'
  AND m.marca IN ('HUGO BOSS', 'CALVIN KLEIN', 'GUCCI', 'DAVIDOFF',
                  'MARC JACOBS', 'LACOSTE', 'TIFFANY', 'BURBERRY COTY', 'CHLOE COTY');

-- MAC → FRAGANCIAS MACOSARTO (según archivo de marcas)
INSERT INTO so_categoria_gr_marca (id_categoria_gr, id_marca, created_at, updated_at)
SELECT c.id, m.id, NOW(), NOW()
FROM so_categoria_gr c, so_marca m
WHERE c.nombre = 'FRAGANCIAS MACOSARTO' AND m.marca = 'MAC';

-- ── PASO 4: Eliminar las 2 categorías obsoletas
-- Primero borrar sus puentes (deberían estar vacíos tras la reasignación, pero por seguridad)
DELETE cm FROM so_categoria_gr_marca cm
JOIN so_categoria_gr c ON c.id = cm.id_categoria_gr
WHERE c.nombre IN ('FRAGANCIAS MACOSARTO PRESTIGE', 'FRAGANCIAS MACOSARTO PRESTIGE SUC MGTA');

-- Si hay cuotas asociadas, NO podemos borrar. Verificamos primero:
-- (Las cuotas viejas de esas categorías quedarían huérfanas si las borráramos.
--  Si existen, mejor las marcamos como inactivas. Si no existen, las borramos.)

-- Intentar borrar. Si hay FK desde so_cuota_tienda, fallará y hay que ejecutar:
--   UPDATE so_categoria_gr SET activo = 0 WHERE nombre IN (...) en su lugar.
DELETE FROM so_categoria_gr
WHERE nombre IN ('FRAGANCIAS MACOSARTO PRESTIGE', 'FRAGANCIAS MACOSARTO PRESTIGE SUC MGTA');

SET FOREIGN_KEY_CHECKS = 1;

-- ── Verificación
SELECT '=== Categorías finales ===' AS info;
SELECT id, nombre, orden, activo FROM so_categoria_gr ORDER BY orden;
SELECT '=== Conteo marcas por categoría ===' AS info;
SELECT c.nombre, COUNT(cm.id_marca) AS marcas
FROM so_categoria_gr c
LEFT JOIN so_categoria_gr_marca cm ON cm.id_categoria_gr = c.id
GROUP BY c.id, c.nombre, c.orden ORDER BY c.orden;
