# -*- coding: utf-8 -*-
"""Genera el documento de proyecto SIGRA (15-20 paginas)."""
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
r = title.add_run('PROYECTO: SISTEMA INTEGRAL DE GESTIÓN DEL SERVICIO DE AGUA POTABLE (SIGRA)')
r.bold = True; r.font.size = Pt(16); r.font.color.rgb = RGBColor(0x1F,0x3B,0x73)
title.paragraph_format.space_after = Pt(4)
sub = doc.add_paragraph(); sub.alignment = WD_ALIGN_PARAGRAPH.CENTER
r = sub.add_run('EPS Pampas — Distrito de Pampas, Provincia de Tayacaja, Departamento de Huancavelica')
r.font.size = Pt(12); r.italic = True
sub.paragraph_format.space_after = Pt(12)

meta = [
    ('Código del proyecto', 'SIGRA-PAMPAS-2026'),
    ('Versión', '1.0'),
    ('Fecha', '29 de diciembre de 2026'),
    ('Entidad ejecutora', 'EPS Pampas'),
    ('Sistema', 'SIGRA (Sistema Integral de Gestión del Servicio de Agua Potable)'),
    ('Integración', 'webERP (contabilidad/almacén) y Power BI (tablero de indicadores)'),
    ('Base normativa', 'PEI/PETI de la EPS; reglamento de calidad del agua (SUNASS)'),
    ('Metodología', 'Extreme Programming (XP)'),
]
t = doc.add_table(rows=0, cols=2); t.style = 'Table Grid'
for k, v in meta:
    cells = t.add_row().cells
    cells[0].text = ''; rr = cells[0].paragraphs[0].add_run(k); rr.bold = True; rr.font.size = Pt(10); set_cell_bg(cells[0], 'EAF0F8')
    cells[1].text = ''; rr2 = cells[1].paragraphs[0].add_run(v); rr2.font.size = Pt(10)
    cells[0].width = Cm(5); cells[1].width = Cm(12)
doc.add_page_break()

# 1. Resumen ejecutivo
add_heading('1. Resumen ejecutivo', 1)
add_para('El presente documento describe el proyecto de diseño, desarrollo e implantación del Sistema Integral de Gestión del Servicio de Agua Potable (SIGRA) para la EPS Pampas, entidad que atiende la ciudad de Pampas en la provincia de Tayacaja, departamento de Huancavelica. El proyecto busca digitalizar la operación diaria del servicio de agua potable, que actualmente se gestiona de forma manual o dispersa, generando racionamiento, horarios irregulares y dificultades en la atención al ciudadano.')
add_para('El SIGRA cubre la programación de cisternas, la atención por vía, la gestión de reclamos, la medición, el balance sectorial y las contingencias (cortes). Se integra con webERP para almacén y contabilidad, y con Power BI para indicadores. La duración estimada es de 12 semanas y el presupuesto estimado es de PEN 3,985,400.')
add_para('El documento incluye antecedentes, problema, objetivos, alcance, requerimientos funcionales y no funcionales, reglas de negocio, módulos, cronograma, presupuesto, recursos humanos, riesgos, entregables y plan de capacitación.')

# 2. Antecedentes
add_heading('2. Antecedentes', 1)
add_para('La EPS Pampas es la entidad prestadora del servicio de agua potable en la ciudad de Pampas. El servicio presenta racionamiento y horarios irregulares debido a la limitada disponibilidad de fuentes y a la falta de control operativo. La operación diaria (programación de cisternas, atención de vías, reclamos, medición) se realiza de forma manual o con herramientas dispersas (hojas de cálculo, cuadernos), lo que dificulta el control, la trazabilidad y la toma de decisiones.')
add_para('La EPS cuenta con un Plan Estratégico Institucional (PEI) y un Plan Estratégico de Tecnologías de la Información (PETI) que orientan la modernización del servicio. El SIGRA es una de las iniciativas priorizadas para mejorar la gestión operativa y la atención al ciudadano.')

# 3. Problema
add_heading('3. Problema', 1)
add_para('El problema central es la falta de un sistema integral que soporte la operación diaria del servicio de agua potable. Esto se manifiesta en:')
add_bullet('Racionamiento y horarios irregulares: los ciudadanos no saben cuándo recibirán agua.')
add_bullet('Falta de control de cisternas: no se sabe qué vías se atendieron, con qué volumen y en qué tiempo.')
add_bullet('Reclamos sin seguimiento: no hay código de seguimiento ni control de plazos (SLA).')
add_bullet('Pérdidas no detectadas: no se compara el agua ingresada con la medida por sector.')
add_bullet('Cortes sin gestión: no se registran cortes programados ni contingencias con cisterna.')
add_bullet('Personal sin asignación por tarea: no se sabe quién se encarga de cada actividad.')
add_bullet('Integración manual: almacén y contabilidad se llevan aparte (webERP) y los indicadores a mano (Power BI).')

# 4. Objetivos
add_heading('4. Objetivos', 1)
add_heading('4.1 Objetivo general', 2)
add_para('Implantar un sistema integral que digitalice la operación del servicio de agua potable en Pampas, mejorando la cobertura, la atención al ciudadano y el control de pérdidas.')
add_heading('4.2 Objetivos específicos', 2)
add_bullet('Digitalizar la programación de viajes de cisterna por sector y turno.')
add_bullet('Registrar la atención por vía con estado (completa/parcial/sin cierre) y fuera de horario.')
add_bullet('Gestionar reclamos con código de seguimiento, SLA y estados.')
add_bullet('Administrar personal por tarea (10 cargos) y cuadrillas de cisterna (chofer/ayudante).')
add_bullet('Registrar lecturas de medidores, generar alertas por umbral y calcular balance sectorial.')
add_bullet('Gestionar cortes de servicio y contingencias con cisterna.')
add_bullet('Integrar almacén/contabilidad con webERP y los indicadores con Power BI.')
add_bullet('Ofrecer un portal público para consulta de reclamos por código.')

# 5. Alcance
add_heading('5. Alcance', 1)
add_heading('5.1 Incluido', 2)
add_para('Los siguientes módulos del SIGRA forman parte del alcance:')
modulos = [
    ('Dashboard de control', 'KPIs de viajes, atenciones, reclamos, cortes y contingencias.'),
    ('Sectores / Zonas / Vías', 'Maestro geográfico del servicio.'),
    ('Infraestructura', 'Puntos de medición, fuentes.'),
    ('Personal', 'Personal por tarea (10 cargos) y estado.'),
    ('Cuadrillas', 'Cuadrillas de cisterna: chofer + ayudantes.'),
    ('Camiones', 'Flota de cisternas y sanitario.'),
    ('Programación', 'Jornadas por fecha, turno, cuadrilla, camión y vías.'),
    ('Viajes', 'Ejecución de viajes (carga, salida, llegada, entrega).'),
    ('Atención por vía', 'Estado de atención y fuera de horario.'),
    ('Reclamos', 'Registro, seguimiento, SLA, estados, derivación.'),
    ('Medidores', 'Padrón, lecturas, validación.'),
    ('Alertas de medición', 'Alertas automáticas por umbral.'),
    ('Balance sectorial', 'Ingreso vs. medido, pérdidas por sector.'),
    ('Decisiones operativas', 'Decisión y acción por sector/periodo.'),
    ('Cortes y contingencias', 'Cortes programados/activos y activación de cisterna.'),
    ('Almacén', 'Inventario sincronizado con webERP.'),
    ('Importador', 'Carga masiva CSV (personal, vías, etc.).'),
    ('Reportes / Indicadores', 'Reportes operativos y tablero.'),
    ('Mapa', 'Visualización geográfica.'),
    ('Calendario', 'Programación en calendario.'),
    ('Auditoría', 'Trazabilidad de cambios.'),
    ('Usuarios y roles', 'Acceso por rol y por sector (RBAC).'),
    ('Parámetros', 'Configuración del sistema.'),
    ('Portal ciudadano', 'Consulta pública de reclamos.'),
    ('Integración webERP', 'Sincronización de almacén/contabilidad.'),
    ('Integración Power BI', 'Data mart para indicadores.'),
]
add_table(['Módulo', 'Descripción'], modulos, widths=[5, 12])

add_heading('5.2 Excluido', 2)
add_bullet('Facturación y cobranza (se gestiona en webERP).')
add_bullet('Gestión de RR.HH. y planillas (fuera de alcance).')
add_bullet('Odoo (deshabilitado en esta versión; queda como trabajo futuro).')
add_bullet('App móvil nativa (se usará portal web responsive).')

# 6. Requerimientos funcionales
add_heading('6. Requerimientos funcionales', 1)
rf = [
    ('RF-01', 'El sistema debe permitir iniciar sesión con usuario y contraseña.'),
    ('RF-02', 'El sistema debe mostrar un tablero con KPI del servicio.'),
    ('RF-03', 'El sistema debe permitir gestionar sectores, zonas y vías.'),
    ('RF-04', 'El sistema debe permitir registrar personal por tarea (10 cargos).'),
    ('RF-05', 'El sistema debe permitir crear cuadrillas solo con chofer y ayudantes.'),
    ('RF-06', 'El sistema debe permitir registrar camiones con capacidad.'),
    ('RF-07', 'El sistema debe permitir programar jornadas por fecha, turno, cuadrilla, camión y vías.'),
    ('RF-08', 'El sistema debe validar cruces de programación (RN-02, RN-23).'),
    ('RF-09', 'El sistema debe registrar viajes con carga, salida, llegada y entrega.'),
    ('RF-10', 'El sistema debe registrar atención por vía (completa/parcial/sin cierre, fuera de horario).'),
    ('RF-11', 'El sistema debe gestionar reclamos con código de seguimiento y SLA.'),
    ('RF-12', 'El sistema debe permitir registrar lecturas de medidores y validarlas.'),
    ('RF-13', 'El sistema debe generar alertas automáticas por umbral de consumo.'),
    ('RF-14', 'El sistema debe calcular el balance sectorial (ingreso vs. medido).'),
    ('RF-15', 'El sistema debe generar decisiones operativas por sector/periodo.'),
    ('RF-16', 'El sistema debe gestionar cortes y contingencias con cisterna.'),
    ('RF-17', 'El sistema debe gestionar inventario sincronizado con webERP.'),
    ('RF-18', 'El sistema debe permitir importar datos masivos por CSV.'),
    ('RF-19', 'El sistema debe generar reportes e indicadores.'),
    ('RF-20', 'El sistema debe mostrar un mapa geográfico.'),
    ('RF-21', 'El sistema debe mostrar la programación en calendario.'),
    ('RF-22', 'El sistema debe registrar auditoría de cambios.'),
    ('RF-23', 'El sistema debe administrar usuarios, roles y permisos.'),
    ('RF-24', 'El sistema debe permitir configurar parámetros.'),
    ('RF-25', 'El sistema debe ofrecer un portal público de consulta de reclamos.'),
]
add_table(['ID', 'Requerimiento'], rf, widths=[2.5, 14.5])

# 7. Requerimientos no funcionales
add_heading('7. Requerimientos no funcionales', 1)
rnf = [
    ('RNF-01', 'Tiempo de respuesta < 3 s para operaciones comunes.'),
    ('RNF-02', 'Disponibilidad 99% en horario laboral.'),
    ('RNF-03', 'Datos respaldados diariamente.'),
    ('RNF-04', 'Acceso por rol y por sector (RBAC).'),
    ('RNF-05', 'Sesión con cierre por inactividad.'),
    ('RNF-06', 'Auditoría de cambios relevantes.'),
    ('RNF-07', 'Zona horaria oficial: America/Lima.'),
    ('RNF-08', 'Interfaz responsive para uso en campo.'),
    ('RNF-09', 'Código en UTF-8.'),
    ('RNF-10', 'Compatibilidad con Chrome, Firefox y Edge.'),
]
add_table(['ID', 'Requerimiento'], rnf, widths=[2.5, 14.5])

# 8. Reglas de negocio
add_heading('8. Reglas de negocio', 1)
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

# 9. Modulos (detalle)
add_heading('9. Descripción de módulos', 1)
moddet = [
    ('Dashboard', 'Tablero con KPI y alertas operativas.'),
    ('Sectores/Zonas/Vías', 'Maestro geográfico; base para programación y balance.'),
    ('Infraestructura', 'Puntos de medición y fuentes; base para el balance.'),
    ('Personal', 'Registro por tarea; filtro por cargo; estado.'),
    ('Cuadrillas', 'Equipos de cisterna; solo chofer/ayudante.'),
    ('Camiones', 'Flota y capacidad.'),
    ('Programación', 'Jornadas con validación de cruces.'),
    ('Viajes', 'Ejecución y control de volumen.'),
    ('Atención por vía', 'Estado y fuera de horario.'),
    ('Reclamos', 'Gestión con SLA y portal público.'),
    ('Medidores', 'Padrón, lecturas y validación.'),
    ('Alertas de medición', 'Alertas por umbral.'),
    ('Balance sectorial', 'Pérdidas por sector.'),
    ('Decisiones operativas', 'Decisión y acción por sector/periodo.'),
    ('Cortes y contingencias', 'Cortes y activación de cisterna.'),
    ('Almacén', 'Inventario y sync webERP.'),
    ('Importador', 'Carga masiva CSV.'),
    ('Reportes/Indicadores', 'Reportes y tablero Power BI.'),
    ('Mapa', 'Visualización geográfica.'),
    ('Calendario', 'Programación en calendario.'),
    ('Auditoría', 'Trazabilidad.'),
    ('Usuarios y roles', 'Acceso y permisos.'),
    ('Parámetros', 'Configuración.'),
    ('Portal ciudadano', 'Consulta de reclamos.'),
]
add_table(['Módulo', 'Descripción'], moddet, widths=[5, 12])

# 10. Cronograma
add_heading('10. Cronograma', 1)
add_para('Duración estimada: 12 semanas. Metodología incremental con entregas por fase.')
crono = [
    ('Fase 1', 'Análisis y requisitos', '1-2', 'Levantamiento de procesos, reglas de negocio, PEI/PETI.', 'Analista'),
    ('Fase 2', 'Diseño', '3', 'Diseño de BD, arquitectura, prototipos de pantallas.', 'Analista/DBA'),
    ('Fase 3', 'Desarrollo core', '4-7', 'Módulos de operación: programación, viajes, atención, reclamos, personal, cuadrillas.', 'Desarrollador'),
    ('Fase 4', 'Medición y balance', '8', 'Medidores, alertas, balance sectorial, decisiones.', 'Desarrollador'),
    ('Fase 5', 'Integraciones', '9', 'webERP (almacén), Power BI (data mart), portal ciudadano.', 'DBA/Desarrollador'),
    ('Fase 6', 'Pruebas', '10', 'Pruebas funcionales, de integración y de aceptación.', 'Tester'),
    ('Fase 7', 'Capacitación y despliegue', '11-12', 'Capacitación a operadores y choferes, puesta en producción.', 'Capacitador'),
]
add_table(['Fase', 'Actividad', 'Semanas', 'Entregable', 'Responsable'], crono, widths=[2, 4, 2, 6.5, 2.5])

# 11. Presupuesto
add_heading('11. Presupuesto estimado', 1)
add_para('Montos en soles peruanos (PEN). Incluye personal y licencias; la infraestructura se asume disponible.')
pres = [
    ('Analista funcional', '1', '160', '5,000', '800,000'),
    ('Desarrollador PHP/MySQL', '1', '480', '4,500', '2,160,000'),
    ('DBA / integración', '1', '120', '5,000', '600,000'),
    ('Tester / QA', '1', '80', '3,500', '280,000'),
    ('Capacitador', '1', '40', '3,500', '140,000'),
    ('Licencia Power BI Pro (5 usuarios, 12 meses)', '5', '—', '—', '1,800'),
    ('Servidor (hosting/VPS 12 meses)', '1', '—', '—', '3,600'),
    ('Total estimado', '', '', '', '3,985,400'),
]
add_table(['Rol / Concepto', 'Cantidad', 'Horas', 'Tarifa (PEN/h)', 'Monto (PEN)'], pres, widths=[6, 2, 2, 3, 3])

# 12. Recursos humanos
add_heading('12. Recursos humanos del proyecto', 1)
add_bullet('Director del proyecto: Jefe de la Unidad de Agua de la EPS.')
add_bullet('Equipo técnico: analista, desarrollador, DBA, tester, capacitador.')
add_bullet('Usuarios clave: operadores, fontaneros, lectoristas, supervisores, choferes y ayudantes.')
add_para('Los usuarios clave participan en la validación de cada iteración y en la capacitación.')

# 13. Riesgos
add_heading('13. Riesgos y mitigación', 1)
riesgos = [
    ('Datos históricos incompletos', 'Media', 'Media', 'Limpieza y carga incremental; validar con usuarios.', 'Analista'),
    ('Resistencia al cambio', 'Media', 'Alta', 'Capacitación por rol y acompañamiento en campo.', 'Capacitador'),
    ('Conectividad en campo', 'Alta', 'Media', 'Operación offline parcial y sincronización posterior.', 'Desarrollador'),
    ('Dependencia de webERP', 'Baja', 'Media', 'Sincronización asíncrona (outbox) y reintentos.', 'DBA'),
    ('Falta de personal para cisternas', 'Media', 'Alta', 'Cuadrillas solo chofer/ayudante; asignación por tarea.', 'Jefe de Agua'),
    ('Cambios en requisitos', 'Alta', 'Media', 'Iteraciones cortas y validación continua con el cliente.', 'Analista'),
]
add_table(['Riesgo', 'Probabilidad', 'Impacto', 'Mitigación', 'Responsable'], riesgos, widths=[4, 2.5, 2, 6, 2.5])

# 14. Entregables
add_heading('14. Entregables', 1)
add_bullet('Código fuente del SIGRA (PHP/MySQL) y base de datos.')
add_bullet('Manual de usuario por rol.')
add_bullet('Manual técnico (instalación, respaldo, integraciones).')
add_bullet('Tablero Power BI conectado al data mart.')
add_bullet('Capacitación a operadores y choferes.')
add_bullet('Acta de aceptación y cierre del proyecto.')
add_bullet('Documentos de proyecto y metodología.')

# 15. Plan de capacitacion
add_heading('19. Plan de capacitación', 1)
add_para('La capacitación se realizará por rol, en sesiones presenciales y con material de apoyo (manual de usuario).')
cap = [
    ('Administrador', 'Gestión de usuarios, roles, parámetros, respaldos.', '4 h'),
    ('Operador', 'Programación, viajes, atención, reclamos.', '8 h'),
    ('Campo', 'Vista de viajes y atención en campo.', '4 h'),
    ('Lectorista', 'Lectura de medidores.', '2 h'),
    ('Chofer/Ayudante', 'Uso básico del sistema en campo.', '2 h'),
]
add_table(['Rol', 'Contenido', 'Duración'], cap, widths=[4, 9, 2.5])

# 16. Plan de pruebas
add_heading('20. Plan de pruebas', 1)
add_para('Las pruebas se realizarán en tres niveles:')
add_bullet('Pruebas unitarias: validación de reglas de negocio (php -l, scripts).')
add_bullet('Pruebas de integración: flujos completos (programación → viaje → atención → reclamo).')
add_bullet('Pruebas de aceptación: validación con el cliente (Jefe de Agua y operadores).')
add_para('Cada defecto se registrará y se corregirá en la misma iteración cuando sea posible.')

# 15b. Analisis detallado del problema
add_heading('15. Análisis detallado del problema', 1)
add_para('A continuación se detallan las causas raíz y los efectos del problema actual.')
add_heading('15.1 Causas raíz', 2)
causas = [
    ('Falta de sistema integral', 'La operación se gestiona con herramientas dispersas (hojas de cálculo, cuadernos).'),
    ('Falta de control de cisternas', 'No se registra qué vías se atendieron, con qué volumen y en qué tiempo.'),
    ('Falta de asignación por tarea', 'No se sabe quién se encarga de cada actividad (fontanero, lectorista, etc.).'),
    ('Falta de medición y balance', 'No se compara el agua ingresada con la medida por sector.'),
    ('Falta de gestión de cortes', 'No se registran cortes programados ni contingencias con cisterna.'),
    ('Falta de integración', 'Almacén y contabilidad (webERP) e indicadores (Power BI) se llevan aparte.'),
]
add_table(['Causa', 'Descripción'], causas, widths=[5, 12])
add_heading('15.2 Efectos', 2)
efectos = [
    ('Racionamiento', 'Los ciudadanos no reciben agua en horario regular.'),
    ('Reclamos sin seguimiento', 'No hay código de seguimiento ni control de plazos.'),
    ('Pérdidas no detectadas', 'No se identifican pérdidas por sector.'),
    ('Insatisfacción ciudadana', 'Quejas y reclamos recurrentes.'),
    ('Decisiones sin datos', 'La gestión se basa en percepción, no en datos.'),
]
add_table(['Efecto', 'Descripción'], efectos, widths=[5, 12])

# 16. Casos de uso
add_heading('16. Casos de uso principales', 1)
cu = [
    ('CU-01', 'Iniciar sesión', 'Usuario', 'Acceder al sistema con credenciales.'),
    ('CU-02', 'Registrar personal', 'Operador', 'Registrar personal por tarea.'),
    ('CU-03', 'Crear cuadrilla', 'Operador', 'Crear cuadrilla con chofer y ayudantes.'),
    ('CU-04', 'Programar jornada', 'Operador', 'Programar cisterna por fecha, turno, vías.'),
    ('CU-05', 'Registrar viaje', 'Operador/Campo', 'Registrar carga, salida, llegada, entrega.'),
    ('CU-06', 'Registrar atención', 'Operador/Campo', 'Marcar vía como completa/parcial/sin cierre.'),
    ('CU-07', 'Registrar reclamo', 'Operador/Portal', 'Registrar reclamo con código de seguimiento.'),
    ('CU-08', 'Registrar lectura', 'Lectorista', 'Registrar y validar lectura de medidor.'),
    ('CU-09', 'Consultar balance', 'Jefe de Agua', 'Ver pérdidas por sector.'),
    ('CU-10', 'Gestionar corte', 'Operador', 'Registrar corte y activar contingencia.'),
]
add_table(['ID', 'Caso de uso', 'Actor', 'Descripción'], cu, widths=[2, 4, 3, 8])

# 17. Glosario
add_heading('17. Glosario', 1)
glos = [
    ('Cisterna', 'Camión tanque que reparte agua.'),
    ('Cuadrilla', 'Equipo de chofer y ayudantes de una cisterna.'),
    ('SLA', 'Plazo máximo para atender un reclamo.'),
    ('Balance sectorial', 'Comparación entre agua ingresada y agua medida en un sector.'),
    ('Contingencia', 'Activación de cisterna ante un corte o déficit.'),
    ('EPS', 'Entidad Prestadora de Servicios de Saneamiento.'),
    ('PEI', 'Plan Estratégico Institucional.'),
    ('PETI', 'Plan Estratégico de Tecnologías de la Información.'),
    ('RBAC', 'Control de acceso basado en roles.'),
    ('ETL', 'Extracción, transformación y carga de datos.'),
]
add_table(['Término', 'Significado'], glos, widths=[4, 13])

# 18. Anexos
add_heading('18. Anexos', 1)
add_heading('18.1 Anexo A — Tablas principales de la BD', 2)
anexo = [
    ('usuario, rol, permiso', 'Autenticación y permisos.'),
    ('sector, zona, via', 'Maestro geográfico.'),
    ('personal_campo, cuadrilla', 'Personal y cuadrillas.'),
    ('camion', 'Flota de cisternas.'),
    ('programacion, programacion_via', 'Jornadas de reparto.'),
    ('viaje, atencion_via', 'Ejecución y atención.'),
    ('reclamo', 'Reclamos ciudadanos.'),
    ('medidor, lectura_medidor', 'Medición.'),
    ('alerta_medicion, umbral_alerta', 'Alertas por umbral.'),
    ('balance_sector, decision_operativa', 'Balance y decisiones.'),
    ('corte_servicio, corte_sector', 'Cortes y contingencias.'),
    ('auditoria, auditoria_evento', 'Trazabilidad.'),
    ('parametro', 'Configuración.'),
]
add_table(['Tablas', 'Descripción'], anexo, widths=[6, 11])
add_heading('18.2 Anexo B — Módulos y rutas', 2)
anexo2 = [
    ('Dashboard', 'index.php'),
    ('Personal', 'modules/personal/index.php'),
    ('Cuadrillas', 'modules/cuadrillas/index.php'),
    ('Programación', 'modules/programacion/'),
    ('Reclamos', 'modules/reclamos/index.php'),
    ('Medidores', 'modules/medidores/index.php'),
    ('Balance', 'modules/balance/index.php'),
    ('Cortes', 'modules/cortes/index.php'),
    ('Portal', 'portal/index.php'),
]
add_table(['Módulo', 'Ruta'], anexo2, widths=[5, 12])

# 19b. Analisis ampliado del problema
add_heading('19. Análisis ampliado del problema', 1)
add_para('El servicio de agua potable en Pampas presenta deficiencias operativas que afectan la calidad del servicio y la satisfacción del ciudadano. A continuación se detallan los problemas identificados, sus causas y sus efectos.')
add_heading('19.1 Problemas identificados', 2)
probs = [
    ('P-01', 'Racionamiento y horarios irregulares', 'Los ciudadanos no reciben agua en horario regular, lo que genera incertidumbre y quejas.'),
    ('P-02', 'Falta de control de cisternas', 'No se registra qué vías se atendieron, con qué volumen y en qué tiempo.'),
    ('P-03', 'Reclamos sin seguimiento', 'No hay código de seguimiento ni control de plazos (SLA).'),
    ('P-04', 'Pérdidas no detectadas', 'No se compara el agua ingresada con la medida por sector.'),
    ('P-05', 'Cortes sin gestión', 'No se registran cortes programados ni contingencias con cisterna.'),
    ('P-06', 'Personal sin asignación por tarea', 'No se sabe quién se encarga de cada actividad (fontanero, lectorista, etc.).'),
    ('P-07', 'Integración manual', 'Almacén y contabilidad (webERP) e indicadores (Power BI) se llevan aparte.'),
    ('P-08', 'Falta de trazabilidad', 'No se registra quién hizo qué y cuándo.'),
]
add_table(['ID', 'Problema', 'Descripción'], probs, widths=[2, 5, 10])
add_heading('19.2 Causas raíz', 2)
causas = [
    ('C-01', 'Falta de sistema integral', 'La operación se gestiona con herramientas dispersas (hojas de cálculo, cuadernos).'),
    ('C-02', 'Falta de control de cisternas', 'No se registra qué vías se atendieron, con qué volumen y en qué tiempo.'),
    ('C-03', 'Falta de asignación por tarea', 'No se sabe quién se encarga de cada actividad.'),
    ('C-04', 'Falta de medición y balance', 'No se compara el agua ingresada con la medida por sector.'),
    ('C-05', 'Falta de gestión de cortes', 'No se registran cortes programados ni contingencias con cisterna.'),
    ('C-06', 'Falta de integración', 'Almacén y contabilidad (webERP) e indicadores (Power BI) se llevan aparte.'),
    ('C-07', 'Falta de capacitación', 'El personal no cuenta con herramientas ni capacitación adecuada.'),
]
add_table(['ID', 'Causa', 'Descripción'], causas, widths=[2, 5, 10])
add_heading('19.3 Efectos', 2)
efectos = [
    ('E-01', 'Racionamiento', 'Los ciudadanos no reciben agua en horario regular.'),
    ('E-02', 'Reclamos sin seguimiento', 'No hay código de seguimiento ni control de plazos.'),
    ('E-03', 'Pérdidas no detectadas', 'No se identifican pérdidas por sector.'),
    ('E-04', 'Insatisfacción ciudadana', 'Quejas y reclamos recurrentes.'),
    ('E-05', 'Decisiones sin datos', 'La gestión se basa en percepción, no en datos.'),
    ('E-06', 'Ineficiencia operativa', 'Duplicación de esfuerzos y pérdida de tiempo.'),
]
add_table(['ID', 'Efecto', 'Descripción'], efectos, widths=[2, 5, 10])

# 20. Requerimientos detallados por modulo
add_heading('20. Requerimientos detallados por módulo', 1)
add_para('A continuación se detallan los requerimientos funcionales por módulo, con mayor nivel de detalle.')
rfmod = [
    ('Dashboard', 'RF-01', 'Mostrar KPI de viajes, atenciones, reclamos, cortes y contingencias.'),
    ('Dashboard', 'RF-02', 'Mostrar alertas operativas (fuera de horario, pendientes).'),
    ('Sectores', 'RF-03', 'Crear, editar y eliminar sectores.'),
    ('Sectores', 'RF-04', 'Asignar vías a sectores.'),
    ('Personal', 'RF-05', 'Registrar personal por tarea (10 cargos).'),
    ('Personal', 'RF-06', 'Filtrar personal por cargo.'),
    ('Cuadrillas', 'RF-07', 'Crear cuadrillas con chofer y ayudantes.'),
    ('Cuadrillas', 'RF-08', 'Validar que solo se asignen choferes y ayudantes.'),
    ('Camiones', 'RF-09', 'Registrar camiones con capacidad.'),
    ('Programación', 'RF-10', 'Programar jornadas por fecha, turno, cuadrilla, camión y vías.'),
    ('Programación', 'RF-11', 'Validar cruces de programación (RN-02, RN-23).'),
    ('Viajes', 'RF-12', 'Registrar carga, salida, llegada y entrega.'),
    ('Atención', 'RF-13', 'Registrar atención por vía (completa/parcial/sin cierre).'),
    ('Atención', 'RF-14', 'Marcar atención fuera de horario.'),
    ('Reclamos', 'RF-15', 'Registrar reclamo con código de seguimiento.'),
    ('Reclamos', 'RF-16', 'Gestionar estados y SLA.'),
    ('Reclamos', 'RF-17', 'Exigir acción y responsable al cerrar.'),
    ('Medidores', 'RF-18', 'Registrar padrón de medidores.'),
    ('Medidores', 'RF-19', 'Registrar y validar lecturas.'),
    ('Alertas', 'RF-20', 'Generar alertas por umbral de consumo.'),
    ('Balance', 'RF-21', 'Calcular balance sectorial (ingreso vs. medido).'),
    ('Decisiones', 'RF-22', 'Generar decisiones operativas por sector/periodo.'),
    ('Cortes', 'RF-23', 'Gestionar cortes y contingencias con cisterna.'),
    ('Almacén', 'RF-24', 'Gestionar inventario sincronizado con webERP.'),
    ('Importador', 'RF-25', 'Importar datos masivos por CSV.'),
    ('Reportes', 'RF-26', 'Generar reportes operativos.'),
    ('Indicadores', 'RF-27', 'Conectar con Power BI (data mart).'),
    ('Mapa', 'RF-28', 'Visualizar sectores y vías en mapa.'),
    ('Calendario', 'RF-29', 'Mostrar programación en calendario.'),
    ('Auditoría', 'RF-30', 'Registrar trazabilidad de cambios.'),
    ('Usuarios', 'RF-31', 'Administrar usuarios, roles y permisos.'),
    ('Parámetros', 'RF-32', 'Configurar parámetros del sistema.'),
    ('Portal', 'RF-33', 'Consultar reclamo por código (público).'),
]
add_table(['Módulo', 'ID', 'Requerimiento'], rfmod, widths=[3, 2, 12])

# 21. Diseno de la base de datos
add_heading('21. Diseño de la base de datos', 1)
add_para('La base de datos sigra_integral_db se diseñó para soportar la operación del servicio. A continuación se describen las tablas principales con sus campos clave.')
dbtablas = [
    ('usuario', 'id_usuario, username, password_hash, id_rol, estado, sesion_token, debe_cambiar_clave.'),
    ('rol', 'id_rol, nombre_rol.'),
    ('permiso', 'id_permiso, modulo, accion.'),
    ('rol_permiso', 'id_rol, id_permiso.'),
    ('usuario_sector', 'id_usuario, id_sector.'),
    ('sector', 'id_sector, nombre_sector, estado.'),
    ('zona', 'id_zona, nombre_zona, id_sector.'),
    ('via', 'id_via, nombre_via, tipo_via, id_sector, id_zona.'),
    ('personal_campo', 'id_personal, nombres, apellidos, dni, telefono, cargo_habitual, estado.'),
    ('cuadrilla', 'id_cuadrilla, nombre, estado.'),
    ('cuadrilla_miembro', 'id_cuadrilla, id_personal, rol_en_cuadrilla.'),
    ('conductor', 'id_conductor, nombres, apellidos, dni, licencia, estado.'),
    ('camion', 'id_camion, placa, capacidad_litros, estado.'),
    ('programacion', 'id_programacion, fecha_programacion, turno, id_cuadrilla, id_camion, estado.'),
    ('programacion_via', 'id_programacion, id_via.'),
    ('viaje', 'id_viaje, id_programacion, volumen_cargado, volumen_entregado, hora_salida, hora_llegada, estado.'),
    ('atencion_via', 'id_atencion, id_programacion_via, id_viaje, estado, fuera_de_horario, fecha_atencion.'),
    ('reclamo', 'id_reclamo, codigo_seguimiento, fecha_reclamo, descripcion, prioridad, estado, id_via, id_ciudadano.'),
    ('medidor', 'id_medidor, numero_serie, id_suministro, estado.'),
    ('lectura_medidor', 'id_lectura, id_medidor, fecha_lectura, lectura, consumo_m3, estado_validacion.'),
    ('umbral_alerta', 'id_umbral, tipo, nombre, valor_min, valor_max, severidad, activo.'),
    ('alerta_medicion', 'id_alerta, fecha, tipo, severidad, estado, id_sector, mensaje, id_medidor.'),
    ('balance_sector', 'periodo, id_sector, volumen_ingresado_m3, volumen_medido_m3, perdida_m3, perdida_pct.'),
    ('decision_operativa', 'periodo, id_sector, decision, accion, prioridad, perdida_pct, volumen_perdido_m3.'),
    ('corte_servicio', 'id_corte, tipo, motivo, fecha_inicio, fecha_fin, estado, activa_cisterna.'),
    ('corte_sector', 'id_corte, id_sector.'),
    ('auditoria', 'id_auditoria, tabla, id_registro, accion, datos_anteriores, datos_nuevos, id_usuario, fecha.'),
    ('auditoria_evento', 'id_evento, id_usuario, modulo, accion, entidad, id_entidad, detalle, fecha.'),
    ('parametro', 'id_parametro, clave, valor.'),
    ('portal_intento', 'id_intento, ip, accion, fecha_hora.'),
]
add_table(['Tabla', 'Campos clave'], dbtablas, widths=[5, 12])

# 22. Arquitectura detallada
add_heading('22. Arquitectura detallada', 1)
add_para('El SIGRA sigue una arquitectura monolítica en tres capas:')
add_bullet('Capa de presentación: páginas PHP con HTML, Tailwind CSS y JavaScript (assets/).')
add_bullet('Capa de lógica: funciones en includes/functions.php y controladores en modules/.')
add_bullet('Capa de datos: MySQL/MariaDB (sigra_integral_db).')
add_para('Flujo de una petición:')
add_number('El navegador solicita una página PHP.')
add_number('La página incluye functions.php, que verifica la sesión (requireLogin).')
add_number('Se ejecuta la lógica del módulo y se consultan los datos (getDB).')
add_number('Se devuelve HTML al navegador.')
add_para('Las integraciones se realizan mediante:')
add_bullet('webERP: base miempresa, sincronización de almacén/contabilidad (includes/weberp/sync.php).')
add_bullet('Power BI: data mart sigra_dw, ETL de atenciones y otros indicadores.')

# 23. Plan de pruebas detallado
add_heading('23. Plan de pruebas detallado', 1)
add_para('Las pruebas se realizarán en tres niveles:')
add_bullet('Pruebas unitarias: validación de reglas de negocio (php -l, scripts).')
add_bullet('Pruebas de integración: flujos completos (programación → viaje → atención → reclamo).')
add_bullet('Pruebas de aceptación: validación con el cliente (Jefe de Agua y operadores).')
add_para('Casos de prueba principales:')
pt = [
    ('CP-01', 'Login con credenciales válidas.', 'Acceso concedido.'),
    ('CP-02', 'Login con credenciales inválidas.', 'Acceso denegado.'),
    ('CP-03', 'Crear sector.', 'Sector creado.'),
    ('CP-04', 'Registrar personal por tarea.', 'Personal registrado.'),
    ('CP-05', 'Crear cuadrilla con chofer y ayudante.', 'Cuadrilla creada.'),
    ('CP-06', 'Intentar agregar fontanero a cuadrilla.', 'Rechazado.'),
    ('CP-07', 'Programar jornada sin cruces.', 'Programación creada.'),
    ('CP-08', 'Programar misma cuadrilla dos veces.', 'Cruce detectado.'),
    ('CP-09', 'Registrar reclamo.', 'Código generado.'),
    ('CP-10', 'Cerrar reclamo sin acción.', 'Rechazado (RN-04).'),
    ('CP-11', 'Registrar lectura y validar.', 'Alerta generada si supera umbral.'),
    ('CP-12', 'Calcular balance sectorial.', 'Pérdida calculada.'),
    ('CP-13', 'Generar decisión operativa.', 'Decisión generada.'),
    ('CP-14', 'Gestionar corte y contingencia.', 'Corte registrado.'),
    ('CP-15', 'Importar CSV de personal.', 'Datos importados.'),
    ('CP-16', 'Consultar reclamo en portal.', 'Estado mostrado.'),
]
add_table(['ID', 'Caso de prueba', 'Resultado esperado'], pt, widths=[2, 9, 6])

# 24. Plan de capacitacion detallado
add_heading('24. Plan de capacitación detallado', 1)
add_para('La capacitación se realizará por rol, en sesiones presenciales y con material de apoyo (manual de usuario).')
cap = [
    ('Administrador', 'Gestión de usuarios, roles, parámetros, respaldos.', '4 h', 'Sesión 1: usuarios y roles; Sesión 2: parámetros y respaldos.'),
    ('Operador', 'Programación, viajes, atención, reclamos.', '8 h', 'Sesión 1: programación y viajes; Sesión 2: atención y reclamos; Sesión 3: práctica.'),
    ('Campo', 'Vista de viajes y atención en campo.', '4 h', 'Sesión 1: uso en campo; Sesión 2: práctica.'),
    ('Lectorista', 'Lectura de medidores.', '2 h', 'Sesión 1: registro y validación.'),
    ('Chofer/Ayudante', 'Uso básico del sistema en campo.', '2 h', 'Sesión 1: consulta de programación.'),
    ('Jefe de Agua', 'Supervisión y reportes.', '4 h', 'Sesión 1: tablero y reportes; Sesión 2: balance y decisiones.'),
]
add_table(['Rol', 'Contenido', 'Duración', 'Agenda'], cap, widths=[3, 5, 2, 7])

# 25. Gestion de cambios
add_heading('25. Gestión de cambios', 1)
add_para('Los cambios en los requisitos se gestionarán mediante iteraciones cortas. Cada cambio se evalúa por el cliente (Jefe de Agua) y se prioriza en la siguiente iteración. Los cambios significativos se documentan en el acta de reunión.')
add_bullet('Solicitud de cambio por el cliente.')
add_bullet('Evaluación de impacto (tiempo, costo, alcance).')
add_bullet('Aprobación por el director del proyecto.')
add_bullet('Implementación en la siguiente iteración.')
add_bullet('Validación con el cliente.')

# 26. Comunicacion del proyecto
add_heading('26. Comunicación del proyecto', 1)
add_para('La comunicación se realizará mediante reuniones semanales con el cliente y reportes de avance por iteración. Los canales son: reuniones presenciales, correo electrónico y el sistema de auditoría del SIGRA.')
add_bullet('Reunión semanal de avance (viernes).')
add_bullet('Reporte de avance por iteración.')
add_bullet('Validación de entregables con el cliente.')
add_bullet('Acta de reunión con acuerdos y cambios.')

# 27. Glosario
add_heading('27. Glosario', 1)
glos = [
    ('Cisterna', 'Camión tanque que reparte agua.'),
    ('Cuadrilla', 'Equipo de chofer y ayudantes de una cisterna.'),
    ('SLA', 'Plazo máximo para atender un reclamo.'),
    ('Balance sectorial', 'Comparación entre agua ingresada y agua medida en un sector.'),
    ('Contingencia', 'Activación de cisterna ante un corte o déficit.'),
    ('EPS', 'Entidad Prestadora de Servicios de Saneamiento.'),
    ('PEI', 'Plan Estratégico Institucional.'),
    ('PETI', 'Plan Estratégico de Tecnologías de la Información.'),
    ('RBAC', 'Control de acceso basado en roles.'),
    ('ETL', 'Extracción, transformación y carga de datos.'),
    ('PTAP', 'Planta de Tratamiento de Agua Potable.'),
    ('KPI', 'Indicador clave de desempeño.'),
]
add_table(['Término', 'Significado'], glos, widths=[4, 13])

# 28. Anexos
add_heading('28. Anexos', 1)
add_heading('28.1 Anexo A — Tablas principales de la BD', 2)
anexo = [
    ('usuario, rol, permiso', 'Autenticación y permisos.'),
    ('sector, zona, via', 'Maestro geográfico.'),
    ('personal_campo, cuadrilla', 'Personal y cuadrillas.'),
    ('camion', 'Flota de cisternas.'),
    ('programacion, programacion_via', 'Jornadas de reparto.'),
    ('viaje, atencion_via', 'Ejecución y atención.'),
    ('reclamo', 'Reclamos ciudadanos.'),
    ('medidor, lectura_medidor', 'Medición.'),
    ('alerta_medicion, umbral_alerta', 'Alertas por umbral.'),
    ('balance_sector, decision_operativa', 'Balance y decisiones.'),
    ('corte_servicio, corte_sector', 'Cortes y contingencias.'),
    ('auditoria, auditoria_evento', 'Trazabilidad.'),
    ('parametro', 'Configuración.'),
]
add_table(['Tablas', 'Descripción'], anexo, widths=[6, 11])
add_heading('28.2 Anexo B — Módulos y rutas', 2)
anexo2 = [
    ('Dashboard', 'index.php'),
    ('Personal', 'modules/personal/index.php'),
    ('Cuadrillas', 'modules/cuadrillas/index.php'),
    ('Programación', 'modules/programacion/'),
    ('Reclamos', 'modules/reclamos/index.php'),
    ('Medidores', 'modules/medidores/index.php'),
    ('Balance', 'modules/balance/index.php'),
    ('Cortes', 'modules/cortes/index.php'),
    ('Portal', 'portal/index.php'),
]
add_table(['Módulo', 'Ruta'], anexo2, widths=[5, 12])
add_heading('28.3 Anexo C — Matriz de trazabilidad (requisito → módulo)', 2)
mat = [
    ('RF-05', 'Personal'),
    ('RF-07', 'Cuadrillas'),
    ('RF-10', 'Programación'),
    ('RF-15', 'Reclamos'),
    ('RF-19', 'Medidores'),
    ('RF-21', 'Balance'),
    ('RF-23', 'Cortes'),
    ('RF-24', 'Almacén'),
    ('RF-25', 'Importador'),
    ('RF-33', 'Portal'),
]
add_table(['Requisito', 'Módulo'], mat, widths=[4, 13])

# 29. Aprobación
add_heading('29. Aprobación', 1)
aprob = [
    ('Director de la EPS', '', '', ''),
    ('Jefe de la Unidad de Agua', '', '', ''),
    ('Responsable de TI', '', '', ''),
]
add_table(['Rol', 'Nombre', 'Firma', 'Fecha'], aprob, widths=[6, 5, 4, 2])

doc.save('C:/xampp/htdocs/sigra_integral/docs/Proyecto_SIGRA_Pampas.docx')
print('DOCX proyecto generado.')