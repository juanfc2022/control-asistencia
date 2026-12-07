<?php
/**
 * Registra un nuevo estudiante en la tabla `estudiantes` de MySQL
 * y redirige de vuelta a la vista principal conservando la fecha seleccionada.
 */

require_once 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$fecha = $_POST['fecha'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
    $fecha = date('Y-m-d');
}

$documento      = trim($_POST['documento'] ?? '');
$nombreCompleto = trim($_POST['nombre_completo'] ?? '');
$grupo          = trim($_POST['grupo'] ?? 'Desarrollo Web - Mañana');

if ($documento === '' || $nombreCompleto === '' || $grupo === '') {
    header('Location: index.php?fecha=' . urlencode($fecha) . '&error=campos');
    exit;
}

try {
    $sql = 'INSERT INTO estudiantes (documento, nombre_completo, grupo)
            VALUES (:documento, :nombre_completo, :grupo)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'documento'       => $documento,
        'nombre_completo' => $nombreCompleto,
        'grupo'           => $grupo,
    ]);

    header('Location: index.php?fecha=' . urlencode($fecha) . '&estudiante=creado');
    exit;
} catch (PDOException $e) {
    // Código SQLSTATE 23000 indica documento duplicado (restricción UNIQUE)
    if ($e->getCode() === '23000') {
        header('Location: index.php?fecha=' . urlencode($fecha) . '&error=duplicado');
        exit;
    }

    header('Location: index.php?fecha=' . urlencode($fecha) . '&error=bd');
    exit;
}
