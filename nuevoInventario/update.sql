USE MarisqueriaDB;

UPDATE insumos SET imagen = 'img/camaron.jpg' WHERE nombre LIKE '%Camarón%';
UPDATE insumos SET imagen = 'img/filete.jpg' WHERE nombre LIKE '%Filete%';
UPDATE insumos SET imagen = 'img/pulpo.jpg' WHERE nombre LIKE '%Pulpo%';
UPDATE insumos SET imagen = 'img/tenedor.jpg' WHERE nombre LIKE '%Tenedor%';
UPDATE insumos SET imagen = 'img/refresco.jpg' WHERE nombre LIKE '%Refresco%';
UPDATE insumos SET imagen = 'img/cajas.jpg' WHERE nombre LIKE '%Cajas%';