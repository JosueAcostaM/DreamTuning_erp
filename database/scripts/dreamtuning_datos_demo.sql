-- =====================================================================
-- Dream Tuning ERP · DATOS DE EJEMPLO (inventario + usuarios + kardex)
-- Ejecutar DESPUÉS de dreamtuning_login_inventario.sql, en la base "dream_tuning".
-- Agrega: 4 categorías, 5 proveedores, 4 usuarios, 23 productos y su kardex
-- (entradas, ventas, uso interno y ajustes de los últimos ~50 días).
-- Contraseña de los 4 usuarios nuevos: Demo123*
-- Solo se puede ejecutar UNA vez.
-- =====================================================================
BEGIN;

DO $$
BEGIN
  IF EXISTS (SELECT 1 FROM inv_producto WHERE codigo = 'ACE-10W40') THEN
    RAISE EXCEPTION 'Los datos de ejemplo ya fueron cargados en esta base.';
  END IF;
END $$;

-- ---------- CATEGORÍAS NUEVAS ----------
INSERT INTO inv_categoria(nombre) VALUES
  ('Aditivos'),('Ceras y pulido'),('Iluminación'),('Interiores')
ON CONFLICT (nombre) DO NOTHING;

-- ---------- PROVEEDORES ----------
INSERT INTO inv_proveedor(nombre, telefono) VALUES
  ('Distribuidora AutoPartes Quito', '022345678'),
  ('Lubricantes del Norte',          '062601234'),
  ('Tuning Ecuador Import',          '0991234567'),
  ('Químicos y Limpieza Andina',     '0987654321'),
  ('Iluminación Automotriz LED',     '0976543210');

-- ---------- USUARIOS (clave: Demo123*) ----------
INSERT INTO seg_usuario(codigo, nombres, correo, clave, id_seg_rol)
SELECT v.codigo, v.nombres, v.correo,
       '$2y$12$sGGcXARWReHt48vU7MCcw.GrLE.WVpfomBzw2gfgojOJwPbI9yoQ2', r.id_seg_rol
FROM (VALUES
  ('cajero1',  'María Fernanda Torres', 'maria.torres@dreamtuning.local',  'CAJERO'),
  ('cajero2',  'Luis Andrade',          'luis.andrade@dreamtuning.local',  'CAJERO'),
  ('lavador1', 'Carlos Pozo',           'carlos.pozo@dreamtuning.local',   'LAVADOR'),
  ('lavador2', 'Diego Cevallos',        'diego.cevallos@dreamtuning.local','LAVADOR')
) AS v(codigo, nombres, correo, rol)
JOIN seg_rol r ON r.nombre = v.rol;

-- ---------- PLAN DE PRODUCTOS (stock inicial y stock final que debe quedar) ----------
CREATE TEMP TABLE tmp_plan (
  codigo varchar(30), nombre varchar(120), categoria varchar(60), marca varchar(60),
  tipo char(1), unidad varchar(10), costo numeric(10,2), venta numeric(10,2),
  minimo numeric(12,3), visible boolean, stock_ini numeric(12,3), stock_obj numeric(12,3)
) ON COMMIT DROP;

INSERT INTO tmp_plan VALUES
 ('ACE-10W40','Aceite semisintético 10W-40',          'Aceites',        'Castrol',   'V','L',   5.00,   8.00,  6, true,  60, 34),
 ('ACE-ATF',  'Aceite de transmisión ATF Dexron VI',  'Aceites',        'Valvoline', 'V','L',   7.50,  12.00,  5, true,  30,  4),
 ('LIQ-FRE',  'Líquido de frenos DOT 4',              'Aditivos',       'Bosch',     'V','UN',  3.20,   5.50,  6, true,  40, 22),
 ('ADI-REF',  'Refrigerante concentrado',             'Aditivos',       'Prestone',  'V','GAL', 9.00,  15.00,  4, true,  20, 12),
 ('FIL-AIR1', 'Filtro de aire deportivo',             'Filtros',        'Sakura',    'V','UN',  8.00,  14.00,  5, true,  25,  0),
 ('FIL-COM1', 'Filtro de combustible universal',      'Filtros',        'Bosch',     'V','UN',  5.00,   9.00,  4, true,  20, 11),
 ('FIL-CAB1', 'Filtro de cabina',                     'Filtros',        'Mann',      'V','UN',  6.00,  11.00,  4, true,  18,  3),
 ('VOL-DEP2', 'Volante deportivo de cuero 13"',       'Volantes',       'Sparco',    'V','UN', 75.00, 130.00,  1, true,   5,  2),
 ('ALE-002',  'Alerón de fibra de carbono',           'Alerones',       NULL,        'V','UN',120.00, 210.00,  1, true,   4,  0),
 ('ALE-003',  'Spoiler de techo universal',           'Alerones',       NULL,        'V','UN', 38.00,  70.00,  1, true,   6,  3),
 ('LED-H4',   'Kit de focos LED H4 6000K',            'Iluminación',    'Philips',   'V','JGO',22.00,  40.00,  3, true,  15,  9),
 ('LED-H7',   'Kit de focos LED H7 6000K',            'Iluminación',    'Philips',   'V','JGO',24.00,  45.00,  3, true,  15,  2),
 ('LED-NEO',  'Tira LED neón interior RGB',           'Iluminación',    NULL,        'V','UN',  9.00,  18.00,  4, true,  30, 17),
 ('INT-PED',  'Juego de pedales deportivos aluminio', 'Interiores',     NULL,        'V','JGO',28.00,  52.00,  2, true,  10,  6),
 ('INT-FUN',  'Fundas de asiento universales',        'Interiores',     NULL,        'V','JGO',35.00,  65.00,  2, true,   8,  5),
 ('INT-PER',  'Perfumador ambiental',                 'Interiores',     NULL,        'V','UN',  1.20,   3.00, 10, true,  80, 46),
 ('CER-001',  'Cera líquida premium 500 ml',          'Ceras y pulido', 'Meguiar''s','V','UN',  9.00,  16.00,  5, true,  24, 14),
 ('PUL-001',  'Pulidor de pintura 1 L',               'Ceras y pulido', '3M',        'V','UN', 14.00,  25.00,  3, true,  12,  0),
 ('ABR-001',  'Abrillantador de llantas 500 ml',      'Limpieza',       'Meguiar''s','V','UN',  4.00,   8.00,  6, true,  30, 19),
 ('MIC-003',  'Paño de microfibra (paquete x3)',      'Limpieza',       '3M',        'A','UN',  3.00,   6.00, 10, true,  60, 38),
 ('DES-001',  'Desengrasante industrial (insumo)',    'Limpieza',       NULL,        'I','GAL', 8.00,   0.00,  3, false, 15,  7),
 ('SHA-002',  'Shampoo con cera (insumo)',            'Limpieza',       'Meguiar''s','I','L',   3.50,   0.00, 10, false, 60,  7),
 ('ESP-001',  'Esponja de lavado (insumo)',           'Limpieza',       NULL,        'I','UN',  0.60,   0.00, 10, false, 80, 41);

-- Productos (nacen con stock 0; el kardex de abajo los lleva al stock final)
INSERT INTO inv_producto(codigo, nombre, id_inv_categoria, marca, tipo_producto, unidad,
                         precio_costo, precio_venta, stock_actual, stock_minimo, visible_catalogo)
SELECT p.codigo, p.nombre, c.id_inv_categoria, p.marca, p.tipo, p.unidad,
       p.costo, p.venta, 0, p.minimo, p.visible
FROM tmp_plan p
JOIN inv_categoria c ON c.nombre = p.categoria;

-- ---------- KARDEX ----------
-- Por cada producto: compra inicial, 3 a 6 movimientos (ventas, uso interno,
-- reposiciones, ajustes) y un último movimiento que deja el stock final planificado.
DO $$
DECLARE
  r record;
  v_saldo  numeric(12,3);
  v_cant   numeric(12,3);
  v_fecha  timestamptz;
  v_n      int;
  v_i      int;
  v_x      numeric;
  v_tipo   char(2);
  v_user   int;
  v_prov   int;
  v_doc    int := 1000;
  v_admin  int; v_caj1 int; v_caj2 int; v_lav1 int; v_lav2 int;
  v_provs  int[];
BEGIN
  PERFORM setseed(0.42);

  SELECT id_seg_usuario INTO v_admin FROM seg_usuario WHERE codigo = 'admin';
  SELECT id_seg_usuario INTO v_caj1  FROM seg_usuario WHERE codigo = 'cajero1';
  SELECT id_seg_usuario INTO v_caj2  FROM seg_usuario WHERE codigo = 'cajero2';
  SELECT id_seg_usuario INTO v_lav1  FROM seg_usuario WHERE codigo = 'lavador1';
  SELECT id_seg_usuario INTO v_lav2  FROM seg_usuario WHERE codigo = 'lavador2';
  SELECT array_agg(id_inv_proveedor ORDER BY id_inv_proveedor) INTO v_provs FROM inv_proveedor;

  FOR r IN
    SELECT pr.id_inv_producto, pr.tipo_producto AS tipo, pr.precio_costo AS costo,
           t.stock_ini, t.stock_obj
    FROM tmp_plan t
    JOIN inv_producto pr ON pr.codigo = t.codigo
    ORDER BY pr.id_inv_producto
  LOOP
    v_fecha := now() - interval '50 days';
    v_prov  := v_provs[1 + floor(random() * array_length(v_provs, 1))::int];
    v_doc   := v_doc + 1;

    -- Compra inicial
    v_saldo := r.stock_ini;
    INSERT INTO inv_movimiento(id_inv_producto, tipo, cantidad, saldo, costo_unitario, motivo,
                               id_inv_proveedor, documento, id_seg_usuario, fecha)
    VALUES (r.id_inv_producto, 'EN', r.stock_ini, v_saldo, r.costo, 'Compra inicial',
            v_prov, 'FAC-' || v_doc, v_admin, v_fecha);

    -- Movimientos intermedios
    v_n := 3 + floor(random() * 4)::int;
    FOR v_i IN 1..v_n LOOP
      v_fecha := v_fecha + (0.5 + random() * 6) * interval '1 day';
      v_x := random();

      IF v_x < 0.60 AND v_saldo > 0 THEN
        -- Salida: venta (productos de venta) o uso interno (insumos)
        v_tipo := CASE r.tipo
                    WHEN 'V' THEN 'SV'
                    WHEN 'I' THEN 'SU'
                    ELSE CASE WHEN random() < 0.5 THEN 'SV' ELSE 'SU' END
                  END;
        v_cant := least(v_saldo, greatest(round(r.stock_ini * (0.05 + random() * 0.20)), 1));
        v_saldo := v_saldo - v_cant;
        v_user := CASE v_tipo
                    WHEN 'SV' THEN CASE WHEN random() < 0.5 THEN v_caj1 ELSE v_caj2 END
                    ELSE           CASE WHEN random() < 0.5 THEN v_lav1 ELSE v_lav2 END
                  END;
        INSERT INTO inv_movimiento(id_inv_producto, tipo, cantidad, saldo, costo_unitario, motivo, id_seg_usuario, fecha)
        VALUES (r.id_inv_producto, v_tipo, v_cant, v_saldo, r.costo,
                CASE v_tipo WHEN 'SV' THEN 'Venta en mostrador' ELSE 'Uso en servicio de lavado' END,
                v_user, v_fecha);

      ELSIF v_x < 0.85 THEN
        -- Reposición
        v_cant := greatest(round(r.stock_ini * 0.4), 1);
        v_saldo := v_saldo + v_cant;
        v_doc := v_doc + 1;
        INSERT INTO inv_movimiento(id_inv_producto, tipo, cantidad, saldo, costo_unitario, motivo,
                                   id_inv_proveedor, documento, id_seg_usuario, fecha)
        VALUES (r.id_inv_producto, 'EN', v_cant, v_saldo, r.costo, 'Reposición de stock',
                v_prov, 'FAC-' || v_doc, v_admin, v_fecha);

      ELSE
        -- Ajuste de 1 unidad (conteo físico)
        IF v_saldo >= 1 AND random() < 0.5 THEN
          v_saldo := v_saldo - 1;
          INSERT INTO inv_movimiento(id_inv_producto, tipo, cantidad, saldo, costo_unitario, motivo, id_seg_usuario, fecha)
          VALUES (r.id_inv_producto, 'AN', 1, v_saldo, r.costo, 'Ajuste por conteo físico', v_admin, v_fecha);
        ELSE
          v_saldo := v_saldo + 1;
          INSERT INTO inv_movimiento(id_inv_producto, tipo, cantidad, saldo, costo_unitario, motivo, id_seg_usuario, fecha)
          VALUES (r.id_inv_producto, 'AP', 1, v_saldo, r.costo, 'Ajuste por conteo físico', v_admin, v_fecha);
        END IF;
      END IF;
    END LOOP;

    -- Movimiento final: deja el stock en el valor planificado
    v_fecha := v_fecha + (0.5 + random() * 2) * interval '1 day';
    IF v_saldo > r.stock_obj THEN
      v_cant := v_saldo - r.stock_obj;
      v_saldo := r.stock_obj;
      v_tipo := CASE WHEN r.tipo = 'I' THEN 'SU' ELSE 'SV' END;
      INSERT INTO inv_movimiento(id_inv_producto, tipo, cantidad, saldo, costo_unitario, motivo, id_seg_usuario, fecha)
      VALUES (r.id_inv_producto, v_tipo, v_cant, v_saldo, r.costo,
              CASE v_tipo WHEN 'SV' THEN 'Venta en mostrador' ELSE 'Uso en servicio de lavado' END,
              CASE v_tipo WHEN 'SV' THEN v_caj1 ELSE v_lav1 END, v_fecha);
    ELSIF v_saldo < r.stock_obj THEN
      v_cant := r.stock_obj - v_saldo;
      v_saldo := r.stock_obj;
      v_doc := v_doc + 1;
      INSERT INTO inv_movimiento(id_inv_producto, tipo, cantidad, saldo, costo_unitario, motivo,
                                 id_inv_proveedor, documento, id_seg_usuario, fecha)
      VALUES (r.id_inv_producto, 'EN', v_cant, v_saldo, r.costo, 'Reposición de stock',
              v_prov, 'FAC-' || v_doc, v_admin, v_fecha);
    END IF;

    UPDATE inv_producto SET stock_actual = v_saldo WHERE id_inv_producto = r.id_inv_producto;
  END LOOP;

  -- Algunas ventas muy recientes (hoy y ayer) en productos con buen stock
  FOR r IN
    SELECT id_inv_producto, codigo, stock_actual, precio_costo
    FROM inv_producto
    WHERE codigo IN ('ACE-10W40','LIQ-FRE','LED-NEO','INT-PER','CER-001','MIC-003')
    ORDER BY id_inv_producto
  LOOP
    v_saldo := r.stock_actual - 1;
    INSERT INTO inv_movimiento(id_inv_producto, tipo, cantidad, saldo, costo_unitario, motivo, id_seg_usuario, fecha)
    VALUES (r.id_inv_producto, 'SV', 1, v_saldo, r.precio_costo, 'Venta en mostrador',
            v_caj1, now() - (random() * 30) * interval '1 hour');
    UPDATE inv_producto SET stock_actual = v_saldo WHERE id_inv_producto = r.id_inv_producto;
  END LOOP;
END $$;

COMMIT;
