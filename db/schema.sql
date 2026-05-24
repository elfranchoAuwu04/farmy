CREATE TABLE IF NOT EXISTS usuarios (
    id         SERIAL PRIMARY KEY,
    nombre     VARCHAR(100) NOT NULL,
    correo     VARCHAR(150) UNIQUE NOT NULL,
    password   VARCHAR(255) NOT NULL,
    rol        VARCHAR(20)  NOT NULL DEFAULT 'operativo' CHECK (rol IN ('admin', 'operativo')),
    activo     BOOLEAN      NOT NULL DEFAULT TRUE,
    creado_en  TIMESTAMP    NOT NULL DEFAULT NOW(),
    ultimo_login TIMESTAMP
);


-- ── Migración: datos personales en usuarios ──────────────────
ALTER TABLE usuarios
  ADD COLUMN IF NOT EXISTS apellidos      VARCHAR(80),
  ADD COLUMN IF NOT EXISTS tipo_documento VARCHAR(20) DEFAULT 'CC'
                                          CHECK (tipo_documento IN ('CC','TI','CE','PA','NIT')),
  ADD COLUMN IF NOT EXISTS num_documento  VARCHAR(20),
  ADD COLUMN IF NOT EXISTS celular        VARCHAR(20),
  ADD COLUMN IF NOT EXISTS correo_personal VARCHAR(150),
  ADD COLUMN IF NOT EXISTS fecha_nacimiento DATE;



CREATE TABLE IF NOT EXISTS categorias (
    id         SERIAL PRIMARY KEY,
    nombre     VARCHAR(100) NOT NULL UNIQUE,
    descripcion TEXT,
    creado_en  TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS proveedores (
    id         SERIAL PRIMARY KEY,
    nombre     VARCHAR(150) NOT NULL,
    contacto   VARCHAR(100),
    telefono   VARCHAR(20),
    correo     VARCHAR(150),
    creado_en  TIMESTAMP NOT NULL DEFAULT NOW()

);

ALTER TABLE proveedores 
ADD COLUMN nit VARCHAR(20) UNIQUE,
ADD COLUMN direccion TEXT;


CREATE TABLE IF NOT EXISTS medicinas (
    id              SERIAL PRIMARY KEY,
    nombre          VARCHAR(150) NOT NULL,
    descripcion     TEXT,
    categoria_id    INTEGER REFERENCES categorias(id) ON DELETE SET NULL,
    proveedor_id    INTEGER REFERENCES proveedores(id) ON DELETE SET NULL,
    precio          NUMERIC(10,2) NOT NULL DEFAULT 0,
    stock           INTEGER NOT NULL DEFAULT 0,
    stock_minimo    INTEGER NOT NULL DEFAULT 5,
    fecha_vencimiento DATE,
    imagen          VARCHAR(255),
    creado_en       TIMESTAMP NOT NULL DEFAULT NOW()
);


ALTER TABLE medicinas
  ADD COLUMN IF NOT EXISTS tabletas_por_caja   INTEGER,   -- Ej: 10 tabletas x caja
  ADD COLUMN IF NOT EXISTS unidades_por_tableta INTEGER,   -- Ej: 10 pastillas x tableta
  ADD COLUMN IF NOT EXISTS precio_caja         NUMERIC(10,2); -- Precio de compra/venta por caja
-- NOTA: precio existente = precio por unidad mínima (pastilla/unidad)
-- precio_caja se puede ingresar o calcularse = precio * tabletas * unidades




CREATE TABLE IF NOT EXISTS facturas (
    id           SERIAL PRIMARY KEY,
    cliente      VARCHAR(150),
    usuario_id   INTEGER REFERENCES usuarios(id) ON DELETE SET NULL,
    total        NUMERIC(10,2) NOT NULL DEFAULT 0,
    creado_en    TIMESTAMP NOT NULL DEFAULT NOW()
);


-- Descuento global en la factura
ALTER TABLE facturas ADD COLUMN descuento_global NUMERIC(5,2) DEFAULT 0; 
-- (porcentaje, ej: 10 = 10%)
ALTER TABLE facturas ADD COLUMN IF NOT EXISTS subtotal_antes   NUMERIC(10,2) NOT NULL DEFAULT 0;




ALTER TABLE facturas
  ADD COLUMN IF NOT EXISTS celular      VARCHAR(20),
  ADD COLUMN IF NOT EXISTS direccion    VARCHAR(255),
  ADD COLUMN IF NOT EXISTS descripcion  TEXT,
  ADD COLUMN IF NOT EXISTS metodo_pago  VARCHAR(30) NOT NULL DEFAULT 'efectivo',
  ADD COLUMN IF NOT EXISTS actualizado_en TIMESTAMP;






CREATE TABLE IF NOT EXISTS factura_detalle (
    id           SERIAL PRIMARY KEY,
    factura_id   INTEGER NOT NULL REFERENCES facturas(id) ON DELETE CASCADE,
    medicina_id  INTEGER REFERENCES medicinas(id) ON DELETE SET NULL,
    cantidad     INTEGER NOT NULL,
    precio_unit  NUMERIC(10,2) NOT NULL,
    subtotal     NUMERIC(10,2) NOT NULL
);


-- Descuento por producto en el detalle
ALTER TABLE factura_detalle ADD COLUMN descuento NUMERIC(5,2) DEFAULT 0;
-- (porcentaje por ítem, 0 si no aplica)
ALTER TABLE factura_detalle ADD COLUMN descuento_habilitado BOOLEAN DEFAULT TRUE;
-- (false = producto no permite descuento)




-- Índices para consultas frecuentes
CREATE INDEX IF NOT EXISTS idx_medicinas_vencimiento ON medicinas(fecha_vencimiento);
CREATE INDEX IF NOT EXISTS idx_medicinas_stock ON medicinas(stock);
CREATE INDEX IF NOT EXISTS idx_facturas_fecha ON facturas(creado_en);




-- Conversaciones (hilo entre 2 usuarios)
CREATE TABLE IF NOT EXISTS conversaciones (
  id SERIAL PRIMARY KEY,
  usuario_a INTEGER REFERENCES usuarios(id) ON DELETE CASCADE,
  usuario_b INTEGER REFERENCES usuarios(id) ON DELETE CASCADE,
  creado_en TIMESTAMP DEFAULT NOW(),
  UNIQUE(usuario_a, usuario_b)
);

-- Mensajes
CREATE TABLE IF NOT EXISTS mensajes (
  id SERIAL PRIMARY KEY,
  conversacion_id INTEGER REFERENCES conversaciones(id) ON DELETE CASCADE,
  remitente_id INTEGER REFERENCES usuarios(id) ON DELETE SET NULL,
  contenido TEXT NOT NULL,
  leido BOOLEAN DEFAULT FALSE,
  enviado_en TIMESTAMP DEFAULT NOW()
);



-- ── Módulo de entradas de inventario ────────────────────────
CREATE TABLE IF NOT EXISTS entradas_inventario (
    id              SERIAL PRIMARY KEY,
    medicina_id     INTEGER NOT NULL REFERENCES medicinas(id) ON DELETE CASCADE,
    usuario_id      INTEGER REFERENCES usuarios(id) ON DELETE SET NULL,
    tipo            VARCHAR(20) NOT NULL DEFAULT 'compra'
                    CHECK (tipo IN ('compra', 'ajuste', 'devolucion')),
    -- Cantidad expresada en cajas (si hay estructura de lote) o en unidades
    cajas           INTEGER,                 -- NULL si no tiene estructura de caja
    tabletas_caja   INTEGER,                 -- snapshot de la estructura al momento del ingreso
    unidades_tab    INTEGER,                 -- snapshot de la estructura al momento del ingreso
    unidades        INTEGER NOT NULL,        -- total en unidades que se sumó al stock
    costo_caja      NUMERIC(10,2),           -- costo de compra por caja (opcional)
    costo_total     NUMERIC(10,2),           -- costo_caja * cajas (o ingresado manual)
    proveedor_id    INTEGER REFERENCES proveedores(id) ON DELETE SET NULL,
    num_factura_compra VARCHAR(60),          -- nro. de factura del proveedor (opcional)
    lote_proveedor  VARCHAR(60),             -- lote del fabricante (opcional)
    fecha_vencimiento DATE,                  -- puede actualizar la fecha de vencimiento
    notas           TEXT,
    creado_en       TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_entradas_medicina ON entradas_inventario(medicina_id);
CREATE INDEX IF NOT EXISTS idx_entradas_fecha    ON entradas_inventario(creado_en);