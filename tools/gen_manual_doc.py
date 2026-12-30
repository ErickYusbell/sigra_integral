# -*- coding: utf-8 -*-
"""Genera el manual de usuario completo (15-20 paginas)."""
from docx import Document
from docx.shared import Pt, Cm, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.oxml.ns import qn
from docx.oxml import OxmlElement

doc = Document()
normal = doc.styles['Normal']
normal.font.name = 'Calibri'
normal.font.size = Pt(11)

def set_cell_bg(cell, hexcolor):
    tcPr = cell._tc.get_or_add_tcPr()
    shd = OxmlElement('w:shd')
    shd.set(qn('w:val'), 'clear'); shd.set(qn('w:color'), 'auto'); shd.set(qn('w:fill'), hexcolor)
    tcPr.append(shd)

def add_heading(text, level=1):
    h = doc.add_heading(text, level=level)
    for r in h.runs: r.font.color.rgb = RGBColor(0x1F, 0x3B, 0x73)
    return h

def add_para(text, bold=False, italic=False, size=11, space_after=6):
    p = doc.add_paragraph()
    r = p.add_run(text); r.bold = bold; r.italic = italic; r.font.size = Pt(size)
    p.paragraph_format.space_after = Pt(space_after)
    return p

def add_bullet(text, level=0):
    p = doc.add_paragraph(style='List Bullet')
    p.paragraph_format.left_indent = Cm(0.6 + 0.6*level)
    r = p.add_run(text); r.font.size = Pt(11)
    return p

def add_number(text):
    p = doc.add_paragraph(style='List Number')
    r = p.add_run(text); r.font.size = Pt(11)
    return p

def add_table(headers, rows, widths=None, header_fill='1F3B73'):
    t = doc.add_table(rows=1, cols=len(headers))
    t.style = 'Table Grid'; t.alignment = WD_TABLE_ALIGNMENT.CENTER
    hdr = t.rows[0].cells
    for i, h in enumerate(headers):
        hdr[i].text = ''; p = hdr[i].paragraphs[0]; r = p.add_run(h)
        r.bold = True; r.font.size = Pt(10); r.font.color.rgb = RGBColor(0xFF,0xFF,0xFF)
        set_cell_bg(hdr[i], header_fill)
    for row in rows:
        cells = t.add_row().cells
        for i, val in enumerate(row):
            cells[i].text = ''; p = cells[i].paragraphs[0]; r = p.add_run(str(val)); r.font.size = Pt(10)
    if widths:
        for i, w in enumerate(widths):
            for row in t.rows: row.cells[i].width = Cm(w)
    doc.add_paragraph().paragraph_format.space_after = Pt(2)
    return t

# Portada
title = doc.add_paragraph(); title.alignment = WD_ALIGN_PARAGRAPH.CENTER
r = title.add_run('MANUAL DE USUARIO')
r.bold = True; r.font.size = Pt(20); r.font.color.rgb = RGBColor(0x1F,0x3B,0x73)
title.paragraph_format.space_after = Pt(2)
sub = doc.add_paragraph(); sub.alignment = WD_ALIGN_PARAGRAPH.CENTER
r = sub.add_run('Sistema Integral de Gestión del Servicio de Agua Potable (SIGRA)')
r.font.size = Pt(14); r.italic = True
sub.paragraph_format.space_after = Pt(2)
sub2 = doc.add_paragraph(); sub2.alignment = WD_ALIGN_PARAGRAPH.CENTER
r = sub2.add_run('EPS Pampas — Pampas, Tayacaja, Huancavelica')
r.font.size = Pt(12)
sub2.paragraph_format.space_after = Pt(12)

meta = [
    ('Sistema', 'SIGRA (SIGRA integral)'),
    ('Versión del manual', '1.0'),
    ('Fecha', '29 de diciembre de 2026'),
    ('Acceso', 'http://localhost/sigra_integral/'),
    ('Usuarios', 'Administrador, Operador, Consulta, Campo, y roles por tarea'),
]
t = doc.add_table(rows=0, cols=2); t.style = 'Table Grid'
for k, v in meta:
    cells = t.add_row().cells
    cells[0].text = ''; rr = cells[0].paragraphs[0].add_run(k); rr.bold = True; rr.font.size = Pt(10); set_cell_bg(cells[0], 'EAF0F8')
    cells[1].text = ''; rr2 = cells[1].paragraphs[0].add_run(v); rr2.font.size = Pt(10)
    cells[0].width = Cm(5); cells[1].width = Cm(12)
doc.add_page_break()

# 1. Introduccion
add_heading('1. Introducción', 1)
add_para('Este manual describe cómo usar el SIGRA, el sistema que apoya la operación diaria del servicio de agua potable en la ciudad de Pampas. Cubre el acceso, los roles, los módulos y los procedimientos más comunes.')
add_para('El sistema se usa desde un navegador web. No requiere instalación en el equipo del usuario. Se recomienda usar Chrome, Firefox o Edge en su última versión.')

# 2. Acceso
add_heading('2. Acceso al sistema', 1)
add_number('Abra el navegador y vaya a la dirección del sistema.')
add_number('Ingrese su usuario y contraseña en la pantalla de inicio de sesión.')
add_number('Pulse "Iniciar sesión".')
add_para('Si la sesión permanece inactiva más del tiempo configurado, el sistema la cierra por seguridad. Vuelva a iniciar sesión.', italic=True, size=10)
add_para('Si olvidó su contraseña, contacte al administrador del sistema.')

# 3. Roles
add_heading('3. Roles y permisos', 1)
add_para('Cada usuario tiene un rol que define qué puede ver y hacer. El administrador asigna roles y permisos.')
roles = [
    ('Administrador (ADMIN_TI)', 'Acceso total a todos los módulos y configuración.'),
    ('Operador (OPERADOR)', 'Operación diaria: programación, viajes, atención, reclamos.'),
    ('Consulta (CONSULTA)', 'Solo lectura de reportes e indicadores.'),
    ('Campo (CISTERNA)', 'Uso de la vista de viajes y atención en campo.'),
    ('Jefe de Agua (JEFE_AGUA)', 'Supervisión y reportes.'),
    ('Mantenimiento (MANTENIMIENTO)', 'Gestión de infraestructura.'),
    ('Atención (ATENCION)', 'Atención al ciudadano y reclamos.'),
    ('Almacén (ALMACEN)', 'Inventario y sincronización con webERP.'),
    ('Lectorista (LECTORISTA)', 'Lectura de medidores.'),
    ('Calidad (CALIDAD)', 'Calidad del agua.'),
]
add_table(['Rol', 'Descripción'], roles, widths=[5, 12])

# 4. Navegacion
add_heading('4. Navegación general', 1)
add_para('El menú lateral (o superior) da acceso a los módulos. El tablero principal muestra los indicadores clave (KPI): reclamos pendientes, programaciones, vías completas, cortes activos, contingencia por cisterna y sectores afectados.')
add_para('Los filtros por sector y fechas permiten acotar la información del tablero.')
add_bullet('Use el botón "Filtrar" para aplicar filtros.')
add_bullet('Use "Limpiar" para restablecer los filtros.')
add_bullet('Los mensajes de éxito/error aparecen en la parte superior de la pantalla.')

# 5. Modulos
add_heading('5. Módulos del sistema', 1)

# 5.1 Dashboard
add_heading('5.1 Tablero de control (Dashboard)', 2)
add_para('Muestra los KPI del servicio: reclamos pendientes, programaciones, porcentaje de vías completas, cortes activos, contingencia por cisterna y sectores afectados. Incluye alertas operativas y cortes activos.')
add_bullet('Reclamos pendientes: cantidad de reclamos sin resolver.')
add_bullet('Programaciones: jornadas del periodo.')
add_bullet('Vías completas: porcentaje de vías atendidas completamente.')
add_bullet('Cortes activos: cortes en curso.')
add_bullet('Contingencia cisterna: cortes con reparto por cisterna.')
add_bullet('Sectores afectados: sectores con corte o escasez.')

# 5.2 Sectores
add_heading('5.2 Sectores, zonas y vías', 2)
add_para('Maestro geográfico. Permite crear y editar sectores, zonas y vías. Cada vía pertenece a un sector y tiene un tipo (jirón, avenida, calle, etc.).')
add_bullet('Sectores: nombre, estado (activo/inactivo).')
add_bullet('Zonas: agrupación dentro de un sector.')
add_bullet('Vías: nombre, tipo, sector.')
add_para('Procedimiento para crear un sector:')
add_number('Vaya a "Maestros → Sectores".')
add_number('Pulse "Nuevo".')
add_number('Ingrese el nombre y el estado.')
add_number('Pulse "Guardar".')

# 5.3 Infraestructura
add_heading('5.3 Infraestructura', 2)
add_para('Registra puntos de medición y fuentes de agua. Se usa para el balance sectorial (volumen ingresado).')
add_bullet('Puntos de medición: código, sector, tipo (fuente).')
add_bullet('Volumen anual: se usa para calcular el ingreso mensual.')

# 5.4 Personal
add_heading('5.4 Personal', 2)
add_para('Registra el personal del servicio de agua por tarea. Cargos disponibles:')
cargos = [
    ('JEFE_AGUA', 'Jefe de la Unidad de Agua'),
    ('OPERADOR', 'Operador de PTAP / captación'),
    ('FONTANERO', 'Fontanero (redes y conexiones)'),
    ('LECTORISTA', 'Lectorista de medidores'),
    ('CALIDAD', 'Responsable de calidad del agua'),
    ('ALMACEN', 'Almacenero'),
    ('ATENCION', 'Atención al ciudadano'),
    ('SUPERVISOR', 'Supervisor de servicios'),
    ('CHOFER', 'Chofer de cisterna'),
    ('AYUDANTE', 'Ayudante de cisterna'),
]
add_table(['Código', 'Tarea / cargo'], cargos, widths=[4, 13])
add_para('Procedimiento para registrar personal:')
add_number('Vaya a "Maestros → Personal".')
add_number('Pulse "Nuevo".')
add_number('Complete nombres, apellidos, DNI, teléfono, cargo y estado.')
add_number('Pulse "Guardar".')
add_para('Puede filtrar por cargo usando los chips de la parte superior.', italic=True, size=10)
add_para('Campos obligatorios: nombres, apellidos, DNI, cargo. El DNI debe ser único.')

# 5.5 Cuadrillas
add_heading('5.5 Cuadrillas', 2)
add_para('Una cuadrilla es el equipo de una cisterna: un chofer y uno o más ayudantes. Solo se pueden asignar personas con cargo CHOFER o AYUDANTE.')
add_para('Procedimiento:')
add_number('Vaya a "Maestros → Cuadrillas".')
add_number('Cree una cuadrilla con nombre y estado.')
add_number('Agregue integrantes eligiendo solo choferes/ayudantes activos.')
add_number('Si intenta agregar un cargo distinto, el sistema lo rechaza.')
add_para('Las cuadrillas se usan en la programación de viajes.', italic=True, size=10)
add_para('Una cuadrilla debe tener al menos un chofer para poder programarse.')

# 5.6 Camiones
add_heading('5.6 Camiones', 2)
add_para('Registra la flota de cisternas: placa, capacidad (litros), estado. Se usa para validar que el volumen programado no exceda la capacidad.')
add_para('Procedimiento:')
add_number('Vaya a "Maestros → Camiones".')
add_number('Pulse "Nuevo".')
add_number('Ingrese placa, capacidad (litros) y estado.')
add_number('Pulse "Guardar".')
add_para('La capacidad se usa para validar el volumen en la programación (RN).', italic=True, size=10)

# 5.7 Programacion
add_heading('5.7 Programación', 2)
add_para('Programa una jornada de reparto: fecha, turno (mañana/tarde), cuadrilla, camión y vías a atender.')
add_para('Reglas:')
add_bullet('No se puede programar la misma cuadrilla o camión dos veces en la misma fecha y turno (RN-23).')
add_bullet('No se puede programar una vía que ya está programada en la misma fecha y turno (RN-02).')
add_para('Procedimiento:')
add_number('Vaya a "Programación → Nueva".')
add_number('Seleccione fecha, turno, cuadrilla y camión.')
add_number('Seleccione las vías a atender.')
add_number('Pulse "Guardar". El sistema valida los cruces.')
add_para('Si hay un cruce, el sistema muestra un mensaje de error y no guarda.', italic=True, size=10)

# 5.8 Viajes
add_heading('5.8 Viajes', 2)
add_para('Registra la ejecución de un viaje: carga, salida, llegada, entrega. Estados: en curso, completado. Muestra el volumen cargado y entregado.')
add_para('Procedimiento:')
add_number('Vaya a "Viajes → Nuevo" o desde la programación.')
add_number('Registre la carga (volumen cargado).')
add_number('Registre la salida.')
add_number('Registre la llegada y la entrega (volumen entregado).')
add_number('Cambie el estado a "Completado".')

# 5.9 Atencion por via
add_heading('5.9 Atención por vía', 2)
add_para('Registra si cada vía programada fue atendida: completa, parcial o sin cierre. Marca si fue fuera de horario. Se calcula el porcentaje de vías completas.')
add_para('Estados:')
add_bullet('COMPLETA: la vía recibió agua en horario.')
add_bullet('PARCIAL: la vía recibió agua parcialmente.')
add_bullet('SIN_CIERRE: la vía no se atendió.')
add_para('El sistema marca "fuera de horario" si la atención se realizó fuera del horario programado.')

# 5.10 Reclamos
add_heading('5.10 Reclamos', 2)
add_para('Gestiona los reclamos ciudadanos. Cada reclamo recibe un código de seguimiento (8 caracteres). Estados: pendiente, en proceso, atendido, cerrado, rechazado, derivado.')
add_para('SLA por prioridad: crítica 2 h, alta 8 h, media 24 h, baja 72 h.')
add_para('Para cerrar un reclamo se exige acción realizada y responsable (RN-04). Para cerrar o rechazar se exige respuesta pública.')
add_para('Procedimiento:')
add_number('Vaya a "Reclamos → Nuevo".')
add_number('Complete vía, descripción, prioridad y datos del ciudadano.')
add_number('El sistema genera el código de seguimiento.')
add_number('Actualice el estado conforme se atiende.')
add_number('Al cerrar, registre acción, responsable y respuesta pública.')
add_para('El ciudadano puede consultar el estado en el portal público usando el código.', italic=True, size=10)

# 5.11 Medidores
add_heading('5.11 Medidores', 2)
add_para('Administra el padrón de medidores, registra lecturas y las valida. Al validar una lectura, el sistema puede generar una alerta si el consumo supera el umbral.')
add_para('Procedimiento para registrar una lectura:')
add_number('Vaya a "Medidores → Lecturas → Nueva".')
add_number('Seleccione medidor, fecha y lectura.')
add_number('Pulse "Guardar".')
add_number('Pulse "Validar" para validar la lectura.')
add_number('Revise las alertas generadas.')

# 5.12 Alertas medicion
add_heading('5.12 Alertas de medición', 2)
add_para('Lista las alertas generadas automáticamente por consumo anómalo. Permite atenderlas o dejarlas pendientes.')
add_bullet('Alerta por consumo alto.')
add_bullet('Alerta por consumo bajo.')
add_bullet('Alerta por lectura fuera de rango.')

# 5.13 Balance sectorial
add_heading('5.13 Balance sectorial', 2)
add_para('Calcula el balance de un sector: volumen ingresado (fuentes) vs. volumen medido (lecturas validadas) y la pérdida en m³ y porcentaje. Estados: normal, advertencia, crítica (pérdida > 30%).')
add_para('Procedimiento:')
add_number('Vaya a "Balance → Calcular".')
add_number('Seleccione sector y periodo (YYYY-MM).')
add_number('Pulse "Calcular".')
add_number('Revise el resultado y el estado.')

# 5.14 Decisiones operativas
add_heading('5.14 Decisiones operativas', 2)
add_para('Genera una decisión por sector y periodo: ninguna, monitor reforzado o intervención, según la pérdida y las alertas pendientes. Incluye la acción recomendada.')
add_bullet('NINGUNA: monitoreo normal.')
add_bullet('MONITOR_REFORZADO: lecturas semanales y verificación.')
add_bullet('INTERVENCION: desplegar cuadrilla para revisión de red y medidores.')

# 5.15 Cortes
add_heading('5.15 Cortes y contingencias', 2)
add_para('Gestiona cortes de servicio (programados o activos) y la activación de cisterna como contingencia. Permite programar reparto por cisterna para los sectores afectados.')
add_para('Procedimiento:')
add_number('Vaya a "Cortes → Nuevo".')
add_number('Ingrese tipo, motivo, fecha de inicio y sectores afectados.')
add_number('Active la contingencia (cisterna) si aplica.')
add_number('Pulse "Guardar".')
add_number('Desde el corte, pulse "Programar" para crear la jornada de reparto.')

# 5.16 Almacen
add_heading('5.16 Almacén', 2)
add_para('Gestiona el inventario de materiales. Se sincroniza con webERP (contabilidad/almacén).')
add_bullet('Registrar entradas y salidas de materiales.')
add_bullet('Consultar stock por material.')
add_bullet('Sincronizar con webERP.')

# 5.17 Importador
add_heading('5.17 Importador', 2)
add_para('Permite cargar datos masivos desde archivos CSV (personal, vías, etc.). Valida los cargos del personal; solo asigna a cuadrilla si es chofer/ayudante.')
add_para('Procedimiento:')
add_number('Vaya a "Importador".')
add_number('Seleccione el tipo de datos a importar.')
add_number('Seleccione el archivo CSV.')
add_number('Pulse "Importar".')
add_number('Revise el resumen de importación.')

# 5.18 Reportes
add_heading('5.18 Reportes e indicadores', 2)
add_para('Genera reportes operativos y un tablero de indicadores conectado a Power BI (data mart).')
add_bullet('Reportes de viajes, atenciones, reclamos.')
add_bullet('Reportes de balance y pérdidas.')
add_bullet('Indicadores en Power BI.')

# 5.19 Mapa
add_heading('5.19 Mapa', 2)
add_para('Visualiza geográficamente sectores, vías y puntos de atención.')

# 5.20 Calendario
add_heading('5.20 Calendario', 2)
add_para('Muestra la programación en formato de calendario.')

# 5.21 Auditoria
add_heading('5.21 Auditoría', 2)
add_para('Registra los cambios realizados en el sistema (quién, qué, cuándo) para trazabilidad.')

# 5.22 Usuarios
add_heading('5.22 Usuarios y roles', 2)
add_para('Administra usuarios, roles y permisos. Permite asignar sectores a un usuario (alcance por sector).')
add_para('Procedimiento para crear un usuario:')
add_number('Vaya a "Administración → Usuarios".')
add_number('Pulse "Nuevo".')
add_number('Complete usuario, contraseña, nombres, rol y sectores.')
add_number('Pulse "Guardar".')

# 5.23 Parametros
add_heading('5.23 Parámetros', 2)
add_para('Configura parámetros del sistema (tiempo de inactividad de sesión, etc.).')

# 5.24 Portal ciudadano
add_heading('5.24 Portal ciudadano', 2)
add_para('Permite al ciudadano consultar el estado de su reclamo usando el código de seguimiento, sin necesidad de iniciar sesión.')
add_para('Procedimiento:')
add_number('El ciudadano ingresa al portal.')
add_number('Ingresa el código de seguimiento.')
add_number('Pulsa "Consultar".')
add_number('Ve el estado y la respuesta pública.')

# 6. Procedimientos comunes
add_heading('6. Procedimientos comunes', 1)
add_heading('6.1 Registrar un reclamo', 2)
add_number('Vaya a "Reclamos → Nuevo".')
add_number('Complete vía, descripción, prioridad y datos del ciudadano.')
add_number('Pulse "Guardar". Anote el código de seguimiento.')
add_number('Comunique el código al ciudadano.')
add_heading('6.2 Programar una jornada de reparto', 2)
add_number('Vaya a "Programación → Nueva".')
add_number('Seleccione fecha, turno, cuadrilla y camión.')
add_number('Seleccione las vías.')
add_number('Pulse "Guardar" y verifique que no haya cruces.')
add_heading('6.3 Registrar una lectura de medidor', 2)
add_number('Vaya a "Medidores → Lecturas → Nueva".')
add_number('Seleccione medidor, fecha y lectura.')
add_number('Pulse "Guardar" y luego "Validar".')
add_number('Revise las alertas generadas.')
add_heading('6.4 Generar balance sectorial', 2)
add_number('Vaya a "Balance → Calcular".')
add_number('Seleccione sector y periodo.')
add_number('Pulse "Calcular".')
add_number('Revise el resultado.')
add_heading('6.5 Generar decisión operativa', 2)
add_number('Vaya a "Decisiones → Generar".')
add_number('Seleccione sector y periodo.')
add_number('Pulse "Generar".')
add_number('Revise la decisión y la acción.')

# 7. Buenas practicas
add_heading('7. Buenas prácticas', 1)
add_bullet('Cierre la sesión al terminar.')
add_bullet('No comparta su contraseña.')
add_bullet('Valide los datos antes de guardar.')
add_bullet('Use los filtros para acotar la información.')
add_bullet('Revise las alertas del sistema diariamente.')
add_bullet('Mantenga actualizado el padrón de personal y cuadrillas.')
add_bullet('Registre las lecturas de medidores a tiempo.')

# 8. Solucion de problemas
add_heading('8. Solución de problemas', 1)
prob = [
    ('No puedo iniciar sesión', 'Verifique usuario y contraseña; si la sesión expiró, vuelva a ingresar.'),
    ('Acceso denegado', 'Su rol no tiene permiso para ese módulo; solicite acceso al administrador.'),
    ('Error al guardar', 'Revise los campos obligatorios y los mensajes de validación.'),
    ('No aparecen datos', 'Verifique los filtros de sector y fechas.'),
    ('La sesión se cerró sola', 'El sistema cierra por inactividad; vuelva a iniciar sesión.'),
    ('No se puede programar', 'Verifique cruces de cuadrilla, camión o vías.'),
    ('Alerta de consumo', 'Revise la lectura y valide si es correcta.'),
    ('Error al importar CSV', 'Verifique el formato y los cargos válidos.'),
]
add_table(['Problema', 'Solución'], prob, widths=[6, 11])

# 9. Glosario
add_heading('9. Glosario', 1)
glos = [
    ('Cisterna', 'Camión tanque que reparte agua.'),
    ('Cuadrilla', 'Equipo de chofer y ayudantes de una cisterna.'),
    ('SLA', 'Plazo máximo para atender un reclamo.'),
    ('Balance sectorial', 'Comparación entre agua ingresada y agua medida en un sector.'),
    ('Contingencia', 'Activación de cisterna ante un corte o déficit.'),
    ('EPS', 'Entidad Prestadora de Servicios de Saneamiento.'),
    ('KPI', 'Indicador clave de desempeño.'),
    ('RBAC', 'Control de acceso basado en roles.'),
    ('ETL', 'Extracción, transformación y carga de datos.'),
    ('PTAP', 'Planta de Tratamiento de Agua Potable.'),
]
add_table(['Término', 'Significado'], glos, widths=[4, 13])

# 10. Anexos
add_heading('10. Anexos', 1)
add_heading('10.1 Anexo A — Mensajes del sistema', 2)
msgs = [
    ('Éxito', 'Los datos se guardaron correctamente.'),
    ('Error de validación', 'Revise los campos obligatorios.'),
    ('Cruce de programación', 'La cuadrilla o el camión ya tienen una programación activa.'),
    ('Vía ya programada', 'Una o más vías ya están programadas en esa fecha y turno.'),
    ('Cargo no permitido', 'Solo se pueden asignar choferes y ayudantes a la cuadrilla.'),
]
add_table(['Tipo', 'Mensaje'], msgs, widths=[5, 12])
add_heading('10.2 Anexo B — Atajos y filtros', 2)
add_bullet('Use los chips de cargo para filtrar personal.')
add_bullet('Use los filtros de sector y fechas en el tablero.')
add_bullet('Use "Limpiar" para restablecer filtros.')

# 11. Contacto
# 10b. Modulos detallados con campos
add_heading('10. Módulos detallados con campos y procedimientos', 1)
add_para('A continuación se detallan los campos y procedimientos de cada módulo.')

add_heading('10.1 Tablero de control (Dashboard)', 2)
add_para('Muestra los KPI del servicio. Campos: reclamos pendientes, programaciones, vías completas, cortes activos, contingencia cisterna, sectores afectados.')
add_bullet('Use los filtros de sector y fechas para acotar la información.')
add_bullet('Revise las alertas operativas en la parte inferior.')

add_heading('10.2 Sectores, zonas y vías', 2)
add_para('Maestro geográfico. Campos de sector: nombre, estado. Campos de vía: nombre, tipo, sector, zona.')
add_bullet('Para crear un sector: Maestros → Sectores → Nuevo → nombre y estado → Guardar.')
add_bullet('Para crear una vía: Maestros → Vías → Nuevo → nombre, tipo, sector → Guardar.')

add_heading('10.3 Personal', 2)
add_para('Registra el personal del servicio de agua por tarea. Campos: nombres, apellidos, DNI, teléfono, cargo, estado.')
add_bullet('Cargos: Jefe de Agua, Operador, Fontanero, Lectorista, Calidad, Almacén, Atención, Supervisor, Chofer, Ayudante.')
add_bullet('Para registrar: Maestros → Personal → Nuevo → completar campos → Guardar.')
add_bullet('Filtre por cargo usando los chips superiores.')

add_heading('10.4 Cuadrillas', 2)
add_para('Equipo de una cisterna: chofer + ayudantes. Campos: nombre, estado, integrantes.')
add_bullet('Solo se pueden asignar choferes y ayudantes activos.')
add_bullet('Para crear: Maestros → Cuadrillas → Nuevo → nombre y estado → Guardar → Agregar integrantes.')

add_heading('10.5 Camiones', 2)
add_para('Flota de cisternas. Campos: placa, capacidad (litros), estado.')
add_bullet('Para registrar: Maestros → Camiones → Nuevo → placa, capacidad, estado → Guardar.')
add_bullet('La capacidad se usa para validar el volumen en la programación.')

add_heading('10.6 Programación', 2)
add_para('Jornada de reparto. Campos: fecha, turno, cuadrilla, camión, vías.')
add_bullet('Reglas: no se puede programar la misma cuadrilla o camión dos veces en la misma fecha y turno (RN-23).')
add_bullet('No se puede programar una vía que ya está programada en la misma fecha y turno (RN-02).')
add_bullet('Para programar: Programación → Nueva → fecha, turno, cuadrilla, camión, vías → Guardar.')

add_heading('10.7 Viajes', 2)
add_para('Ejecución de un viaje. Campos: carga, salida, llegada, entrega, volumen cargado, volumen entregado, estado.')
add_bullet('Estados: en curso, completado.')
add_bullet('Para registrar: Viajes → Nuevo → carga → salida → llegada → entrega → Guardar.')

add_heading('10.8 Atención por vía', 2)
add_para('Estado de atención de cada vía. Campos: estado (completa/parcial/sin cierre), fuera de horario, fecha.')
add_bullet('COMPLETA: la vía recibió agua en horario.')
add_bullet('PARCIAL: la vía recibió agua parcialmente.')
add_bullet('SIN_CIERRE: la vía no se atendió.')

add_heading('10.9 Reclamos', 2)
add_para('Gestión de reclamos ciudadanos. Campos: vía, descripción, prioridad, datos del ciudadano, código de seguimiento, estado, acción, responsable, respuesta.')
add_bullet('SLA: crítica 2 h, alta 8 h, media 24 h, baja 72 h.')
add_bullet('Para cerrar: se exige acción realizada y responsable (RN-04).')
add_bullet('Para cerrar o rechazar: se exige respuesta pública.')

add_heading('10.10 Medidores', 2)
add_para('Padrón de medidores y lecturas. Campos de medidor: número de serie, suministro, estado. Campos de lectura: medidor, fecha, lectura, consumo, estado de validación.')
add_bullet('Para registrar lectura: Medidores → Lecturas → Nueva → medidor, fecha, lectura → Guardar → Validar.')
add_bullet('Al validar, el sistema puede generar alertas por consumo anómalo.')

add_heading('10.11 Alertas de medición', 2)
add_para('Lista de alertas generadas automáticamente. Campos: fecha, tipo, severidad, estado, sector, mensaje, medidor.')
add_bullet('Tipos: consumo alto, consumo bajo, lectura fuera de rango.')
add_bullet('Permite atender o dejar pendiente cada alerta.')

add_heading('10.12 Balance sectorial', 2)
add_para('Balance de un sector. Campos: periodo, sector, volumen ingresado, volumen medido, pérdida (m³ y %), estado.')
add_bullet('Estados: normal, advertencia, crítica (pérdida > 30%).')
add_bullet('Para calcular: Balance → Calcular → sector, periodo → Calcular.')

add_heading('10.13 Decisiones operativas', 2)
add_para('Decisión por sector y periodo. Campos: periodo, sector, decisión, acción, prioridad, pérdida (%), volumen perdido.')
add_bullet('Decisiones: ninguna, monitor reforzado, intervención.')
add_bullet('Para generar: Decisiones → Generar → sector, periodo → Generar.')

add_heading('10.14 Cortes y contingencias', 2)
add_para('Gestión de cortes. Campos: tipo, motivo, fecha de inicio, fecha de fin, estado, sectores afectados, activa cisterna.')
add_bullet('Tipos: programado, activo.')
add_bullet('Para crear: Cortes → Nuevo → tipo, motivo, fecha, sectores → Guardar.')
add_bullet('Desde el corte, pulse "Programar" para crear la jornada de reparto.')

add_heading('10.15 Almacén', 2)
add_para('Inventario de materiales. Campos: material, cantidad, unidad, estado.')
add_bullet('Registrar entradas y salidas de materiales.')
add_bullet('Sincronizar con webERP.')

add_heading('10.16 Importador', 2)
add_para('Carga masiva de datos por CSV. Campos: tipo de datos, archivo.')
add_bullet('Tipos: personal, vías, etc.')
add_bullet('Valida los cargos del personal; solo asigna a cuadrilla si es chofer/ayudante.')

add_heading('10.17 Reportes e indicadores', 2)
add_para('Reportes operativos y tablero Power BI.')
add_bullet('Reportes de viajes, atenciones, reclamos.')
add_bullet('Reportes de balance y pérdidas.')
add_bullet('Indicadores en Power BI (data mart sigra_dw).')

add_heading('10.18 Mapa', 2)
add_para('Visualización geográfica de sectores, vías y puntos de atención.')

add_heading('10.19 Calendario', 2)
add_para('Programación en formato de calendario.')

add_heading('10.20 Auditoría', 2)
add_para('Trazabilidad de cambios. Campos: tabla, registro, acción, datos anteriores, datos nuevos, usuario, fecha.')

add_heading('10.21 Usuarios y roles', 2)
add_para('Administración de usuarios. Campos: usuario, contraseña, nombres, rol, sectores, estado.')
add_bullet('Para crear: Administración → Usuarios → Nuevo → usuario, contraseña, nombres, rol, sectores → Guardar.')

add_heading('10.22 Parámetros', 2)
add_para('Configuración del sistema. Campos: clave, valor.')

add_heading('10.23 Portal ciudadano', 2)
add_para('Consulta pública de reclamos. El ciudadano ingresa el código de seguimiento y ve el estado y la respuesta pública.')

# 10c. Reglas de negocio
add_heading('11. Reglas de negocio', 1)
add_para('El sistema aplica las siguientes reglas de negocio:')
rn = [
    ('RN-02', 'Una vía no puede estar programada dos veces en la misma fecha y turno.'),
    ('RN-04', 'Para atender o cerrar un reclamo se exige acción realizada y responsable.'),
    ('RN-14', 'El cierre de reclamo exige acción y responsable.'),
    ('RN-17', 'Los reclamos tienen SLA por prioridad: crítica 2 h, alta 8 h, media 24 h, baja 72 h.'),
    ('RN-23', 'Una cuadrilla o camión no puede tener dos programaciones en la misma fecha y turno.'),
    ('RN-32', 'El código de seguimiento de reclamo es aleatorio, de 8 caracteres, sin caracteres ambiguos.'),
    ('RN-P1', 'Solo se pueden asignar choferes y ayudantes a una cuadrilla.'),
    ('RN-P2', 'El estado vacío en personal_campo se trata como ACTIVO.'),
]
add_table(['ID', 'Regla'], rn, widths=[2.5, 14.5])

# 10d. Flujos de trabajo
add_heading('12. Flujos de trabajo', 1)
add_heading('12.1 Flujo de programación y atención', 2)
add_number('Crear la programación (fecha, turno, cuadrilla, camión, vías).')
add_number('El sistema valida los cruces (RN-02, RN-23).')
add_number('Ejecutar el viaje (carga, salida, llegada, entrega).')
add_number('Registrar la atención por vía (completa/parcial/sin cierre).')
add_number('Marcar fuera de horario si corresponde.')
add_heading('12.2 Flujo de reclamos', 2)
add_number('Registrar el reclamo (vía, descripción, prioridad, ciudadano).')
add_number('El sistema genera el código de seguimiento.')
add_number('Comunicar el código al ciudadano.')
add_number('Atender el reclamo (actualizar estado).')
add_number('Cerrar el reclamo (acción, responsable, respuesta pública).')
add_heading('12.3 Flujo de medición y balance', 2)
add_number('Registrar la lectura del medidor.')
add_number('Validar la lectura.')
add_number('El sistema genera alertas si el consumo supera el umbral.')
add_number('Calcular el balance sectorial (ingreso vs. medido).')
add_number('Generar la decisión operativa.')

# 10e. Preguntas frecuentes
add_heading('13. Preguntas frecuentes', 1)
preg = [
    ('¿Cómo recupero mi contraseña?', 'Contacte al administrador del sistema.'),
    ('¿Por qué no puedo programar?', 'Verifique cruces de cuadrilla, camión o vías (RN-02, RN-23).'),
    ('¿Por qué no puedo agregar un fontanero a la cuadrilla?', 'Solo se permiten choferes y ayudantes (RN-P1).'),
    ('¿Cómo genero un código de seguimiento?', 'Se genera automáticamente al registrar un reclamo.'),
    ('¿Cómo consulto un reclamo?', 'Use el portal ciudadano con el código de seguimiento.'),
    ('¿Cómo calculo el balance?', 'Vaya a Balance → Calcular → sector y periodo.'),
    ('¿Cómo genero una decisión?', 'Vaya a Decisiones → Generar → sector y periodo.'),
    ('¿Cómo importo datos?', 'Use el módulo Importador con un archivo CSV válido.'),
]
add_table(['Pregunta', 'Respuesta'], preg, widths=[7, 10])

# 10f. Anexos
add_heading('14. Anexos', 1)
add_heading('14.1 Anexo A — Mensajes del sistema', 2)
msgs = [
    ('Éxito', 'Los datos se guardaron correctamente.'),
    ('Error de validación', 'Revise los campos obligatorios.'),
    ('Cruce de programación', 'La cuadrilla o el camión ya tienen una programación activa.'),
    ('Vía ya programada', 'Una o más vías ya están programadas en esa fecha y turno.'),
    ('Cargo no permitido', 'Solo se pueden asignar choferes y ayudantes a la cuadrilla.'),
    ('Reclamo cerrado', 'Para cerrar se exige acción y responsable.'),
]
add_table(['Tipo', 'Mensaje'], msgs, widths=[5, 12])
add_heading('14.2 Anexo B — Atajos y filtros', 2)
add_bullet('Use los chips de cargo para filtrar personal.')
add_bullet('Use los filtros de sector y fechas en el tablero.')
add_bullet('Use "Limpiar" para restablecer filtros.')
add_heading('14.3 Anexo C — Glosario ampliado', 2)
glos2 = [
    ('Cisterna', 'Camión tanque que reparte agua.'),
    ('Cuadrilla', 'Equipo de chofer y ayudantes de una cisterna.'),
    ('SLA', 'Plazo máximo para atender un reclamo.'),
    ('Balance sectorial', 'Comparación entre agua ingresada y agua medida en un sector.'),
    ('Contingencia', 'Activación de cisterna ante un corte o déficit.'),
    ('EPS', 'Entidad Prestadora de Servicios de Saneamiento.'),
    ('KPI', 'Indicador clave de desempeño.'),
    ('RBAC', 'Control de acceso basado en roles.'),
    ('ETL', 'Extracción, transformación y carga de datos.'),
    ('PTAP', 'Planta de Tratamiento de Agua Potable.'),
    ('RN', 'Regla de negocio.'),
    ('RF', 'Requerimiento funcional.'),
    ('RNF', 'Requerimiento no funcional.'),
]
add_table(['Término', 'Significado'], glos2, widths=[4, 13])

# 15. Contacto y soporte
add_para('Para soporte técnico, contacte al responsable de TI de la EPS Pampas. Para dudas operativas, contacte al Jefe de la Unidad de Agua.')

doc.save('C:/xampp/htdocs/sigra_integral/docs/Manual_Usuario_SIGRA_Pampas.docx')
print('Manual usuario generado.')