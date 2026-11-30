# Casos de prueba – TecnoStock

Datos base: los cargados por `sql/tecnostock.sql`. Usuario `admin@tecnostock.cl` / `Admin123`.
Completar la columna **Resultado obtenido** (OK / FALLA) y guardar capturas en `docs/capturas/`.

## A. Flujos normales

| ID | Caso | Datos de entrada | Resultado esperado | Resultado obtenido |
|----|------|------------------|--------------------|--------------------|
| P01 | Login correcto | admin@tecnostock.cl / Admin123 | Entra a Productos |OK|
| P02 | Listar productos | — | Se ven los 8 productos activos |OK|
| P03 | Buscar por nombre | `mouse` | Solo "Mouse Inalámbrico" |OK|
| P04 | Buscar por código | `CAB-` | Los 2 cables |OK|
| P05 | Buscar por categoría | `audio` | Los 2 productos de Audio |OK|
| P06 | Crear producto | COM-003, Webcam HD, Computación, $29990, stock 12, mínimo 5 | Aparece en el listado y en Movimientos como "Stock inicial" |OK|
| P07 | Editar producto | Cambiar precio de COM-003 a 27990 | Precio actualizado |OK|
| P08 | Entrada | Pendrive 64GB, entrada, 10 | Stock pasa de 40 a 50 |OK|
| P09 | Salida válida | Mouse Inalámbrico, salida, 5 | Stock pasa de 30 a 25 |OK|
| P10 | Alerta stock bajo | Ver listado inicial | Parlante Portátil Mini (4<8), Cable HDMI (3<5) y microSD (6<10) con "Stock bajo" |OK|
| P11 | La alerta desaparece | Entrada de 10 al Cable HDMI | Stock 13 ≥ 5, ya no tiene alerta |OK|
| P12 | Desactivar | Desactivar Teclado Mecánico | Sale del listado; aparece con "Incluir desactivados" |OK|
| P13 | Reactivar | Reactivar Teclado Mecánico | Vuelve a Activo |OK|
| P14 | Logout | Cerrar sesión | Vuelve al login |OK|

## B. Casos de error (reglas de negocio)

| ID | Regla | Datos de entrada | Resultado esperado | Resultado obtenido |
|----|-------|------------------|--------------------|--------------------|
| E01 | Login incorrecto | clave `xxxx` | "Correo o clave incorrectos" |OK|
| E02 | Acceso sin sesión | Abrir `/productos.php` sin iniciar sesión | Redirige al login |OK|
| E03 | RN1 Código duplicado | Crear producto con código `AUD-001` | "Ya existe un producto con ese código" |OK|
| E04 | RN2 Precio negativo | Precio `-100` | Bloqueado por JS; si se evita el JS, PHP lo rechaza  |OK|
| E05 | RN2 Stock negativo | Stock actual `-3` | Mismo comportamiento |OK|
| E06 | RN4 Salida excesiva | Cable HDMI 2m (stock 13), salida de 14 | "Stock insuficiente"; el stock no cambia |OK|
| E07 | Cantidad 0 | Movimiento con cantidad 0 | Rechazado: debe ser mayor que 0 |OK|
| E08 | Campos vacíos | Crear producto sin nombre ni categoría | Mensajes de campo obligatorio |OK|
| E09 | Movimiento a producto desactivado | (Desactivado no aparece en el selector) Enviar el formulario manipulando el id | "No se pueden registrar movimientos de un producto desactivado" |OK|

## C. Casos límite

| ID | Caso | Datos | Resultado esperado | Resultado obtenido |
|----|------|-------|--------------------|--------------------|
| L01 | Salida exacta al stock | Cable HDMI (stock 12), salida de 12 | Stock queda en 0 (permitido) OK|
| L02 | Stock igual al mínimo | Producto con stock = mínimo | NO se alerta (la regla es "menor que") |OK|
| L03 | Inyección SQL | Buscar `' OR 1=1 --` | Sin resultados ni error (consulta preparada) |OK|
| L04 | XSS | Nombre `<script>alert(1)</script>` | Se muestra como texto, no se ejecuta |OK|

## D. Verificación de integridad (phpMyAdmin → SQL)

El stock de cada producto debe coincidir con la suma de sus movimientos:

```sql
SELECT p.codigo, p.stock_actual,
       COALESCE(SUM(CASE m.tipo WHEN 'entrada' THEN m.cantidad ELSE -m.cantidad END), 0) AS stock_segun_movimientos
FROM productos p
LEFT JOIN movimientos m ON m.id_producto = p.id_producto
GROUP BY p.id_producto, p.codigo, p.stock_actual
HAVING p.stock_actual <> stock_segun_movimientos;
```

Resultado esperado: **0 filas**.
Resultado obtenido: 0 filas; integridad verificada.