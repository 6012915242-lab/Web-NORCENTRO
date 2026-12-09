
START TRANSACTION;

SET @marca_id = (
    SELECT id FROM marcas
    WHERE nombre = 'Yamaha'
    AND estado = 'Activo'
    LIMIT 1
);

INSERT INTO motos (
    marca_id, modelo, cilindrada, color,
    precio, descripcion, anio, imagen, estado
)
SELECT
    @marca_id,
    'MT-03',
    321,
    'Azul',
    24990.00,
    'Motocicleta naked deportiva de 321 cc, ideal para desplazamientos urbanos y carretera.',
    2026,
    'img/motos/yamaha-mt03/azul-01.jpg',
    'Activo'
WHERE @marca_id IS NOT NULL
AND NOT EXISTS (
    SELECT 1 FROM motos
    WHERE marca_id = @marca_id
    AND modelo = 'MT-03'
);

SET @moto_id = IF(ROW_COUNT() = 1, LAST_INSERT_ID(), NULL);

INSERT INTO moto_colores (
    moto_id, nombre, codigo_hex, orden
)
SELECT @moto_id, 'Azul', '#1746A2', 1
WHERE @moto_id IS NOT NULL;

INSERT INTO moto_imagenes (
    moto_id, ruta, texto_alt, orden, es_principal
)
SELECT
    @moto_id,
    'img/motos/yamaha-mt03/azul-01.jpg',
    'Yamaha MT-03 Azul',
    1,
    1
WHERE @moto_id IS NOT NULL;

INSERT INTO unidades_moto (
    moto_id, codigo_serie, estado
)
SELECT @moto_id, CONCAT('NC-MT03-', numero), 'Disponible'
FROM (
    SELECT '001' AS numero
    UNION ALL SELECT '002'
    UNION ALL SELECT '003'
    UNION ALL SELECT '004'
    UNION ALL SELECT '005'
) AS unidades
WHERE @moto_id IS NOT NULL;

COMMIT;
