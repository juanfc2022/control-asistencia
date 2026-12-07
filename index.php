<?php
header('Content-Type: text/html; charset=utf-8');
require_once 'conexion.php';

// Fecha seleccionada (por defecto hoy)
$fechaSeleccionada = $_GET['fecha'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaSeleccionada)) {
    $fechaSeleccionada = date('Y-m-d');
}

// Consultamos los estudiantes activos junto con su asistencia de la fecha elegida (si ya existe)
$sql = "SELECT e.id, e.documento, e.nombre_completo, e.grupo,
               a.estado AS estado_asistencia, a.observacion
        FROM estudiantes e
        LEFT JOIN asistencias a
            ON e.id = a.estudiante_id AND a.fecha = :fecha
        WHERE e.estado = 1
        ORDER BY e.nombre_completo ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute(['fecha' => $fechaSeleccionada]);
$listaEstudiantes = $stmt->fetchAll();

$yaRegistrado = false;
foreach ($listaEstudiantes as $est) {
    if (!empty($est['estado_asistencia'])) {
        $yaRegistrado = true;
        break;
    }
}

/**
 * Obtiene hasta dos iniciales del nombre completo para el avatar de la fila.
 */
function obtenerIniciales(string $nombre): string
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
    <title>Control de Asistencia</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
    <header>
        <div class="header-contenido">
            <div class="header-titulo">
                <span class="badge-grupo">Desarrollo Web &middot; Mañana</span>
                <h1>Control de Asistencia</h1>
                <p>Registro diario de asistencia y novedades del grupo</p>
            </div>

            <div class="header-controles">
                <nav class="nav-principal" aria-label="Navegación principal">
                    <a href="index.php" class="activo">Llamado de Lista</a>
                    <a href="informes.php">Informes</a>
                </nav>

                <form method="GET" action="index.php" class="selector-fecha">
                    <label for="fecha">Fecha de clase</label>
                    <input
                        type="date"
                        id="fecha"
                        name="fecha"
                        value="<?= htmlspecialchars($fechaSeleccionada, ENT_QUOTES, 'UTF-8') ?>"
                        onchange="this.form.submit()"
                    >
                </form>
            </div>
        </div>
    </header>

    <main>
        <?php if (isset($_GET['guardado'])): ?>
            <div role="alert" class="alerta alerta-exito">
                Asistencia guardada correctamente para el día
                <strong><?= htmlspecialchars($fechaSeleccionada, ENT_QUOTES, 'UTF-8') ?></strong>.
                <a href="informes.php" class="alerta-link">Ver en Informes &rarr;</a>
            </div>
        <?php elseif (($_GET['estudiante'] ?? '') === 'creado'): ?>
            <div role="alert" class="alerta alerta-exito">
                Estudiante registrado correctamente en MySQL y agregado a la lista.
            </div>
        <?php elseif (isset($_GET['error'])): ?>
            <div role="alert" class="alerta alerta-error">
                <?php
                $codigoError = $_GET['error'];
                if ($codigoError === 'duplicado') {
                    echo 'Ya existe un estudiante registrado con ese número de documento.';
                } elseif ($codigoError === 'campos') {
                    echo 'Completa todos los campos obligatorios para registrar al estudiante.';
                } else {
                    echo 'No se pudo registrar el estudiante en la base de datos.';
                }
                ?>
            </div>
        <?php endif; ?>

        <!-- Tarjetas de resumen en tiempo real -->
        <section class="grid-resumen" aria-label="Resumen de asistencia">
            <article class="kpi-card kpi-presente">
                <div class="kpi-top">
                    <span class="kpi-etiqueta">Presentes</span>
                    <span class="kpi-icono">&#10003;</span>
                </div>
                <strong id="cont-presente" class="kpi-numero">0</strong>
                <small class="kpi-sub">Asistencia puntual</small>
            </article>

            <article class="kpi-card kpi-tarde">
                <div class="kpi-top">
                    <span class="kpi-etiqueta">Llegaron Tarde</span>
                    <span class="kpi-icono">&#9200;</span>
                </div>
                <strong id="cont-tarde" class="kpi-numero">0</strong>
                <small class="kpi-sub">Ingreso con retraso</small>
            </article>

            <article class="kpi-card kpi-ausente">
                <div class="kpi-top">
                    <span class="kpi-etiqueta">Ausentes</span>
                    <span class="kpi-icono">&#10007;</span>
                </div>
                <strong id="cont-ausente" class="kpi-numero">0</strong>
                <small class="kpi-sub">Sin asistencia hoy</small>
            </article>

            <article class="kpi-card kpi-excusa">
                <div class="kpi-top">
                    <span class="kpi-etiqueta">Con Excusa</span>
                    <span class="kpi-icono">&#9998;</span>
                </div>
                <strong id="cont-excusa" class="kpi-numero">0</strong>
                <small class="kpi-sub">Falta justificada</small>
            </article>
        </section>

        <!-- Barra dinámica de porcentaje de asistencia del día -->
        <section class="panel-progreso" aria-label="Porcentaje de asistencia del día">
            <div class="progreso-encabezado">
                <span>Cumplimiento de asistencia del día</span>
                <strong id="porcentaje-dia">0%</strong>
            </div>
            <div class="progreso-pista progreso-grande">
                <div id="barra-porcentaje-dia" class="progreso-relleno barra-alta" style="width: 0%;"></div>
            </div>
        </section>

        <!-- Barra de herramientas -->
        <section class="barra-herramientas">
            <div class="buscador-wrap">
                <input
                    type="text"
                    id="buscador"
                    placeholder="Buscar estudiante por nombre o documento..."
                    autocomplete="off"
                >
            </div>
            <div class="grupo-botones">
                <button type="button" class="btn-secundario" onclick="marcarTodos('Presente')">
                    Marcar todos Presentes
                </button>
                <button type="button" class="btn-nuevo" onclick="abrirModalEstudiante()">
                    + Nuevo Estudiante
                </button>
            </div>
        </section>

        <!-- Formulario principal de asistencia -->
        <form method="POST" action="guardar.php" id="form-asistencia" class="tarjeta-tabla">
            <input type="hidden" name="fecha" value="<?= htmlspecialchars($fechaSeleccionada, ENT_QUOTES, 'UTF-8') ?>">

            <div class="tabla-cabecera">
                <div>
                    <h2>Listado de Estudiantes</h2>
                    <span class="conteo-total"><?= count($listaEstudiantes) ?> participantes activos</span>
                </div>
                <span class="pill-estado <?= $yaRegistrado ? 'pill-guardado' : 'pill-pendiente' ?>">
                    <?= $yaRegistrado ? 'Registro guardado' : 'Pendiente por guardar' ?>
                </span>
            </div>

            <div class="tabla-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Documento</th>
                            <th>Estudiante</th>
                            <th>Estado de Asistencia</th>
                            <th>Observación</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($listaEstudiantes as $indice => $est):
                            $estadoActual = $est['estado_asistencia'] ?? 'Presente';
                            $textoFiltro = mb_strtolower($est['nombre_completo'] . ' ' . $est['documento'], 'UTF-8');
                            $iniciales = obtenerIniciales($est['nombre_completo']);
                            $colorAvatar = ($indice % 6) + 1;
                        ?>
                            <tr data-filtro="<?= htmlspecialchars($textoFiltro, ENT_QUOTES, 'UTF-8') ?>">
                                <td>
                                    <span class="doc-badge"><?= htmlspecialchars($est['documento'], ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td>
                                    <div class="celda-estudiante">
                                        <span class="avatar avatar-<?= $colorAvatar ?>" aria-hidden="true">
                                            <?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <div>
                                            <strong><?= htmlspecialchars($est['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            <small class="subtexto-grupo"><?= htmlspecialchars($est['grupo'], ENT_QUOTES, 'UTF-8') ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <select name="asistencia[<?= (int)$est['id'] ?>]" onchange="actualizarContadores()">
                                        <option value="Presente" <?= $estadoActual === 'Presente' ? 'selected' : '' ?>>Presente</option>
                                        <option value="Tarde" <?= $estadoActual === 'Tarde' ? 'selected' : '' ?>>Llegó Tarde</option>
                                        <option value="Ausente" <?= $estadoActual === 'Ausente' ? 'selected' : '' ?>>Ausente</option>
                                        <option value="Excusa" <?= $estadoActual === 'Excusa' ? 'selected' : '' ?>>Con Excusa</option>
                                    </select>
                                </td>
                                <td>
                                    <input
                                        type="text"
                                        name="observacion[<?= (int)$est['id'] ?>]"
                                        value="<?= htmlspecialchars($est['observacion'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                        placeholder="Agregar nota opcional..."
                                    >
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="tabla-pie">
                <small>
                    <?= $yaRegistrado
                        ? 'Ya existe un registro para esta fecha. Al guardar se actualizarán los cambios.'
                        : 'Selecciona el estado de cada estudiante y presiona Guardar para registrar el día.' ?>
                </small>
                <button type="submit" class="btn-primario">Guardar Llamado de Lista</button>
            </div>
        </form>
    </main>

    <!-- Modal para registrar nuevos estudiantes en MySQL -->
    <dialog id="modal-estudiante">
        <div class="modal-cabecera">
            <div>
                <h2>Registrar Nuevo Estudiante</h2>
                <p class="modal-subtitulo">Se guardará directamente en la base de datos MySQL</p>
            </div>
            <button type="button" class="btn-cerrar-modal" onclick="cerrarModalEstudiante()" aria-label="Cerrar">&times;</button>
        </div>

        <form method="POST" action="registrar_estudiante.php" class="form-modal">
            <input type="hidden" name="fecha" value="<?= htmlspecialchars($fechaSeleccionada, ENT_QUOTES, 'UTF-8') ?>">

            <div class="campo-modal">
                <label for="nuevo-documento">Documento</label>
                <input
                    type="text"
                    id="nuevo-documento"
                    name="documento"
                    maxlength="20"
                    placeholder="Ej. 102030407"
                    required
                >
            </div>

            <div class="campo-modal">
                <label for="nuevo-nombre">Nombre Completo</label>
                <input
                    type="text"
                    id="nuevo-nombre"
                    name="nombre_completo"
                    maxlength="120"
                    placeholder="Ej. Laura Sofía Ramírez"
                    required
                >
            </div>

            <div class="campo-modal">
                <label for="nuevo-grupo">Grupo</label>
                <input
                    type="text"
                    id="nuevo-grupo"
                    name="grupo"
                    maxlength="50"
                    value="Desarrollo Web - Mañana"
                    required
                >
            </div>

            <div class="acciones-modal">
                <button type="button" class="btn-secundario" onclick="cerrarModalEstudiante()">Cancelar</button>
                <button type="submit" class="btn-primario">Guardar Estudiante</button>
            </div>
        </form>
    </dialog>

    <footer>
        <p>&copy; <?= date('Y') ?> Derechos reservados &mdash; Juan Felipe Cardona Correa</p>
    </footer>

    <script src="app.js"></script>
</body>
</html>
