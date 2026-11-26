USE MarisqueriaDB;

CREATE TABLE IF NOT EXISTS insumos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    cantidad INT NOT NULL DEFAULT 0,
    unidad_medida VARCHAR(20) DEFAULT 'pz', -- Ej: kg, lt, pz, caja
    categoria ENUM('Pez', 'Cubiertos', 'Bebidas', 'materiales') NOT NULL,
    stock_minimo INT DEFAULT 5,
    imagen TEXT,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insertar datos iniciales de ejemplo
INSERT INTO insumos (nombre, cantidad, unidad_medida, categoria, imagen) VALUES
('Camarón', 2, 'kg', 'Pez', 'https://images.unsplash.com/photo-1565680018434-b513d5e5fd47?auto=format&fit=crop&w=400&q=80'),
('Filete de Pescado', 15, 'kg', 'Pez', 'https://images.unsplash.com/photo-1534422298391-e4f8c172dddb?auto=format&fit=crop&w=400&q=80'),
('Pulpo Fresco', 8, 'kg', 'Pez', 'https://charal.com.mx/wp-content/uploads/2026/03/PULPO_CRUDO_4_6.jpg'),
('Tenedor Marisquero', 40, 'pz', 'Cubiertos', 'https://jopco.net/wp-content/uploads/2023/05/WI-0035-07-623x623.jpg'),
('Refresco Cola', 24, 'pz', 'Bebidas', 'https://images.unsplash.com/photo-1622483767028-3f66f32aef97?auto=format&fit=crop&w=400&q=80'),
('Cajas de Empaque', 100, 'pz', 'materiales', 'https://www.adosa.com.mx/media/catalog/product/0/8/085410_1.jpg?quality=100&fit=bounds&height=580&width=580');