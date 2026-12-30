# -*- coding: utf-8 -*-
"""Genera el documento XP (15-20 paginas)."""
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
r = title.add_run('METODOLOGÍA EXTREME PROGRAMMING (XP) APLICADA AL PROYECTO SIGRA')
r.bold = True; r.font.size = Pt(16); r.font.color.rgb = RGBColor(0x1F,0x3B,0x73)
title.paragraph_format.space_after = Pt(4)
sub = doc.add_paragraph(); sub.alignment = WD_ALIGN_PARAGRAPH.CENTER
r = sub.add_run('Sistema Integral de Gestión del Servicio de Agua Potable — EPS Pampas (Tayacaja, Huancavelica)')
r.font.size = Pt(12); r.italic = True
sub.paragraph_format.space_after = Pt(12)

meta = [
    ('Código del proyecto', 'SIGRA-PAMPAS-2026'),
    ('Versión', '1.0'),
    ('Fecha', '29 de diciembre de 2026'),
    ('Metodología', 'Extreme Programming (XP)'),
    ('Equipo', 'Cliente (EPS), programadores, tester, coach'),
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
add_para('Extreme Programming (XP) es una metodología ágil centrada en la calidad del software y en la respuesta rápida al cambio. Se eligió para el proyecto SIGRA porque el servicio de agua potable de Pampas presenta problemas variables (racionamiento, cortes, reclamos) y los requisitos evolucionan con la operación real. XP permite entregar valor en iteraciones cortas y ajustar el sistema con el cliente (la EPS).')
add_para('Este documento describe cómo se aplicó XP en el proyecto SIGRA: valores, prácticas, roles, historias de usuario, planificación por iteraciones, desarrollo, pruebas, retroalimentación y lecciones aprendidas.')

# 2. Valores
add_heading('2. Valores de XP y su aplicación en SIGRA', 1)
valores = [
    ('Comunicación', 'Reuniones cortas con el Jefe de la Unidad de Agua y operadores; el cliente está disponible para aclarar reglas de negocio (RN-02, RN-04, RN-23).'),
    ('Simplicidad', 'Se implementa solo lo necesario para la operación diaria; se evita complejidad innecesaria (sin app móvil nativa, sin Odoo en esta versión).'),
    ('Retroalimentación', 'Pruebas funcionales y revisión del sistema con usuarios reales; corrección de defectos en la misma iteración.'),
    ('Coraje', 'Se refactoriza el código cuando una regla de negocio cambia (p. ej., personal por tarea además de cuadrillas).'),
    ('Respeto', 'El equipo respeta el tiempo del cliente y los roles del personal de campo.'),
]
add_table(['Valor', 'Aplicación en SIGRA'], valores, widths=[4, 13])
add_para('Estos valores guiaron todas las decisiones del proyecto y permitieron mantener el foco en la entrega de valor al cliente.')

# 3. Practicas
add_heading('3. Prácticas de XP aplicadas', 1)
prac = [
    ('Historias de usuario', 'Los requisitos se expresan como historias breves (p. ej., "Como operador quiero programar una cisterna por sector y turno").'),
    ('Planificación por iteraciones', 'El trabajo se divide en iteraciones de 1 a 2 semanas con entregables verificables.'),
    ('Entregas pequeñas', 'Cada iteración entrega módulos funcionales (personal, cuadrillas, OT, reclamos).'),
    ('Diseño simple', 'Se mantiene un diseño directo sobre PHP/MySQL; se refactoriza solo cuando es necesario.'),
    ('Pruebas (TDD)', 'Se validan las reglas de negocio con pruebas manuales y scripts; los cambios se verifican con php -l y recorridos HTTP.'),
    ('Refactorización', 'Se mejora el código sin cambiar su comportamiento (p. ej., helpers cargosPersonal, cargoPersonalLabel).'),
    ('Integración continua', 'Los cambios se integran frecuentemente; se verifica que no rompan el sistema.'),
    ('Código colectivo', 'Todo el equipo puede modificar cualquier módulo; no hay "dueños" de código.'),
    ('Estándares de código', 'Uso de funciones comunes (sanitize, setFlash, auditLog) y convenciones de nombres.'),
    ('Metáfora', 'El sistema se describe como "la operación diaria del servicio de agua": programación, viajes, atención, reclamos.'),
    ('Cliente en sitio', 'El Jefe de la Unidad de Agua participa en la definición y validación.'),
    ('Semana de 40 horas', 'Se evita el trabajo excesivo para mantener la calidad.'),
]
add_table(['Práctica XP', 'Aplicación en SIGRA'], prac, widths=[4.5, 12.5])

# 4. Roles
add_heading('4. Roles del equipo XP', 1)
roles = [
    ('Cliente', 'Jefe de la Unidad de Agua de la EPS; define prioridades y valida entregas.'),
    ('Programador', 'Desarrolla los módulos en PHP/MySQL.'),
    ('Tester', 'Verifica las reglas de negocio y los flujos de usuario.'),
    ('Coach', 'Guía el proceso XP y resuelve bloqueos.'),
    ('Tracker', 'Controla el avance por iteración y el tiempo.'),
]
add_table(['Rol', 'Responsabilidad'], roles, widths=[4, 13])
add_para('El cliente participó activamente en cada iteración, validando las funcionalidades y ajustando prioridades.')

# 5. Historias de usuario
add_heading('5. Historias de usuario', 1)
add_para('Las historias de usuario se redactaron en formato "Como [rol] quiero [acción] para [beneficio]". A continuación se listan las principales:')
hist = [
    ('HU-01', 'Como operador quiero registrar personal por tarea para saber quién se encarga de cada actividad.'),
    ('HU-02', 'Como supervisor quiero crear cuadrillas solo con chofer y ayudantes para evitar mezclar roles.'),
    ('HU-03', 'Como operador quiero programar una cisterna por sector y turno sin cruces de cuadrilla o camión.'),
    ('HU-04', 'Como ciudadano quiero consultar mi reclamo por código de seguimiento.'),
    ('HU-05', 'Como jefe de agua quiero ver el balance de pérdidas por sector para decidir intervenciones.'),
    ('HU-06', 'Como operador quiero registrar lecturas de medidores y recibir alertas por consumo anómalo.'),
    ('HU-07', 'Como operador quiero gestionar cortes y activar contingencia con cisterna.'),
    ('HU-08', 'Como almacenero quiero sincronizar el inventario con webERP.'),
    ('HU-09', 'Como operador quiero importar datos masivos por CSV.'),
    ('HU-10', 'Como consulta quiero ver reportes e indicadores.'),
    ('HU-11', 'Como administrador quiero gestionar usuarios, roles y permisos.'),
    ('HU-12', 'Como operador quiero registrar atención por vía con estado y fuera de horario.'),
]
add_table(['ID', 'Historia de usuario'], hist, widths=[2.5, 14.5])

# 6. Iteraciones
add_heading('6. Planificación por iteraciones', 1)
add_para('Cada iteración entrega un conjunto de historias probadas. El alcance de cada iteración se acuerda con el cliente al inicio.')
itera = [
    ('Iteración 1', '1-2', 'Análisis, modelo de datos, maestros (sectores, vías, personal).'),
    ('Iteración 2', '3-4', 'Cuadrillas, camiones, programación de viajes.'),
    ('Iteración 3', '5-6', 'Viajes, atención por vía, reclamos con SLA.'),
    ('Iteración 4', '7-8', 'Medidores, alertas, balance sectorial, decisiones.'),
    ('Iteración 5', '9-10', 'Cortes y contingencias, almacén, importador.'),
    ('Iteración 6', '11-12', 'Reportes, indicadores, portal ciudadano, integraciones, capacitación.'),
]
add_table(['Iteración', 'Semanas', 'Entregable'], itera, widths=[3, 2.5, 11.5])

# 7. Desarrollo y calidad
add_heading('7. Desarrollo y calidad', 1)
add_bullet('Se escribe primero la prueba o el criterio de aceptación, luego el código (TDD).')
add_bullet('Las reglas de negocio se validan en el servidor (PHP) y no solo en la interfaz.')
add_bullet('Cada cambio se verifica con php -l y un recorrido HTTP antes de integrarlo.')
add_bullet('Se refactoriza cuando aparece código duplicado (p. ej., helpers de cargos).')
add_bullet('Los cambios se integran con frecuencia para detectar problemas pronto.')
add_bullet('Se mantiene un estándar de código: funciones comunes, convenciones de nombres, UTF-8.')
add_para('Estas prácticas permitieron mantener la calidad del código y reducir defectos.')

# 8. Pruebas
add_heading('8. Pruebas', 1)
add_para('Las pruebas se realizaron en tres niveles:')
add_bullet('Pruebas unitarias: validación de reglas de negocio (php -l, scripts de prueba).')
add_bullet('Pruebas de integración: flujos completos (programación → viaje → atención → reclamo).')
add_bullet('Pruebas de aceptación: validación con el cliente (Jefe de Agua y operadores).')
add_para('Cada defecto se registró y se corrigió en la misma iteración cuando fue posible.')

# 9. Retroalimentacion
add_heading('9. Retroalimentación y métricas', 1)
add_bullet('Revisión del sistema con el cliente al final de cada iteración.')
add_bullet('Corrección de defectos en la misma iteración cuando es posible.')
add_bullet('Métricas: número de historias completadas, defectos encontrados, tiempo de respuesta a reclamos (SLA).')
add_bullet('Ajuste de prioridades según la operación real (racionamiento, cortes).')
add_para('La retroalimentación continua permitió ajustar el sistema a la operación real.')

# 10. Lecciones aprendidas
add_heading('10. Lecciones aprendidas', 1)
add_bullet('La participación del cliente en sitio acelera la clarificación de reglas de negocio.')
add_bullet('Las iteraciones cortas permiten corregir el rumbo sin grandes costos.')
add_bullet('La refactorización continua mantiene el código mantenible.')
add_bullet('Las pruebas manuales y scripts son suficientes para un equipo pequeño; se recomienda automatizar más adelante.')
add_bullet('La integración con webERP y Power BI se dejó para una iteración dedicada para no bloquear el core.')
add_bullet('La ampliación del personal por tarea (además de cuadrillas) respondió a una necesidad real detectada en la operación.')

# 11. Comparacion con otras metodologias
add_heading('11. Comparación con otras metodologías', 1)
add_para('Se consideraron otras metodologías ágiles (Scrum, Kanban) y tradicionales (cascada). Se eligió XP por su enfoque en la calidad del código y la participación del cliente. La siguiente tabla resume la comparación:')
comp = [
    ('Cascada', 'Rígida, poca flexibilidad.', 'No adecuada para requisitos cambiantes.'),
    ('Scrum', 'Iteraciones y roles definidos.', 'Menos énfasis en prácticas técnicas.'),
    ('Kanban', 'Flujo continuo.', 'Menos estructura para equipos pequeños.'),
    ('XP', 'Prácticas técnicas + cliente en sitio.', 'Elegida para SIGRA.'),
]
add_table(['Metodología', 'Característica', 'Decisión'], comp, widths=[4, 7, 6])

# 12. Anexos
add_heading('16. Anexos', 1)
add_heading('12.1 Anexo A — Reglas de negocio aplicadas', 2)
rn = [
    ('RN-02', 'Una vía no puede estar programada dos veces en la misma fecha y turno.'),
    ('RN-04', 'Para atender o cerrar un reclamo se exige acción realizada y responsable.'),
    ('RN-17', 'Los reclamos tienen SLA por prioridad.'),
    ('RN-23', 'Una cuadrilla o camión no puede tener dos programaciones en la misma fecha y turno.'),
    ('RN-32', 'El código de seguimiento de reclamo es aleatorio de 8 caracteres.'),
    ('RN-P1', 'Solo se pueden asignar choferes y ayudantes a una cuadrilla.'),
]
add_table(['ID', 'Regla'], rn, widths=[2.5, 14.5])
add_heading('12.2 Anexo B — Módulos entregados por iteración', 2)
modit = [
    ('Iteración 1', 'Sectores, zonas, vías, personal.'),
    ('Iteración 2', 'Cuadrillas, camiones, programación.'),
    ('Iteración 3', 'Viajes, atención, reclamos.'),
    ('Iteración 4', 'Medidores, alertas, balance, decisiones.'),
    ('Iteración 5', 'Cortes, almacén, importador.'),
    ('Iteración 6', 'Reportes, indicadores, portal, integraciones.'),
]
add_table(['Iteración', 'Módulos'], modit, widths=[4, 13])

# 12b. Ejemplos de historias por modulo
add_heading('12. Ejemplos de historias de usuario por módulo', 1)
hum = [
    ('Personal', 'Como operador quiero registrar personal por tarea para asignar responsables.'),
    ('Cuadrillas', 'Como supervisor quiero crear cuadrillas solo con chofer y ayudantes.'),
    ('Programación', 'Como operador quiero programar una cisterna por sector y turno sin cruces.'),
    ('Reclamos', 'Como ciudadano quiero consultar mi reclamo por código.'),
    ('Medidores', 'Como lectorista quiero registrar lecturas y validarlas.'),
    ('Balance', 'Como jefe de agua quiero ver pérdidas por sector.'),
    ('Cortes', 'Como operador quiero gestionar cortes y activar contingencia.'),
    ('Almacén', 'Como almacenero quiero sincronizar el inventario con webERP.'),
]
add_table(['Módulo', 'Historia de usuario'], hum, widths=[4, 13])

# 12c. Plan de pruebas por iteracion
add_heading('13. Plan de pruebas por iteración', 1)
pt = [
    ('Iteración 1', 'Pruebas de maestros y personal.'),
    ('Iteración 2', 'Pruebas de cuadrillas y programación.'),
    ('Iteración 3', 'Pruebas de viajes, atención y reclamos.'),
    ('Iteración 4', 'Pruebas de medidores, alertas y balance.'),
    ('Iteración 5', 'Pruebas de cortes, almacén e importador.'),
    ('Iteración 6', 'Pruebas de reportes, portal e integraciones.'),
]
add_table(['Iteración', 'Pruebas'], pt, widths=[4, 13])

# 12d. Metricas de calidad
add_heading('14. Métricas de calidad', 1)
add_bullet('Número de historias completadas por iteración.')
add_bullet('Número de defectos encontrados y corregidos.')
add_bullet('Tiempo de respuesta a reclamos (SLA).')
add_bullet('Porcentaje de vías completas.')
add_bullet('Pérdida por sector (%).')
add_para('Estas métricas se revisan al final de cada iteración con el cliente.')

# 16b. Glosario XP
add_heading('18. Glosario', 1)
glos = [
    ('XP', 'Extreme Programming.'),
    ('TDD', 'Desarrollo dirigido por pruebas.'),
    ('Refactorización', 'Mejora del código sin cambiar su comportamiento.'),
    ('Iteración', 'Ciclo de desarrollo de 1 a 2 semanas.'),
    ('Historia de usuario', 'Requisito expresado como historia breve.'),
    ('Cliente en sitio', 'Participación del cliente en el desarrollo.'),
]
add_table(['Término', 'Significado'], glos, widths=[4, 13])

# 16c. Referencias
add_heading('19. Referencias', 1)
add_bullet('Beck, K. (2000). Extreme Programming Explained.')
add_bullet('Proyecto SIGRA — EPS Pampas, 2026.')
add_bullet('PEI/PETI de la EPS Pampas.')

# 16c. Valores detallados
add_heading('16. Valores de XP detallados', 1)
add_para('A continuación se detalla cómo se aplicó cada valor de XP en el proyecto SIGRA.')
valoresdet = [
    ('Comunicación', 'Se realizaron reuniones semanales con el Jefe de la Unidad de Agua. El cliente estuvo disponible para aclarar reglas de negocio (RN-02, RN-04, RN-23). Se usó correo y reuniones presenciales.'),
    ('Simplicidad', 'Se implementó solo lo necesario para la operación diaria. Se evitó complejidad innecesaria (sin app móvil nativa, sin Odoo en esta versión). El diseño se mantuvo simple sobre PHP/MySQL.'),
    ('Retroalimentación', 'Pruebas funcionales y revisión del sistema con usuarios reales. Corrección de defectos en la misma iteración. Revisión del tablero con el cliente.'),
    ('Coraje', 'Se refactorizó el código cuando una regla de negocio cambió (p. ej., personal por tarea además de cuadrillas). Se aceptaron cambios de requisitos sin temor.'),
    ('Respeto', 'El equipo respetó el tiempo del cliente y los roles del personal de campo. Se capacitó por rol.'),
]
add_table(['Valor', 'Aplicación detallada'], valoresdet, widths=[4, 13])

# 16d. Practicas detalladas
add_heading('17. Prácticas de XP detalladas', 1)
add_para('A continuación se detalla cada práctica con ejemplos concretos del proyecto.')
pracdet = [
    ('Historias de usuario', 'Se redactaron historias breves por módulo. Ejemplo: "Como operador quiero programar una cisterna por sector y turno".'),
    ('Planificación por iteraciones', 'El trabajo se dividió en 6 iteraciones de 2 semanas. Cada iteración entregó módulos funcionales.'),
    ('Entregas pequeñas', 'Cada iteración entregó un conjunto de módulos probados y funcionales.'),
    ('Diseño simple', 'Se mantuvo un diseño directo sobre PHP/MySQL. Se refactorizó solo cuando fue necesario.'),
    ('Pruebas (TDD)', 'Se validaron las reglas de negocio con pruebas manuales y scripts. Los cambios se verificaron con php -l y recorridos HTTP.'),
    ('Refactorización', 'Se mejoró el código sin cambiar su comportamiento (p. ej., helpers cargosPersonal, cargoPersonalLabel).'),
    ('Integración continua', 'Los cambios se integraron frecuentemente. Se verificó que no rompieran el sistema.'),
    ('Código colectivo', 'Todo el equipo pudo modificar cualquier módulo. No hubo "dueños" de código.'),
    ('Estándares de código', 'Uso de funciones comunes (sanitize, setFlash, auditLog) y convenciones de nombres.'),
    ('Metáfora', 'El sistema se describe como "la operación diaria del servicio de agua": programación, viajes, atención, reclamos.'),
    ('Cliente en sitio', 'El Jefe de la Unidad de Agua participó en la definición y validación de cada iteración.'),
    ('Semana de 40 horas', 'Se evitó el trabajo excesivo para mantener la calidad.'),
]
add_table(['Práctica XP', 'Aplicación detallada'], pracdet, widths=[4.5, 12.5])

# 17b. Roles detallados
add_heading('18. Roles del equipo XP detallados', 1)
rolesdet = [
    ('Cliente', 'Jefe de la Unidad de Agua de la EPS. Define prioridades, valida entregas y participa en las reuniones semanales.'),
    ('Programador', 'Desarrolla los módulos en PHP/MySQL. Realiza refactorización y pruebas.'),
    ('Tester', 'Verifica las reglas de negocio y los flujos de usuario. Ejecuta casos de prueba.'),
    ('Coach', 'Guía el proceso XP y resuelve bloqueos. Asegura que se sigan las prácticas.'),
    ('Tracker', 'Controla el avance por iteración y el tiempo. Mantiene las métricas.'),
]
add_table(['Rol', 'Responsabilidad detallada'], rolesdet, widths=[4, 13])

# 18b. Historias de usuario detalladas
add_heading('19. Historias de usuario detalladas', 1)
add_para('Las historias de usuario se redactaron en formato "Como [rol] quiero [acción] para [beneficio]". A continuación se listan las principales con mayor detalle.')
histdet = [
    ('HU-01', 'Como operador quiero registrar personal por tarea para saber quién se encarga de cada actividad.', 'Personal'),
    ('HU-02', 'Como supervisor quiero crear cuadrillas solo con chofer y ayudantes para evitar mezclar roles.', 'Cuadrillas'),
    ('HU-03', 'Como operador quiero programar una cisterna por sector y turno sin cruces de cuadrilla o camión.', 'Programación'),
    ('HU-04', 'Como ciudadano quiero consultar mi reclamo por código de seguimiento.', 'Reclamos/Portal'),
    ('HU-05', 'Como jefe de agua quiero ver el balance de pérdidas por sector para decidir intervenciones.', 'Balance'),
    ('HU-06', 'Como operador quiero registrar lecturas de medidores y recibir alertas por consumo anómalo.', 'Medidores'),
    ('HU-07', 'Como operador quiero gestionar cortes y activar contingencia con cisterna.', 'Cortes'),
    ('HU-08', 'Como almacenero quiero sincronizar el inventario con webERP.', 'Almacén'),
    ('HU-09', 'Como operador quiero importar datos masivos por CSV.', 'Importador'),
    ('HU-10', 'Como consulta quiero ver reportes e indicadores.', 'Reportes'),
    ('HU-11', 'Como administrador quiero gestionar usuarios, roles y permisos.', 'Usuarios'),
    ('HU-12', 'Como operador quiero registrar atención por vía con estado y fuera de horario.', 'Atención'),
    ('HU-13', 'Como operador quiero registrar viajes con carga, salida, llegada y entrega.', 'Viajes'),
    ('HU-14', 'Como operador quiero ver el mapa de sectores y vías.', 'Mapa'),
    ('HU-15', 'Como operador quiero ver la programación en calendario.', 'Calendario'),
]
add_table(['ID', 'Historia de usuario', 'Módulo'], histdet, widths=[2, 12, 3])

# 18c. Iteraciones detalladas
add_heading('20. Planificación por iteraciones detallada', 1)
add_para('Cada iteración entrega un conjunto de historias probadas. El alcance de cada iteración se acuerda con el cliente al inicio.')
iteradet = [
    ('Iteración 1', '1-2', 'Análisis, modelo de datos, maestros (sectores, vías, personal).', 'Sector, zona, vía, personal.'),
    ('Iteración 2', '3-4', 'Cuadrillas, camiones, programación de viajes.', 'Cuadrilla, camión, programación.'),
    ('Iteración 3', '5-6', 'Viajes, atención por vía, reclamos con SLA.', 'Viaje, atención, reclamo.'),
    ('Iteración 4', '7-8', 'Medidores, alertas, balance sectorial, decisiones.', 'Medidor, lectura, alerta, balance, decisión.'),
    ('Iteración 5', '9-10', 'Cortes y contingencias, almacén, importador.', 'Corte, almacén, importador.'),
    ('Iteración 6', '11-12', 'Reportes, indicadores, portal ciudadano, integraciones, capacitación.', 'Reportes, portal, integraciones.'),
]
add_table(['Iteración', 'Semanas', 'Actividades', 'Entregables'], iteradet, widths=[3, 2, 7, 5])

# 18d. Pruebas detalladas
add_heading('21. Pruebas detalladas', 1)
add_para('Las pruebas se realizaron en tres niveles:')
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

# 18e. Metricas detalladas
add_heading('22. Métricas de calidad detalladas', 1)
add_bullet('Número de historias completadas por iteración.')
add_bullet('Número de defectos encontrados y corregidos.')
add_bullet('Tiempo de respuesta a reclamos (SLA).')
add_bullet('Porcentaje de vías completas.')
add_bullet('Pérdida por sector (%).')
add_bullet('Número de alertas de medición generadas y atendidas.')
add_bullet('Número de cortes gestionados.'),
add_para('Estas métricas se revisan al final de cada iteración con el cliente y se registran en el acta de reunión.')

# 18f. Lecciones aprendidas detalladas
add_heading('23. Lecciones aprendidas detalladas', 1)
add_bullet('La participación del cliente en sitio acelera la clarificación de reglas de negocio.')
add_bullet('Las iteraciones cortas permiten corregir el rumbo sin grandes costos.')
add_bullet('La refactorización continua mantiene el código mantenible.')
add_bullet('Las pruebas manuales y scripts son suficientes para un equipo pequeño; se recomienda automatizar más adelante.')
add_bullet('La integración con webERP y Power BI se dejó para una iteración dedicada para no bloquear el core.')
add_bullet('La ampliación del personal por tarea (además de cuadrillas) respondió a una necesidad real detectada en la operación.')
add_bullet('El uso de helpers (cargosPersonal, cargoPersonalLabel) simplificó el mantenimiento.')
add_bullet('La validación en el servidor (PHP) evitó inconsistencias de datos.')

# 18g. Anexos detallados
add_heading('24. Anexos detallados', 1)
add_heading('24.1 Anexo A — Reglas de negocio aplicadas', 2)
rn = [
    ('RN-02', 'Una vía no puede estar programada dos veces en la misma fecha y turno.'),
    ('RN-04', 'Para atender o cerrar un reclamo se exige acción realizada y responsable.'),
    ('RN-17', 'Los reclamos tienen SLA por prioridad.'),
    ('RN-23', 'Una cuadrilla o camión no puede tener dos programaciones en la misma fecha y turno.'),
    ('RN-32', 'El código de seguimiento de reclamo es aleatorio de 8 caracteres.'),
    ('RN-P1', 'Solo se pueden asignar choferes y ayudantes a una cuadrilla.'),
]
add_table(['ID', 'Regla'], rn, widths=[2.5, 14.5])
add_heading('24.2 Anexo B — Módulos entregados por iteración', 2)
modit = [
    ('Iteración 1', 'Sectores, zonas, vías, personal.'),
    ('Iteración 2', 'Cuadrillas, camiones, programación.'),
    ('Iteración 3', 'Viajes, atención, reclamos.'),
    ('Iteración 4', 'Medidores, alertas, balance, decisiones.'),
    ('Iteración 5', 'Cortes, almacén, importador.'),
    ('Iteración 6', 'Reportes, indicadores, portal, integraciones.'),
]
add_table(['Iteración', 'Módulos'], modit, widths=[4, 13])
add_heading('24.3 Anexo C — Comparación con otras metodologías', 2)
comp = [
    ('Cascada', 'Rígida, poca flexibilidad.', 'No adecuada para requisitos cambiantes.'),
    ('Scrum', 'Iteraciones y roles definidos.', 'Menos énfasis en prácticas técnicas.'),
    ('Kanban', 'Flujo continuo.', 'Menos estructura para equipos pequeños.'),
    ('XP', 'Prácticas técnicas + cliente en sitio.', 'Elegida para SIGRA.'),
]
add_table(['Metodología', 'Característica', 'Decisión'], comp, widths=[4, 7, 6])

# 25. Conclusion
add_heading('20. Conclusión', 1)
add_para('La metodología XP se adaptó bien al proyecto SIGRA: permitió entregar valor en iteraciones cortas, responder a cambios en los requisitos (personal por tarea, restricción de cuadrillas) y mantener la calidad mediante pruebas y refactorización. El resultado es un sistema operativo que soporta la gestión diaria del servicio de agua potable en Pampas.')

doc.save('C:/xampp/htdocs/sigra_integral/docs/Metodologia_XP_SIGRA_Pampas.docx')
print('DOCX XP generado.')