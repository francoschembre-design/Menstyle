-- =========================================================
-- MenStyle - Script de instalación de base de datos
-- =========================================================
-- Ejecutar UNA sola vez al instalar.
-- Crea las tablas, inserta el admin por defecto y carga
-- los productos de muestra con sus variantes.
-- =========================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS pedido_items;
DROP TABLE IF EXISTS pedidos;
DROP TABLE IF EXISTS variantes;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS admins;

-- ---------- PRODUCTOS ----------
CREATE TABLE productos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(200) NOT NULL,
  slug VARCHAR(220) UNIQUE,
  descripcion TEXT,
  precio DECIMAL(10,2) NOT NULL,
  precio_oferta DECIMAL(10,2) DEFAULT NULL,
  categoria VARCHAR(100),
  imagen_principal VARCHAR(300),
  activo TINYINT(1) DEFAULT 1,
  destacado TINYINT(1) DEFAULT 0,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- VARIANTES (talla x color) ----------
CREATE TABLE variantes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  producto_id INT NOT NULL,
  talla VARCHAR(20),
  color VARCHAR(50),
  color_hex VARCHAR(10),
  stock INT DEFAULT 0,
  sku VARCHAR(100),
  FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- PEDIDOS ----------
CREATE TABLE pedidos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre_cliente VARCHAR(200),
  telefono VARCHAR(50),
  direccion TEXT,
  total DECIMAL(10,2),
  estado ENUM('pendiente','confirmado','enviado','entregado','cancelado') DEFAULT 'pendiente',
  stock_descontado TINYINT(1) DEFAULT 0,
  notas TEXT,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- DETALLE PEDIDOS ----------
CREATE TABLE pedido_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT NOT NULL,
  producto_id INT NOT NULL,
  variante_id INT,
  talla VARCHAR(20),
  color VARCHAR(50),
  cantidad INT NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
  FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- ADMINS ----------
CREATE TABLE admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(100) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- =========================================================
-- USUARIO ADMIN POR DEFECTO
-- Usuario: franco
-- Password: franco
-- =========================================================
INSERT INTO admins (usuario, password_hash) VALUES
('franco', '$2y$10$D0PlLr6BRmgIShlehuPj7OyuMHPXiA1QKubsOt/hZNAUiJA3zDfv2');

-- =========================================================
-- PRODUCTOS DE MUESTRA (leídos de /fotos/)
-- =========================================================

INSERT INTO productos (nombre, slug, descripcion, precio, categoria, imagen_principal, destacado) VALUES
('Franela de Compresión', 'franela-compresion',
 'Franela técnica de compresión, tela respirable y ajuste atlético. Ideal para entrenamiento o uso diario con estilo.',
 12.99, 'mas_vendidos', '/uploads/productos/franela-compresion.jpg', 1),

('Hoodie Essentials', 'hoodie-essentials',
 'Hoodie unisex línea Essentials. Algodón premium, capucha con cordón ajustable y bolsillo canguro. Comodidad y estilo todo el día.',
 18.99, 'mas_vendidos', '/uploads/productos/hoodie-essentials.jpg', 1),

('Nike Track Jacket', 'nike-track-jacket',
 'Chaqueta Nike Track con cierre completo, cuello alto y rayas laterales. Look deportivo elegante para la calle.',
 17.99, 'mas_vendidos', '/uploads/productos/nike-track-jacket.jpg', 1),

('Shorts Nike', 'shorts-nike',
 'Shorts Nike con tela dri-fit, cintura elástica y cordón. Frescos y livianos para clima caluroso.',
 8.99, 'general', '/uploads/productos/shorts-nike.jpg', 1),

('Baggy Short', 'baggy-short',
 'Baggy short estilo urbano, corte holgado y caída relajada. Para combinar con franela o hoodie.',
 8.99, 'general', '/uploads/productos/baggy-short.jpg', 1);

-- =========================================================
-- VARIANTES (Tallas S,M,L,XL × Colores) por producto
-- =========================================================

-- Producto 1: Franela de Compresión
INSERT INTO variantes (producto_id, talla, color, color_hex, stock, sku) VALUES
(1,'S','Negro','#000000',5,'FRC-S-NEG'),
(1,'M','Negro','#000000',8,'FRC-M-NEG'),
(1,'L','Negro','#000000',6,'FRC-L-NEG'),
(1,'XL','Negro','#000000',3,'FRC-XL-NEG'),
(1,'S','Blanco','#FFFFFF',4,'FRC-S-BLA'),
(1,'M','Blanco','#FFFFFF',6,'FRC-M-BLA'),
(1,'L','Blanco','#FFFFFF',5,'FRC-L-BLA'),
(1,'XL','Blanco','#FFFFFF',2,'FRC-XL-BLA');

-- Producto 2: Hoodie Essentials
INSERT INTO variantes (producto_id, talla, color, color_hex, stock, sku) VALUES
(2,'S','Negro','#000000',4,'HDE-S-NEG'),
(2,'M','Negro','#000000',7,'HDE-M-NEG'),
(2,'L','Negro','#000000',6,'HDE-L-NEG'),
(2,'XL','Negro','#000000',3,'HDE-XL-NEG'),
(2,'S','Gris','#808080',3,'HDE-S-GRI'),
(2,'M','Gris','#808080',5,'HDE-M-GRI'),
(2,'L','Gris','#808080',4,'HDE-L-GRI'),
(2,'XL','Gris','#808080',2,'HDE-XL-GRI'),
(2,'M','Beige','#D9C3A0',3,'HDE-M-BEI'),
(2,'L','Beige','#D9C3A0',3,'HDE-L-BEI');

-- Producto 3: Nike Track Jacket
INSERT INTO variantes (producto_id, talla, color, color_hex, stock, sku) VALUES
(3,'S','Negro','#000000',3,'NTJ-S-NEG'),
(3,'M','Negro','#000000',5,'NTJ-M-NEG'),
(3,'L','Negro','#000000',4,'NTJ-L-NEG'),
(3,'XL','Negro','#000000',2,'NTJ-XL-NEG'),
(3,'M','Azul','#1E3A8A',4,'NTJ-M-AZU'),
(3,'L','Azul','#1E3A8A',3,'NTJ-L-AZU');

-- Producto 4: Shorts Nike
INSERT INTO variantes (producto_id, talla, color, color_hex, stock, sku) VALUES
(4,'S','Negro','#000000',6,'SHN-S-NEG'),
(4,'M','Negro','#000000',8,'SHN-M-NEG'),
(4,'L','Negro','#000000',7,'SHN-L-NEG'),
(4,'XL','Negro','#000000',4,'SHN-XL-NEG'),
(4,'M','Gris','#808080',5,'SHN-M-GRI'),
(4,'L','Gris','#808080',4,'SHN-L-GRI');

-- Producto 5: Baggy Short
INSERT INTO variantes (producto_id, talla, color, color_hex, stock, sku) VALUES
(5,'S','Negro','#000000',5,'BGS-S-NEG'),
(5,'M','Negro','#000000',7,'BGS-M-NEG'),
(5,'L','Negro','#000000',6,'BGS-L-NEG'),
(5,'XL','Negro','#000000',3,'BGS-XL-NEG'),
(5,'M','Caqui','#B5A07A',4,'BGS-M-CAQ'),
(5,'L','Caqui','#B5A07A',3,'BGS-L-CAQ');
