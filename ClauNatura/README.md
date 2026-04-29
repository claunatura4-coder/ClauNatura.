# 🌿 Claunatura — Sistema de Gestión de Ventas e Inventario

**Instituto Tecnológico de Zacatepec — Ingeniería de Software — Grupo XB — Equipo 18**

| | |
|---|---|
| **Alumnos** | Quevedo Enríquez Daniel · Aguilar Román José Luis |
| **Profesora** | Bustillos Gaytán Claudia Gabriela |
| **Tecnologías** | PHP 8 · MySQL · HTML · CSS · JavaScript · PDO |

---

## 📁 Estructura del Repositorio

```
claunatura/
├── backend/
│   ├── php/
│   │   ├── includes/
│   │   │   ├── auth.php              ← Control de sesión y funciones de rol
│   │   │   ├── conexion.php          ← Conexión PDO a MySQL
│   │   │   └── sidebar.php           ← Menú lateral dinámico por rol
│   │   ├── admin/
│   │   │   ├── usuarios.php          ← Gestión de usuarios y PINs
│   │   │   └── categorias.php        ← Gestión de categorías
│   │   ├── clientes/                 ← M3: Gestión de Clientes
│   │   ├── inventario/               ← M4: Gestión de Inventario
│   │   ├── ventas/                   ← M5: Ventas y Comprobantes
│   │   ├── pagos/                    ← M6: Pagos y Saldos
│   │   ├── compras/                  ← M7: Compras y Proveedores
│   │   ├── reportes/                 ← M8: Reportes y Análisis
│   │   ├── login.php                 ← Autenticación con bcrypt
│   │   ├── logout.php                ← Cierre de sesión
│   │   └── menu.php                  ← Menú principal por rol
│   ├── generar_usuarios.php          ← Setup inicial de usuarios
│   ├── recuperar.php                 ← Recuperación de PIN
│   └── seleccionar_rol.php           ← Valida y guarda rol en sesión
├── frontend/
│   ├── index.php                     ← I-01: Pantalla selección de rol
│   ├── pin.php                       ← I-02: Teclado PIN con validación
│   └── css/
│       ├── estilos.css               ← Estilos globales tema verde natural
│       └── auth.css                  ← Estilos pantallas de acceso
├── database/
│   ├── claunatura_bd.sql                     ← Script principal de la BD
│   ├── actualizacion_categorias_usuarios.sql ← ALTER TABLE categorías
│   └── actualizacion_recuperacion_pin.sql    ← ALTER TABLE pregunta seguridad
└── README.md
```

---

## 🗓 Avance por Semana

### ✅ Semana 1 — M0: Acceso y Autenticación
- Selección de rol (ADMIN, VENDEDOR, INVENTARIO)
- Teclado PIN numérico con auto-envío al 4to dígito
- Autenticación con `password_verify()` y hash bcrypt
- Bloqueo después de 3 intentos fallidos
- Sesiones PHP con `session_regenerate_id()`
- Recuperación de PIN por pregunta de seguridad o código maestro
- Gestión de usuarios: cambiar PIN, editar rol, agregar/desactivar

### ✅ Semana 2 — M3: Clientes · M4: Inventario
- CRUD de clientes con validación de correo único
- Historial de compras por cliente
- Desactivación segura (respeta integridad referencial)
- Panel de inventario con badge OK/Bajo por producto
- Registro y edición de productos con categorías
- Ajuste manual de stock con bitácora en `ajuste_inventario`
- Gestión de categorías desde el panel Admin
- Bloqueo de venta a clientes con adeudos pendientes
- Cancelación de venta con reversión automática de stock

---

## 🗄 Base de Datos

**Nombre:** `claunatura_db` · **Puerto:** 3306 (MySQL Workbench)

| Tabla | Módulo |
|---|---|
| `usuario` | M0 — Autenticación |
| `categoria` | Admin — Categorías |
| `cliente` | M3 — Clientes |
| `producto` | M4 — Inventario |
| `ajuste_inventario` | M4 — Bitácora de ajustes |
| `venta` | M5 — Ventas |
| `detalle_venta` | M5 — Detalle de ventas |
| `comprobante` | M5 — Comprobantes |
| `pago` | M6 — Pagos |
| `pedido_reposicion` | M4 — Reposición |
| `proveedor` | M7 — Proveedores |
| `orden_compra` | M7 — Órdenes de compra |
| `detalle_compra` | M7 — Detalle de órdenes |

---

## ⚙ Instalación

```bash
# 1. Copiar la carpeta a htdocs:
C:\xampp\htdocs\claunatura\

# 2. Ejecutar en MySQL Workbench (en este orden):
database/claunatura_bd.sql
database/actualizacion_categorias_usuarios.sql
database/actualizacion_recuperacion_pin.sql

# 3. Crear usuarios iniciales (ejecutar una sola vez):
http://localhost/claunatura/backend/generar_usuarios.php

# 4. Abrir el sistema:
http://localhost/claunatura/frontend/index.php
```

---

## 🔑 Usuarios de Prueba

| Rol | PIN |
|---|---|
| Administrador | 1234 |
| Vendedor | 5678 |
| Encargado de Inventario | 4321 |

> **Código maestro de recuperación:** `CLAUNATURA-2026`
> Definido en `backend/php/includes/conexion.php`

---

## 👥 Roles del Sistema

| Rol | Acceso |
|---|---|
| **ADMIN** | Todos los módulos + Gestión de usuarios y categorías |
| **VENDEDOR** | Ventas, pagos, saldos y comprobantes |
| **INVENTARIO** | Inventario, reposición, proveedores y órdenes |
