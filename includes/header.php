<?php
/** Cabecera y menú comunes. Antes de incluirla: require funciones.php y (opcional) $titulo. */
$titulo = $titulo ?? 'TecnoStock';
$pagina = basename($_SERVER['SCRIPT_NAME']);
$flash  = flash_leer();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> · TecnoStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php if (!empty($_SESSION['id_usuario'])): ?>
<nav class="navbar navbar-expand-md navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="productos.php"><i class="bi bi-box-seam"></i> TecnoStock</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"
                aria-controls="menu" aria-expanded="false" aria-label="Abrir menú">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link <?= $pagina === 'productos.php' ? 'active' : '' ?>" href="productos.php">Productos</a></li>
                <li class="nav-item"><a class="nav-link <?= $pagina === 'movimientos.php' ? 'active' : '' ?>" href="movimientos.php">Movimientos</a></li>
                <li class="nav-item"><a class="nav-link <?= $pagina === 'categorias.php' ? 'active' : '' ?>" href="categorias.php">Categorías</a></li>
            </ul>
            <span class="navbar-text me-3"><i class="bi bi-person-circle"></i> <?= e($_SESSION['nombre']) ?></span>
            <a class="btn btn-outline-light btn-sm" href="logout.php">Cerrar sesión</a>
        </div>
    </div>
</nav>
<?php endif; ?>
<main class="container pb-5">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['tipo']) ?> alert-dismissible fade show" role="alert">
        <?= e($flash['mensaje']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
<?php endif; ?>
