<?php
/** Requerimiento 1: Inicio de sesión. */
require_once __DIR__ . '/includes/funciones.php';

if (!empty($_SESSION['id_usuario'])) {
    header('Location: productos.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $clave  = $_POST['clave'] ?? '';

    if (!csrf_valido()) {
        $error = 'Sesión inválida. Recargue la página e intente de nuevo.';
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL) || $clave === '') {
        $error = 'Ingrese un correo válido y su clave.';
    } else {
        // Consulta preparada: los datos del usuario nunca se concatenan al SQL
        $stmt = db()->prepare('SELECT id_usuario, nombre, clave FROM usuarios WHERE correo = :correo AND estado = 1');
        $stmt->execute([':correo' => $correo]);
        $u = $stmt->fetch();

        if ($u && password_verify($clave, $u['clave'])) {
            session_regenerate_id(true);            // evita fijación de sesión
            $_SESSION['id_usuario'] = (int)$u['id_usuario'];
            $_SESSION['nombre']     = $u['nombre'];
            header('Location: productos.php');
            exit;
        }
        $error = 'Correo o clave incorrectos.';
    }
}

$titulo = 'Iniciar sesión';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center mt-5">
    <div class="col-12 col-md-6 col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 text-center mb-1"><i class="bi bi-box-seam"></i> TecnoStock</h1>
                <p class="text-center text-muted">Control de inventario</p>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" class="needs-validation" novalidate>
                    <?= csrf_campo() ?>
                    <div class="mb-3">
                        <label for="correo" class="form-label">Correo</label>
                        <input type="email" class="form-control" id="correo" name="correo" required
                               value="<?= e($_POST['correo'] ?? '') ?>" autofocus>
                        <div class="invalid-feedback">Ingrese un correo válido.</div>
                    </div>
                    <div class="mb-3">
                        <label for="clave" class="form-label">Clave</label>
                        <input type="password" class="form-control" id="clave" name="clave" required>
                        <div class="invalid-feedback">Ingrese su clave.</div>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Ingresar</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
