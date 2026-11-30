<?php
/**
 * Requerimientos 2 y 5: registrar y modificar productos (un solo formulario).
 *  - Sin ?id  -> crear producto
 *  - Con ?id  -> editar producto (el código no se puede cambiar)
 */
require_once __DIR__ . '/includes/funciones.php';
requiere_login();

$pdo = db();
$id = entero_no_negativo($_GET['id'] ?? '');
$editando = (bool)$id;
$errores = [];
$producto = ['codigo' => '', 'nombre' => '', 'descripcion' => '', 'id_categoria' => '',
             'precio' => '', 'stock_actual' => 0, 'stock_minimo' => 0];

if ($editando) {
    $stmt = $pdo->prepare('SELECT * FROM productos WHERE id_producto = :id');
    $stmt->execute([':id' => $id]);
    $producto = $stmt->fetch();
    if (!$producto) {
        flash('danger', 'El producto no existe.');
        header('Location: productos.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        $errores[] = 'Sesión inválida. Recargue la página e intente de nuevo.';
    } else {
        [$d, $errores] = validar_producto($_POST, $editando);
        $producto = array_merge($producto, $d);   // conserva lo digitado si hay errores
        if ($editando) {
            $d['codigo'] = $producto['codigo'];
        }

        if (!$errores) {
            try {
                $pdo->beginTransaction();

                if (!$editando) {
                    // Regla 1: código único (además lo garantiza el índice UNIQUE de la BD)
                    $ins = $pdo->prepare(
                        'INSERT INTO productos (codigo, nombre, descripcion, precio, stock_actual, stock_minimo, id_categoria)
                         VALUES (:codigo, :nombre, :descripcion, :precio, :stock_actual, :stock_minimo, :id_categoria)');
                    $ins->execute($d);
                    $idNuevo = (int)$pdo->lastInsertId();

                    if ($d['stock_actual'] > 0) {   // regla 3: todo cambio de stock deja movimiento
                        registrar_movimiento_inicial($pdo, $idNuevo, 'entrada', $d['stock_actual'], 'Stock inicial');
                    }
                    flash('success', 'Producto creado correctamente.');
                } else {
                    // Se bloquea la fila para leer el stock real y calcular la diferencia
                    $bloq = $pdo->prepare('SELECT stock_actual FROM productos WHERE id_producto = :id FOR UPDATE');
                    $bloq->execute([':id' => $id]);
                    $stockAntes = (int)$bloq->fetchColumn();

                    $upd = $pdo->prepare(
                        'UPDATE productos
                         SET nombre = :nombre, descripcion = :descripcion, precio = :precio,
                             stock_actual = :stock_actual, stock_minimo = :stock_minimo, id_categoria = :id_categoria
                         WHERE id_producto = :id');
                    $upd->execute([
                        ':nombre' => $d['nombre'], ':descripcion' => $d['descripcion'], ':precio' => $d['precio'],
                        ':stock_actual' => $d['stock_actual'], ':stock_minimo' => $d['stock_minimo'],
                        ':id_categoria' => $d['id_categoria'], ':id' => $id,
                    ]);

                    // Si cambió el stock desde la edición, queda registrado como movimiento de ajuste
                    $dif = $d['stock_actual'] - $stockAntes;
                    if ($dif !== 0) {
                        registrar_movimiento_inicial($pdo, $id, $dif > 0 ? 'entrada' : 'salida', abs($dif),
                                                     'Ajuste por edición de producto');
                    }
                    flash('success', 'Producto actualizado correctamente.');
                }
                $pdo->commit();
                header('Location: productos.php');
                exit;
            } catch (PDOException $ex) {
                $pdo->rollBack();
                // 23000 = violación de restricción (código duplicado, FK, etc.)
                $errores[] = $ex->getCode() === '23000'
                    ? 'Ya existe un producto con ese código.'
                    : 'No se pudo guardar el producto. Intente nuevamente.';
            }
        }
    }
}

/** Inserta un movimiento a nombre del usuario en sesión (dentro de la transacción actual). */
function registrar_movimiento_inicial(PDO $pdo, int $idProducto, string $tipo, int $cantidad, string $obs): void
{
    $m = $pdo->prepare(
        'INSERT INTO movimientos (tipo, cantidad, observacion, id_producto, id_usuario)
         VALUES (:tipo, :cantidad, :obs, :producto, :usuario)');
    $m->execute([':tipo' => $tipo, ':cantidad' => $cantidad, ':obs' => $obs,
                 ':producto' => $idProducto, ':usuario' => $_SESSION['id_usuario']]);
}

$categorias = categorias_activas();
$titulo = $editando ? 'Editar producto' : 'Nuevo producto';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-3"><?= e($titulo) ?></h1>

<?php if ($errores): ?>
    <div class="alert alert-danger">
        <strong>Revise los siguientes datos:</strong>
        <ul class="mb-0"><?php foreach ($errores as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post" class="needs-validation row g-3" novalidate>
            <?= csrf_campo() ?>

            <div class="col-md-4">
                <label for="codigo" class="form-label">Código *</label>
                <input type="text" class="form-control" id="codigo" name="codigo" required maxlength="30"
                       pattern="[A-Za-z0-9\-]{3,30}" value="<?= e($producto['codigo']) ?>" <?= $editando ? 'readonly' : '' ?>>
                <div class="invalid-feedback">3 a 30 caracteres: letras, números o guion.</div>
                <?php if ($editando): ?><div class="form-text">El código no se puede modificar.</div><?php endif; ?>
            </div>

            <div class="col-md-8">
                <label for="nombre" class="form-label">Nombre *</label>
                <input type="text" class="form-control" id="nombre" name="nombre" required maxlength="120"
                       value="<?= e($producto['nombre']) ?>">
                <div class="invalid-feedback">El nombre es obligatorio.</div>
            </div>

            <div class="col-md-6">
                <label for="id_categoria" class="form-label">Categoría *</label>
                <select class="form-select" id="id_categoria" name="id_categoria" required>
                    <option value="">Seleccione…</option>
                    <?php foreach ($categorias as $c): ?>
                        <option value="<?= (int)$c['id_categoria'] ?>" <?= (int)$producto['id_categoria'] === (int)$c['id_categoria'] ? 'selected' : '' ?>>
                            <?= e($c['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="invalid-feedback">Seleccione una categoría.</div>
            </div>

            <div class="col-md-6">
                <label for="precio" class="form-label">Precio ($) *</label>
                <input type="number" class="form-control" id="precio" name="precio" required min="0" step="1"
                       value="<?= e((string)$producto['precio']) ?>">
                <div class="invalid-feedback">Ingrese un precio igual o mayor que 0.</div>
            </div>

            <div class="col-12">
                <label for="descripcion" class="form-label">Descripción</label>
                <textarea class="form-control" id="descripcion" name="descripcion" rows="2" maxlength="255"><?= e($producto['descripcion']) ?></textarea>
            </div>

            <div class="col-md-6">
                <label for="stock_actual" class="form-label">Stock actual *</label>
                <input type="number" class="form-control" id="stock_actual" name="stock_actual" required min="0" step="1"
                       value="<?= e((string)$producto['stock_actual']) ?>">
                <div class="invalid-feedback">Ingrese un entero igual o mayor que 0.</div>
                <?php if ($editando): ?>
                    <div class="form-text">Si lo cambia, se registrará un movimiento de ajuste.</div>
                <?php endif; ?>
            </div>

            <div class="col-md-6">
                <label for="stock_minimo" class="form-label">Stock mínimo *</label>
                <input type="number" class="form-control" id="stock_minimo" name="stock_minimo" required min="0" step="1"
                       value="<?= e((string)$producto['stock_minimo']) ?>">
                <div class="invalid-feedback">Ingrese un entero igual o mayor que 0.</div>
            </div>

            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary" type="submit">Guardar</button>
                <a class="btn btn-outline-secondary" href="productos.php">Cancelar</a>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
