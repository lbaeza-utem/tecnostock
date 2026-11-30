# TecnoStock – Sistema de inventario

Aplicación web para que TecnoStock (venta de accesorios tecnológicos) reemplace su planilla y controle su catálogo y existencias sin códigos duplicados ni cantidades erróneas.

**Tecnologías:** HTML5 + Bootstrap 5 · JavaScript · PHP 8 + PDO · MySQL (XAMPP) · GitHub.

## 1. Análisis

**Problema.** La planilla actual produce códigos duplicados, cantidades incorrectas y no muestra el stock real.

**Alcance (MVP).** Catálogo de productos, categorías y registro de entradas/salidas con actualización automática del stock y alerta de stock bajo. Fuera de alcance: ventas, facturación, múltiples bodegas, roles distintos al encargado.

**Actor.** Encargado de inventario (usuario previamente registrado).

### Requerimientos funcionales y dónde se implementan

| N° | Requerimiento | Archivo |
|----|---------------|---------|
| RF1 | Iniciar sesión | `index.php`, `logout.php` |
| RF2 | Registrar productos (código, nombre, categoría, descripción, precio, stock actual y mínimo) | `producto_form.php` |
| RF3 | Consultar listado de productos | `productos.php` |
| RF4 | Buscar por nombre, código o categoría | `productos.php` |
| RF5 | Modificar precio, descripción, categoría y cantidades | `producto_form.php` |
| RF6 | Desactivar productos | `producto_estado.php` |
| RF7 | Registrar entradas y salidas | `movimientos.php` |
| RF8 | Alerta si stock actual < stock mínimo | `productos.php` |
| Extra | Administrar categorías | `categorias.php` |

### Reglas de negocio y dónde se garantizan

| Regla | Cómo se cumple |
|-------|----------------|
| RN1 Código no repetido | Índice `UNIQUE` en `productos.codigo` + captura del error 23000 en PHP |
| RN2 Valores no negativos | Columnas `UNSIGNED`, `CHECK (precio >= 0)`, validación en JavaScript y en PHP |
| RN3 Movimiento con fecha, tipo, cantidad, producto y usuario | Columnas `NOT NULL`, `fecha_hora DEFAULT CURRENT_TIMESTAMP`, FK a producto y usuario |
| RN4 Salida no deja stock bajo cero | Validación en JS, verificación en PHP con `SELECT … FOR UPDATE` y `UNSIGNED` como última barrera |
| RN5 Producto con movimientos se desactiva, no se borra | Solo existe `UPDATE estado`; no hay `DELETE`; FK con `ON DELETE RESTRICT` |
| RN6 Stock se actualiza solo | `movimientos.php` actualiza `stock_actual` y registra el movimiento en una **transacción** |

## 2. Modelo de datos

```
usuarios (id_usuario PK, nombre, correo UNIQUE, clave, estado)
categorias (id_categoria PK, nombre UNIQUE, descripcion, estado)
productos (id_producto PK, codigo UNIQUE, nombre, descripcion, precio, stock_actual,
           stock_minimo, estado, id_categoria FK→categorias)
movimientos (id_movimiento PK, fecha_hora, tipo, cantidad, observacion,
             id_producto FK→productos, id_usuario FK→usuarios)
```

Relaciones: una categoría tiene muchos productos; un producto tiene muchos movimientos; un usuario registra muchos movimientos.

## 3. Instalación (XAMPP, Windows)

1. Instalar XAMPP e iniciar **Apache** y **MySQL** desde el panel.
2. Copiar la carpeta del proyecto a `C:\xampp\htdocs\tecnostock`.
3. Abrir `http://localhost/phpmyadmin` → pestaña **Importar** → seleccionar `sql/tecnostock.sql` → **Importar**.
4. Si su MySQL tiene clave, editar `config/db.php`.
5. Abrir `http://localhost/tecnostock/`.

**Usuario de prueba:** `admin@tecnostock.cl` · **Clave:** `Admin123`

## 4. Estructura

```
tecnostock/
├── index.php  logout.php          Sesión
├── productos.php                  Listado, búsqueda y alerta de stock bajo
├── producto_form.php              Crear y editar producto
├── producto_estado.php            Desactivar / reactivar
├── movimientos.php                Entradas, salidas e historial
├── categorias.php                 Categorías
├── config/db.php                  Conexión PDO
├── includes/                      funciones.php, header.php, footer.php
├── assets/js/validaciones.js      Validaciones del cliente
├── sql/tecnostock.sql             Script de la base de datos
└── docs/pruebas.md                Casos de prueba
```

## 5. Seguridad

Consultas preparadas con PDO (`ATTR_EMULATE_PREPARES = false`), contraseñas con `password_hash`, token CSRF en todos los formularios POST, escape de salida con `htmlspecialchars` y `session_regenerate_id` al iniciar sesión.
