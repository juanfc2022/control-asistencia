<?php
/**
 * Procesa el formulario de llamado de lista y guarda o actualiza
 * las asistencias del día dentro de una transacción SQL.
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

$asistencias   = $_POST['asistencia'] ?? [];
$observaciones = $_POST['observacion'] ?? [];

if (empty($asistencias) || !is_array($asistencias)) {
    header('Location: index.php?fecha=' . urlencode($fecha));
    exit;
}

$estadosPermitidos = ['Presente', 'Ausente', 'Tarde', 'Excusa'];

try {
    // Iniciamos transacción para asegurar que se guarden todos los registros o ninguno
    $pdo->beginTransaction();

    // ON DUPLICATE KEY UPDATE permite sobrescribir el registro si se vuelve a pasar lista el mismo día
    $sql = "INSERT INTO asistencias (estudiante_id, fecha, estado, observacion)
            VALUES (:estudiante_id, :fecha, :estado, :observacion)
            ON DUPLICATE KEY UPDATE
                estado = VALUES(estado),
                observacion = VALUES(observacion)";

    $stmt = $pdo->prepare($sql);

    foreach ($asistencias as $estudianteId => $estado) {
        if (!in_array($estado, $estadosPermitidos, true)) {
            continue;
        }

        $obs = trim($observaciones[$estudianteId] ?? '');
        $stmt->execute([
            'estudiante_id' => (int)$estudianteId,
            'fecha'         => $fecha,
            'estado'        => $estado,
            'observacion'   => $obs !== '' ? $obs : null,
        ]);
    }

    $pdo->commit();
    header('Location: index.php?fecha=' . urlencode($fecha) . '&guardado=1');
    exit;
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    die('Error al guardar la asistencia: ' . $e->getMessage());
}
