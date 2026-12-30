<?php
/**
 * Formulario compartido de programación por vía.
 * Espera: $modo ('crear'|'editar'), $formAction, $prog (array), $viasProg,
 *         $cuadrillas, $vias, $camiones, $cancelUrl, $errores (opcional).
 */
$esEdicion = ($modo ?? 'crear') === 'editar';
$errores = $errores ?? [];
$fechaVal = $prog['fecha_programacion'] ?? date('Y-m-d');
$turnoVal = $prog['turno'] ?? 'MANANA';
$tipoVal = $prog['tipo'] ?? 'REGULAR';
$cuadrillaVal = (int)($prog['id_cuadrilla'] ?? 0);
$camionVal = (int)($prog['id_camion'] ?? 0);
$responsableVal = (int)($prog['id_responsable_registro'] ?? 0);

$cuadrillasJs = [];
foreach ($cuadrillas as $c) {
    $miembros = [];
    foreach ($c['miembros'] as $m) {
        $miembros[] = [
            'id' => (int)$m['id_personal'],
            'nombre' => $m['apellidos'] . ', ' . $m['nombres'],
            'cargo' => $m['cargo'],
            'responsable' => (int)$m['es_responsable'] === 1,
        ];
    }
    $cuadrillasJs[(int)$c['id_cuadrilla']] = [
        'camion' => (int)($c['id_camion_habitual'] ?? 0),
        'miembros' => $miembros,
    ];
}

if (!$viasProg) {
    $viasProg = [['id_via' => 0, 'hora_programada' => '']];
}
?>

<?php if ($errores): ?>
<div class="mb-6 bg-red-50 border border-red-200 text-red-800 rounded-xl p-4 text-sm">
    <p class="font-semibold mb-1"><i class="fa-solid fa-triangle-exclamation mr-2"></i>Revise la programación</p>
    <ul class="list-disc list-inside space-y-1">
        <?php foreach ($errores as $e): ?>
        <li><?php echo sanitize($e); ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<form method="POST" action="<?php echo $formAction; ?>" class="space-y-6">
    <?php if (!empty($idCorteOrigen)): ?><input type="hidden" name="id_corte_origen" value="<?php echo (int)$idCorteOrigen; ?>"><?php endif; ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100 bg-gray-50/50">
            <h2 class="font-bold text-gray-700"><i class="fa-solid fa-calendar-day mr-2 text-blue-600"></i>Datos de la jornada</h2>
        </div>
        <div class="p-6 grid grid-cols-1 md:grid-cols-4 gap-6">
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Fecha *</label>
                <input type="date" name="fecha_programacion" required value="<?php echo sanitize($fechaVal); ?>"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Turno *</label>
                <select name="turno" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <option value="MANANA" <?php echo $turnoVal === 'MANANA' ? 'selected' : ''; ?>>Mañana</option>
                    <option value="TARDE" <?php echo $turnoVal === 'TARDE' ? 'selected' : ''; ?>>Tarde</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Tipo *</label>
                <select name="tipo" id="tipo-programacion" class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <option value="REGULAR" <?php echo $tipoVal === 'REGULAR' ? 'selected' : ''; ?>>Regular</option>
                    <option value="EXTRAORDINARIA" <?php echo $tipoVal === 'EXTRAORDINARIA' ? 'selected' : ''; ?>>Extraordinaria</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Cuadrilla *</label>
                <select name="id_cuadrilla" id="id-cuadrilla" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <option value="">Seleccione</option>
                    <?php foreach ($cuadrillas as $c): ?>
                    <option value="<?php echo (int)$c['id_cuadrilla']; ?>" <?php echo $cuadrillaVal === (int)$c['id_cuadrilla'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($c['nombre']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Camión *</label>
                <select name="id_camion" id="id-camion" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <option value="">Seleccione</option>
                    <?php foreach ($camiones as $c): ?>
                    <option value="<?php echo (int)$c['id_camion']; ?>"
                        <?php echo $camionVal === (int)$c['id_camion'] ? 'selected' : ''; ?>
                        <?php echo $c['estado'] !== 'DISPONIBLE' ? 'disabled' : ''; ?>>
                        <?php echo sanitize($c['placa']); ?> (<?php echo number_format((float)$c['capacidad_litros'], 0); ?> L)<?php echo $c['estado'] !== 'DISPONIBLE' ? ' — ' . sanitize($c['estado']) : ''; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <p class="mt-1 text-[11px] text-gray-400">Solo se listan seleccionables los camiones disponibles (RN-28).</p>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Responsable de registro *</label>
                <select name="id_responsable_registro" id="id-responsable" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                    <option value="">Seleccione</option>
                    <?php foreach ($cuadrillas as $c): ?>
                        <?php if ((int)$c['id_cuadrilla'] !== $cuadrillaVal) continue; ?>
                        <?php foreach ($c['miembros'] as $m): ?>
                        <option value="<?php echo (int)$m['id_personal']; ?>" <?php echo $responsableVal === (int)$m['id_personal'] ? 'selected' : ''; ?>>
                            <?php echo sanitize($m['apellidos'] . ', ' . $m['nombres']); ?>
                        </option>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </select>
                <p class="mt-1 text-[11px] text-gray-400">Debe pertenecer a la cuadrilla (RN-22).</p>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Observación</label>
                <input type="text" name="observacion" maxlength="255" value="<?php echo sanitize($prog['observacion'] ?? ''); ?>"
                       placeholder="Ej. falta un integrante de la cuadrilla"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
            </div>
        </div>

        <div id="bloque-extraordinaria" class="px-6 pb-6 grid grid-cols-1 md:grid-cols-2 gap-6 <?php echo $tipoVal === 'EXTRAORDINARIA' ? '' : 'hidden'; ?>">
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Solicitante *</label>
                <input type="text" name="solicitante" id="solicitante" maxlength="100" value="<?php echo sanitize($prog['solicitante'] ?? ''); ?>"
                       placeholder="Persona o área que solicita el reparto"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase mb-1">Motivo</label>
                <input type="text" name="motivo" maxlength="255" value="<?php echo sanitize($prog['motivo'] ?? ''); ?>"
                       placeholder="Motivo de la programación extraordinaria"
                       class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
            <div>
                <h2 class="font-bold text-gray-700"><i class="fa-solid fa-road mr-2 text-blue-600"></i>Vías a atender</h2>
                <p class="text-xs text-gray-400 mt-1">El orden de las filas es el orden de reparto. Una vía no puede repetirse en la misma fecha y turno (RN-02).</p>
            </div>
            <button type="button" id="agregar-via" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2 px-4 rounded-lg">
                <i class="fa-solid fa-plus mr-2"></i> Agregar vía
            </button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                    <tr>
                        <th class="px-4 py-3 w-12">#</th>
                        <th class="px-4 py-3">Vía</th>
                        <th class="px-4 py-3 w-44">Hora programada *</th>
                        <th class="px-4 py-3 w-20 text-right">Quitar</th>
                    </tr>
                </thead>
                <tbody id="vias-body" class="divide-y divide-gray-100">
                    <?php foreach ($viasProg as $i => $vp): ?>
                    <tr>
                        <td class="px-4 py-3 text-gray-400 font-mono orden-via"><?php echo $i + 1; ?></td>
                        <td class="px-4 py-3">
                            <select name="id_via[]" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                                <?php echo progOpcionesVias($vias, (int)($vp['id_via'] ?? 0)); ?>
                            </select>
                        </td>
                        <td class="px-4 py-3">
                            <input type="time" name="hora_programada[]" required
                                   value="<?php echo sanitize(substr((string)($vp['hora_programada'] ?? ''), 0, 5)); ?>"
                                   class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" class="quitar-via text-red-500 hover:text-red-700 p-2" title="Quitar vía">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="flex justify-end gap-3">
        <a href="<?php echo $cancelUrl; ?>" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold py-2.5 px-6 rounded-lg">Cancelar</a>
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2.5 px-6 rounded-lg shadow-sm">
            <i class="fa-solid fa-floppy-disk mr-2"></i> <?php echo $esEdicion ? 'Guardar cambios' : 'Crear programación'; ?>
        </button>
    </div>
</form>

<template id="fila-via">
    <tr>
        <td class="px-4 py-3 text-gray-400 font-mono orden-via"></td>
        <td class="px-4 py-3">
            <select name="id_via[]" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
                <?php echo progOpcionesVias($vias); ?>
            </select>
        </td>
        <td class="px-4 py-3">
            <input type="time" name="hora_programada[]" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5">
        </td>
        <td class="px-4 py-3 text-right">
            <button type="button" class="quitar-via text-red-500 hover:text-red-700 p-2" title="Quitar vía">
                <i class="fa-solid fa-trash"></i>
            </button>
        </td>
    </tr>
</template>

<script>
const CUADRILLAS = <?php echo json_encode($cuadrillasJs, JSON_UNESCAPED_UNICODE); ?>;
const selCuadrilla = document.getElementById('id-cuadrilla');
const selCamion = document.getElementById('id-camion');
const selResponsable = document.getElementById('id-responsable');

function reordenarVias() {
    document.querySelectorAll('#vias-body .orden-via').forEach((celda, i) => {
        celda.textContent = i + 1;
    });
}

function aplicarCuadrilla(forzarCamion) {
    const c = CUADRILLAS[selCuadrilla.value];
    if (!c) return;

    if (c.camion && (forzarCamion || !selCamion.value)) {
        const opcion = [...selCamion.options].find(o => o.value === String(c.camion) && !o.disabled);
        if (opcion) selCamion.value = String(c.camion);
    }

    const actual = selResponsable.value;
    selResponsable.innerHTML = '<option value="">Seleccione</option>';
    let asignado = false;
    c.miembros.forEach(m => {
        const o = document.createElement('option');
        o.value = String(m.id);
        o.textContent = m.nombre + (m.responsable ? ' (responsable)' : '');
        if (String(m.id) === String(actual)) {
            o.selected = true;
            asignado = true;
        }
        selResponsable.appendChild(o);
    });
    if (!asignado && actual === '') {
        const predeterminado = c.miembros.find(m => m.responsable) || c.miembros[0];
        if (predeterminado) selResponsable.value = String(predeterminado.id);
    }
}

selCuadrilla.addEventListener('change', () => aplicarCuadrilla(true));
aplicarCuadrilla(false);

document.getElementById('agregar-via').addEventListener('click', () => {
    const fila = document.getElementById('fila-via').content.firstElementChild.cloneNode(true);
    document.getElementById('vias-body').appendChild(fila);
    reordenarVias();
});

document.getElementById('vias-body').addEventListener('click', e => {
    const boton = e.target.closest('.quitar-via');
    if (!boton) return;
    const filas = document.querySelectorAll('#vias-body tr');
    if (filas.length === 1) {
        filas[0].querySelector('select').value = '';
        filas[0].querySelector('input').value = '';
        return;
    }
    boton.closest('tr').remove();
    reordenarVias();
});

const tipoSelect = document.getElementById('tipo-programacion');
const bloqueExtra = document.getElementById('bloque-extraordinaria');
const solicitante = document.getElementById('solicitante');
function aplicarTipo() {
    const extra = tipoSelect.value === 'EXTRAORDINARIA';
    bloqueExtra.classList.toggle('hidden', !extra);
    solicitante.required = extra;
}
tipoSelect.addEventListener('change', aplicarTipo);
aplicarTipo();
</script>
