<?php
/**
 * Módulo de informes de asistencia:
 * Consulta estadísticas consolidadas por rango de fechas en MySQL,
 * permite imprimir/guardar en PDF y exportar a CSV compatible con Excel (UTF-8).
 */

require_once 'conexion.php';

// Rango de fechas por defecto: mes actual completo
$fechaDesde = $_GET['desde'] ?? date('Y-m-01');
$fechaHasta = $_GET['hasta'] ?? date('Y-m-d');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDesde)) {
    $fechaDesde = date('Y-m-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaHasta)) {
    $fechaHasta = date('Y-m-d');
}
if ($fechaDesde > $fechaHasta) {
    [$fechaDesde, $fechaHasta] = [$fechaHasta, $fechaDesde];
}

// Consulta consolidada por estudiante dentro del rango de fechas
$sqlPorEstudiante = "SELECT
        e.id,
        e.documento,
        e.nombre_completo,
        e.grupo,
        SUM(CASE WHEN a.estado = 'Presente' THEN 1 ELSE 0 END) AS presentes,
        SUM(CASE WHEN a.estado = 'Tarde' THEN 1 ELSE 0 END) AS tardes,
        SUM(CASE WHEN a.estado = 'Ausente' THEN 1 ELSE 0 END) AS ausentes,
        SUM(CASE WHEN a.estado = 'Excusa' THEN 1 ELSE 0 END) AS excusas,
        COUNT(a.id) AS total_registros
    FROM estudiantes e
    LEFT JOIN asistencias a
        ON a.estudiante_id = e.id
       AND a.fecha BETWEEN :desde AND :hasta
    WHERE e.estado = 1
    GROUP BY e.id, e.documento, e.nombre_completo, e.grupo
    ORDER BY e.nombre_completo ASC";

$stmtEst = $pdo->prepare($sqlPorEstudiante);
$stmtEst->execute(['desde' => $fechaDesde, 'hasta' => $fechaHasta]);
$resumenEstudiantes = $stmtEst->fetchAll();

// Exportación directa a CSV compatible con Excel (UTF-8 con BOM)
if (($_GET['exportar'] ?? '') === 'csv') {
    $nombreArchivo = "informe_asistencia_{$fechaDesde}_a_{$fechaHasta}.csv";
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');

    $salida = fopen('php://output', 'w');
    // BOM UTF-8 para que Excel muestre correctamente tildes y eñes
    fwrite($salida, "\xEF\xBB\xBF");
    fputcsv($salida, ['Documento', 'Estudiante', 'Grupo', 'Presentes', 'Tarde', 'Ausentes', 'Excusas', 'Total Clases', '% Asistencia'], ';');

    foreach ($resumenEstudiantes as $fila) {
        $total = (int)$fila['total_registros'];
        $asistio = (int)$fila['presentes'] + (int)$fila['tardes'];
        $porcentaje = $total > 0 ? round(($asistio / $total) * 100, 1) : 0;

        fputcsv($salida, [
            $fila['documento'],
            $fila['nombre_completo'],
            $fila['grupo'],
            (int)$fila['presentes'],
            (int)$fila['tardes'],
            (int)$fila['ausentes'],
            (int)$fila['excusas'],
            $total,
            $porcentaje . '%',
        ], ';');
    }

    fclose($salida);
    exit;
}

header('Content-Type: text/html; charset=utf-8');

// Resumen día por día dentro del rango seleccionado
$sqlPorFecha = "SELECT
        fecha,
        SUM(CASE WHEN estado = 'Presente' THEN 1 ELSE 0 END) AS presentes,
        SUM(CASE WHEN estado = 'Tarde' THEN 1 ELSE 0 END) AS tardes,
        SUM(CASE WHEN estado = 'Ausente' THEN 1 ELSE 0 END) AS ausentes,
        SUM(CASE WHEN estado = 'Excusa' THEN 1 ELSE 0 END) AS excusas,
        COUNT(*) AS total
    FROM asistencias
    WHERE fecha BETWEEN :desde AND :hasta
    GROUP BY fecha
    ORDER BY fecha DESC";

$stmtFechas = $pdo->prepare($sqlPorFecha);
$stmtFechas->execute(['desde' => $fechaDesde, 'hasta' => $fechaHasta]);
$historialFechas = $stmtFechas->fetchAll();

// Totales globales del periodo
$totalPresentes = array_sum(array_column($resumenEstudiantes, 'presentes'));
$totalTardes    = array_sum(array_column($resumenEstudiantes, 'tardes'));
$totalAusentes  = array_sum(array_column($resumenEstudiantes, 'ausentes'));
$totalExcusas   = array_sum(array_column($resumenEstudiantes, 'excusas'));
$totalRegistros = $totalPresentes + $totalTardes + $totalAusentes + $totalExcusas;
$porcentajeGlobal = $totalRegistros > 0
    ? round((($totalPresentes + $totalTardes) / $totalRegistros) * 100, 1)
    : 0;

function obtenerInicialesInforme(string $nombre): string
{
    $partes = preg_split('/\s+/', trim($nombre));
    if (empty($partes)) {
        return 'ES';
    }
    $primera = mb_substr($partes[0], 0, 1, 'UTF-8');
    $segunda = isset($partes[1]) ? mb_substr($partes[1], 0, 1, 'UTF-8') : '';
    return mb_strtoupper($primera . $segunda, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informe de Asistencia | Control de Asistencia</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
    <header>
        <div class="header-contenido">
            <div class="header-titulo">
                <span class="badge-grupo">Desarrollo Web &middot; Mañana</span>
                <h1>Informe de Asistencia</h1>
                <p>Estadísticas consolidadas, cumplimiento por estudiante y exportación</p>
            </div>

            <nav class="nav-principal no-imprimir" aria-label="Navegación principal">
                <a href="index.php">Llamado de Lista</a>
                <a href="informes.php" class="activo">Informes</a>
            </nav>
        </div>
    </header>

    <main>
        <!-- Filtro por rango de fechas y acciones de exportación -->
        <section class="barra-herramientas no-imprimir">
            <form method="GET" action="informes.php" class="filtro-fechas">
                <div class="campo-fecha-inline">
                    <label for="desde">Desde</label>
                    <input type="date" id="desde" name="desde" value="<?= htmlspecialchars($fechaDesde, ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="campo-fecha-inline">
                    <label for="hasta">Hasta</label>
                    <input type="date" id="hasta" name="hasta" value="<?= htmlspecialchars($fechaHasta, ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <button type="submit" class="btn-primario btn-compacto">Filtrar Informe</button>
            </form>

            <div class="grupo-botones">
                <a
                    href="informes.php?desde=<?= urlencode($fechaDesde) ?>&hasta=<?= urlencode($fechaHasta) ?>&exportar=csv"
                    class="btn-enlace btn-nuevo"
                >
                    Exportar CSV (Excel)
                </a>
                <button type="button" class="btn-secundario" onclick="window.print()">
                    Imprimir / PDF
                </button>
            </div>
        </section>

        <!-- Encabezado visible solo al imprimir -->
        <div class="solo-imprimir cabecera-impresion">
            <h2>Informe Consolidado de Asistencia</h2>
            <p>Periodo: <?= htmlspecialchars($fechaDesde, ENT_QUOTES, 'UTF-8') ?> al <?= htmlspecialchars($fechaHasta, ENT_QUOTES, 'UTF-8') ?></p>
        </div>

        <!-- Tarjetas KPI del periodo -->
        <section class="grid-resumen" aria-label="Totales del periodo">
            <article class="kpi-card kpi-presente">
                <div class="kpi-top">
                    <span class="kpi-etiqueta">Asistencia Global</span>
                    <span class="kpi-icono">&#10003;</span>
                </div>
                <strong class="kpi-numero"><?= $porcentajeGlobal ?>%</strong>
                <small class="kpi-sub"><?= count($historialFechas) ?> día(s) registrado(s)</small>
            </article>

            <article class="kpi-card kpi-excusa">
                <div class="kpi-top">
                    <span class="kpi-etiqueta">Presentes</span>
                    <span class="kpi-icono">&#9733;</span>
                </div>
                <strong class="kpi-numero"><?= $totalPresentes ?></strong>
                <small class="kpi-sub">Asistencias puntuales</small>
            </article>

            <article class="kpi-card kpi-tarde">
                <div class="kpi-top">
                    <span class="kpi-etiqueta">Llegadas Tarde</span>
                    <span class="kpi-icono">&#9200;</span>
                </div>
                <strong class="kpi-numero"><?= $totalTardes ?></strong>
                <small class="kpi-sub">Registros con retraso</small>
            </article>

            <article class="kpi-card kpi-ausente">
                <div class="kpi-top">
                    <span class="kpi-etiqueta">Ausentes / Excusas</span>
                    <span class="kpi-icono">&#9888;</span>
                </div>
                <strong class="kpi-numero"><?= $totalAusentes ?> / <?= $totalExcusas ?></strong>
                <small class="kpi-sub">Faltas vs. justificadas</small>
            </article>
        </section>

        <!-- Tabla consolidada por estudiante -->
        <section class="tarjeta-tabla">
            <div class="tabla-cabecera">
                <div>
                    <h2>Resumen por Estudiante</h2>
                    <span class="conteo-total">
                        Periodo del <?= htmlspecialchars($fechaDesde, ENT_QUOTES, 'UTF-8') ?>
                        al <?= htmlspecialchars($fechaHasta, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>
                <span class="pill-estado pill-guardado">
                    <?= count($resumenEstudiantes) ?> estudiantes
                </span>
            </div>

            <div class="tabla-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Documento</th>
                            <th>Estudiante</th>
                            <th>Presentes</th>
                            <th>Tarde</th>
                            <th>Ausentes</th>
                            <th>Excusas</th>
                            <th>% Asistencia</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($resumenEstudiantes as $indice => $est):
                            $total = (int)$est['total_registros'];
                            $asistio = (int)$est['presentes'] + (int)$est['tardes'];
                            $porcentaje = $total > 0 ? round(($asistio / $total) * 100, 1) : 0;
                            $claseBarra = $total === 0
                                ? 'barra-neutra'
                                : ($porcentaje >= 85 ? 'barra-alta' : ($porcentaje >= 60 ? 'barra-media' : 'barra-baja'));
                            $colorAvatar = ($indice % 6) + 1;
                        ?>
                            <tr>
                                <td>
                                    <span class="doc-badge"><?= htmlspecialchars($est['documento'], ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td>
                                    <div class="celda-estudiante">
                                        <span class="avatar avatar-<?= $colorAvatar ?>" aria-hidden="true">
                                            <?= htmlspecialchars(obtenerInicialesInforme($est['nombre_completo']), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <div>
                                            <strong><?= htmlspecialchars($est['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            <small class="subtexto-grupo"><?= htmlspecialchars($est['grupo'], ENT_QUOTES, 'UTF-8') ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="chip-num chip-verde"><?= (int)$est['presentes'] ?></span></td>
                                <td><span class="chip-num chip-ambar"><?= (int)$est['tardes'] ?></span></td>
                                <td><span class="chip-num chip-rojo"><?= (int)$est['ausentes'] ?></span></td>
                                <td><span class="chip-num chip-azul"><?= (int)$est['excusas'] ?></span></td>
                                <td>
                                    <div class="progreso-celda">
                                        <div class="progreso-pista">
                                            <div class="progreso-relleno <?= $claseBarra ?>" style="width: <?= $porcentaje ?>%;"></div>
                                        </div>
                                        <strong><?= $total > 0 ? $porcentaje . '%' : 'Sin datos' ?></strong>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Historial diario de llamados de lista -->
        <section class="tarjeta-tabla">
            <div class="tabla-cabecera">
                <div>
                    <h2>Historial por Fecha</h2>
                    <span class="conteo-total">Días con registro en el periodo seleccionado</span>
                </div>
            </div>

            <?php if (empty($historialFechas)): ?>
                <div class="estado-vacio">
                    <p>No hay asistencias guardadas en este rango de fechas.</p>
                    <a href="index.php" class="btn-enlace btn-primario no-imprimir">Registrar asistencia hoy</a>
                </div>
            <?php else: ?>
                <div class="tabla-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Presentes</th>
                                <th>Tarde</th>
                                <th>Ausentes</th>
                                <th>Excusas</th>
                                <th>Total</th>
                                <th class="no-imprimir">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historialFechas as $dia): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($dia['fecha'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                    <td><span class="chip-num chip-verde"><?= (int)$dia['presentes'] ?></span></td>
                                    <td><span class="chip-num chip-ambar"><?= (int)$dia['tardes'] ?></span></td>
                                    <td><span class="chip-num chip-rojo"><?= (int)$dia['ausentes'] ?></span></td>
                                    <td><span class="chip-num chip-azul"><?= (int)$dia['excusas'] ?></span></td>
                                    <td><strong><?= (int)$dia['total'] ?></strong></td>
                                    <td class="no-imprimir">
                                        <a href="index.php?fecha=<?= urlencode($dia['fecha']) ?>" class="link-editar">
                                            Ver / Editar &rarr;
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer>
        <p>&copy; <?= date('Y') ?> Derechos reservados &mdash; Juan Felipe Cardona Correa</p>
    </footer>
</body>
</html>
