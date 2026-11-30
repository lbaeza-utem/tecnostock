<?php
/**
 * Funciones comunes: sesión, seguridad (CSRF, escape), mensajes y validaciones.
 */
require_once __DIR__ . '/../config/db.php';

session_start();

/** Escapa texto para mostrarlo en HTML (previene XSS). */
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

/** Obliga a tener sesión iniciada. */
function requiere_login(): void
{
    if (empty($_SESSION['id_usuario'])) {
        header('Location: index.php');
        exit;
    }
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valido(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

/* ---------- Mensajes flash (se muestran una vez) ---------- */
function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function flash_leer(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Validaciones de servidor (repiten las de JavaScript) ---------- */

/** Devuelve entero >= 0 o null si el texto no es un entero no negativo. */
function entero_no_negativo($valor): ?int
{
    $valor = trim((string)$valor);
    return ctype_digit($valor) ? (int)$valor : null;
}

/** Devuelve decimal >= 0 o null. */
function decimal_no_negativo($valor): ?float
{
    $valor = str_replace(',', '.', trim((string)$valor));
    return (is_numeric($valor) && (float)$valor >= 0) ? (float)$valor : null;
}

/**
 * Valida los datos de un producto. Devuelve [datos_limpios, errores].
 * $editando = true: el código no se valida (no se puede cambiar).
 */
function validar_producto(array $in, bool $editando = false): array
{
    $err = [];
    $d = [
        'codigo'       => strtoupper(trim($in['codigo'] ?? '')),
        'nombre'       => trim($in['nombre'] ?? ''),
        'descripcion'  => trim($in['descripcion'] ?? ''),
        'id_categoria' => entero_no_negativo($in['id_categoria'] ?? ''),
        'precio'       => decimal_no_negativo($in['precio'] ?? ''),
        'stock_actual' => entero_no_negativo($in['stock_actual'] ?? ''),
        'stock_minimo' => entero_no_negativo($in['stock_minimo'] ?? ''),
    ];

    if (!$editando && !preg_match('/^[A-Z0-9\-]{3,30}$/', $d['codigo'])) {
        $err[] = 'El código debe tener 3 a 30 caracteres (letras, números o guion).';
    }
    if ($d['nombre'] === '' || mb_strlen($d['nombre']) > 120) {
        $err[] = 'El nombre es obligatorio (máximo 120 caracteres).';
    }
    if (mb_strlen($d['descripcion']) > 255) {
        $err[] = 'La descripción no puede superar los 255 caracteres.';
    }
    if (!$d['id_categoria']) {
        $err[] = 'Debe seleccionar una categoría.';
    }
    if ($d['precio'] === null) {
        $err[] = 'El precio debe ser un número igual o mayor que 0.';
    }
    if ($d['stock_actual'] === null) {
        $err[] = 'El stock actual debe ser un entero igual o mayor que 0.';
    }
    if ($d['stock_minimo'] === null) {
        $err[] = 'El stock mínimo debe ser un entero igual o mayor que 0.';
    }
    return [$d, $err];
}

/** Lista de categorías activas (para los <select>). */
function categorias_activas(): array
{
    return db()->query('SELECT id_categoria, nombre FROM categorias WHERE estado = 1 ORDER BY nombre')->fetchAll();
}
