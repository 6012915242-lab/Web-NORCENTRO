START TRANSACTION;

-- Catálogo complementario: precios referenciales sujetos a confirmación comercial.

-- Honda CB300 Twister
SET @marca_honda = (SELECT id FROM marcas WHERE nombre = 'Honda' AND estado = 'Activo' LIMIT 1);
INSERT INTO motos (marca_id, modelo, cilindrada, color, precio, descripcion, anio, imagen, estado)
SELECT @marca_honda, 'CB300 Twister', 293, 'Azul', 14706.50,
       'Motocicleta naked urbana de 293 cc, con inyección electrónica y seis velocidades.', 2026,
       'img/motos/foto-no-disponible.svg', 'Activo'
WHERE @marca_honda IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM motos WHERE marca_id = @marca_honda AND modelo = 'CB300 Twister');
SET @honda_nueva = ROW_COUNT();
SET @honda_id = (SELECT id FROM motos WHERE marca_id = @marca_honda AND modelo = 'CB300 Twister' LIMIT 1);

-- KTM 250 Duke
SET @marca_ktm = (SELECT id FROM marcas WHERE nombre = 'KTM' AND estado = 'Activo' LIMIT 1);
INSERT INTO motos (marca_id, modelo, cilindrada, color, precio, descripcion, anio, imagen, estado)
SELECT @marca_ktm, '250 Duke', 249, 'Naranja', 23990.00,
       'Motocicleta naked de 249 cc, refrigeración líquida, seis velocidades y equipamiento LED.', 2026,
       'img/motos/foto-no-disponible.svg', 'Activo'
WHERE @marca_ktm IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM motos WHERE marca_id = @marca_ktm AND modelo = '250 Duke');
SET @ktm_nueva = ROW_COUNT();
SET @ktm_id = (SELECT id FROM motos WHERE marca_id = @marca_ktm AND modelo = '250 Duke' LIMIT 1);

-- Suzuki Gixxer SF 250
SET @marca_suzuki = (SELECT id FROM marcas WHERE nombre = 'Suzuki' AND estado = 'Activo' LIMIT 1);
INSERT INTO motos (marca_id, modelo, cilindrada, color, precio, descripcion, anio, imagen, estado)
SELECT @marca_suzuki, 'Gixxer SF 250', 249, 'Negro', 15900.00,
       'Motocicleta deportiva carenada de 249 cc, inyección electrónica, ABS y seis velocidades.', 2026,
       'img/motos/foto-no-disponible.svg', 'Activo'
WHERE @marca_suzuki IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM motos WHERE marca_id = @marca_suzuki AND modelo = 'Gixxer SF 250');
SET @suzuki_nueva = ROW_COUNT();
SET @suzuki_id = (SELECT id FROM motos WHERE marca_id = @marca_suzuki AND modelo = 'Gixxer SF 250' LIMIT 1);

INSERT INTO moto_colores (moto_id, nombre, codigo_hex, orden)
SELECT @honda_id, 'Azul', '#1E5AA8', 1 WHERE @honda_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM moto_colores WHERE moto_id = @honda_id AND nombre = 'Azul')
UNION ALL
SELECT @ktm_id, 'Naranja', '#FF6600', 1 WHERE @ktm_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM moto_colores WHERE moto_id = @ktm_id AND nombre = 'Naranja')
UNION ALL
SELECT @suzuki_id, 'Negro', '#1C1C1C', 1 WHERE @suzuki_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM moto_colores WHERE moto_id = @suzuki_id AND nombre = 'Negro');

INSERT INTO moto_imagenes (moto_id, ruta, texto_alt, orden, es_principal)
SELECT id, 'img/motos/foto-no-disponible.svg', CONCAT(marca, ' ', modelo, ' - fotografía pendiente'), 1, 1
FROM (
    SELECT @honda_id AS id, 'Honda' AS marca, 'CB300 Twister' AS modelo
    UNION ALL SELECT @ktm_id, 'KTM', '250 Duke'
    UNION ALL SELECT @suzuki_id, 'Suzuki', 'Gixxer SF 250'
) AS nuevas
WHERE id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM moto_imagenes mi WHERE mi.moto_id = nuevas.id AND mi.ruta = 'img/motos/foto-no-disponible.svg');

INSERT INTO moto_especificaciones (moto_id, grupo, nombre, valor, orden, fuente_url)
SELECT @honda_id, 'Motor', 'Cilindrada', '293 cc', 1, 'https://motos.honda.com.pe/producto-cb300-twister'
WHERE @honda_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM moto_especificaciones WHERE moto_id = @honda_id AND nombre = 'Cilindrada')
UNION ALL SELECT @honda_id, 'Motor', 'Transmisión', '6 velocidades', 2, 'https://motos.honda.com.pe/producto-cb300-twister'
WHERE @honda_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM moto_especificaciones WHERE moto_id = @honda_id AND nombre = 'Transmisión')
UNION ALL SELECT @ktm_id, 'Motor', 'Cilindrada', '249.07 cc', 1, 'https://www.ktm.com/es-pe/models/naked-bike/2026-ktm-250-duke.html'
WHERE @ktm_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM moto_especificaciones WHERE moto_id = @ktm_id AND nombre = 'Cilindrada')
UNION ALL SELECT @ktm_id, 'Motor', 'Potencia', '31 PS', 2, 'https://www.ktm.com/es-pe/models/naked-bike/2026-ktm-250-duke.html'
WHERE @ktm_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM moto_especificaciones WHERE moto_id = @ktm_id AND nombre = 'Potencia')
UNION ALL SELECT @ktm_id, 'Motor', 'Transmisión', '6 velocidades', 3, 'https://www.ktm.com/es-pe/models/naked-bike/2026-ktm-250-duke.html'
WHERE @ktm_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM moto_especificaciones WHERE moto_id = @ktm_id AND nombre = 'Transmisión')
UNION ALL SELECT @suzuki_id, 'Motor', 'Cilindrada', '249 cc', 1, 'https://ads.suzukimotos.pe/gixxer-sf-250/'
WHERE @suzuki_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM moto_especificaciones WHERE moto_id = @suzuki_id AND nombre = 'Cilindrada')
UNION ALL SELECT @suzuki_id, 'Motor', 'Potencia', '26.1 HP a 9,000 rpm', 2, 'https://ads.suzukimotos.pe/gixxer-sf-250/'
WHERE @suzuki_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM moto_especificaciones WHERE moto_id = @suzuki_id AND nombre = 'Potencia')
UNION ALL SELECT @suzuki_id, 'Motor', 'Transmisión', '6 velocidades', 3, 'https://ads.suzukimotos.pe/gixxer-sf-250/'
WHERE @suzuki_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM moto_especificaciones WHERE moto_id = @suzuki_id AND nombre = 'Transmisión');

INSERT INTO unidades_moto (moto_id, codigo_serie, estado)
SELECT @honda_id, CONCAT('NC-CB300-', numero), 'Disponible' FROM (SELECT '001' AS numero UNION ALL SELECT '002' UNION ALL SELECT '003') AS unidades
WHERE @honda_id IS NOT NULL AND @honda_nueva = 1
UNION ALL
SELECT @ktm_id, CONCAT('NC-DUKE250-', numero), 'Disponible' FROM (SELECT '001' AS numero UNION ALL SELECT '002' UNION ALL SELECT '003') AS unidades
WHERE @ktm_id IS NOT NULL AND @ktm_nueva = 1
UNION ALL
SELECT @suzuki_id, CONCAT('NC-GSXSF250-', numero), 'Disponible' FROM (SELECT '001' AS numero UNION ALL SELECT '002' UNION ALL SELECT '003') AS unidades
WHERE @suzuki_id IS NOT NULL AND @suzuki_nueva = 1;

COMMIT;
