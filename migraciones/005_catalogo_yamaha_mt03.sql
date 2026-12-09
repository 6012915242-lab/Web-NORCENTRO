
START TRANSACTION;

-- 1. Obtener la marca Yamaha
SET @marca_id = (
    SELECT id FROM marcas
    WHERE nombre = 'Yamaha'
    AND estado = 'Activo'
    LIMIT 1
);

-- 2. Registrar la motocicleta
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

-- Identificar si la motocicleta es nueva
SET @moto_nueva = ROW_COUNT();

-- 3. Obtener el ID de la motocicleta
SET @moto_id = (
    SELECT id FROM motos
    WHERE marca_id = @marca_id
    AND modelo = 'MT-03'
    LIMIT 1
);

-- 4. Registrar los tres colores disponibles
INSERT INTO moto_colores (
    moto_id, nombre, codigo_hex, orden
)
SELECT
    @moto_id,
    colores.nombre,
    colores.codigo_hex,
    colores.orden
FROM (
    SELECT
        'Azul' AS nombre,
        '#1746A2' AS codigo_hex,
        1 AS orden

    UNION ALL SELECT 'Gris', '#A3A3A3', 2
    UNION ALL SELECT 'Negro', '#222222', 3
) AS colores
WHERE @moto_id IS NOT NULL
AND NOT EXISTS (
    SELECT 1 FROM moto_colores mc
    WHERE mc.moto_id = @moto_id
    AND mc.nombre = colores.nombre
);

-- 5. Registrar la galeria principal
INSERT INTO moto_imagenes (
    moto_id, ruta, texto_alt, orden, es_principal
)
SELECT
    @moto_id,
    galeria.ruta,
    galeria.texto_alt,
    galeria.orden,
    galeria.es_principal
FROM (
    SELECT
        'img/motos/yamaha-mt03/azul-01.jpg' AS ruta,
        'Yamaha MT-03 Vista 1' AS texto_alt,
        1 AS orden,
        1 AS es_principal

    UNION ALL SELECT
        'img/motos/yamaha-mt03/azul-02.png',
        'Yamaha MT-03 Vista 2', 2, 0

    UNION ALL SELECT
        'img/motos/yamaha-mt03/azul-03.png',
        'Yamaha MT-03 Vista 3', 3, 0

    UNION ALL SELECT
        'img/motos/yamaha-mt03/azul-04.png',
        'Yamaha MT-03 Vista 4', 4, 0
) AS galeria
WHERE @moto_id IS NOT NULL
AND NOT EXISTS (
    SELECT 1 FROM moto_imagenes mi
    WHERE mi.moto_id = @moto_id
    AND mi.ruta = galeria.ruta
);

-- 6. Registrar las imagenes de cada color
INSERT INTO moto_color_imagenes (
    color_id, ruta, texto_alt, orden
)
SELECT
    c.id,
    fotos.ruta,
    fotos.texto_alt,
    fotos.orden
FROM moto_colores c
INNER JOIN (

    -- COLOR AZUL: 4 fotografias

    SELECT
        'Azul' AS color,
        'img/motos/yamaha-mt03/azul-01.jpg' AS ruta,
        'Yamaha MT-03 Azul Vista 1' AS texto_alt,
        1 AS orden

    UNION ALL SELECT
        'Azul',
        'img/motos/yamaha-mt03/azul-02.png',
        'Yamaha MT-03 Azul Vista 2', 2

    UNION ALL SELECT
        'Azul',
        'img/motos/yamaha-mt03/azul-03.png',
        'Yamaha MT-03 Azul Vista 3', 3

    UNION ALL SELECT
        'Azul',
        'img/motos/yamaha-mt03/azul-04.png',
        'Yamaha MT-03 Azul Vista 4', 4

    -- COLOR GRIS: 4 fotografias

    UNION ALL SELECT
        'Gris',
        'img/motos/yamaha-mt03/gris-01.png',
        'Yamaha MT-03 Gris Vista 1', 1

    UNION ALL SELECT
        'Gris',
        'img/motos/yamaha-mt03/gris-02.png',
        'Yamaha MT-03 Gris Vista 2', 2

    UNION ALL SELECT
        'Gris',
        'img/motos/yamaha-mt03/gris-03.png',
        'Yamaha MT-03 Gris Vista 3', 3

    UNION ALL SELECT
        'Gris',
        'img/motos/yamaha-mt03/gris-04.png',
        'Yamaha MT-03 Gris Vista 4', 4

    -- COLOR NEGRO: 3 fotografias

    UNION ALL SELECT
        'Negro',
        'img/motos/yamaha-mt03/negro-01.png',
        'Yamaha MT-03 Negro Vista 1', 1

    UNION ALL SELECT
        'Negro',
        'img/motos/yamaha-mt03/negro-02.png',
        'Yamaha MT-03 Negro Vista 2', 2

    UNION ALL SELECT
        'Negro',
        'img/motos/yamaha-mt03/negro-03.png',
        'Yamaha MT-03 Negro Vista 3', 3

) AS fotos ON fotos.color = c.nombre

WHERE c.moto_id = @moto_id
AND NOT EXISTS (
    SELECT 1 FROM moto_color_imagenes mci
    WHERE mci.color_id = c.id
    AND mci.ruta = fotos.ruta
);

-- 7. Registrar cinco unidades iniciales
INSERT INTO unidades_moto (
    moto_id, codigo_serie, estado
)
SELECT
    @moto_id,
    CONCAT('NC-MT03-', unidades.numero),
    'Disponible'
FROM (
    SELECT '001' AS numero
    UNION ALL SELECT '002'
    UNION ALL SELECT '003'
    UNION ALL SELECT '004'
    UNION ALL SELECT '005'
) AS unidades
WHERE @moto_id IS NOT NULL
AND @moto_nueva = 1
AND NOT EXISTS (
    SELECT 1 FROM unidades_moto um
    WHERE um.codigo_serie =
        CONCAT('NC-MT03-', unidades.numero)
);

COMMIT;
