START TRANSACTION;

-- Sustituye el marcador genérico por fotografías oficiales de cada modelo.
UPDATE motos m
INNER JOIN marcas ma ON ma.id = m.marca_id
SET m.imagen = CASE
    WHEN ma.nombre = 'KTM' AND m.modelo = '250 Duke' THEN 'img/motos/ktm-250-duke/duke-250-negra-01.png'
    WHEN ma.nombre = 'Suzuki' AND m.modelo = 'Gixxer SF 250' THEN 'img/motos/suzuki-gixxer-sf250/gixxer-sf250-01.jpg'
    WHEN ma.nombre = 'Suzuki' AND m.modelo = 'Gixxer Naked 250' THEN 'img/motos/suzuki-gixxer-naked250/gixxer-naked250-azul-01.png'
    ELSE m.imagen
END,
    m.color = CASE
        WHEN ma.nombre = 'Suzuki' AND m.modelo = 'Gixxer SF 250' THEN 'Azul'
        ELSE m.color
    END
WHERE (ma.nombre = 'KTM' AND m.modelo = '250 Duke')
   OR (ma.nombre = 'Suzuki' AND m.modelo IN ('Gixxer SF 250', 'Gixxer Naked 250'));

UPDATE moto_colores c
INNER JOIN motos m ON m.id = c.moto_id
INNER JOIN marcas ma ON ma.id = m.marca_id
SET c.nombre = 'Azul', c.codigo_hex = '#1269B0'
WHERE ma.nombre = 'Suzuki' AND m.modelo = 'Gixxer SF 250' AND c.nombre = 'Negro';

UPDATE moto_imagenes mi
INNER JOIN motos m ON m.id = mi.moto_id
INNER JOIN marcas ma ON ma.id = m.marca_id
SET mi.ruta = m.imagen,
    mi.texto_alt = CONCAT(ma.nombre, ' ', m.modelo, ' vista principal')
WHERE mi.ruta = 'img/motos/foto-no-disponible.svg'
  AND ((ma.nombre = 'KTM' AND m.modelo = '250 Duke')
    OR (ma.nombre = 'Suzuki' AND m.modelo IN ('Gixxer SF 250', 'Gixxer Naked 250')));

INSERT INTO moto_color_imagenes (color_id, ruta, texto_alt, orden)
SELECT c.id, m.imagen, CONCAT(ma.nombre, ' ', m.modelo, ' ', c.nombre, ' vista principal'), 1
FROM moto_colores c
INNER JOIN motos m ON m.id = c.moto_id
INNER JOIN marcas ma ON ma.id = m.marca_id
WHERE ((ma.nombre = 'KTM' AND m.modelo = '250 Duke')
   OR (ma.nombre = 'Suzuki' AND m.modelo IN ('Gixxer SF 250', 'Gixxer Naked 250')))
  AND NOT EXISTS (
      SELECT 1 FROM moto_color_imagenes mci
      WHERE mci.color_id = c.id AND mci.ruta = m.imagen
  );

COMMIT;
