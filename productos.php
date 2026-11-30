"<?php
/** Requerimientos 3 y 4 y alerta de stock bajo: listado y búsqueda de productos. */
require_once __DIR__ . '/includes/funciones.php';
requiere_login();

$q     = trim($_GET['q'] ?? '');
$todos = isset($_GET['todos']);          // por defecto solo productos activos

$sql = 'SELECT p.*, c.nombre AS categoria
        FROM productos p
        JOIN categorias c ON c.id_categoria = p.id_categoria
        WHERE 1 = 1';
$params = [];

if ($q !== '') {
    // Búsqueda por nombre, código o categoría (consulta preparada)
    $sql .= ' AND (p.nombre LIKE :q1 OR p.codigo LIKE :q2 OR c.nombre LIKE :q3)';
    $like = '%' . $q . '%';
    $params = [':q1' => $like, ':q2' => $like, ':q3' => $like];
}
if (!$todos) {
    $sql .= ' AND p.estado = 1';
}
$sql .= ' ORDER BY p.nombre';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$productos = $stmt->fetchAll();

// Alerta: stock actual MENOR que el mínimo (solo productos activos).
// Se consulta aparte para que no dependa de la búsqueda ni del filtro del listado.
$bajos = db()->query('SELECT nombre FROM productos WHERE estado = 1 AND stock_actual < stock_minimo ORDER BY nombre')->fetchAll();

$titulo = 'Productos';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h3 mb-0">Productos</h1>
    <a href="producto_form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo producto</a>
</div>

<?php if ($bajos): ?>
    <div class="alert alert-warning d-flex align-items-start" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <div>
            <strong><?= count($bajos) ?> producto(s) con stock bajo:</strong>
            <?= e(implode(', ', array_map(fn($p) => $p['nombre'], $bajos))) ?>
        </div>
    </div>
<?php endif; ?>

<form class="row g-2 mb-3" method="get">
    <div class="col-12 col-md-6">
        <input type="search" name="q" class="form-control" placeholder="Buscar por nombre, código o categoría"
               value="<?= e($q) ?>" aria-label="Buscar">
    </div>
    <div class="col-auto d-flex align-items-center">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="todos" id="todos" value="1" <?= $todos ? 'checked' : '' ?>>
            <label class="form-check-label" for="todos">Incluir desactivados</label>
        </div>
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i> Buscar</button>
        <?php if ($q !== '' || $todos): ?><a class="btn btn-link" href="productos.php">Limpiar</a><?php endif; ?>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr>
                <th>Código</th><th>Nombre</th><th>Categoría</th>
                <th class="text-end">Precio</th><th class="text-end">Stock</th>
                <th class="text-end">Mínimo</th><th>Estado</th><th class="text-end">Acciones</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$productos): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No se encontraron productos.</td></tr>
            <?php endif; ?>
            <?php foreach ($productos as $p):
                $bajo = $p['estado'] == 1 && $p['stock_actual'] < $p['stock_minimo']; ?>
                <tr class="<?= $bajo ? 'table-warning' : '' ?> <?= $p['estado'] == 0 ? 'text-muted' : '' ?>">
                    <td><code><?= e($p['codigo']) ?></code></td>
                    <td><?= e($p['nombre']) ?><br><small class="text-muted"><?= e($p['descripcion']) ?></small></td>
                    <td><?= e($p['categoria']) ?></td>
                    <td class="text-end">$<?= number_format((float)$p['precio'], 0, ',', '.') ?></td>
                    <td class="text-end">
                        <?= (int)$p['stock_actual'] ?>
                        <?php if ($bajo): ?><span class="badge text-bg-danger">Stock bajo</span><?php endif; ?>
                    </td>
                    <td class="text-end"><?= (int)$p['stock_minimo'] ?></td>
                    <td>
                        <?= $p['estado'] == 1
                            ? '<span class="badge text-bg-success">Activo</span>'
                            : '<span class="badge text-bg-secondary">Desactivado</span>' ?>
                    </td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="producto_form.php?id=<?= (int)$p['id_producto'] ?>">Editar</a>
                        <form method="post" action="producto_estado.php" class="d-inline"
                              data-confirmar="¿Confirma <?= $p['estado'] == 1 ? 'desactivar' : 'reactivar' ?> el producto <?= e($p['nombre']) ?>?">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="id" value="<?= (int)$p['id_producto'] ?>">
                            <input type="hidden" name="estado" value="<?= $p['estado'] == 1 ? 0 : 1 ?>">
                            <button class="btn btn-sm <?= $p['estado'] == 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>" type="submit">
                                <?= $p['estado'] == 1 ? 'Desactivar' : 'Reactivar' ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
