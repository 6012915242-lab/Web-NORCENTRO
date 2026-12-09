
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
    'WR450F',
    450,
    'Azul',
    45897.00,
    'Motocicleta de enduro de 450 cc, motor DOHC de cuatro tiempos y refrigeracion liquida.',
    2026,
    'img/motos/yamaha-wr450f/wr450f-azul-01.png',
    'Activo'
WHERE @marca_id IS NOT NULL
AND NOT EXISTS (
    SELECT 1 FROM motos
    WHERE marca_id = @marca_id
    AND modelo = 'WR450F'
);

SET @moto_nueva = ROW_COUNT();

-- 3. Obtener el ID de la motocicleta
SET @moto_id = (
    SELECT id FROM motos
    WHERE marca_id = @marca_id
    AND modelo = 'WR450F'
    LIMIT 1
);

-- 4. Corregir la imagen principal
UPDATE motos
SET imagen =
    'img/motos/yamaha-wr450f/wr450f-azul-01.png'
WHERE id = @moto_id;

-- 5. Registrar el color azul
INSERT INTO moto_colores (
    moto_id, nombre, codigo_hex, orden
)
SELECT @moto_id, 'Azul', '#1746A2', 1
WHERE @moto_id IS NOT NULL
AND NOT EXISTS (
    SELECT 1 FROM moto_colores
    WHERE moto_id = @moto_id
    AND nombre = 'Azul'
);

-- 6. Eliminar las rutas incorrectas anteriores
DELETE FROM moto_imagenes
WHERE moto_id = @moto_id
AND ruta IN (
    'img/motos/yamaha-wr450f/azul-01.png',
    'img/motos/yamaha-wr450f/azul-02.png',
    'img/motos/yamaha-wr450f/azul-03.png',
    'img/motos/yamaha-wr450f/azul-04.png'
);

DELETE i
FROM moto_color_imagenes i
INNER JOIN moto_colores c
    ON c.id = i.color_id
WHERE c.moto_id = @moto_id
AND c.nombre = 'Azul'
AND i.ruta IN (
    'img/motos/yamaha-wr450f/azul-01.png',
    'img/motos/yamaha-wr450f/azul-02.png',
    'img/motos/yamaha-wr450f/azul-03.png',
    'img/motos/yamaha-wr450f/azul-04.png'
);

-- 7. Registrar las tres vistas principales
INSERT INTO moto_imagenes (
    moto_id, ruta, texto_alt, orden, es_principal
)
SELECT
    @moto_id,
    CONCAT('img/motos/yamaha-wr450f/', g.archivo),
    CONCAT('Yamaha WR450F Vista ', g.orden),
    g.orden,
    g.es_principal
FROM (
    SELECT
        'wr450f-azul-01.png' AS archivo,
        1 AS orden,
        1 AS es_principal

    UNION ALL SELECT 'wr450f-azul-02.png', 2, 0
    UNION ALL SELECT 'wr450f-azul-03.png', 3, 0

) AS g
WHERE @moto_id IS NOT NULL
AND NOT EXISTS (
    SELECT 1 FROM moto_imagenes mi
    WHERE mi.moto_id = @moto_id
    AND mi.ruta = CONCAT(
        'img/motos/yamaha-wr450f/', g.archivo
    )
);

-- 8. Registrar las tres imagenes del color azul
INSERT INTO moto_color_imagenes (
    color_id, ruta, texto_alt, orden
)
SELECT
    c.id,
    CONCAT('img/motos/yamaha-wr450f/', f.archivo),
    CONCAT('Yamaha WR450F Azul Vista ', f.orden),
    f.orden
FROM moto_colores c
CROSS JOIN (
    SELECT
        'wr450f-azul-01.png' AS archivo,
        1 AS orden

    UNION ALL SELECT 'wr450f-azul-02.png', 2
    UNION ALL SELECT 'wr450f-azul-03.png', 3

) AS f
WHERE c.moto_id = @moto_id
AND c.nombre = 'Azul'
AND NOT EXISTS (
    SELECT 1 FROM moto_color_imagenes i
    WHERE i.color_id = c.id
    AND i.ruta = CONCAT(
        'img/motos/yamaha-wr450f/', f.archivo
    )
);

-- 9. Registrar cinco unidades iniciales
INSERT INTO unidades_moto (
    moto_id, codigo_serie, estado
)
SELECT
    @moto_id,
    CONCAT('NC-WR450F-', unidades.numero),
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
        CONCAT('NC-WR450F-', unidades.numero)
);

COMMIT;
