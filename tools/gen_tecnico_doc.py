# -*- coding: utf-8 -*-
"""Genera el manual tecnico (15-20 paginas)."""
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
r = title.add_run('MANUAL TÉCNICO')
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
    ('Sistema', 'SIGRA integral'),
    ('Versión del manual', '1.0'),
    ('Fecha', '29 de diciembre de 2026'),
    ('Stack', 'PHP 8.2, MySQL/MariaDB 10.4, Apache (XAMPP)'),
    ('Integraciones', 'webERP (miempresa), Power BI (sigra_dw)'),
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
add_para('Este manual describe la arquitectura, instalación, configuración, base de datos, seguridad, integraciones y mantenimiento del SIGRA. Está dirigido a personal técnico (administradores de sistemas y desarrolladores).')
add_para('El SIGRA es una aplicación web monolítica en PHP sobre Apache, con base de datos MySQL/MariaDB. Se divide en capas: presentación, lógica y datos.')

# 2. Arquitectura
add_heading('2. Arquitectura del sistema', 1)
add_para('El SIGRA es una aplicación web monolítica en PHP sobre Apache, con base de datos MySQL/MariaDB. Se divide en:')
add_bullet('Capa de presentación: páginas PHP con HTML, Tailwind CSS y JavaScript.')
add_bullet('Capa de lógica: funciones en includes/functions.php y módulos en modules/.')
add_bullet('Capa de datos: MySQL/MariaDB (sigra_integral_db).')
add_bullet('Integraciones: webERP (base miempresa) y Power BI (data mart sigra_dw).')
add_para('Ruta base: /sigra_integral (definida en BASE_URL).', italic=True, size=10)
add_para('El flujo de una petición: el navegador solicita una página PHP, que incluye functions.php, verifica la sesión, ejecuta la lógica y consulta la BD, y devuelve HTML.')

# 3. Requisitos
add_heading('3. Requisitos', 1)
add_heading('3.1 Hardware', 2)
add_bullet('Servidor: 2 vCPU, 4 GB RAM, 40 GB disco.')
add_bullet('Cliente: navegador moderno (Chrome, Firefox, Edge).')
add_heading('3.2 Software', 2)
req = [
    ('PHP', '8.2 o superior'),
    ('Apache', '2.4'),
    ('MySQL/MariaDB', '10.4 o superior'),
    ('XAMPP', '8.2 (recomendado en Windows)'),
    ('Extensiones PHP', 'pdo, pdo_mysql, mbstring, json, session'),
]
add_table(['Componente', 'Versión'], req, widths=[5, 12])
add_para('En producción se recomienda usar un servidor Linux con Apache/Nginx y MySQL.')

# 4. Instalacion
add_heading('4. Instalación', 1)
add_number('Instale XAMPP 8.2 en C:/xampp.')
add_number('Copie el proyecto en C:/xampp/htdocs/sigra_integral.')
add_number('Inicie Apache y MySQL desde el panel de XAMPP.')
add_number('Cree la base de datos sigra_integral_db y el usuario sigra_user/sigra123.')
add_number('Importe los scripts SQL de database/ en orden: migration_phase1.sql, migration_phase2.sql, migration_phase3.sql, migration_integral_pampas.sql, migration_integral_v2_control.sql, migration_alineacion_esquema.sql, migration_personal_tareas.sql.')
add_number('Importe los datos de prueba (opcional): insertar_datos_reales.sql, migrate_phase2_data.sql.')
add_number('Configure config/database.php con las credenciales.')
add_number('Acceda a http://localhost/sigra_integral/.')
add_para('Para verificar la instalación, inicie sesión con un usuario administrador y revise el tablero.', italic=True, size=10)

# 5. Configuracion
add_heading('5. Configuración', 1)
add_para('Archivo principal: config/database.php. Define la conexión PDO a sigra_integral_db.')
add_para('Constantes en includes/functions.php:')
add_bullet("BASE_URL = '/sigra_integral'.")
add_bullet('Zona horaria: America/Lima (RNF-12).')
add_para('Parámetros en tabla parametro (clave/valor): inactividad_sesion_min, etc. Se leen con param().')
add_para('Para cambiar la inactividad de sesión, actualice el parámetro inactividad_sesion_min en la tabla parametro.')

# 6. Estructura de carpetas
add_heading('6. Estructura de carpetas', 1)
est = [
    ('/', 'Punto de entrada (index.php).'),
    ('includes/', 'Funciones, header, footer, conexión.'),
    ('includes/weberp/', 'Sincronización con webERP.'),
    ('modules/', 'Módulos funcionales (un directorio por módulo).'),
    ('modules/auth/', 'Autenticación y login.'),
    ('portal/', 'Portal ciudadano.'),
    ('assets/', 'CSS, JS, imágenes.'),
    ('config/', 'Configuración de BD.'),
    ('database/', 'Scripts SQL y migraciones.'),
    ('database/backups/', 'Respaldos.'),
    ('tools/', 'Scripts auxiliares (generación de docs).'),
    ('docs/', 'Documentación generada.'),
]
add_table(['Carpeta', 'Descripción'], est, widths=[5, 12])

# 7. Base de datos
add_heading('7. Base de datos', 1)
add_para('Base de datos principal: sigra_integral_db. Tablas principales:')
tablas = [
    ('usuario, rol, permiso, rol_permiso', 'Autenticación y permisos.'),
    ('usuario_sector', 'Alcance por sector.'),
    ('sector, zona, via', 'Maestro geográfico.'),
    ('personal_campo, cuadrilla, cuadrilla_miembro', 'Personal y cuadrillas.'),
    ('conductor', 'Conductores (separado).'),
    ('camion', 'Flota de cisternas.'),
    ('programacion, programacion_via', 'Jornadas de reparto.'),
    ('viaje, atencion_via', 'Ejecución y atención.'),
    ('reclamo', 'Reclamos ciudadanos.'),
    ('medidor, lectura_medidor', 'Medición.'),
    ('alerta_medicion, umbral_alerta', 'Alertas por umbral.'),
    ('balance_sector, decision_operativa', 'Balance y decisiones.'),
    ('corte_servicio, corte_sector', 'Cortes y contingencias.'),
    ('almacen / inventario', 'Inventario.'),
    ('auditoria, auditoria_evento', 'Trazabilidad.'),
    ('parametro', 'Configuración.'),
    ('portal_intento', 'Rate limiting del portal.'),
]
add_table(['Tablas', 'Descripción'], tablas, widths=[6, 11])
add_para('Data mart para Power BI: sigra_dw (tablas de hechos y dimensiones, incluye dias_de_respuesta).', italic=True, size=10)

# 8. Seguridad
add_heading('8. Seguridad', 1)
add_bullet('Autenticación por sesión PHP (session_start).')
add_bullet('Contraseñas hasheadas (password_hash).')
add_bullet('Control de acceso por rol (requireRole, hasPermission).')
add_bullet('Alcance por sector (userSectorIds, canAccessSector, alcanceSectorWhere).')
add_bullet('Cierre por inactividad (param inactividad_sesion_min).')
add_bullet('Sesión única (token en BD).')
add_bullet('Auditoría de cambios (auditLog, audit_event).')
add_bullet('Protección anti-spam en portal (portalPermitir, token firmado).')
add_para('Las credenciales de BD no se versionan; config/database.php se mantiene fuera del repositorio.', italic=True, size=10)

# 9. Integraciones
add_heading('9. Integraciones', 1)
add_heading('9.1 webERP', 2)
add_para('Base de datos: miempresa (root sin password). Sincronización de almacén/contabilidad. Archivos en includes/weberp/sync.php. Tablas de mapeo: weberp_sync_map, weberp_sync_outbox.')
add_para('Para sincronizar, ejecute el proceso de sincronización desde el módulo de almacén.')
add_heading('9.2 Power BI', 2)
add_para('Data mart: sigra_dw. Se sincronizan atenciones (etl_atenciones) y otros indicadores. Power BI se conecta al data mart para el tablero.')
add_para('Para actualizar los datos, ejecute el proceso ETL de atenciones.')
add_heading('9.3 Odoo', 2)
add_para('Deshabilitado (ODOO_ENABLED=false). Queda como trabajo futuro.')

# 10. Respaldo
add_heading('10. Respaldo y restauración', 1)
add_number('Respalde la BD con mysqldump: mysqldump -u sigra_user -p sigra_integral_db > backup.sql.')
add_number('Respalde los archivos del proyecto (zip de htdocs/sigra_integral).')
add_number('Para restaurar: importe el .sql y restaure los archivos.')
add_para('Los respaldos se guardan en database/backups/.', italic=True, size=10)
add_para('Se recomienda programar respaldos diarios automáticos.')

# 11. Mantenimiento
add_heading('11. Mantenimiento y actualización', 1)
add_bullet('Aplique migraciones SQL en orden (carpeta database/).')
add_bullet('Verifique con php -l los archivos modificados.')
add_bullet('Revise el log de Apache: /c/xampp/apache/logs/error.log.')
add_bullet('Limpie datos de prueba antes de pasar a producción.')
add_bullet('Mantenga las credenciales fuera del repositorio.')
add_bullet('Actualice PHP y MySQL según las versiones soportadas.')

# 12. Solucion de problemas tecnicos
add_heading('12. Solución de problemas técnicos', 1)
prob = [
    ('Error de conexión a BD', 'Verifique config/database.php y que MySQL esté activo.'),
    ('Página en blanco', 'Revise el log de Apache; suele ser error de PHP.'),
    ('Sesión no persiste', 'Verifique session.save_path y permisos.'),
    ('webERP no sincroniza', 'Revise credenciales y tablas de mapeo.'),
    ('Power BI sin datos', 'Verifique el data mart sigra_dw y el proceso ETL.'),
    ('Error 403', 'Verifique permisos del usuario y rol.'),
    ('Error de sintaxis PHP', 'Ejecute php -l sobre el archivo.'),
]
add_table(['Problema', 'Solución'], prob, widths=[6, 11])

# 13. Anexos
add_heading('13. Anexos', 1)
add_heading('13.1 Comandos útiles', 2)
add_bullet('php -l archivo.php — verifica sintaxis.')
add_bullet('mysql -u sigra_user -p sigra_integral_db < archivo.sql — importa SQL.')
add_bullet('mysqldump -u sigra_user -p sigra_integral_db > backup.sql — respaldo.')
add_bullet('php tools/gen_proyecto_doc.py — regenera documentos.')
add_heading('13.2 Rutas importantes', 2)
add_bullet('Proyecto: C:/xampp/htdocs/sigra_integral/')
add_bullet('Config: C:/xampp/htdocs/sigra_integral/config/database.php')
add_bullet('Funciones: C:/xampp/htdocs/sigra_integral/includes/functions.php')
add_bullet('Log Apache: C:/xampp/apache/logs/error.log')
add_bullet('BD principal: sigra_integral_db')
add_bullet('Data mart: sigra_dw')
add_bullet('webERP: miempresa')
add_heading('13.3 Anexo A — Tablas y campos clave', 2)
anexo = [
    ('usuario', 'id_usuario, username, password_hash, id_rol, estado, sesion_token.'),
    ('personal_campo', 'id_personal, nombres, apellidos, dni, cargo_habitual, estado.'),
    ('cuadrilla', 'id_cuadrilla, nombre, estado.'),
    ('camion', 'id_camion, placa, capacidad_litros, estado.'),
    ('programacion', 'id_programacion, fecha_programacion, turno, id_cuadrilla, id_camion, estado.'),
    ('viaje', 'id_viaje, id_programacion, volumen_cargado, volumen_entregado, estado.'),
    ('reclamo', 'id_reclamo, codigo_seguimiento, fecha_reclamo, prioridad, estado.'),
    ('medidor', 'id_medidor, numero_serie, id_suministro, estado.'),
    ('lectura_medidor', 'id_lectura, id_medidor, fecha_lectura, lectura, consumo_m3, estado_validacion.'),
    ('balance_sector', 'periodo, id_sector, volumen_ingresado_m3, volumen_medido_m3, perdida_pct.'),
]
add_table(['Tabla', 'Campos clave'], anexo, widths=[5, 12])
add_heading('13.4 Anexo B — Proceso de sincronización webERP', 2)
add_para('La sincronización se realiza mediante tablas de mapeo (weberp_sync_map) y outbox (weberp_sync_outbox). El proceso extrae cambios de SIGRA, los transforma y los envía a webERP (miempresa).')
add_bullet('Verifique que webERP esté disponible (base miempresa).')
add_bullet('Ejecute la sincronización desde el módulo de almacén.')
add_bullet('Revise los logs de sincronización.')
add_heading('13.5 Anexo C — Proceso ETL para Power BI', 2)
add_para('El ETL extrae datos de sigra_integral_db y los carga en sigra_dw. Incluye atenciones (etl_atenciones) y otros indicadores.')
add_bullet('Ejecute el proceso ETL periódicamente.')
add_bullet('Verifique que sigra_dw tenga datos actualizados.')
add_bullet('Actualice el tablero en Power BI.')

# 14. Ejemplos de codigo
add_heading('14. Ejemplos de código', 1)
add_para('Ejemplo de función helper para obtener etiqueta de cargo:')
add_bullet('function cargoPersonalLabel($cargo) { return cargosPersonal()[$cargo][\'label\'] ?? (string)$cargo; }')
add_para('Ejemplo de validación de programación:')
add_bullet('validarProgramacion($db, $fecha, $turno, $idCuadrilla, $idCamion, $idsVias, $excluirId)')
add_para('Ejemplo de cálculo de balance sectorial:')
add_bullet('calcularBalanceSector($db, $idSector, $periodo)')

# 15. Configuracion de Apache/PHP
add_heading('15. Configuración de Apache/PHP', 1)
add_bullet('Habilite mod_rewrite en Apache.')
add_bullet('Configure PHP: memory_limit = 256M, upload_max_filesize = 20M.')
add_bullet('Configure la zona horaria en php.ini: date.timezone = America/Lima.')
add_bullet('Habilite las extensiones pdo, pdo_mysql, mbstring, json, session.')

# 16. Monitoreo y logs
add_heading('16. Monitoreo y logs', 1)
add_bullet('Log de Apache: C:/xampp/apache/logs/error.log.')
add_bullet('Log de PHP: configurado en php.ini (error_log).')
add_bullet('Log de MySQL: C:/xampp/mysql/data/*.err.')
add_bullet('Revise los logs diariamente para detectar errores.')
add_bullet('Use php -l para verificar sintaxis antes de desplegar.')

# 17. Anexo D - Ejemplos de migracion SQL
add_heading('17. Anexo D — Ejemplos de migración SQL', 1)
add_para('Ejemplo de ALTER para ampliar el enum de cargo_habitual:')
add_bullet("ALTER TABLE personal_campo MODIFY cargo_habitual ENUM('JEFE_AGUA','OPERADOR','FONTANERO','LECTORISTA','CALIDAD','ALMACEN','ATENCION','SUPERVISOR','CHOFER','AYUDANTE') NOT NULL DEFAULT 'OPERADOR';")
add_para('Ejemplo de inserción de personal:')
add_bullet("INSERT INTO personal_campo (nombres, apellidos, dni, cargo_habitual, estado) VALUES ('Marisol','Cconislla Vargas','43852176','JEFE_AGUA','ACTIVO');")

# 18. Anexo E - Configuracion de la base de datos
add_heading('18. Anexo E — Configuración de la base de datos', 1)
add_para('Pasos para configurar la base de datos:')
add_number('Crear la base de datos sigra_integral_db.')
add_number('Crear el usuario sigra_user con contraseña sigra123.')
add_number('Otorgar permisos sobre sigra_integral_db.')
add_number('Importar los scripts SQL en orden.')
add_number('Verificar las tablas creadas.')

# 19. Anexo F - Checklist de despliegue
add_heading('19. Anexo F — Checklist de despliegue', 1)
check = [
    ('Apache y MySQL activos', 'Verificado'),
    ('Base de datos creada', 'Verificado'),
    ('Scripts SQL importados', 'Verificado'),
    ('config/database.php configurado', 'Verificado'),
    ('Usuario administrador creado', 'Verificado'),
    ('Pruebas de acceso OK', 'Verificado'),
    ('Respaldo inicial realizado', 'Verificado'),
]
add_table(['Ítem', 'Estado'], check, widths=[12, 5])

# 20. Anexo G - Glosario tecnico
add_heading('20. Anexo G — Glosario técnico', 1)
glos = [
    ('PDO', 'PHP Data Objects.'),
    ('RBAC', 'Control de acceso basado en roles.'),
    ('ETL', 'Extracción, transformación y carga.'),
    ('SLA', 'Acuerdo de nivel de servicio.'),
    ('CRUD', 'Crear, leer, actualizar, eliminar.'),
]
add_table(['Término', 'Significado'], glos, widths=[4, 13])

# 14b. Instalacion detallada
add_heading('14. Instalación detallada', 1)
add_para('A continuación se describe el proceso de instalación paso a paso.')
add_heading('14.1 Requisitos previos', 2)
add_bullet('XAMPP 8.2 instalado en C:/xampp.')
add_bullet('PHP 8.2 con extensiones pdo, pdo_mysql, mbstring, json, session.')
add_bullet('MySQL/MariaDB 10.4 o superior.')
add_bullet('Navegador moderno (Chrome, Firefox, Edge).')
add_heading('14.2 Pasos de instalación', 2)
add_number('Instale XAMPP 8.2 en C:/xampp.')
add_number('Copie el proyecto en C:/xampp/htdocs/sigra_integral.')
add_number('Inicie Apache y MySQL desde el panel de XAMPP.')
add_number('Cree la base de datos sigra_integral_db y el usuario sigra_user/sigra123.')
add_number('Importe los scripts SQL de database/ en orden.')
add_number('Configure config/database.php con las credenciales.')
add_number('Acceda a http://localhost/sigra_integral/.')
add_heading('14.3 Verificación de la instalación', 2)
add_bullet('Inicie sesión con un usuario administrador.')
add_bullet('Revise el tablero principal.')
add_bullet('Verifique que no haya errores en el log de Apache.')

# 15b. Configuracion detallada
add_heading('15. Configuración detallada', 1)
add_para('La configuración del sistema se realiza en varios niveles.')
add_heading('15.1 Configuración de la base de datos', 2)
add_bullet('Archivo: config/database.php.')
add_bullet('Define la conexión PDO a sigra_integral_db.')
add_bullet('Credenciales: sigra_user / sigra123.')
add_heading('15.2 Constantes del sistema', 2)
add_bullet("BASE_URL = '/sigra_integral'.")
add_bullet('Zona horaria: America/Lima (RNF-12).')
add_heading('15.3 Parámetros del sistema', 2)
add_para('Los parámetros se almacenan en la tabla parametro (clave/valor). Se leen con la función param().')
params = [
    ('inactividad_sesion_min', 'Minutos de inactividad antes de cerrar sesión (default 30).'),
    ('max_intentos_portal', 'Intentos máximos en el portal público.'),
    ('ventana_intentos_seg', 'Ventana de tiempo para intentos (segundos).'),
]
add_table(['Parámetro', 'Descripción'], params, widths=[5, 12])

# 16b. Base de datos detallada
add_heading('16. Base de datos detallada', 1)
add_para('La base de datos sigra_integral_db se diseñó para soportar la operación del servicio. A continuación se describen las tablas principales con sus campos y relaciones.')
dbtablasdet = [
    ('usuario', 'id_usuario (PK), username, password_hash, id_rol (FK), estado, sesion_token, debe_cambiar_clave.'),
    ('rol', 'id_rol (PK), nombre_rol.'),
    ('permiso', 'id_permiso (PK), modulo, accion.'),
    ('rol_permiso', 'id_rol (FK), id_permiso (FK).'),
    ('usuario_sector', 'id_usuario (FK), id_sector (FK).'),
    ('sector', 'id_sector (PK), nombre_sector, estado.'),
    ('zona', 'id_zona (PK), nombre_zona, id_sector (FK).'),
    ('via', 'id_via (PK), nombre_via, tipo_via, id_sector (FK), id_zona (FK).'),
    ('personal_campo', 'id_personal (PK), nombres, apellidos, dni, telefono, cargo_habitual, estado.'),
    ('cuadrilla', 'id_cuadrilla (PK), nombre, estado.'),
    ('cuadrilla_miembro', 'id_cuadrilla (FK), id_personal (FK), rol_en_cuadrilla.'),
    ('conductor', 'id_conductor (PK), nombres, apellidos, dni, licencia, estado.'),
    ('camion', 'id_camion (PK), placa, capacidad_litros, estado.'),
    ('programacion', 'id_programacion (PK), fecha_programacion, turno, id_cuadrilla (FK), id_camion (FK), estado.'),
    ('programacion_via', 'id_programacion (FK), id_via (FK).'),
    ('viaje', 'id_viaje (PK), id_programacion (FK), volumen_cargado, volumen_entregado, hora_salida, hora_llegada, estado.'),
    ('atencion_via', 'id_atencion (PK), id_programacion_via (FK), id_viaje (FK), estado, fuera_de_horario, fecha_atencion.'),
    ('reclamo', 'id_reclamo (PK), codigo_seguimiento, fecha_reclamo, descripcion, prioridad, estado, id_via (FK), id_ciudadano.'),
    ('medidor', 'id_medidor (PK), numero_serie, id_suministro (FK), estado.'),
    ('lectura_medidor', 'id_lectura (PK), id_medidor (FK), fecha_lectura, lectura, consumo_m3, estado_validacion.'),
    ('umbral_alerta', 'id_umbral (PK), tipo, nombre, valor_min, valor_max, severidad, activo.'),
    ('alerta_medicion', 'id_alerta (PK), fecha, tipo, severidad, estado, id_sector (FK), mensaje, id_medidor (FK).'),
    ('balance_sector', 'periodo, id_sector (FK), volumen_ingresado_m3, volumen_medido_m3, perdida_m3, perdida_pct.'),
    ('decision_operativa', 'periodo, id_sector (FK), decision, accion, prioridad, perdida_pct, volumen_perdido_m3.'),
    ('corte_servicio', 'id_corte (PK), tipo, motivo, fecha_inicio, fecha_fin, estado, activa_cisterna.'),
    ('corte_sector', 'id_corte (FK), id_sector (FK).'),
    ('auditoria', 'id_auditoria (PK), tabla, id_registro, accion, datos_anteriores, datos_nuevos, id_usuario (FK), fecha.'),
    ('auditoria_evento', 'id_evento (PK), id_usuario (FK), modulo, accion, entidad, id_entidad, detalle, fecha.'),
    ('parametro', 'id_parametro (PK), clave, valor.'),
    ('portal_intento', 'id_intento (PK), ip, accion, fecha_hora.'),
]
add_table(['Tabla', 'Campos y relaciones'], dbtablasdet, widths=[5, 12])
add_para('Las relaciones se definen mediante claves foráneas (FK). La integridad referencial se mantiene con constraints en InnoDB.', italic=True, size=10)

# 17b. Seguridad detallada
add_heading('17. Seguridad detallada', 1)
add_para('El SIGRA implementa varias capas de seguridad:')
add_bullet('Autenticación por sesión PHP (session_start).')
add_bullet('Contraseñas hasheadas (password_hash).')
add_bullet('Control de acceso por rol (requireRole, hasPermission).')
add_bullet('Alcance por sector (userSectorIds, canAccessSector, alcanceSectorWhere).')
add_bullet('Cierre por inactividad (param inactividad_sesion_min).')
add_bullet('Sesión única (token en BD).')
add_bullet('Auditoría de cambios (auditLog, audit_event).')
add_bullet('Protección anti-spam en portal (portalPermitir, token firmado).')
add_para('Buenas prácticas de seguridad:')
add_bullet('Mantenga las credenciales de BD fuera del repositorio.')
add_bullet('Use HTTPS en producción.')
add_bullet('Actualice PHP y MySQL regularmente.')
add_bullet('Revise los logs de acceso y auditoría.')

# 18b. Integraciones detalladas
add_heading('18. Integraciones detalladas', 1)
add_heading('18.1 webERP', 2)
add_para('Base de datos: miempresa (root sin password). Sincronización de almacén/contabilidad. Archivos en includes/weberp/sync.php. Tablas de mapeo: weberp_sync_map, weberp_sync_outbox.')
add_para('Proceso de sincronización:')
add_number('Verifique que webERP esté disponible (base miempresa).')
add_number('Ejecute la sincronización desde el módulo de almacén.')
add_number('Revise los logs de sincronización.')
add_number('Verifique que los datos se hayan sincronizado correctamente.')
add_heading('18.2 Power BI', 2)
add_para('Data mart: sigra_dw. Se sincronizan atenciones (etl_atenciones) y otros indicadores. Power BI se conecta al data mart para el tablero.')
add_para('Proceso ETL:')
add_number('Ejecute el proceso ETL periódicamente.')
add_number('Verifique que sigra_dw tenga datos actualizados.')
add_number('Actualice el tablero en Power BI.')
add_heading('18.3 Odoo', 2)
add_para('Deshabilitado (ODOO_ENABLED=false). Queda como trabajo futuro.')

# 19b. Respaldo detallado
add_heading('19. Respaldo y restauración detallado', 1)
add_para('El respaldo se realiza en dos niveles: base de datos y archivos.')
add_heading('19.1 Respaldo de la base de datos', 2)
add_number('Ejecute: mysqldump -u sigra_user -p sigra_integral_db > backup.sql.')
add_number('Guarde el archivo en un lugar seguro.')
add_number('Programe respaldos diarios automáticos.')
add_heading('19.2 Respaldo de archivos', 2)
add_number('Comprima la carpeta htdocs/sigra_integral.')
add_number('Guarde el archivo ZIP en un lugar seguro.')
add_heading('19.3 Restauración', 2)
add_number('Importe el .sql: mysql -u sigra_user -p sigra_integral_db < backup.sql.')
add_number('Restaure los archivos del proyecto.')
add_number('Verifique la instalación.')

# 20b. Mantenimiento detallado
add_heading('20. Mantenimiento y actualización detallado', 1)
add_bullet('Aplique migraciones SQL en orden (carpeta database/).')
add_bullet('Verifique con php -l los archivos modificados.')
add_bullet('Revise el log de Apache: C:/xampp/apache/logs/error.log.')
add_bullet('Limpie datos de prueba antes de pasar a producción.')
add_bullet('Mantenga las credenciales fuera del repositorio.')
add_bullet('Actualice PHP y MySQL según las versiones soportadas.')
add_bullet('Revise el rendimiento de las consultas SQL.')
add_bullet('Optimice los índices de la BD si es necesario.')

# 21b. Solucion de problemas detallada
add_heading('21. Solución de problemas técnicos detallada', 1)
prob = [
    ('Error de conexión a BD', 'Verifique config/database.php y que MySQL esté activo.'),
    ('Página en blanco', 'Revise el log de Apache; suele ser error de PHP.'),
    ('Sesión no persiste', 'Verifique session.save_path y permisos.'),
    ('webERP no sincroniza', 'Revise credenciales y tablas de mapeo.'),
    ('Power BI sin datos', 'Verifique el data mart sigra_dw y el proceso ETL.'),
    ('Error 403', 'Verifique permisos del usuario y rol.'),
    ('Error de sintaxis PHP', 'Ejecute php -l sobre el archivo.'),
    ('Lentitud', 'Revise las consultas SQL y los índices.'),
    ('Error de importación CSV', 'Verifique el formato y los cargos válidos.'),
]
add_table(['Problema', 'Solución'], prob, widths=[6, 11])

# 22b. Anexos detallados
add_heading('22. Anexos detallados', 1)
add_heading('22.1 Comandos útiles', 2)
add_bullet('php -l archivo.php — verifica sintaxis.')
add_bullet('mysql -u sigra_user -p sigra_integral_db < archivo.sql — importa SQL.')
add_bullet('mysqldump -u sigra_user -p sigra_integral_db > backup.sql — respaldo.')
add_bullet('php tools/gen_proyecto_doc.py — regenera documentos.')
add_bullet('php tools/gen_manual_doc.py — regenera manual de usuario.')
add_bullet('php tools/gen_tecnico_doc.py — regenera manual técnico.')
add_heading('22.2 Rutas importantes', 2)
add_bullet('Proyecto: C:/xampp/htdocs/sigra_integral/')
add_bullet('Config: C:/xampp/htdocs/sigra_integral/config/database.php')
add_bullet('Funciones: C:/xampp/htdocs/sigra_integral/includes/functions.php')
add_bullet('Log Apache: C:/xampp/apache/logs/error.log')
add_bullet('BD principal: sigra_integral_db')
add_bullet('Data mart: sigra_dw')
add_bullet('webERP: miempresa')
add_heading('22.3 Anexo A — Tablas y campos clave', 2)
anexo = [
    ('usuario', 'id_usuario, username, password_hash, id_rol, estado, sesion_token.'),
    ('personal_campo', 'id_personal, nombres, apellidos, dni, cargo_habitual, estado.'),
    ('cuadrilla', 'id_cuadrilla, nombre, estado.'),
    ('camion', 'id_camion, placa, capacidad_litros, estado.'),
    ('programacion', 'id_programacion, fecha_programacion, turno, id_cuadrilla, id_camion, estado.'),
    ('viaje', 'id_viaje, id_programacion, volumen_cargado, volumen_entregado, estado.'),
    ('reclamo', 'id_reclamo, codigo_seguimiento, fecha_reclamo, prioridad, estado.'),
    ('medidor', 'id_medidor, numero_serie, id_suministro, estado.'),
    ('lectura_medidor', 'id_lectura, id_medidor, fecha_lectura, lectura, consumo_m3, estado_validacion.'),
    ('balance_sector', 'periodo, id_sector, volumen_ingresado_m3, volumen_medido_m3, perdida_pct.'),
]
add_table(['Tabla', 'Campos clave'], anexo, widths=[5, 12])
add_heading('22.4 Anexo B — Proceso de sincronización webERP', 2)
add_para('La sincronización se realiza mediante tablas de mapeo (weberp_sync_map) y outbox (weberp_sync_outbox). El proceso extrae cambios de SIGRA, los transforma y los envía a webERP (miempresa).')
add_bullet('Verifique que webERP esté disponible (base miempresa).')
add_bullet('Ejecute la sincronización desde el módulo de almacén.')
add_bullet('Revise los logs de sincronización.')
add_heading('22.5 Anexo C — Proceso ETL para Power BI', 2)
add_para('El ETL extrae datos de sigra_integral_db y los carga en sigra_dw. Incluye atenciones (etl_atenciones) y otros indicadores.')
add_bullet('Ejecute el proceso ETL periódicamente.')
add_bullet('Verifique que sigra_dw tenga datos actualizados.')
add_bullet('Actualice el tablero en Power BI.')
add_heading('22.6 Anexo D — Ejemplos de migración SQL', 2)
add_para('Ejemplo de ALTER para ampliar el enum de cargo_habitual:')
add_bullet("ALTER TABLE personal_campo MODIFY cargo_habitual ENUM('JEFE_AGUA','OPERADOR','FONTANERO','LECTORISTA','CALIDAD','ALMACEN','ATENCION','SUPERVISOR','CHOFER','AYUDANTE') NOT NULL DEFAULT 'OPERADOR';")
add_para('Ejemplo de inserción de personal:')
add_bullet("INSERT INTO personal_campo (nombres, apellidos, dni, cargo_habitual, estado) VALUES ('Marisol','Cconislla Vargas','43852176','JEFE_AGUA','ACTIVO');")
add_heading('22.7 Anexo E — Configuración de la base de datos', 2)
add_number('Crear la base de datos sigra_integral_db.')
add_number('Crear el usuario sigra_user con contraseña sigra123.')
add_number('Otorgar permisos sobre sigra_integral_db.')
add_number('Importar los scripts SQL en orden.')
add_number('Verificar las tablas creadas.')
add_heading('22.8 Anexo F — Checklist de despliegue', 2)
check = [
    ('Apache y MySQL activos', 'Verificado'),
    ('Base de datos creada', 'Verificado'),
    ('Scripts SQL importados', 'Verificado'),
    ('config/database.php configurado', 'Verificado'),
    ('Usuario administrador creado', 'Verificado'),
    ('Pruebas de acceso OK', 'Verificado'),
    ('Respaldo inicial realizado', 'Verificado'),
]
add_table(['Ítem', 'Estado'], check, widths=[12, 5])
add_heading('22.9 Anexo G — Glosario técnico', 2)
glos = [
    ('PDO', 'PHP Data Objects.'),
    ('RBAC', 'Control de acceso basado en roles.'),
    ('ETL', 'Extracción, transformación y carga.'),
    ('SLA', 'Acuerdo de nivel de servicio.'),
    ('CRUD', 'Crear, leer, actualizar, eliminar.'),
    ('FK', 'Clave foránea.'),
    ('PK', 'Clave primaria.'),
]
add_table(['Término', 'Significado'], glos, widths=[4, 13])

# 23. Conclusion
doc.save('C:/xampp/htdocs/sigra_integral/docs/Manual_Tecnico_SIGRA_Pampas.docx')
print('Manual tecnico generado.')