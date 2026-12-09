START TRANSACTION;

-- Completa el catálogo Suzuki sin reactivar marcas que el administrador dejó inactivas.
SET @marca_id = (SELECT id FROM marcas WHERE nombre = 'Suzuki' AND estado = 'Activo' LIMIT 1);

INSERT INTO motos (marca_id, modelo, cilindrada, color, precio, descripcion, anio, imagen, estado)
SELECT @marca_id, 'Gixxer Naked 250', 249, 'Azul', 14900.00,
       'Motocicleta naked deportiva de 249 cc, inyección electrónica y seis velocidades.', 2026,
       'img/motos/foto-no-disponible.svg', 'Activo'
WHERE @marca_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM motos WHERE marca_id = @marca_id AND modelo = 'Gixxer Naked 250');

SET @moto_nueva = ROW_COUNT();
SET @moto_id = (SELECT id FROM motos WHERE marca_id = @marca_id AND modelo = 'Gixxer Naked 250' LIMIT 1);

INSERT INTO moto_colores (moto_id, nombre, codigo_hex, orden)
SELECT @moto_id, 'Azul', '#1E5AA8', 1
WHERE @moto_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM moto_colores WHERE moto_id = @moto_id AND nombre = 'Azul');

INSERT INTO moto_imagenes (moto_id, ruta, texto_alt, orden, es_principal)
SELECT @moto_id, 'img/motos/foto-no-disponible.svg', 'Suzuki Gixxer Naked 250 - fotografía pendiente', 1, 1
WHERE @moto_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM moto_imagenes WHERE moto_id = @moto_id AND ruta = 'img/motos/foto-no-disponible.svg');

INSERT INTO moto_especificaciones (moto_id, grupo, nombre, valor, orden, fuente_url)
SELECT @moto_id, 'Motor', 'Cilindrada', '249 cc', 1, 'https://www.suzukimotos.pe/gixxer-naked-250/'
WHERE @moto_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM moto_especificaciones WHERE moto_id = @moto_id AND nombre = 'Cilindrada')
UNION ALL
SELECT @moto_id, 'Motor', 'Potencia', '26.1 HP a 9,000 rpm', 2, 'https://www.suzukimotos.pe/gixxer-naked-250/'
WHERE @moto_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM moto_especificaciones WHERE moto_id = @moto_id AND nombre = 'Potencia')
UNION ALL
SELECT @moto_id, 'Motor', 'Transmisión', '6 velocidades', 3, 'https://www.suzukimotos.pe/gixxer-naked-250/'
WHERE @moto_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM moto_especificaciones WHERE moto_id = @moto_id AND nombre = 'Transmisión');

INSERT INTO unidades_moto (moto_id, codigo_serie, estado)
SELECT @moto_id, CONCAT('NC-GX250-', numero), 'Disponible'
FROM (SELECT '001' AS numero UNION ALL SELECT '002' UNION ALL SELECT '003') AS unidades
WHERE @moto_id IS NOT NULL AND @moto_nueva = 1;

COMMIT;
