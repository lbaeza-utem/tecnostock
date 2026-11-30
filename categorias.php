<?php
/** El encargado también administra categorías: crear y activar/desactivar. */
require_once __DIR__ . '/includes/funciones.php';
requiere_login();

$pdo = db();
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        $errores[] = 'Sesión inválida. Recargue la página.';
    } elseif (($_POST['accion'] ?? '') === 'crear') {
        $nombre = trim($_POST['nombre'] ?? '');
        $desc   = trim($_POST['descripcion'] ?? '');
        if ($nombre === '' || mb_strlen($nombre) > 80) $errores[] = 'El nombre es obligatorio (máximo 80 caracteres).';
        if (mb_strlen($desc) > 255)                    $errores[] = 'La descripción no puede superar 255 caracteres.';
        if (!$errores) {
            try {
                $pdo->prepare('INSERT INTO categorias (nombre, descripcion) VALUES (:n, :d)')
                    ->execute([':n' => $nombre, ':d' => $desc !== '' ? $desc : null]);
                flash('success', 'Categoría creada.');
                header('Location: categorias.php');
                exit;
            } catch (PDOException $ex) {
                $errores[] = $ex->getCode() === '23000' ? 'Ya existe una categoría con ese nombre.' : 'No se pudo guardar la categoría.';
            }
        }
    } elseif (($_POST['accion'] ?? '') === 'estado') {
        $id = entero_no_negativo($_POST['id'] ?? '');
        $estado = ($_POST['estado'] ?? '') === '1' ? 1 : 0;
        if ($id) {
            $pdo->prepare('UPDATE categorias SET estado = :e WHERE id_categoria = :id')->execute([':e' => $estado, ':id' => $id]);
            flash('success', $estado ? 'Categoría activada.' : 'Categoría desactivada.');
            header('Location: categorias.php');
            exit;
        }
    }
}

$categorias = $pdo->query(
    'SELECT c.*, COUNT(p.id_producto) AS total_productos
     FROM categorias c LEFT JOIN productos p ON p.id_categoria = c.id_categoria
     GROUP BY c.id_categoria ORDER BY c.nombre')->fetchAll();

$titulo = 'Categorías';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-3">Categorías</h1>

<?php if ($errores): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errores as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="post" class="needs-validation row g-2" novalidate>
            <?= csrf_campo() ?>
            <input type="hidden" name="accion" value="crear">
            <div class="col-md-4">
                <input type="text" class="form-control" name="nombre" placeholder="Nombre *" required maxlength="80" aria-label="Nombre">
                <div class="invalid-feedback">El nombre es obligatorio.</div>
            </div>
            <div class="col-md-6">
                <input type="text" class="form-control" name="descripcion" placeholder="Descripción" maxlength="255" aria-label="Descripción">
            </div>
            <div class="col-md-2 d-grid"><button class="btn btn-primary" type="submit">Agregar</button></div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Nombre</th><th>Descripción</th><th class="text-end">Productos</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($categorias as $c): ?>
                <tr>
                    <td><?= e($c['nombre']) ?></td>
                    <td><?= e($c['descripcion']) ?></td>
                    <td class="text-end"><?= (int)$c['total_productos'] ?></td>
                    <td><?= $c['estado'] ? '<span class="badge text-bg-success">Activa</span>' : '<span class="badge text-bg-secondary">Inactiva</span>' ?></td>
                    <td class="text-end">
                        <form method="post" class="d-inline"
                              data-confirmar="¿Confirma cambiar el estado de la categoría <?= e($c['nombre']) ?>?">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="accion" value="estado">
                            <input type="hidden" name="id" value="<?= (int)$c['id_categoria'] ?>">
                            <input type="hidden" name="estado" value="<?= $c['estado'] ? 0 : 1 ?>">
                            <button class="btn btn-sm btn-outline-secondary" type="submit"><?= $c['estado'] ? 'Desactivar' : 'Activar' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
