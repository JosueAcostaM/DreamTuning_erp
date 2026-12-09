-- =====================================================================
-- Dream Tuning ERP · Base de datos mínima: LOGIN + INVENTARIO BÁSICO
-- PostgreSQL 16 · Ejecutar en pgAdmin conectado a la base "dream_tuning"
-- (clic derecho en dream_tuning > Query Tool > pegar > F5)
-- Ventas, servicios, auditoría y triggers se agregan después.
-- =====================================================================
BEGIN;

-- ---------- SEGURIDAD ----------
CREATE TABLE seg_rol (
  id_seg_rol integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nombre varchar(20) NOT NULL UNIQUE                 -- ADMIN, CAJERO, LAVADOR
);

CREATE TABLE seg_usuario (
  id_seg_usuario integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  codigo varchar(20) NOT NULL UNIQUE,                -- se usa para iniciar sesión
  nombres varchar(80) NOT NULL,
  correo varchar(120) UNIQUE,
  clave varchar(255) NOT NULL,                       -- hash bcrypt
  id_seg_rol integer NOT NULL REFERENCES seg_rol,
  activo boolean NOT NULL DEFAULT true,
  remember_token varchar(100),                       -- "recordarme" de Laravel
  version integer NOT NULL DEFAULT 0
);

-- ---------- INVENTARIO ----------
CREATE TABLE inv_unidad (
  codigo varchar(10) PRIMARY KEY,
  nombre varchar(40) NOT NULL
);

CREATE TABLE inv_categoria (
  id_inv_categoria integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nombre varchar(60) NOT NULL UNIQUE
);

CREATE TABLE inv_proveedor (
  id_inv_proveedor integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nombre varchar(100) NOT NULL UNIQUE,
  telefono varchar(15),
  activo boolean NOT NULL DEFAULT true
);

CREATE TABLE inv_producto (
  id_inv_producto integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  codigo varchar(30) NOT NULL UNIQUE,
  nombre varchar(120) NOT NULL,
  id_inv_categoria integer NOT NULL REFERENCES inv_categoria,
  marca varchar(60),
  tipo_producto char(1) NOT NULL DEFAULT 'V'
        CONSTRAINT ck_producto_tipo CHECK (tipo_producto IN ('V','I','A')),   -- V venta · I insumo · A ambos
  unidad varchar(10) NOT NULL DEFAULT 'UN' REFERENCES inv_unidad,
  descripcion varchar(500),
  imagen_url varchar(300),
  especificaciones jsonb,
  precio_costo numeric(10,2) NOT NULL CHECK (precio_costo >= 0),
  precio_venta numeric(10,2) NOT NULL CHECK (precio_venta >= 0),
  stock_actual numeric(12,3) NOT NULL DEFAULT 0 CONSTRAINT ck_producto_stock CHECK (stock_actual >= 0),
  stock_minimo numeric(12,3) NOT NULL DEFAULT 0 CHECK (stock_minimo >= 0),
  visible_catalogo boolean NOT NULL DEFAULT true,
  activo boolean NOT NULL DEFAULT true,
  version integer NOT NULL DEFAULT 0,
  CONSTRAINT ck_producto_catalogo CHECK (NOT (tipo_producto = 'I' AND visible_catalogo))
);

-- Kardex: cada entrada o salida de stock deja una fila
CREATE TABLE inv_movimiento (
  id_inv_movimiento integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  id_inv_producto integer NOT NULL REFERENCES inv_producto,
  tipo char(2) NOT NULL CONSTRAINT ck_movimiento_tipo CHECK (tipo IN ('EN','SV','SU','DV','AP','AN')),
      -- EN entrada · SV salida por venta · SU salida por uso interno
      -- DV devolución · AP ajuste positivo · AN ajuste negativo
  cantidad numeric(12,3) NOT NULL CHECK (cantidad > 0),
  saldo numeric(12,3) NOT NULL CHECK (saldo >= 0),   -- stock resultante
  costo_unitario numeric(10,2),
  motivo varchar(120) NOT NULL,
  id_inv_proveedor integer REFERENCES inv_proveedor,
  documento varchar(30),                             -- factura o nota del proveedor
  id_seg_usuario integer NOT NULL REFERENCES seg_usuario,
  fecha timestamptz NOT NULL DEFAULT now()
);
-- (cuando se cree ven_venta se agrega: id_ven_venta integer REFERENCES ven_venta)

-- ---------- ÍNDICES ----------
CREATE INDEX ix_usuario_rol          ON seg_usuario (id_seg_rol);
CREATE INDEX ix_producto_categoria   ON inv_producto (id_inv_categoria);
CREATE INDEX ix_producto_unidad      ON inv_producto (unidad);
CREATE INDEX ix_movimiento_prod      ON inv_movimiento (id_inv_producto, fecha);
CREATE INDEX ix_movimiento_usuario   ON inv_movimiento (id_seg_usuario);
CREATE INDEX ix_movimiento_proveedor ON inv_movimiento (id_inv_proveedor);

-- ---------- DATOS INICIALES ----------
INSERT INTO seg_rol(nombre) VALUES ('ADMIN'),('CAJERO'),('LAVADOR');

INSERT INTO inv_unidad(codigo, nombre) VALUES
  ('UN','Unidad'),('PAR','Par'),('JGO','Juego'),('L','Litro'),('ML','Mililitro'),
  ('GAL','Galón'),('KG','Kilogramo'),('G','Gramo');

INSERT INTO inv_categoria(nombre) VALUES
  ('Aceites'),('Filtros'),('Volantes'),('Alerones'),('Limpieza');

-- Usuario administrador inicial. Código: admin · Clave temporal: Admin123*  (cámbiela al entrar)
INSERT INTO seg_usuario(codigo, nombres, correo, clave, id_seg_rol)
SELECT 'admin', 'Administrador', 'admin@dreamtuning.local',
       '$2y$12$9uK5ugqt3iK5qdarDepCBOp.2V9Bz2xAR4j3Wlu81zXvxB9DJPlf6', id_seg_rol
FROM seg_rol WHERE nombre = 'ADMIN';

-- Productos de ejemplo (bórrelos cuando cargue el inventario real)
INSERT INTO inv_producto(codigo, nombre, id_inv_categoria, marca, tipo_producto, unidad, precio_costo, precio_venta, stock_actual, stock_minimo, visible_catalogo)
SELECT v.codigo, v.nombre, c.id_inv_categoria, v.marca, v.tipo, v.unidad, v.costo, v.venta, v.stock, v.minimo, v.visible
FROM (VALUES
  ('ACE-5W30', 'Aceite sintético 5W-30', 'Aceites',  'Mobil',  'V', 'L',  6.00,  9.00, 20, 5, true),
  ('FIL-ACE1', 'Filtro de aceite universal', 'Filtros', 'Bosch', 'V', 'UN', 3.50,  6.50, 15, 4, true),
  ('VOL-DEP1', 'Volante deportivo 14"', 'Volantes', 'Momo',  'V', 'UN', 60.00, 110.00, 3, 1, true),
  ('ALE-001',  'Alerón trasero universal', 'Alerones', NULL, 'V', 'UN', 45.00, 85.00, 2, 1, true),
  ('SHA-001',  'Shampoo para autos (insumo)', 'Limpieza', 'Meguiar''s', 'I', 'L', 4.00, 0.00, 30, 8, false)
) AS v(codigo, nombre, categoria, marca, tipo, unidad, costo, venta, stock, minimo, visible)
JOIN inv_categoria c ON c.nombre = v.categoria;

-- Kardex inicial: una entrada por cada producto de ejemplo
INSERT INTO inv_movimiento(id_inv_producto, tipo, cantidad, saldo, costo_unitario, motivo, id_seg_usuario)
SELECT p.id_inv_producto, 'EN', p.stock_actual, p.stock_actual, p.precio_costo, 'Inventario inicial',
       (SELECT id_seg_usuario FROM seg_usuario WHERE codigo = 'admin')
FROM inv_producto p WHERE p.stock_actual > 0;

COMMIT;
