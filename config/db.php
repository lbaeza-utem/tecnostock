<?php
/**
 * Conexión a MySQL usando PDO.
 * En XAMPP el usuario por defecto es "root" sin contraseña.
 */
const DB_HOST = 'localhost';
const DB_NAME = 'tecnostock';
const DB_USER = 'root';
const DB_PASS = '';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // errores como excepciones
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,                    // consultas preparadas reales
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            exit('No se pudo conectar a la base de datos. Verifique que MySQL esté activo en XAMPP '
               . 'y que haya importado sql/tecnostock.sql.');
        }
    }
    return $pdo;
}
