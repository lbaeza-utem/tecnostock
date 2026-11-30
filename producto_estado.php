<?php
/**
 * Requerimiento 6 / regla 5: desactivar (o reactivar) un producto.
 * Nunca se ejecuta DELETE: el historial de movimientos debe conservarse.
 */
require_once __DIR__ . '/includes/funciones.php';
requiere_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valido()) {
    flash('danger', 'Solicitud no válida.');
    header('Location: productos.php');
    exit;
}

$id     = entero_no_negativo($_POST['id'] ?? '');
$estado = ($_POST['estado'] ?? '') === '1' ? 1 : 0;

if (!$id) {
    flash('danger', 'Producto no válido.');
} else {
    $stmt = db()->prepare('UPDATE productos SET estado = :estado WHERE id_producto = :id');
    $stmt->execute([':estado' => $estado, ':id' => $id]);
    flash('success', $estado ? 'Producto reactivado.' : 'Producto desactivado. Su historial de movimientos se conserva.');
}
header('Location: productos.php');
exit;
