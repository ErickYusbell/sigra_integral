<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/sistema.php';

if (isset($_SESSION['user_id']) && !isset($GLOBALS['sigra_procesos_diarios'])) {
    $GLOBALS['sigra_procesos_diarios'] = sistemaProcesosDiarios(getDB());
}

$flash = getFlash();

$themeVer = filemtime(__DIR__ . '/../assets/css/theme.css');
$configVer = filemtime(__DIR__ . '/../assets/js/tailwind-config.js');

$seccionActual = 'Panel de Control';
$mapaSecciones = [
    'programacion' => 'Programación',
    'plantilla' => 'Plantilla semanal',
    'calendario' => 'Calendario',
    'mapa' => 'Mapa de vías',
    'viajes' => 'Viajes y atenciones',
    'incidentes' => 'Incidentes',
    'reclamos' => 'Reclamos',
    'cortes' => 'Cortes y estado',
    'infraestructura' => 'Infraestructura',
    'zonas' => 'Horarios / zonas',
    'medidores' => 'Padrón y medidores',
    'avisos' => 'Avisos',
    'sectores' => 'Sectores',
    'vias' => 'Vías',
    'camiones' => 'Camiones',
    'personal' => 'Personal de campo',
    'cuadrillas' => 'Cuadrillas',
    'puntos_carga' => 'Puntos de carga',
    'indicadores' => 'Indicadores',
    'reportes' => 'Reportes',
    'importador' => 'Importador CSV',
    'usuarios' => 'Usuarios',
    'parametros' => 'Parámetros',
];
foreach ($mapaSecciones as $dir => $etiqueta) {
    if (strpos($_SERVER['PHP_SELF'], '/modules/' . $dir . '/') !== false) {
        $seccionActual = $etiqueta;
        break;
    }
}
if (($_SESSION['user_role'] ?? '') === 'Campo' && $seccionActual === 'Viajes y atenciones') {
    $seccionActual = 'Mi jornada';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIGRA | Gestión Integral del Servicio de Agua Potable - Pampas</title>

    <!-- Tailwind CSS + configuración institucional -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="<?php echo BASE_URL; ?>/assets/js/tailwind-config.js?v=<?php echo $configVer; ?>"></script>
    <!-- Iconografía -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Tipografía -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@500;600;700&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/theme.css?v=<?php echo $themeVer; ?>">
    <?php if (!empty($usarMapa)): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <?php endif; ?>
</head>
<body class="flex h-screen overflow-hidden">
    <?php if (isset($_SESSION['user_id'])): ?>
    <!-- Sidebar -->
    <div id="sidebar-backdrop" class="fixed inset-0 bg-gray-900/50 z-40 hidden lg:hidden"></div>
    <aside id="sidebar" class="sidebar-drawer w-64 bg-blue-950 text-white flex flex-col shrink-0 fixed inset-y-0 left-0 z-50 -translate-x-full transition-transform duration-200 ease-out lg:static lg:translate-x-0">
        <div class="brand-block px-5 py-5 border-b border-white/10">
            <div class="flex items-center gap-3">
                <div class="brand-mark w-9 h-9 rounded-md flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-droplet text-sm"></i>
                </div>
                <div>
                    <p class="brand-wordmark text-lg font-bold text-white leading-none">SIGRA</p>
                    <p class="text-[10px] text-blue-300 uppercase tracking-[0.18em] mt-1.5">MPT Á· Agua potable</p>
                </div>
            </div>
        </div>

        <?php
        $rolActual = $_SESSION['user_role'] ?? '';
        $esAdmin = in_array($rolActual, ['Administrador','ADMIN_TI','JEFE_AGUA'], true);
        $esOperador = in_array($rolActual, ['Operador','OPERADOR','JEFE_AGUA','ATENCION','CALIDAD','ALMACEN'], true);
        $esCampo = in_array($rolActual, ['Campo','CISTERNA','MANTENIMIENTO','LECTORISTA'], true);
        $esConsulta = in_array($rolActual, ['Consulta','CONSULTA'], true);
        $can = fn($m,$a='ver') => function_exists('hasPermission') ? hasPermission($m,$a) : true;
        $activo = fn(string $ruta) => strpos($_SERVER['PHP_SELF'], $ruta) !== false ? 'active-link' : '';
        ?>
        <nav class="flex-1 overflow-y-auto py-4">
            <div class="sidebar-section px-5 mb-2 text-[10px] font-semibold uppercase tracking-[0.14em]">Menú principal</div>
            <?php if (!$esCampo): ?>
            <a href="<?php echo BASE_URL; ?>/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo (basename($_SERVER['PHP_SELF']) === 'index.php' && strpos($_SERVER['PHP_SELF'], '/modules/') === false) ? 'active-link' : ''; ?>">
                <i class="fa-solid fa-chart-line mr-3 w-5"></i> Dashboard
            </a>
            <?php endif; ?>            <div class="sidebar-section px-5 mt-6 mb-2 text-[10px] font-semibold uppercase tracking-[0.14em]">Servicio de agua</div>
            <a href="<?php echo BASE_URL; ?>/modules/cortes/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('cortes'); ?>">
                <i class="fa-solid fa-triangle-exclamation mr-3 w-5"></i> Cortes y estado
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/infraestructura/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('infraestructura'); ?>">
                <i class="fa-solid fa-water mr-3 w-5"></i> Infraestructura
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/zonas/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('zonas'); ?>">
                <i class="fa-solid fa-clock mr-3 w-5"></i> Horarios / zonas
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/medidores/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('medidores'); ?>">
                <i class="fa-solid fa-gauge-high mr-3 w-5"></i> Padrón y medidores
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/umbrales/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('umbrales'); ?>">
                <i class="fa-solid fa-sliders mr-3 w-5"></i> Umbrales de alerta
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/alertas/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('alertas'); ?>">
                <i class="fa-solid fa-bell mr-3 w-5"></i> Alertas de medición
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/balance/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('balance'); ?>">
                <i class="fa-solid fa-chart-pie mr-3 w-5"></i> Balance sectorial
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/decisiones/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('decisiones'); ?>">
                <i class="fa-solid fa-screwdriver-wrench mr-3 w-5"></i> Decisiones operativas
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/derechos_agua/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('derechos_agua'); ?>">
                <i class="fa-solid fa-file-contract mr-3 w-5"></i> Derechos de agua
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/calidad/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('calidad'); ?>">
                <i class="fa-solid fa-vial mr-3 w-5"></i> Calidad del agua
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/reclamos/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('reclamos'); ?>">
                <i class="fa-solid fa-circle-exclamation mr-3 w-5"></i> Reclamos ciudadanos
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/ot/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('/modules/ot/'); ?>">
                <i class="fa-solid fa-screwdriver-wrench mr-3 w-5"></i> Órdenes de trabajo
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/almacen/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('almacen'); ?>">
                <i class="fa-solid fa-boxes-stacked mr-3 w-5"></i> Almacén / materiales
            </a>

            <div class="sidebar-section px-5 mt-6 mb-2 text-[10px] font-semibold uppercase tracking-[0.14em]">Contingencia (cisternas)</div>
            <a href="<?php echo BASE_URL; ?>/modules/programacion/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('programacion'); ?>">
                <i class="fa-solid fa-calendar-check mr-3 w-5"></i> Programación
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/mapa/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('/modules/mapa/'); ?>">
                <i class="fa-solid fa-map-location-dot mr-3 w-5"></i> Mapa de vías
            </a>
            <?php if ($esAdmin || $esOperador || $esConsulta): ?>
            <a href="<?php echo BASE_URL; ?>/modules/plantilla/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('plantilla'); ?>">
                <i class="fa-solid fa-table-list mr-3 w-5"></i> Plantilla semanal
            </a>
            <?php endif; ?>
            <?php if ($esAdmin): ?>
            <a href="<?php echo BASE_URL; ?>/modules/calendario/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('calendario'); ?>">
                <i class="fa-solid fa-calendar-days mr-3 w-5"></i> Calendario
            </a>
            <?php endif; ?>
            <?php if ($esAdmin || $esOperador || $esCampo): ?>
            <a href="<?php echo BASE_URL; ?>/modules/viajes/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('viajes'); ?>">
                <i class="fa-solid <?php echo $esCampo ? 'fa-clipboard-check' : 'fa-truck-ramp-box'; ?> mr-3 w-5"></i> <?php echo $esCampo ? 'Mi jornada' : 'Viajes (cisterna)'; ?>
            </a>
            <?php endif; ?>
            <a href="<?php echo BASE_URL; ?>/modules/incidentes/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('incidentes'); ?>">
                <i class="fa-solid fa-car-burst mr-3 w-5"></i> Incidentes
            </a>

            <div class="sidebar-section px-5 mt-6 mb-2 text-[10px] font-semibold uppercase tracking-[0.14em]">Gestión administrativa</div>
            <?php if ($esAdmin || $esOperador): ?>
            <a href="<?php echo BASE_URL; ?>/modules/avisos/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('avisos'); ?>">
                <i class="fa-solid fa-bullhorn mr-3 w-5"></i> Avisos
            </a>
            <?php endif; ?>

            <?php if ($esAdmin || $esOperador): ?>
            <div class="sidebar-section px-5 mt-6 mb-2 text-[10px] font-semibold uppercase tracking-[0.14em]">Maestros</div>
            <a href="<?php echo BASE_URL; ?>/modules/sectores/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('sectores'); ?>">
                <i class="fa-solid fa-map-location-dot mr-3 w-5"></i> Sectores
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/vias/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('vias'); ?>">
                <i class="fa-solid fa-road mr-3 w-5"></i> Vías
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/camiones/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('camiones'); ?>">
                <i class="fa-solid fa-truck mr-3 w-5"></i> Flota de contingencia
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/personal/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('personal'); ?>">
                <i class="fa-solid fa-user-group mr-3 w-5"></i> Personal
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/cuadrillas/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('cuadrillas'); ?>">
                <i class="fa-solid fa-people-group mr-3 w-5"></i> Cuadrillas
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/puntos_carga/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('puntos_carga'); ?>">
                <i class="fa-solid fa-faucet-drip mr-3 w-5"></i> Puntos de carga
            </a>
            <?php endif; ?>

            <?php if ($esAdmin || $esOperador || $esConsulta): ?>
            <div class="sidebar-section px-5 mt-6 mb-2 text-[10px] font-semibold uppercase tracking-[0.14em]">Análisis</div>
            <a href="<?php echo BASE_URL; ?>/modules/indicadores/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('indicadores'); ?>">
                <i class="fa-solid fa-chart-simple mr-3 w-5"></i> Indicadores
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/reportes/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('reportes'); ?>">
                <i class="fa-solid fa-file-export mr-3 w-5"></i> Reportes
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/camiones/sanitario.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('sanitario'); ?>">
                <i class="fa-solid fa-shield-heart mr-3 w-5"></i> Control sanitario
            </a>
            <?php endif; ?>

            <div class="sidebar-section px-5 mt-6 mb-2 text-[10px] font-semibold uppercase tracking-[0.14em]">Portal ciudadano</div>
            <a href="<?php echo BASE_URL; ?>/portal/index.php" target="_blank" rel="noopener" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium">
                <i class="fa-solid fa-globe mr-3 w-5"></i> Ver portal publico
                <i class="fa-solid fa-arrow-up-right-from-square ml-auto text-[10px] opacity-60"></i>
            </a>

            <?php if ($esAdmin): ?>
            <div class="sidebar-section px-5 mt-6 mb-2 text-[10px] font-semibold uppercase tracking-[0.14em]">Administración</div>
            <a href="<?php echo BASE_URL; ?>/modules/parametros/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('parametros'); ?>">
                <i class="fa-solid fa-sliders mr-3 w-5"></i> Parámetros
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/importador/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('importador'); ?>">
                <i class="fa-solid fa-file-import mr-3 w-5"></i> Importador CSV
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/usuarios/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('usuarios'); ?>">
                <i class="fa-solid fa-users-gear mr-3 w-5"></i> Usuarios
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/contactos/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('contactos'); ?>">
                <i class="fa-solid fa-address-book mr-3 w-5"></i> Contactos externos
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/auditoria/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('auditoria'); ?>">
                <i class="fa-solid fa-clipboard-list mr-3 w-5"></i> Auditoría
            </a>

            <a href="<?php echo BASE_URL; ?>/modules/odoo/index.php" class="sidebar-link flex items-center px-5 py-2.5 text-sm font-medium <?php echo $activo('odoo'); ?>">
                <i class="fa-solid fa-plug-circle-bolt mr-3 w-5"></i> Integración Odoo
            </a>
            <?php endif; ?>
        </nav>

        <div class="p-4 sidebar-footer">
            <div class="flex items-center mb-4">
                <div class="w-8 h-8 rounded-md bg-yellow-500 flex items-center justify-center text-blue-950 font-bold mr-3">
                    <?php echo strtoupper(substr($_SESSION['nombres'], 0, 1)); ?>
                </div>
                <div class="overflow-hidden">
                    <p class="text-sm font-medium truncate"><?php echo sanitize($_SESSION['nombres']); ?></p>
                    <p class="text-[11px] text-blue-300 truncate uppercase tracking-wide"><?php echo sanitize($_SESSION['role_name']); ?></p>
                </div>
            </div>
            <a href="<?php echo BASE_URL; ?>/modules/auth/logout.php" class="flex items-center justify-center w-full py-2 px-4 bg-white/5 hover:bg-white/10 border border-white/10 text-blue-100 text-xs font-semibold rounded transition-colors">
                <i class="fa-solid fa-right-from-bracket mr-2"></i> Cerrar sesión
            </a>
        </div>
    </aside>
    <?php endif; ?>

    <!-- Main Content Area -->
    <main class="flex-1 flex flex-col overflow-hidden">
        <!-- Top Header -->
        <header class="h-14 topbar flex items-center justify-between px-4 lg:px-6 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" id="sidebar-toggle" class="lg:hidden -ml-1 w-10 h-10 flex items-center justify-center text-gray-500 hover:text-gray-800 rounded-md" aria-label="Abrir menú" aria-controls="sidebar" aria-expanded="false">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>
                <span class="crumb text-[11px] uppercase tracking-[0.12em] hidden sm:inline">SIGRA</span>
                <i class="fa-solid fa-chevron-right text-[8px] text-gray-300 hidden sm:inline"></i>
                <span class="font-semibold text-gray-800 text-sm truncate" id="page-title"><?php echo sanitize($seccionActual); ?></span>
            </div>
            <div class="flex items-center gap-4">
                <span class="date-chip hidden sm:inline"><?php echo date('d M, Y'); ?></span>
                <div class="h-5 w-px bg-gray-200"></div>
                <button class="p-2 text-gray-400 hover:text-blue-700 transition-colors" title="Notificaciones">
                    <i class="fa-solid fa-bell text-sm"></i>
                </button>
            </div>
        </header>

        <!-- Content Wrapper -->
        <div class="flex-1 overflow-y-auto p-4 lg:p-8">
            <?php if (isset($_SESSION['user_id']) && $flash): ?>
            <div class="mb-6 p-4 rounded-lg border <?php echo $flash['type'] === 'success' ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800'; ?> flex items-center shadow-sm">
                <i class="fa-solid <?php echo $flash['type'] === 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation'; ?> mr-3"></i>
                <span class="text-sm font-medium"><?php echo sanitize($flash['message']); ?></span>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['error']) && $_GET['error'] === 'access_denied'): ?>
            <div class="mb-6 p-4 rounded-lg bg-red-100 border border-red-200 text-red-800 flex items-center shadow-sm">
                <i class="fa-solid fa-lock mr-3"></i>
                <span class="text-sm font-medium">No tiene permisos para acceder a esta sección.</span>
            </div>
            <?php endif; ?>


