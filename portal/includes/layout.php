<?php
/**
 * Layout compartido del Portal Ciudadano.
 *
 * Centraliza encabezado, menú, aviso de demostración y pie para que todas
 * las pantallas del portal tengan la misma navegación y estructura.
 */

require_once __DIR__ . '/../../includes/functions.php';

/**
 * Enlaces del menú principal. La clave es el archivo y el valor su etiqueta.
 */
function portalNavItems(): array
{
    return [
        'index.php' => ['etiqueta' => 'Mi calle', 'icono' => 'fa-house'],
        'programacion.php' => ['etiqueta' => 'Programación', 'icono' => 'fa-calendar-days'],
        'mapa.php' => ['etiqueta' => 'Mapa', 'icono' => 'fa-map-location-dot'],
        'avisos.php' => ['etiqueta' => 'Avisos', 'icono' => 'fa-bullhorn'],
        'consulta.php' => ['etiqueta' => 'Reclamos', 'icono' => 'fa-file-signature'],
        'asistente.php' => ['etiqueta' => 'Asistente', 'icono' => 'fa-comments'],
    ];
}

function portalArchivoActual(): string
{
    $archivo = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
    // Consultar el estado de un reclamo sigue dentro de la sección Reclamos
    if ($archivo === 'consulta_estado.php') {
        return 'consulta.php';
    }
    // El detalle de una calle pertenece a la sección Mi calle
    if ($archivo === 'via.php') {
        return 'index.php';
    }
    return $archivo;
}

/**
 * Cabecera completa: doctype, head, encabezado institucional, menú y apertura
 * del contenedor principal.
 *
 * Opciones:
 *   titulo       Título de la pestaña (obligatorio)
 *   descripcion  Meta description
 *   head         HTML adicional para <head> (CSS de mapas, etc.)
 *   aviso        Mostrar el aviso de modo demostración (por defecto true)
 */
function portalHead(array $opciones = []): void
{
    $titulo = $opciones['titulo'] ?? 'Portal Ciudadano';
    $descripcion = $opciones['descripcion'] ?? 'Consulta el estado del servicio de agua potable en la ciudad de Pampas: cortes, avisos, programación de cisternas y reclamos.';
    $head = $opciones['head'] ?? '';
    $mostrarAviso = $opciones['aviso'] ?? true;
    $cssVer = filemtime(__DIR__ . '/../assets/css/portal.css');
    $actual = portalArchivoActual();
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo sanitize($descripcion); ?>">
    <title><?php echo sanitize($titulo); ?> · Portal Ciudadano SIGRA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@500;600;700&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/portal/assets/css/portal.css?v=<?php echo $cssVer; ?>">
<?php echo $head; ?>
</head>
<body>
    <a class="portal-skip" href="#contenido">Saltar al contenido principal</a>

    <header class="portal-header">
        <div class="portal-header-inner">
            <a class="portal-brand" href="<?php echo BASE_URL; ?>/portal/index.php">
                <span class="portal-mark" aria-hidden="true"><i class="fa-solid fa-droplet"></i></span>
                <span>
                    <span class="portal-brand-title">SIGRA</span>
                    <span class="portal-brand-sub">Portal Ciudadano · Agua potable de Pampas</span>
                </span>
            </a>
            <div class="portal-header-meta">
                <span class="portal-chip"><i class="fa-solid fa-building-columns" aria-hidden="true"></i> Municipalidad Provincial de Tayacaja</span>
                <a class="portal-staff" href="<?php echo BASE_URL; ?>/modules/auth/login.php">
                    <i class="fa-solid fa-user-lock" aria-hidden="true"></i> Acceso personal
                </a>
            </div>
        </div>
    </header>

    <nav class="portal-nav" aria-label="Navegación principal">
        <div class="portal-nav-inner">
            <?php foreach (portalNavItems() as $archivo => $item):
                $esActual = $archivo === $actual;
                $atributos = $esActual ? ' class="active" aria-current="page"' : '';
                ?>
            <a href="<?php echo BASE_URL; ?>/portal/<?php echo $archivo; ?>"<?php echo $atributos; ?>><i class="fa-solid <?php echo $item['icono']; ?>" aria-hidden="true"></i><?php echo $item['etiqueta']; ?></a>
            <?php endforeach; ?>
        </div>
    </nav>

    <?php if ($mostrarAviso): ?>
    <div class="portal-notice">
        <div class="portal-notice-inner">
            <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
            <span><strong>Información referencial.</strong> Algunos datos del padrón y la medición son simulados para pruebas. El servicio es de gestión municipal y no implica cobro por consumo.</span>
        </div>
    </div>
    <?php endif; ?>

    <main class="portal-container" id="contenido">
    <?php
}

/**
 * Encabezado de la pantalla con migas de pan y descripción breve.
 */
function portalPageHeader(string $titulo, string $texto = '', bool $conMigas = true): void
{
    $actual = portalArchivoActual();
    $items = portalNavItems();
    $etiquetaActual = $items[$actual]['etiqueta'] ?? $titulo;
    ?>
        <div class="page-intro">
            <?php if ($conMigas): ?>
            <nav class="portal-migas" aria-label="Ruta de navegación">
                <a href="<?php echo BASE_URL; ?>/portal/index.php">Inicio</a>
                <?php if ($actual !== 'index.php'): ?>
                <span class="sep" aria-hidden="true">›</span>
                <span class="actual"><?php echo sanitize($etiquetaActual); ?></span>
                <?php endif; ?>
            </nav>
            <?php endif; ?>
            <h1><?php echo sanitize($titulo); ?></h1>
            <?php if ($texto !== ''): ?>
            <p><?php echo sanitize($texto); ?></p>
            <?php endif; ?>
        </div>
    <?php
}

/**
 * Cierra el contenedor y dibuja el pie institucional.
 */
function portalFoot(): void
{
    ?>
    </main>

    <footer class="portal-footer">
        <div class="portal-footer-inner">
            <div class="portal-footer-col">
                <p class="portal-footer-title">SIGRA</p>
                <p>Sistema de Información Gerencial para el Reparto de Agua Potable.</p>
                <p>Municipalidad Provincial de Tayacaja<br>Pampas, Huancavelica</p>
            </div>
            <div class="portal-footer-col">
                <p class="portal-footer-title">Portal ciudadano</p>
                <?php foreach (portalNavItems() as $archivo => $item): ?>
                <a href="<?php echo BASE_URL; ?>/portal/<?php echo $archivo; ?>"><?php echo $item['etiqueta']; ?></a>
                <?php endforeach; ?>
            </div>
            <div class="portal-footer-col">
                <p class="portal-footer-title">Atención</p>
                <p>Subgerencia de Servicios de Agua Potable y Saneamiento.</p>
                <a href="<?php echo BASE_URL; ?>/portal/consulta_estado.php">Consultar estado de un reclamo</a>
                <a href="<?php echo BASE_URL; ?>/modules/auth/login.php">Acceso personal MPT</a>
            </div>
        </div>
        <div class="portal-footer-bottom">
            <strong>Portal Ciudadano SIGRA</strong> · <?php echo date('Y'); ?> · Información referencial, sujeta a cambios por contingencia.
        </div>
    </footer>
</body>
</html>
    <?php
}
