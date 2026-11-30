<?php
/**
 * Requerimiento 7 y reglas 3, 4 y 6: registrar entradas/salidas y actualizar el stock.
 * El cambio de stock y el registro del movimiento ocurren en UNA transacción:
 * o se guardan ambos o no se guarda ninguno.
 */
require_once __DIR__ . '/includes/funciones.php';
requiere_login();

$pdo = db();
$errores = [];
$form = ['id_producto' => '', 'tipo' => 'entrada', 'cantidad' => '', 'observacion' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'id_producto' => $_POST['id_producto'] ?? '',
        'tipo'        => $_POST['tipo'] ?? '',
        'cantidad'    => $_POST['cantidad'] ?? '',
        'observacion' => trim($_POST['observacion'] ?? ''),
    ];

    $idProducto = entero_no_negativo($form['id_producto']);
    $cantidad   = entero_no_negativo($form['cantidad']);

    if (!csrf_valido())                                $errores[] = 'Sesión inválida. Recargue la página.';
    if (!$idProducto)                                  $errores[] = 'Seleccione un producto.';
    if (!in_array($form['tipo'], ['entrada', 'salida'], true)) $errores[] = 'Seleccione el tipo de movimiento.';
    if ($cantidad === null || $cantidad < 1)           $errores[] = 'La cantidad debe ser un entero mayor que 0.';
    if (mb_strlen($form['observacion']) > 255)         $errores[] = 'La observación no puede superar los 255 caracteres.';

    if (!$errores) {
        try {
            $pdo->beginTransaction();

            // Bloquea la fila del producto mientras se calcula el nuevo stock
            $stmt = $pdo->prepare('SELECT nombre, stock_actual, estado FROM productos WHERE id_producto = :id FOR UPDATE');
            $stmt->execute([':id' => $idProducto]);
            $p = $stmt->fetch();

            if (!$p) {
                $errores[] = 'El producto no existe.';
            } elseif ($p['estado'] != 1) {
                $errores[] = 'No se pueden registrar movimientos de un producto desactivado.';
            } elseif ($form['tipo'] === 'salida' && $cantidad > (int)$p['stock_actual']) {
                // Regla 4: una salida no puede dejar el stock bajo cero
                $errores[] = "Stock insuficiente: {$p['nombre']} tiene {$p['stock_actual']} unidades y se intenta sacar $cantidad.";
            }

            if (!$errores) {
                $signo = $form['tipo'] === 'entrada' ? '+' : '-';
                // Regla 6: el stock se actualiza automáticamente
                $pdo->prepare("UPDATE productos SET stock_actual = stock_actual $signo :cant WHERE id_producto = :id")
                    ->execute([':cant' => $cantidad, ':id' => $idProducto]);

                // Regla 3: fecha (automática en BD), tipo, cantidad, producto y usuario
                $pdo->prepare('INSERT INTO movimientos (tipo, cantidad, observacion, id_producto, id_usuario)
                               VALUES (:tipo, :cantidad, :obs, :producto, :usuario)')
                    ->execute([':tipo' => $form['tipo'], ':cantidad' => $cantidad,
                               ':obs' => $form['observacion'] !== '' ? $form['observacion'] : null,
                               ':producto' => $idProducto, ':usuario' => $_SESSION['id_usuario']]);

                $pdo->commit();
                flash('success', ucfirst($form['tipo']) . " registrada: $cantidad unidad(es) de {$p['nombre']}.");
                header('Location: movimientos.php');
                exit;
            }
            $pdo->rollBack();
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errores[] = 'No se pudo registrar el movimiento. Intente nuevamente.';
        }
    }
}

$productos = $pdo->query('SELECT id_producto, codigo, nombre, stock_actual, stock_minimo
                          FROM productos WHERE estado = 1 ORDER BY nombre')->fetchAll();

$historial = $pdo->query(
    'SELECT m.fecha_hora, m.tipo, m.cantidad, m.observacion, p.codigo, p.nombre AS producto, u.nombre AS usuario
     FROM movimientos m
     JOIN productos p ON p.id_producto = m.id_producto
     JOIN usuarios  u ON u.id_usuario  = m.id_usuario
     ORDER BY m.fecha_hora DESC, m.id_movimiento DESC
     LIMIT 50')->fetchAll();

$titulo = 'Movimientos';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-3">Movimientos de inventario</h1>

<?php if ($errores): ?>
    <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errores as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="card shadow-sm mb-4">
    <div class="card-header">Registrar entrada o salida</div>
    <div class="card-body">
        <form method="post" class="needs-validation row g-3" novalidate>
            <?= csrf_campo() ?>
            <div class="col-md-5">
                <label for="id_producto" class="form-label">Producto *</label>
                <select class="form-select" id="id_producto" name="id_producto" required>
                    <option value="">Seleccione…</option>
                    <?php foreach ($productos as $p): ?>
                        <option value="<?= (int)$p['id_producto'] ?>" data-stock="<?= (int)$p['stock_actual'] ?>"
                            <?= (string)$form['id_producto'] === (string)$p['id_producto'] ? 'selected' : '' ?>>
                            <?= e($p['codigo'] . ' – ' . $p['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text" id="infoStock"></div>
                <div class="invalid-feedback">Seleccione un producto.</div>
            </div>
            <div class="col-md-3">
                <label for="tipo" class="form-label">Tipo *</label>
                <select class="form-select" id="tipo" name="tipo" required>
                    <option value="entrada" <?= $form['tipo'] === 'entrada' ? 'selected' : '' ?>>Entrada</option>
                    <option value="salida"  <?= $form['tipo'] === 'salida'  ? 'selected' : '' ?>>Salida</option>
                </select>
            </div>
            <div class="col-md-4">
                <label for="cantidad" class="form-label">Cantidad *</label>
                <input type="number" class="form-control" id="cantidad" name="cantidad" required min="1" step="1"
                       value="<?= e((string)$form['cantidad']) ?>">
                <div class="invalid-feedback">Ingrese un entero mayor que 0.</div>
            </div>
            <div class="col-12">
                <label for="observacion" class="form-label">Observación</label>
                <input type="text" class="form-control" id="observacion" name="observacion" maxlength="255"
                       value="<?= e($form['observacion']) ?>" placeholder="Ej.: compra a proveedor, venta online">
            </div>
            <div class="col-12">
                <button class="btn btn-primary" type="submit">Registrar movimiento</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header">Últimos 50 movimientos</div>
    <div class="table-responsive">
        <table class="table table-sm table-striped align-middle mb-0">
            <thead><tr><th>Fecha y hora</th><th>Producto</th><th>Tipo</th><th class="text-end">Cantidad</th><th>Usuario</th><th>Observación</th></tr></thead>
            <tbody>
            <?php if (!$historial): ?>
                <tr><td colspan="6" class="text-center text-muted py-3">Aún no hay movimientos.</td></tr>
            <?php endif; ?>
            <?php foreach ($historial as $h): ?>
                <tr>
                    <td><?= e(date('d-m-Y H:i', strtotime($h['fecha_hora']))) ?></td>
                    <td><code><?= e($h['codigo']) ?></code> <?= e($h['producto']) ?></td>
                    <td><?= $h['tipo'] === 'entrada'
                            ? '<span class="badge text-bg-success">Entrada</span>'
                            : '<span class="badge text-bg-danger">Salida</span>' ?></td>
                    <td class="text-end"><?= (int)$h['cantidad'] ?></td>
                    <td><?= e($h['usuario']) ?></td>
                    <td><?= e($h['observacion']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
