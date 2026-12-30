-- Fase 1: vincular usuarios del rol Campo con su ficha de personal
ALTER TABLE usuario
    ADD COLUMN id_personal INT(11) DEFAULT NULL AFTER apellidos,
    ADD KEY fk_usuario_personal (id_personal),
    ADD CONSTRAINT fk_usuario_personal FOREIGN KEY (id_personal) REFERENCES personal_campo (id_personal) ON DELETE SET NULL ON UPDATE CASCADE;

-- Cuentas de demostración para el rol Campo (responsables de registro migrados)
INSERT INTO usuario (id_rol, username, password_hash, nombres, apellidos, estado, id_personal)
SELECT 4, 'campo1', '$2y$10$rYrmZwu/DsICFgvzCOcoX.HxFgDdarLSBPpk6yPHPmDP0hOw8CsNm', 'Teodoro', 'Quispe Huamani', 'ACTIVO', 1
WHERE NOT EXISTS (SELECT 1 FROM usuario WHERE username = 'campo1');

INSERT INTO usuario (id_rol, username, password_hash, nombres, apellidos, estado, id_personal)
SELECT 4, 'campo2', '$2y$10$rYrmZwu/DsICFgvzCOcoX.HxFgDdarLSBPpk6yPHPmDP0hOw8CsNm', 'Edwin', 'Ramirez Soto', 'ACTIVO', 2
WHERE NOT EXISTS (SELECT 1 FROM usuario WHERE username = 'campo2');
