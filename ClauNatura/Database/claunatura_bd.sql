-- ═══════════════════════════════════════════════════════════════════════
-- claunatura_bd.sql
-- Base de datos completa del sistema Claunatura
-- Compatible con MySQL Workbench 8.x
-- Sistema: Gestión de Ventas e Inventario
-- Instituto Tecnológico de Zacatepec — Ingeniería de Software 2026
-- ═══════════════════════════════════════════════════════════════════════

SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0;
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;
SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

-- ── Crear y seleccionar BD ───────────────────────────────────────────
DROP DATABASE IF EXISTS claunatura;
CREATE DATABASE claunatura
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE claunatura;

-- ═══════════════════════════════════════════════════════════════════════
-- TABLAS INDEPENDIENTES (sin FK)
-- ═══════════════════════════════════════════════════════════════════════

-- ── 1. usuario ──────────────────────────────────────────────────────
CREATE TABLE usuario (
  id_usuario     INT           NOT NULL AUTO_INCREMENT,
  nombre_usuario VARCHAR(100)  NOT NULL,
  rol            ENUM('ADMIN','VENDEDOR','INVENTARIO') NOT NULL,
  pin            VARCHAR(255)  NOT NULL COMMENT 'Hash generado con password_hash()',
  activo         TINYINT(1)    NOT NULL DEFAULT 1,
  creado_en      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_usuario),
  UNIQUE KEY uq_rol (rol)      COMMENT 'Un usuario por rol'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 2. cliente ──────────────────────────────────────────────────────
CREATE TABLE cliente (
  id_cliente     INT           NOT NULL AUTO_INCREMENT,
  nombre_cliente VARCHAR(150)  NOT NULL,
  correo         VARCHAR(120)  NOT NULL,
  telefono       VARCHAR(20)       NULL,
  direccion      VARCHAR(255)      NULL,
  activo         TINYINT(1)    NOT NULL DEFAULT 1,
  creado_en      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_cliente),
  UNIQUE KEY uq_correo (correo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 3. producto ─────────────────────────────────────────────────────
CREATE TABLE producto (
  id_producto      INT            NOT NULL AUTO_INCREMENT,
  codigo_producto  VARCHAR(20)    NOT NULL,
  nombre_producto  VARCHAR(150)   NOT NULL,
  precio           DECIMAL(10,2)  NOT NULL,
  stock            INT            NOT NULL DEFAULT 0,
  stock_minimo     INT            NOT NULL DEFAULT 0,
  creado_en        DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_producto),
  UNIQUE KEY uq_codigo (codigo_producto),
  CONSTRAINT chk_precio  CHECK (precio      >  0),
  CONSTRAINT chk_stock   CHECK (stock       >= 0),
  CONSTRAINT chk_stock_m CHECK (stock_minimo >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 4. proveedor ────────────────────────────────────────────────────
CREATE TABLE proveedor (
  id_proveedor      INT          NOT NULL AUTO_INCREMENT,
  nombre_proveedor  VARCHAR(150) NOT NULL,
  telefono_prov     VARCHAR(20)      NULL,
  correo_prov       VARCHAR(120)     NULL,
  activo            TINYINT(1)   NOT NULL DEFAULT 1,
  creado_en         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_proveedor)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 5. reporte ──────────────────────────────────────────────────────
CREATE TABLE reporte (
  id_reporte      INT          NOT NULL AUTO_INCREMENT,
  tipo_reporte    ENUM('VENTAS','INVENTARIO','GANANCIAS','PRODUCTOS','PERIODOS') NOT NULL,
  periodo_inicio  DATE         NOT NULL,
  periodo_fin     DATE         NOT NULL,
  resultado       TEXT             NULL,
  id_usuario      INT          NOT NULL COMMENT 'Quién generó el reporte',
  fecha_generado  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_reporte)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ═══════════════════════════════════════════════════════════════════════
-- TABLAS CON FK
-- ═══════════════════════════════════════════════════════════════════════

-- ── 6. venta ────────────────────────────────────────────────────────
CREATE TABLE venta (
  id_venta      INT            NOT NULL AUTO_INCREMENT,
  id_cliente    INT            NOT NULL,
  id_usuario    INT            NOT NULL,
  fecha_venta   DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  total         DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
  estado_venta  ENUM('COMPLETADA','CANCELADA') NOT NULL DEFAULT 'COMPLETADA',
  PRIMARY KEY (id_venta),
  CONSTRAINT fk_venta_cliente  FOREIGN KEY (id_cliente) REFERENCES cliente(id_cliente),
  CONSTRAINT fk_venta_usuario  FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 7. detalle_venta ────────────────────────────────────────────────
CREATE TABLE detalle_venta (
  id_detalle      INT            NOT NULL AUTO_INCREMENT,
  id_venta        INT            NOT NULL,
  id_producto     INT            NOT NULL,
  cantidad        INT            NOT NULL,
  precio_unitario DECIMAL(10,2)  NOT NULL,
  subtotal        DECIMAL(10,2)  NOT NULL,
  PRIMARY KEY (id_detalle),
  CONSTRAINT fk_dv_venta    FOREIGN KEY (id_venta)    REFERENCES venta(id_venta),
  CONSTRAINT fk_dv_producto FOREIGN KEY (id_producto) REFERENCES producto(id_producto),
  CONSTRAINT chk_cantidad   CHECK (cantidad > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 8. comprobante ──────────────────────────────────────────────────
CREATE TABLE comprobante (
  id_comprobante      INT            NOT NULL AUTO_INCREMENT,
  id_venta            INT            NOT NULL,
  fecha_comprobante   DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  total_comprobante   DECIMAL(10,2)  NOT NULL,
  PRIMARY KEY (id_comprobante),
  UNIQUE KEY uq_venta_comp (id_venta),
  CONSTRAINT fk_comp_venta FOREIGN KEY (id_venta) REFERENCES venta(id_venta)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 9. pago ─────────────────────────────────────────────────────────
CREATE TABLE pago (
  id_pago      INT            NOT NULL AUTO_INCREMENT,
  id_venta     INT            NOT NULL,
  monto_pago   DECIMAL(10,2)  NOT NULL,
  estado_pago  ENUM('PAGADO','PENDIENTE') NOT NULL DEFAULT 'PENDIENTE',
  fecha_pago   DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pago),
  CONSTRAINT fk_pago_venta FOREIGN KEY (id_venta) REFERENCES venta(id_venta),
  CONSTRAINT chk_monto     CHECK (monto_pago > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 10. ajuste_inventario ───────────────────────────────────────────
CREATE TABLE ajuste_inventario (
  id_ajuste       INT      NOT NULL AUTO_INCREMENT,
  id_producto     INT      NOT NULL,
  id_usuario      INT      NOT NULL,
  tipo_ajuste     ENUM('ENTRADA','SALIDA') NOT NULL,
  cantidad_ajuste INT      NOT NULL,
  motivo          VARCHAR(200)  NULL,
  fecha_ajuste    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_ajuste),
  CONSTRAINT fk_aj_producto FOREIGN KEY (id_producto) REFERENCES producto(id_producto),
  CONSTRAINT fk_aj_usuario  FOREIGN KEY (id_usuario)  REFERENCES usuario(id_usuario),
  CONSTRAINT chk_cant_aj    CHECK (cantidad_ajuste > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 11. pedido_reposicion ───────────────────────────────────────────
CREATE TABLE pedido_reposicion (
  id_pedido_repo  INT      NOT NULL AUTO_INCREMENT,
  id_producto     INT      NOT NULL,
  id_proveedor    INT          NULL,
  cantidad_pedido INT      NOT NULL,
  estado_pedido   ENUM('PENDIENTE','EN_PROCESO','COMPLETADO','CANCELADO') NOT NULL DEFAULT 'PENDIENTE',
  fecha_pedido    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pedido_repo),
  CONSTRAINT fk_rep_producto  FOREIGN KEY (id_producto)  REFERENCES producto(id_producto),
  CONSTRAINT fk_rep_proveedor FOREIGN KEY (id_proveedor) REFERENCES proveedor(id_proveedor),
  CONSTRAINT chk_cant_rep     CHECK (cantidad_pedido > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 12. orden_compra ────────────────────────────────────────────────
CREATE TABLE orden_compra (
  id_orden_compra  INT      NOT NULL AUTO_INCREMENT,
  id_proveedor     INT      NOT NULL,
  id_usuario       INT      NOT NULL,
  fecha_orden      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  estado_orden     ENUM('PENDIENTE','RECIBIDA','CANCELADA') NOT NULL DEFAULT 'PENDIENTE',
  fecha_recepcion  DATETIME     NULL,
  PRIMARY KEY (id_orden_compra),
  CONSTRAINT fk_oc_proveedor FOREIGN KEY (id_proveedor) REFERENCES proveedor(id_proveedor),
  CONSTRAINT fk_oc_usuario   FOREIGN KEY (id_usuario)   REFERENCES usuario(id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── 13. detalle_compra ──────────────────────────────────────────────
CREATE TABLE detalle_compra (
  id_detalle_compra  INT            NOT NULL AUTO_INCREMENT,
  id_orden_compra    INT            NOT NULL,
  id_producto        INT            NOT NULL,
  cantidad_compra    INT            NOT NULL,
  costo_unitario     DECIMAL(10,2)  NOT NULL,
  PRIMARY KEY (id_detalle_compra),
  CONSTRAINT fk_dc_orden    FOREIGN KEY (id_orden_compra) REFERENCES orden_compra(id_orden_compra),
  CONSTRAINT fk_dc_producto FOREIGN KEY (id_producto)     REFERENCES producto(id_producto),
  CONSTRAINT chk_cant_dc    CHECK (cantidad_compra > 0),
  CONSTRAINT chk_costo_dc   CHECK (costo_unitario  > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ═══════════════════════════════════════════════════════════════════════
-- DATOS INICIALES
-- ═══════════════════════════════════════════════════════════════════════

-- ── Usuarios (PINs generados con password_hash en PHP) ───────────────
-- PIN Admin:      1234
-- PIN Vendedor:   5678
-- PIN Inventario: 4321
-- Para regenerar: http://localhost/claunatura/generar_usuarios.php

INSERT INTO usuario (nombre_usuario, rol, pin, activo) VALUES
('Admin Claunatura',     'ADMIN',      '$2y$12$placeholder_admin',      1),
('Vendedor Principal',   'VENDEDOR',   '$2y$12$placeholder_vendedor',   1),
('Encargado Inventario', 'INVENTARIO', '$2y$12$placeholder_inventario', 1);

-- ── Productos de ejemplo ─────────────────────────────────────────────
INSERT INTO producto (codigo_producto, nombre_producto, precio, stock, stock_minimo) VALUES
('NAT-001', 'Jabón de avena 90g',           42.50,  8,  5),
('NAT-002', 'Crema facial hidratante 50ml',  89.90,  6,  4),
('NAT-003', 'Desodorante roll-on suave',     36.75,  3,  6),
('NAT-004', 'Shampoo sólido cabello seco',   78.30, 14,  5),
('NAT-005', 'Protector solar facial FPS30', 124.00,  2,  4),
('NAT-006', 'Tónico facial de rosas',        65.00,  9,  3),
('NAT-007', 'Exfoliante de azúcar y coco',   55.00,  0,  3);

-- ── Clientes de ejemplo ──────────────────────────────────────────────
INSERT INTO cliente (nombre_cliente, correo, telefono, direccion, activo) VALUES
('María González',  'maria@gmail.com',   '555-1234', 'Calle Principal 123', 1),
('Juan Pérez',      'juan@outlook.com',  '555-5678', 'Av. Reforma 456',     1),
('Ana López',       'ana@yahoo.com',     '555-9012', 'Av. Insurgentes 789', 1);

-- ── Proveedor de ejemplo ─────────────────────────────────────────────
INSERT INTO proveedor (nombre_proveedor, telefono_prov, correo_prov, activo) VALUES
('Naturales del Sur S.A.',  '777-1000', 'ventas@naturalesur.mx', 1),
('Orgánicos México',        '777-2000', 'pedidos@organicos.mx',  1);

-- ═══════════════════════════════════════════════════════════════════════
-- RESTAURAR CONFIGURACIÓN
-- ═══════════════════════════════════════════════════════════════════════
SET SQL_MODE=@OLD_SQL_MODE;
SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS;

-- ═══════════════════════════════════════════════════════════════════════
-- VERIFICACIÓN FINAL
-- ═══════════════════════════════════════════════════════════════════════
SELECT 'Tablas creadas:' AS info;
SELECT TABLE_NAME, ENGINE, TABLE_ROWS
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'claunatura'
ORDER BY TABLE_NAME;
