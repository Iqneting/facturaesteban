-- Facturación Esteban · MariaDB (Hostinger)
-- Folios únicos, precios históricos y auditoría, estilo IQneting.
SET NAMES utf8mb4;

CREATE TABLE sucursales (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,                -- Matriz, sucursal, etc.
  direccion VARCHAR(255) NULL,
  telefono VARCHAR(40) NULL,
  codigo_postal VARCHAR(5) NULL,               -- lugar de expedición CFDI
  emoji VARCHAR(16) NOT NULL DEFAULT '🏪',
  color VARCHAR(9) NULL,
  activa TINYINT(1) NOT NULL DEFAULT 1,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE usuarios (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sucursal_id BIGINT UNSIGNED NULL,
  nombre VARCHAR(120) NOT NULL,
  correo VARCHAR(190) NOT NULL UNIQUE,
  clave_hash VARCHAR(255) NOT NULL,
  rol ENUM('admin','cajero','facturista') NOT NULL DEFAULT 'cajero', -- facturista = nombre viejo de cajero
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Verificación en 2 pasos (TOTP) opcional para administradores.
-- El secreto va cifrado (AES-256-GCM) y solo vive en el servidor.
CREATE TABLE usuarios_2fa (
  usuario_id BIGINT UNSIGNED PRIMARY KEY,
  secreto_cifrado TEXT NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  ultimo_paso BIGINT NOT NULL DEFAULT 0,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE codigos_respaldo_2fa (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id BIGINT UNSIGNED NOT NULL,
  codigo_hash CHAR(64) NOT NULL,
  usado_en TIMESTAMP NULL,
  INDEX idx_codigos_usuario (usuario_id, usado_en)
) ENGINE=InnoDB;

CREATE TABLE clientes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(190) NOT NULL,
  rfc VARCHAR(13) NOT NULL,
  correo VARCHAR(190) NULL,
  codigo_postal VARCHAR(5) NULL,
  regimen_fiscal VARCHAR(3) NULL,
  uso_cfdi VARCHAR(3) NOT NULL DEFAULT 'G03',
  puntos INT NOT NULL DEFAULT 0,               -- ⭐ 1 punto = $1 al pagar
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_clientes_rfc (rfc)
) ENGINE=InnoDB;

CREATE TABLE conceptos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(190) NOT NULL,
  tipo ENUM('producto','servicio') NOT NULL DEFAULT 'servicio',
  categoria VARCHAR(80) NULL,
  marca VARCHAR(80) NULL,
  codigo_barras VARCHAR(40) NULL,
  codigo_interno VARCHAR(40) NULL,
  stock INT NULL,                              -- solo productos
  clave_sat VARCHAR(8) NOT NULL DEFAULT '01010101',
  unidad_sat VARCHAR(10) NOT NULL DEFAULT 'E48',
  precio_con_iva DECIMAL(12,2) NOT NULL DEFAULT 0,  -- precios ya incluyen IVA
  iva_porcentaje DECIMAL(5,2) NOT NULL DEFAULT 16,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_conceptos_codigo (codigo_barras),
  INDEX idx_conceptos_categoria (categoria),
  INDEX idx_conceptos_marca (marca)
) ENGINE=InnoDB;

CREATE TABLE cuentas_receptoras (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,                -- Caja principal, banco y cuenta
  banco VARCHAR(80) NULL,
  cuenta VARCHAR(40) NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE ventas (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  folio VARCHAR(20) NOT NULL UNIQUE,
  sucursal_id BIGINT UNSIGNED NULL,
  sucursal_nombre VARCHAR(120) NULL,           -- snapshot histórico
  cliente_id BIGINT UNSIGNED NULL,
  vendedor_id BIGINT UNSIGNED NULL,
  fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  tipo ENUM('contado','credito') NOT NULL DEFAULT 'contado',
  estado ENUM('pagada','credito','cancelada') NOT NULL DEFAULT 'pagada',
  forma_pago VARCHAR(40) NULL,
  cuenta_receptora_id BIGINT UNSIGNED NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,   -- desglosado del precio con IVA
  descuentos DECIMAL(12,2) NOT NULL DEFAULT 0,
  isr_retenido DECIMAL(12,2) NOT NULL DEFAULT 0,
  ieps DECIMAL(12,2) NOT NULL DEFAULT 0,
  iva DECIMAL(12,2) NOT NULL DEFAULT 0,
  intereses DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  saldo DECIMAL(12,2) NOT NULL DEFAULT 0,      -- cuentas por cobrar si es crédito
  comision DECIMAL(12,2) NOT NULL DEFAULT 0,
  puntos_usados INT NOT NULL DEFAULT 0,
  puntos_ganados INT NOT NULL DEFAULT 0,
  notas VARCHAR(255) NULL,
  vence DATE NULL,                             -- ventas a crédito
  devuelto_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  eticket_token VARCHAR(64) NULL UNIQUE,       -- QR del e-ticket
  CONSTRAINT fk_venta_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id),
  CONSTRAINT fk_venta_sucursal FOREIGN KEY (sucursal_id) REFERENCES sucursales(id),
  INDEX idx_ventas_estado_fecha (estado, fecha),
  INDEX idx_ventas_sucursal_fecha (sucursal_id, fecha)
) ENGINE=InnoDB;

CREATE TABLE venta_conceptos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  venta_id BIGINT UNSIGNED NOT NULL,
  concepto_id BIGINT UNSIGNED NULL,
  descripcion VARCHAR(255) NOT NULL,
  cantidad DECIMAL(12,3) NOT NULL DEFAULT 1,
  precio_con_iva DECIMAL(12,2) NOT NULL,       -- snapshot histórico
  iva_porcentaje DECIMAL(5,2) NOT NULL DEFAULT 16,
  importe DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_vc_venta FOREIGN KEY (venta_id) REFERENCES ventas(id)
) ENGINE=InnoDB;

CREATE TABLE abonos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  venta_id BIGINT UNSIGNED NOT NULL,
  monto DECIMAL(12,2) NOT NULL,
  forma_pago VARCHAR(40) NULL,
  cuenta_receptora_id BIGINT UNSIGNED NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_abono_venta FOREIGN KEY (venta_id) REFERENCES ventas(id)
) ENGINE=InnoDB;

CREATE TABLE facturas (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  folio VARCHAR(20) NOT NULL UNIQUE,
  sucursal_id BIGINT UNSIGNED NULL,
  sucursal_nombre VARCHAR(120) NULL,           -- snapshot histórico
  lugar_expedicion VARCHAR(5) NULL,            -- CP de la sucursal/emisor
  venta_id BIGINT UNSIGNED NULL,               -- la factura nace de una venta
  cliente_id BIGINT UNSIGNED NOT NULL,
  fecha DATE NOT NULL,
  estado ENUM('borrador','timbrada','cancelada') NOT NULL DEFAULT 'borrador',
  metodo_pago VARCHAR(40) NULL,
  forma_pago_sat VARCHAR(2) NULL,
  tipo_pago ENUM('PUE','PPD') NOT NULL DEFAULT 'PUE',
  uso_cfdi VARCHAR(3) NOT NULL DEFAULT 'G03',
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  iva DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  uuid CHAR(36) NULL UNIQUE,
  xml_ruta VARCHAR(255) NULL,
  pdf_ruta VARCHAR(255) NULL,
  creada_por BIGINT UNSIGNED NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  timbrado_en TIMESTAMP NULL,
  cancelado_en TIMESTAMP NULL,
  CONSTRAINT fk_factura_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id),
  CONSTRAINT fk_factura_sucursal FOREIGN KEY (sucursal_id) REFERENCES sucursales(id),
  INDEX idx_facturas_estado_fecha (estado, fecha),
  INDEX idx_facturas_sucursal_fecha (sucursal_id, fecha)
) ENGINE=InnoDB;

CREATE TABLE factura_conceptos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  factura_id BIGINT UNSIGNED NOT NULL,
  concepto_id BIGINT UNSIGNED NULL,
  descripcion VARCHAR(255) NOT NULL,          -- snapshot histórico
  clave_sat VARCHAR(8) NOT NULL,
  unidad_sat VARCHAR(10) NOT NULL,
  cantidad DECIMAL(12,3) NOT NULL DEFAULT 1,
  precio_unitario DECIMAL(12,2) NOT NULL,     -- snapshot histórico
  iva_porcentaje DECIMAL(5,2) NOT NULL DEFAULT 16,
  importe DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_fc_factura FOREIGN KEY (factura_id) REFERENCES facturas(id)
) ENGINE=InnoDB;

CREATE TABLE cotizaciones (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  folio VARCHAR(20) NOT NULL UNIQUE,
  sucursal_id BIGINT UNSIGNED NULL,
  cliente_id BIGINT UNSIGNED NULL,
  estado ENUM('abierta','convertida','cancelada') NOT NULL DEFAULT 'abierta',
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  iva DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_cotizacion_sucursal FOREIGN KEY (sucursal_id) REFERENCES sucursales(id),
  CONSTRAINT fk_cotizacion_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id)
) ENGINE=InnoDB;

CREATE TABLE cotizacion_conceptos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cotizacion_id BIGINT UNSIGNED NOT NULL,
  concepto_id BIGINT UNSIGNED NULL,
  descripcion VARCHAR(255) NOT NULL,
  cantidad DECIMAL(12,3) NOT NULL DEFAULT 1,
  precio_con_iva DECIMAL(12,2) NOT NULL,
  importe DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_cc_cotizacion FOREIGN KEY (cotizacion_id) REFERENCES cotizaciones(id)
) ENGINE=InnoDB;

CREATE TABLE devoluciones (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  folio VARCHAR(20) NOT NULL UNIQUE,
  venta_id BIGINT UNSIGNED NOT NULL,
  sucursal_id BIGINT UNSIGNED NULL,
  motivo VARCHAR(80) NULL,
  monto DECIMAL(12,2) NOT NULL DEFAULT 0,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_devolucion_venta FOREIGN KEY (venta_id) REFERENCES ventas(id),
  CONSTRAINT fk_devolucion_sucursal FOREIGN KEY (sucursal_id) REFERENCES sucursales(id)
) ENGINE=InnoDB;

CREATE TABLE devolucion_conceptos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  devolucion_id BIGINT UNSIGNED NOT NULL,
  concepto_id BIGINT UNSIGNED NULL,
  descripcion VARCHAR(255) NOT NULL,
  cantidad DECIMAL(12,3) NOT NULL DEFAULT 1,
  precio_con_iva DECIMAL(12,2) NOT NULL,
  importe DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_dc_devolucion FOREIGN KEY (devolucion_id) REFERENCES devoluciones(id)
) ENGINE=InnoDB;

CREATE TABLE timbres_movimientos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tipo ENUM('compra','uso','ajuste') NOT NULL,
  cantidad INT NOT NULL,
  factura_id BIGINT UNSIGNED NULL,
  nota VARCHAR(255) NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE auditoria (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id BIGINT UNSIGNED NULL,
  accion VARCHAR(80) NOT NULL,
  entidad VARCHAR(40) NOT NULL,
  entidad_id BIGINT UNSIGNED NULL,
  detalle JSON NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Espejo histórico del estado completo (respaldo y reversa). La fuente de
-- verdad son las tablas normalizadas; api.php migra automáticamente desde
-- aquí con respaldo previo y verificación, y sigue actualizando el espejo.
CREATE TABLE estado_app (
  id TINYINT UNSIGNED PRIMARY KEY,
  datos JSON NULL,
  version BIGINT UNSIGNED NOT NULL DEFAULT 0,
  actualizado_por BIGINT UNSIGNED NULL,
  actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Blindaje: intentos de login (bloqueo progresivo por correo+IP)
CREATE TABLE intentos_login (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  clave_hash CHAR(64) NOT NULL,
  correo VARCHAR(190) NOT NULL,
  ip VARCHAR(64) NOT NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_intentos_clave_fecha (clave_hash, creado_en)
) ENGINE=InnoDB;

-- Blindaje: respaldo automático del estado antes de cada guardado (últimos 20)
CREATE TABLE respaldos_estado (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  datos JSON NOT NULL,
  version BIGINT UNSIGNED NOT NULL DEFAULT 0,
  motivo VARCHAR(80) NOT NULL DEFAULT 'automatico',
  creado_por BIGINT UNSIGNED NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_respaldos_fecha (creado_en)
) ENGINE=InnoDB;

-- ===== Base robusta: fuente de verdad normalizada =====
-- Cada tabla de colección lleva además ext_id (id de la interfaz, único),
-- datos_json (objeto completo fiel), posicion y version_registro;
-- api.php agrega esas columnas a las tablas viejas al migrar.
CREATE TABLE IF NOT EXISTS productos (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(190) NOT NULL DEFAULT '', tipo VARCHAR(20) NOT NULL DEFAULT 'producto',
        categoria VARCHAR(80) NULL, marca VARCHAR(80) NULL,
        codigo_barras VARCHAR(40) NULL, codigo_interno VARCHAR(40) NULL,
        clave_sat VARCHAR(8) NULL, unidad_sat VARCHAR(10) NULL,
        precio_con_iva DECIMAL(12,2) NOT NULL DEFAULT 0,
        precio_mayoreo DECIMAL(12,2) NOT NULL DEFAULT 0,
        costo DECIMAL(12,2) NOT NULL DEFAULT 0,
        iva_porcentaje DECIMAL(5,2) NOT NULL DEFAULT 16,
        stock_total DECIMAL(12,3) NULL, stock_minimo INT NOT NULL DEFAULT 0,
        activo TINYINT(1) NOT NULL DEFAULT 1,
        creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP, ext_id VARCHAR(80) NULL, datos_json JSON NULL,
              posicion INT NOT NULL DEFAULT 0,
              version_registro BIGINT UNSIGNED NOT NULL DEFAULT 1,
              actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,
              UNIQUE KEY uq_ext_id (ext_id),
        INDEX idx_productos_codigo (codigo_barras),
        INDEX idx_productos_categoria (categoria)
      ) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS vendedores (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(160) NOT NULL DEFAULT '', activo TINYINT(1) NOT NULL DEFAULT 1,
        creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP, ext_id VARCHAR(80) NULL, datos_json JSON NULL,
              posicion INT NOT NULL DEFAULT 0,
              version_registro BIGINT UNSIGNED NOT NULL DEFAULT 1,
              actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,
              UNIQUE KEY uq_ext_id (ext_id)
      ) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS apartados (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        folio VARCHAR(30) NULL, sucursal_id BIGINT UNSIGNED NULL,
        cliente_id BIGINT UNSIGNED NULL, estado VARCHAR(30) NULL,
        total DECIMAL(12,2) NOT NULL DEFAULT 0, saldo DECIMAL(12,2) NOT NULL DEFAULT 0,
        creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP, ext_id VARCHAR(80) NULL, datos_json JSON NULL,
              posicion INT NOT NULL DEFAULT 0,
              version_registro BIGINT UNSIGNED NOT NULL DEFAULT 1,
              actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,
              UNIQUE KEY uq_ext_id (ext_id),
        INDEX idx_apartados_estado (estado)
      ) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS cortes (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        folio VARCHAR(30) NULL, sucursal_id BIGINT UNSIGNED NULL,
        fecha DATE NULL, esperado DECIMAL(12,2) NOT NULL DEFAULT 0,
        contado DECIMAL(12,2) NOT NULL DEFAULT 0,
        diferencia DECIMAL(12,2) NOT NULL DEFAULT 0,
        creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP, ext_id VARCHAR(80) NULL, datos_json JSON NULL,
              posicion INT NOT NULL DEFAULT 0,
              version_registro BIGINT UNSIGNED NOT NULL DEFAULT 1,
              actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,
              UNIQUE KEY uq_ext_id (ext_id),
        INDEX idx_cortes_fecha (fecha)
      ) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS caja_movimientos (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        sucursal_id BIGINT UNSIGNED NULL, tipo VARCHAR(40) NULL,
        monto DECIMAL(12,2) NOT NULL DEFAULT 0, fecha DATE NULL,
        creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP, ext_id VARCHAR(80) NULL, datos_json JSON NULL,
              posicion INT NOT NULL DEFAULT 0,
              version_registro BIGINT UNSIGNED NOT NULL DEFAULT 1,
              actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,
              UNIQUE KEY uq_ext_id (ext_id),
        INDEX idx_caja_fecha (fecha), INDEX idx_caja_tipo (tipo)
      ) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS kardex (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        producto_id BIGINT UNSIGNED NULL, sucursal_id BIGINT UNSIGNED NULL,
        tipo VARCHAR(60) NULL, cantidad DECIMAL(12,3) NOT NULL DEFAULT 0,
        existencia DECIMAL(12,3) NOT NULL DEFAULT 0,
        referencia VARCHAR(60) NULL, fecha DATE NULL,
        creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP, ext_id VARCHAR(80) NULL, datos_json JSON NULL,
              posicion INT NOT NULL DEFAULT 0,
              version_registro BIGINT UNSIGNED NOT NULL DEFAULT 1,
              actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,
              UNIQUE KEY uq_ext_id (ext_id),
        INDEX idx_kardex_producto (producto_id, fecha)
      ) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS negocio_config (
        id TINYINT UNSIGNED PRIMARY KEY, datos_json JSON NULL,
        version_registro BIGINT UNSIGNED NOT NULL DEFAULT 1,
        actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
          ON UPDATE CURRENT_TIMESTAMP
      ) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS stock_sucursal (
        producto_id BIGINT UNSIGNED NOT NULL, sucursal_id BIGINT UNSIGNED NOT NULL,
        existencia DECIMAL(12,3) NOT NULL DEFAULT 0,
        actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
          ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (producto_id, sucursal_id),
        CONSTRAINT fk_stock_producto FOREIGN KEY (producto_id)
          REFERENCES productos(id) ON DELETE CASCADE,
        CONSTRAINT fk_stock_sucursal FOREIGN KEY (sucursal_id)
          REFERENCES sucursales(id) ON DELETE CASCADE
      ) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS folios_secuencia (
        serie VARCHAR(40) PRIMARY KEY, siguiente BIGINT UNSIGNED NOT NULL DEFAULT 1,
        actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
          ON UPDATE CURRENT_TIMESTAMP
      ) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS idempotencia (
        clave VARCHAR(120) PRIMARY KEY, entidad VARCHAR(40) NOT NULL,
        ext_id VARCHAR(80) NOT NULL, usuario_id BIGINT UNSIGNED NULL,
        creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_idempotencia_entidad (entidad, ext_id)
      ) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS migraciones_sistema (
        nombre VARCHAR(80) PRIMARY KEY, detalle JSON NULL,
        aplicado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
      ) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS venta_detalle (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  padre_id BIGINT UNSIGNED NOT NULL, producto_id BIGINT UNSIGNED NULL,
  descripcion VARCHAR(255) NOT NULL DEFAULT '',
  cantidad DECIMAL(12,3) NOT NULL DEFAULT 1,
  precio_con_iva DECIMAL(12,2) NOT NULL DEFAULT 0,
  costo DECIMAL(12,2) NOT NULL DEFAULT 0,
  iva_porcentaje DECIMAL(5,2) NOT NULL DEFAULT 16,
  importe DECIMAL(12,2) NOT NULL DEFAULT 0,
  datos_json JSON NULL, posicion INT NOT NULL DEFAULT 0,
  INDEX idx_detalle_padre (padre_id),
  CONSTRAINT fk_venta_detalle_padre FOREIGN KEY (padre_id)
    REFERENCES ventas(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS factura_detalle (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  padre_id BIGINT UNSIGNED NOT NULL, producto_id BIGINT UNSIGNED NULL,
  descripcion VARCHAR(255) NOT NULL DEFAULT '',
  cantidad DECIMAL(12,3) NOT NULL DEFAULT 1,
  precio_con_iva DECIMAL(12,2) NOT NULL DEFAULT 0,
  costo DECIMAL(12,2) NOT NULL DEFAULT 0,
  iva_porcentaje DECIMAL(5,2) NOT NULL DEFAULT 16,
  importe DECIMAL(12,2) NOT NULL DEFAULT 0,
  datos_json JSON NULL, posicion INT NOT NULL DEFAULT 0,
  INDEX idx_detalle_padre (padre_id),
  CONSTRAINT fk_factura_detalle_padre FOREIGN KEY (padre_id)
    REFERENCES facturas(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS cotizacion_detalle (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  padre_id BIGINT UNSIGNED NOT NULL, producto_id BIGINT UNSIGNED NULL,
  descripcion VARCHAR(255) NOT NULL DEFAULT '',
  cantidad DECIMAL(12,3) NOT NULL DEFAULT 1,
  precio_con_iva DECIMAL(12,2) NOT NULL DEFAULT 0,
  costo DECIMAL(12,2) NOT NULL DEFAULT 0,
  iva_porcentaje DECIMAL(5,2) NOT NULL DEFAULT 16,
  importe DECIMAL(12,2) NOT NULL DEFAULT 0,
  datos_json JSON NULL, posicion INT NOT NULL DEFAULT 0,
  INDEX idx_detalle_padre (padre_id),
  CONSTRAINT fk_cotizacion_detalle_padre FOREIGN KEY (padre_id)
    REFERENCES cotizaciones(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS devolucion_detalle (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  padre_id BIGINT UNSIGNED NOT NULL, producto_id BIGINT UNSIGNED NULL,
  descripcion VARCHAR(255) NOT NULL DEFAULT '',
  cantidad DECIMAL(12,3) NOT NULL DEFAULT 1,
  precio_con_iva DECIMAL(12,2) NOT NULL DEFAULT 0,
  costo DECIMAL(12,2) NOT NULL DEFAULT 0,
  iva_porcentaje DECIMAL(5,2) NOT NULL DEFAULT 16,
  importe DECIMAL(12,2) NOT NULL DEFAULT 0,
  datos_json JSON NULL, posicion INT NOT NULL DEFAULT 0,
  INDEX idx_detalle_padre (padre_id),
  CONSTRAINT fk_devolucion_detalle_padre FOREIGN KEY (padre_id)
    REFERENCES devoluciones(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS apartado_detalle (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  padre_id BIGINT UNSIGNED NOT NULL, producto_id BIGINT UNSIGNED NULL,
  descripcion VARCHAR(255) NOT NULL DEFAULT '',
  cantidad DECIMAL(12,3) NOT NULL DEFAULT 1,
  precio_con_iva DECIMAL(12,2) NOT NULL DEFAULT 0,
  costo DECIMAL(12,2) NOT NULL DEFAULT 0,
  iva_porcentaje DECIMAL(5,2) NOT NULL DEFAULT 16,
  importe DECIMAL(12,2) NOT NULL DEFAULT 0,
  datos_json JSON NULL, posicion INT NOT NULL DEFAULT 0,
  INDEX idx_detalle_padre (padre_id),
  CONSTRAINT fk_apartado_detalle_padre FOREIGN KEY (padre_id)
    REFERENCES apartados(id) ON DELETE CASCADE
) ENGINE=InnoDB;
