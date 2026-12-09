-- Corrige únicamente los textos conocidos que llegaron dañados en la carga inicial.
START TRANSACTION;
UPDATE moto_especificaciones SET grupo = REPLACE(grupo, 'Tecnolog├¡a', 'Tecnología')
WHERE grupo = 'Tecnolog├¡a';
UPDATE moto_especificaciones AS danada
LEFT JOIN moto_especificaciones AS correcta ON correcta.moto_id = danada.moto_id AND correcta.nombre = 'Configuración'
SET danada.nombre = 'Configuración'
WHERE danada.nombre = 'Configuraci├│n' AND correcta.id IS NULL;
UPDATE moto_especificaciones SET valor = REPLACE(REPLACE(REPLACE(valor, 'tracci├│n', 'tracción'), 'refrigeraci├│n', 'refrigeración'), 'l├¡quida', 'líquida')
WHERE valor LIKE '%tracci├│n%' OR valor LIKE '%refrigeraci├│n%' OR valor LIKE '%l├¡quida%';
COMMIT;
