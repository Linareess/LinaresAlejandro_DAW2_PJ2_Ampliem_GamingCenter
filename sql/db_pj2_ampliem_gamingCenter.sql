-- =====================================================================
-- Mario DAW World · PJ2 «Ampliem el gaming center»
-- Instalación completa: estructura + datos de prueba.
-- ATENCIÓN: borra y vuelve a crear la base de datos gamingCenter.
-- =====================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
DROP DATABASE IF EXISTS gamingCenter;
CREATE DATABASE gamingCenter CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gamingCenter;

-- ---------- ESTRUCTURA ----------

CREATE TABLE zonas (
  id_zona      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre       VARCHAR(50)  NOT NULL,
  activo       TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id_zona),
  UNIQUE KEY uq_zonas_nombre (nombre)
) ENGINE=InnoDB;

-- imagen: ruta del fichero dentro de /imagenes/ ('salas/sala-1.webp' de fábrica, 'subidas/xxxx.png' si la sube el admin).
CREATE TABLE salas (
  id_sala  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre   VARCHAR(50)  NOT NULL,
  id_zona  INT UNSIGNED NOT NULL,
  imagen   VARCHAR(255) NULL DEFAULT NULL,
  activo   TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id_sala),
  UNIQUE KEY uq_salas_nombre (nombre),
  KEY idx_salas_zona_activo (id_zona, activo),
  CONSTRAINT fk_salas_zona FOREIGN KEY (id_zona) REFERENCES zonas (id_zona)
    ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB;

-- capacidad = número de puestos "de catálogo" del tipo (capacidad nominal).
-- La capacidad REAL de cada módulo es el número de puestos operativos que tiene asignados,
-- así un módulo se puede ampliar o reducir moviendo puestos del inventario.
CREATE TABLE tipos_modulo (
  id_tipo_modulo INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre         VARCHAR(40)  NOT NULL,
  capacidad      TINYINT UNSIGNED NOT NULL,
  activo         TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id_tipo_modulo),
  UNIQUE KEY uq_tipos_modulo_nombre (nombre),
  CONSTRAINT chk_tipos_modulo_capacidad CHECK (capacidad > 0)
) ENGINE=InnoDB;

CREATE TABLE roles (
  id_rol INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(30) NOT NULL,
  PRIMARY KEY (id_rol),
  UNIQUE KEY uq_roles_nombre (nombre)
) ENGINE=InnoDB;

CREATE TABLE modulos (
  id_modulo      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo         VARCHAR(10)  NOT NULL,
  id_sala        INT UNSIGNED NOT NULL,
  id_tipo_modulo INT UNSIGNED NOT NULL,
  activo         TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id_modulo),
  UNIQUE KEY uq_modulos_sala_codigo (id_sala, codigo),
  CONSTRAINT fk_modulos_sala FOREIGN KEY (id_sala) REFERENCES salas (id_sala)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_modulos_tipo FOREIGN KEY (id_tipo_modulo) REFERENCES tipos_modulo (id_tipo_modulo)
    ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB;

-- Inventario de puestos: id_modulo NULL = el puesto está en el almacén.
-- estado: 'operativo' (funciona) o 'averiado' (tiene una incidencia abierta en incidencias_puesto).
-- Un puesto averiado siempre está en el almacén.
CREATE TABLE puestos_juego (
  id_puesto INT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo    VARCHAR(20)  NOT NULL,
  id_modulo INT UNSIGNED NULL DEFAULT NULL,
  estado    ENUM('operativo', 'averiado') NOT NULL DEFAULT 'operativo',
  PRIMARY KEY (id_puesto),
  UNIQUE KEY uq_puestos_codigo (codigo),
  KEY idx_puestos_modulo (id_modulo),
  CONSTRAINT fk_puestos_modulo FOREIGN KEY (id_modulo) REFERENCES modulos (id_modulo)
    ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE=InnoDB;

-- Personal del local (antes "gamemasters"): cada cuenta tiene un rol.
-- Las cuentas no se deshabilitan: se eliminan. El historial no se pierde porque cada
-- ocupación y reserva guarda el nombre del gamemaster (columnas *_snapshot).
CREATE TABLE usuarios (
  id_usuario    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(30)  NOT NULL,
  password      VARCHAR(255) NOT NULL,
  nombre        VARCHAR(50)  NOT NULL,
  apellido      VARCHAR(80)  NOT NULL,
  id_rol        INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_usuario),
  UNIQUE KEY uq_usuarios_username (username),
  KEY idx_usuarios_rol (id_rol),
  CONSTRAINT fk_usuarios_rol FOREIGN KEY (id_rol) REFERENCES roles (id_rol)
    ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB;

-- Clientes del local (portal de clientes). Van aparte del personal (tabla usuarios):
-- tienen otro inicio de sesión y nunca pueden entrar al panel del personal.
-- El teléfono es opcional, pero si se pone no se puede repetir (sirve para buscar al cliente).
CREATE TABLE clientes (
  id_cliente INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email      VARCHAR(120) NOT NULL,
  telefono   VARCHAR(20)  NULL DEFAULT NULL,
  password   VARCHAR(255) NOT NULL,
  nombre     VARCHAR(50)  NOT NULL,
  apellido   VARCHAR(80)  NOT NULL,
  creado_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_cliente),
  UNIQUE KEY uq_clientes_email (email),
  UNIQUE KEY uq_clientes_telefono (telefono)
) ENGINE=InnoDB;

-- Ocupaciones "directas": el grupo llega sin reserva. fecha_fin NULL = sigue abierta.
-- Las columnas *_snapshot guardan cómo era el recurso en ese momento (para el historial).
CREATE TABLE ocupaciones (
  id_ocupacion  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_modulo     INT UNSIGNED NOT NULL,
  id_usuario    INT UNSIGNED NULL DEFAULT NULL,   -- NULL si la cuenta del gamemaster se eliminó
  id_cliente    INT UNSIGNED NULL DEFAULT NULL,   -- cliente registrado (opcional)
  nombre_usuario_snapshot   VARCHAR(50) NULL,
  apellido_usuario_snapshot VARCHAR(80) NULL,
  num_jugadores TINYINT UNSIGNED NOT NULL,
  fecha_inicio  DATETIME NOT NULL,
  fecha_fin     DATETIME NULL DEFAULT NULL,
  id_zona_snapshot INT UNSIGNED NULL,
  id_sala_snapshot INT UNSIGNED NULL,
  nombre_zona_snapshot VARCHAR(50) NULL,
  nombre_sala_snapshot VARCHAR(50) NULL,
  codigo_modulo_snapshot VARCHAR(10) NULL,
  tipo_modulo_snapshot VARCHAR(40) NULL,
  capacidad_modulo_snapshot TINYINT UNSIGNED NULL,
  -- Vale id_modulo solo mientras la ocupación está abierta: con el UNIQUE de abajo
  -- la propia base de datos impide dos ocupaciones abiertas en el mismo módulo.
  modulo_abierto INT UNSIGNED GENERATED ALWAYS AS (IF(fecha_fin IS NULL, id_modulo, NULL)) VIRTUAL,
  PRIMARY KEY (id_ocupacion),
  UNIQUE KEY uq_ocupaciones_modulo_abierto (modulo_abierto),
  KEY idx_ocupaciones_modulo_fin (id_modulo, fecha_fin),
  KEY idx_ocupaciones_inicio (fecha_inicio),
  KEY idx_ocupaciones_usuario (id_usuario),
  KEY idx_ocupaciones_cliente (id_cliente),
  CONSTRAINT fk_ocupaciones_cliente FOREIGN KEY (id_cliente) REFERENCES clientes (id_cliente)
    ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT fk_ocupaciones_modulo FOREIGN KEY (id_modulo) REFERENCES modulos (id_modulo)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ocupaciones_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
    ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT chk_ocupaciones_jugadores CHECK (num_jugadores >= 1),
  CONSTRAINT chk_ocupaciones_fechas CHECK (fecha_fin IS NULL OR fecha_fin >= fecha_inicio)
) ENGINE=InnoDB;

-- Reservas anticipadas de un módulo para una franja (pasos de 15 minutos, local 24 h).
-- id_usuario = gamemaster que la hizo. NULL si la hizo el cliente desde el portal
-- o si la cuenta del gamemaster se eliminó (en los dos casos cualquier gamemaster la puede atender).
-- id_cliente = cliente registrado al que pertenece (opcional). Si el cliente se da de baja
-- queda a NULL: la reserva se conserva en el historial sin datos personales.
-- El estado no se guarda: se calcula comparando las fechas con el momento actual
-- (pendiente / en curso / finalizada). cancelada_en distinto de NULL = cancelada.
CREATE TABLE reservas (
  id_reserva    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_modulo     INT UNSIGNED NOT NULL,
  id_usuario    INT UNSIGNED NULL DEFAULT NULL,
  id_cliente    INT UNSIGNED NULL DEFAULT NULL,
  num_jugadores TINYINT UNSIGNED NOT NULL,
  fecha_inicio  DATETIME NOT NULL,
  fecha_fin     DATETIME NOT NULL,
  cancelada_en  DATETIME NULL DEFAULT NULL,
  creada_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nombre_usuario_snapshot   VARCHAR(50) NULL,
  apellido_usuario_snapshot VARCHAR(80) NULL,
  id_zona_snapshot INT UNSIGNED NULL,
  id_sala_snapshot INT UNSIGNED NULL,
  nombre_zona_snapshot VARCHAR(50) NULL,
  nombre_sala_snapshot VARCHAR(50) NULL,
  codigo_modulo_snapshot VARCHAR(10) NULL,
  tipo_modulo_snapshot VARCHAR(40) NULL,
  PRIMARY KEY (id_reserva),
  KEY idx_reservas_modulo_franja (id_modulo, fecha_inicio, fecha_fin),
  KEY idx_reservas_usuario (id_usuario),
  KEY idx_reservas_cliente (id_cliente),
  CONSTRAINT fk_reservas_cliente FOREIGN KEY (id_cliente) REFERENCES clientes (id_cliente)
    ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT fk_reservas_modulo FOREIGN KEY (id_modulo) REFERENCES modulos (id_modulo)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_reservas_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
    ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT chk_reservas_jugadores CHECK (num_jugadores >= 1),
  CONSTRAINT chk_reservas_fechas CHECK (fecha_fin > fecha_inicio)
) ENGINE=InnoDB;

-- Registro de cada cambio de sitio de un puesto (alta, asignación, traslado, retirada al almacén).
-- Las averías y sus reparaciones no van aquí: están en incidencias_puesto.
-- Si se borra el módulo o el usuario, el movimiento se conserva con ese dato a NULL.
CREATE TABLE movimientos_puesto (
  id_movimiento     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_puesto         INT UNSIGNED NOT NULL,
  tipo              ENUM('alta', 'asignacion', 'traslado', 'retirada') NOT NULL,
  id_modulo_origen  INT UNSIGNED NULL,
  id_modulo_destino INT UNSIGNED NULL,
  id_usuario        INT UNSIGNED NULL,
  fecha             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_movimiento),
  KEY idx_movimientos_puesto_fecha (id_puesto, fecha),
  CONSTRAINT fk_movimientos_puesto FOREIGN KEY (id_puesto) REFERENCES puestos_juego (id_puesto)
    ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT fk_movimientos_origen FOREIGN KEY (id_modulo_origen) REFERENCES modulos (id_modulo)
    ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT fk_movimientos_destino FOREIGN KEY (id_modulo_destino) REFERENCES modulos (id_modulo)
    ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT fk_movimientos_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
    ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE=InnoDB;

-- ALMACÉN INVENTARIADO. Un puesto en el almacén (id_modulo NULL) puede estar:
--   - en incidencia: tiene una fila en esta tabla sin cerrar (cerrada_en NULL);
--   - listo: sin incidencia abierta. Solo el admin puede volver a ponerlo en un módulo.
-- Cada vez que un puesto se lleva al almacén por un problema se abre una incidencia con su motivo.
-- Se cierra cuando mantenimiento (o el admin) lo marca como reparado o revisado.
CREATE TABLE incidencias_puesto (
  id_incidencia     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_puesto         INT UNSIGNED NOT NULL,
  tipo              ENUM('averia', 'periferico', 'revision', 'otra') NOT NULL,
  descripcion       VARCHAR(200) NULL DEFAULT NULL,
  id_modulo_origen  INT UNSIGNED NULL DEFAULT NULL,
  id_usuario_abre   INT UNSIGNED NULL DEFAULT NULL,
  abierta_en        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_usuario_cierra INT UNSIGNED NULL DEFAULT NULL,
  cerrada_en        DATETIME NULL DEFAULT NULL,
  nota_cierre       VARCHAR(200) NULL DEFAULT NULL,
  -- Vale id_puesto solo mientras la incidencia está abierta: con el UNIQUE de abajo la propia
  -- base de datos impide dos incidencias abiertas del mismo puesto.
  puesto_abierto    INT UNSIGNED GENERATED ALWAYS AS (IF(cerrada_en IS NULL, id_puesto, NULL)) VIRTUAL,
  PRIMARY KEY (id_incidencia),
  UNIQUE KEY uq_incidencias_puesto_abierto (puesto_abierto),
  KEY idx_incidencias_puesto_fecha (id_puesto, abierta_en),
  CONSTRAINT fk_incidencias_puesto FOREIGN KEY (id_puesto) REFERENCES puestos_juego (id_puesto)
    ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT fk_incidencias_modulo FOREIGN KEY (id_modulo_origen) REFERENCES modulos (id_modulo)
    ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT fk_incidencias_abre FOREIGN KEY (id_usuario_abre) REFERENCES usuarios (id_usuario)
    ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT fk_incidencias_cierra FOREIGN KEY (id_usuario_cierra) REFERENCES usuarios (id_usuario)
    ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE=InnoDB;

-- ---------- DATOS ----------

-- Zonas del local.
INSERT INTO zonas (id_zona, nombre) VALUES
  (1, 'PC Standard'),
  (2, 'Simuladores/Consolas'),
  (3, 'VIP');

-- 9 salas distribuidas por zona: 4 PC, 3 de simuladores/consolas y 2 VIP.
INSERT INTO salas (id_sala, nombre, id_zona) VALUES
  (1, 'Sala 1', 1),
  (2, 'Sala 2', 1),
  (3, 'Sala 3', 1),
  (4, 'Sala 4', 1),
  (5, 'Sala 5', 2),
  (6, 'Sala 6', 2),
  (7, 'Sala 7', 2),
  (8, 'Sala 8', 3),
  (9, 'Sala 9', 3);

-- Imagen de cada sala: las de fábrica están en /imagenes/salas/. El admin puede cambiarlas desde «Local»
-- (las nuevas se guardan en /imagenes/subidas/ y las de fábrica no se borran nunca).
UPDATE salas SET imagen = CONCAT('salas/sala-', id_sala, '.webp');

-- tipos_modulo (10 filas)
INSERT INTO tipos_modulo (id_tipo_modulo, nombre, capacidad) VALUES
  (1, 'Solo', 1),
  (2, 'Duo', 2),
  (3, 'Squad/eSports', 5),
  (4, 'Party/Consola', 4),
  (5, 'Duo Sim', 2),
  (6, 'Solo Sim', 1),
  (7, 'Duo VR', 2),
  (8, 'Solo VR', 1),
  (9, 'Squad VIP', 5),
  (10, 'Duo VIP', 2);

-- Roles del personal del local.
INSERT INTO roles (id_rol, nombre) VALUES
  (1, 'admin'),
  (2, 'gamemaster'),
  (3, 'gerente'),
  (4, 'mantenimiento');

-- modulos (37 filas)
INSERT INTO modulos (id_modulo, codigo, id_sala, id_tipo_modulo) VALUES
  (1,  'S1-T3',    1, 3),
  (2,  'S1-T2A',   1, 2),
  (3,  'S1-T2B',   1, 2),
  (4,  'S2-T3',    2, 3),
  (5,  'S2-T2A',   2, 2),
  (6,  'S2-T2B',   2, 2),
  (7,  'S3-T3',    3, 3),
  (8,  'S3-T2A',   3, 2),
  (9,  'S3-T2B',   3, 2),
  (10, 'S3-T1A',   3, 1),
  (11, 'S3-T1B',   3, 1),
  (12, 'S4-T3',    4, 3),
  (13, 'S4-T2A',   4, 2),
  (14, 'S4-T2B',   4, 2),
  (15, 'S4-T1A',   4, 1),
  (16, 'S4-T1B',   4, 1),
  (17, 'S5-T4',    5, 4),
  (18, 'S5-T5A',   5, 5),
  (19, 'S5-T5B',   5, 5),
  (20, 'S5-T6A',   5, 6),
  (21, 'S5-T6B',   5, 6),
  (22, 'S6-T4',    6, 4),
  (23, 'S6-T7A',   6, 7),
  (24, 'S6-T7B',   6, 7),
  (25, 'S6-T8A',   6, 8),
  (26, 'S6-T8B',   6, 8),
  (27, 'S7-T4',    7, 4),
  (28, 'S7-T5A',   7, 5),
  (29, 'S7-T5B',   7, 5),
  (30, 'S7-T6A',   7, 6),
  (31, 'S7-T6B',   7, 6),
  (32, 'S8-T9',    8, 9),
  (33, 'S8-T10A',  8, 10),
  (34, 'S8-T10B',  8, 10),
  (35, 'S9-T9',    9, 9),
  (36, 'S9-T10A',  9, 10),
  (37, 'S9-T10B',  9, 10);

-- puestos_juego (88 filas)
INSERT INTO puestos_juego (id_puesto, codigo, id_modulo) VALUES
  (1, 'PC-01', 1),
  (2, 'PC-02', 1),
  (3, 'PC-03', 1),
  (4, 'PC-04', 1),
  (5, 'PC-05', 1),
  (6, 'PC-06', 2),
  (7, 'PC-07', 2),
  (8, 'PC-08', 3),
  (9, 'PC-09', 3),
  (10, 'PC-10', 4),
  (11, 'PC-11', 4),
  (12, 'PC-12', 4),
  (13, 'PC-13', 4),
  (14, 'PC-14', 4),
  (15, 'PC-15', 5),
  (16, 'PC-16', 5),
  (17, 'PC-17', 6),
  (18, 'PC-18', 6),
  (19, 'PC-19', 7),
  (20, 'PC-20', 7),
  (21, 'PC-21', 7),
  (22, 'PC-22', 7),
  (23, 'PC-23', 7),
  (24, 'PC-24', 8),
  (25, 'PC-25', 8),
  (26, 'PC-26', 9),
  (27, 'PC-27', 9),
  (28, 'PC-28', 10),
  (29, 'PC-29', 11),
  (30, 'PC-30', 12),
  (31, 'PC-31', 12),
  (32, 'PC-32', 12),
  (33, 'PC-33', 12),
  (34, 'PC-34', 12),
  (35, 'PC-35', 13),
  (36, 'PC-36', 13),
  (37, 'PC-37', 14),
  (38, 'PC-38', 14),
  (39, 'PC-39', 15),
  (40, 'PC-40', 16),
  (41, 'MND-01', 17),
  (42, 'MND-02', 17),
  (43, 'MND-03', 17),
  (44, 'MND-04', 17),
  (45, 'SIM-01', 18),
  (46, 'SIM-02', 18),
  (47, 'SIM-03', 19),
  (48, 'SIM-04', 19),
  (49, 'SIM-05', 20),
  (50, 'SIM-06', 21);
INSERT INTO puestos_juego (id_puesto, codigo, id_modulo) VALUES
  (51, 'MND-05', 22),
  (52, 'MND-06', 22),
  (53, 'MND-07', 22),
  (54, 'MND-08', 22),
  (55, 'VR-01', 23),
  (56, 'VR-02', 23),
  (57, 'VR-03', 24),
  (58, 'VR-04', 24),
  (59, 'VR-05', 25),
  (60, 'VR-06', 26),
  (61, 'MND-09', 27),
  (62, 'MND-10', 27),
  (63, 'MND-11', 27),
  (64, 'MND-12', 27),
  (65, 'SIM-07', 28),
  (66, 'SIM-08', 28),
  (67, 'SIM-09', 29),
  (68, 'SIM-10', 29),
  (69, 'SIM-11', 30),
  (70, 'SIM-12', 31),
  (71, 'VIP-01', 32),
  (72, 'VIP-02', 32),
  (73, 'VIP-03', 32),
  (74, 'VIP-04', 32),
  (75, 'VIP-05', 32),
  (76, 'VIP-06', 33),
  (77, 'VIP-07', 33),
  (78, 'VIP-08', 34),
  (79, 'VIP-09', 34),
  (80, 'VIP-10', 35),
  (81, 'VIP-11', 35),
  (82, 'VIP-12', 35),
  (83, 'VIP-13', 35),
  (84, 'VIP-14', 35),
  (85, 'VIP-15', 36),
  (86, 'VIP-16', 36),
  (87, 'VIP-17', 37),
  (88, 'VIP-18', 37);

-- usuarios (personal del local)
INSERT INTO usuarios (id_usuario, username, password, nombre, apellido, id_rol) VALUES
  (1, 'admin', '$2y$10$P7AMudk3TS34vtv/mVYqjuuIDTgcIFwjIA5vxAigTCRQlhMpiZ3Wa', 'admin', 'admin', 1),
  (2, 'mariano', '$2y$10$TOS6ImOg2OAj4GclcXOKeehOS7FkWYB0bUz9OvnLKeVhePECXS3vi', 'Laura', 'Sanz Ortega', 2),
  (3, 'damian', '$2y$10$IY7HZcM07lNldlndhVDHh.w0UXNxKX2orcgcYTot8Ce.D34l2bt86', 'Jordi', 'Ferrer Camps', 2),
  (4, 'david', '$2y$10$bHKo5j3izajIcvm9TXU72e1phzeWmbmhZ2qTKa1TUjDdwfxWJHCAi', 'Aitana', 'Romero Gil', 2),
  (5, 'alejandro', '$2y$10$SBQrpfvQepXIfwHFjXmbt.5M9nw1Rvh02bh0ku66jzUWu/phOiNNW', 'Pau', 'Molina Serra', 2),
  (6, 'lucia', '$2y$10$tT4QbfeLC/at7Tq4wdPB6eu5VtYTjfqFiodQSkxMX.W8AzY6xe3V.', 'Irene', 'Castro Vega', 2);


-- ocupaciones (273 filas)
INSERT INTO ocupaciones (id_ocupacion, id_modulo, id_usuario, num_jugadores, fecha_inicio, fecha_fin) VALUES
  (1, 1, 6, 3, '2026-09-01 17:45:00', '2026-09-01 19:15:00'),
  (2, 4, 2, 5, '2026-09-02 13:30:00', '2026-09-02 16:30:00'),
  (3, 12, 1, 4, '2026-09-02 15:00:00', '2026-09-02 17:00:00'),
  (4, 22, 6, 4, '2026-09-02 18:00:00', '2026-09-02 20:00:00'),
  (5, 22, 3, 4, '2026-09-02 20:15:00', '2026-09-02 22:15:00'),
  (6, 36, 2, 2, '2026-09-03 12:45:00', '2026-09-03 14:45:00'),
  (7, 7, 1, 5, '2026-09-03 13:00:00', '2026-09-03 16:00:00'),
  (8, 27, 2, 3, '2026-09-03 15:00:00', '2026-09-03 16:30:00'),
  (9, 9, 2, 2, '2026-09-03 16:30:00', '2026-09-03 18:00:00'),
  (10, 4, 5, 5, '2026-09-03 17:30:00', '2026-09-03 21:30:00'),
  (11, 20, 3, 1, '2026-09-03 17:30:00', '2026-09-03 18:30:00'),
  (12, 24, 4, 1, '2026-09-03 17:30:00', '2026-09-03 18:30:00'),
  (13, 37, 4, 1, '2026-09-03 18:30:00', '2026-09-03 20:00:00'),
  (14, 22, 1, 4, '2026-09-04 14:30:00', '2026-09-04 16:00:00'),
  (15, 28, 3, 2, '2026-09-04 15:45:00', '2026-09-04 17:45:00'),
  (16, 18, 5, 1, '2026-09-04 19:15:00', '2026-09-04 20:15:00'),
  (17, 12, 3, 5, '2026-09-05 11:30:00', '2026-09-05 14:00:00'),
  (18, 15, 2, 1, '2026-09-05 16:45:00', '2026-09-05 18:45:00'),
  (19, 4, 3, 3, '2026-09-05 17:00:00', '2026-09-05 19:30:00'),
  (20, 1, 3, 4, '2026-09-05 17:45:00', '2026-09-05 19:15:00'),
  (21, 4, 5, 5, '2026-09-05 19:45:00', '2026-09-05 20:45:00'),
  (22, 27, 4, 4, '2026-09-05 20:00:00', '2026-09-05 22:00:00'),
  (23, 32, 1, 5, '2026-09-06 15:30:00', '2026-09-06 17:00:00'),
  (24, 27, 6, 3, '2026-09-06 17:15:00', '2026-09-06 19:15:00'),
  (25, 18, 5, 2, '2026-09-06 18:00:00', '2026-09-06 19:30:00'),
  (26, 7, 6, 5, '2026-09-06 19:00:00', '2026-09-06 23:00:00'),
  (27, 12, 5, 5, '2026-09-06 19:00:00', '2026-09-06 21:00:00'),
  (28, 27, 4, 3, '2026-09-06 20:45:00', '2026-09-06 22:45:00'),
  (29, 12, 6, 5, '2026-09-07 18:15:00', '2026-09-07 19:15:00'),
  (30, 35, 1, 5, '2026-09-08 12:45:00', '2026-09-08 14:15:00'),
  (31, 31, 2, 1, '2026-09-08 14:15:00', '2026-09-08 16:15:00'),
  (32, 6, 5, 1, '2026-09-08 17:45:00', '2026-09-08 19:45:00'),
  (33, 4, 3, 4, '2026-09-08 20:00:00', '2026-09-08 22:00:00'),
  (34, 20, 2, 1, '2026-09-09 16:30:00', '2026-09-09 17:30:00'),
  (35, 18, 3, 2, '2026-09-11 10:45:00', '2026-09-11 11:45:00'),
  (36, 14, 3, 1, '2026-09-11 14:15:00', '2026-09-11 15:45:00'),
  (37, 27, 1, 3, '2026-09-11 14:15:00', '2026-09-11 18:15:00'),
  (38, 12, 4, 4, '2026-09-11 17:45:00', '2026-09-11 20:15:00'),
  (39, 29, 3, 2, '2026-09-12 12:00:00', '2026-09-12 16:00:00'),
  (40, 3, 3, 2, '2026-09-12 12:30:00', '2026-09-12 15:00:00'),
  (41, 14, 2, 2, '2026-09-12 13:30:00', '2026-09-12 14:30:00'),
  (42, 28, 2, 1, '2026-09-12 15:15:00', '2026-09-12 16:15:00'),
  (43, 24, 1, 2, '2026-09-12 16:45:00', '2026-09-12 18:45:00'),
  (44, 15, 5, 1, '2026-09-12 17:45:00', '2026-09-12 19:45:00'),
  (45, 8, 5, 1, '2026-09-12 20:00:00', '2026-09-12 22:00:00'),
  (46, 27, 1, 4, '2026-09-13 12:00:00', '2026-09-13 14:30:00'),
  (47, 12, 2, 5, '2026-09-13 14:30:00', '2026-09-13 16:30:00'),
  (48, 27, 1, 2, '2026-09-13 15:15:00', '2026-09-13 16:15:00'),
  (49, 11, 3, 1, '2026-09-13 19:30:00', '2026-09-13 21:00:00'),
  (50, 19, 3, 2, '2026-09-14 12:30:00', '2026-09-14 15:00:00');
INSERT INTO ocupaciones (id_ocupacion, id_modulo, id_usuario, num_jugadores, fecha_inicio, fecha_fin) VALUES
  (51, 4, 2, 3, '2026-09-14 12:45:00', '2026-09-14 14:45:00'),
  (52, 17, 2, 3, '2026-09-14 14:00:00', '2026-09-14 16:30:00'),
  (53, 26, 2, 1, '2026-09-14 15:45:00', '2026-09-14 19:45:00'),
  (54, 7, 4, 4, '2026-09-14 17:45:00', '2026-09-14 19:45:00'),
  (55, 21, 5, 1, '2026-09-15 17:00:00', '2026-09-15 18:00:00'),
  (56, 17, 6, 4, '2026-09-15 17:15:00', '2026-09-15 18:45:00'),
  (57, 24, 1, 2, '2026-09-17 12:30:00', '2026-09-17 13:30:00'),
  (58, 12, 2, 5, '2026-09-17 16:45:00', '2026-09-17 18:15:00'),
  (59, 27, 6, 2, '2026-09-18 17:45:00', '2026-09-18 19:45:00'),
  (60, 27, 5, 3, '2026-09-18 20:15:00', '2026-09-18 21:15:00'),
  (61, 35, 1, 3, '2026-09-19 13:15:00', '2026-09-19 16:15:00'),
  (62, 12, 3, 4, '2026-09-19 14:00:00', '2026-09-19 16:00:00'),
  (63, 28, 2, 2, '2026-09-19 15:15:00', '2026-09-19 16:45:00'),
  (64, 13, 2, 2, '2026-09-19 15:30:00', '2026-09-19 18:30:00'),
  (65, 32, 3, 5, '2026-09-19 15:30:00', '2026-09-19 18:30:00'),
  (66, 1, 4, 5, '2026-09-19 18:00:00', '2026-09-19 20:00:00'),
  (67, 12, 6, 5, '2026-09-19 18:00:00', '2026-09-19 19:30:00'),
  (68, 1, 6, 4, '2026-09-19 20:45:00', '2026-09-19 22:45:00'),
  (69, 9, 3, 1, '2026-09-20 15:00:00', '2026-09-20 16:30:00'),
  (70, 28, 2, 2, '2026-09-20 16:45:00', '2026-09-20 18:45:00'),
  (71, 25, 4, 1, '2026-09-20 17:00:00', '2026-09-20 18:00:00'),
  (72, 12, 4, 4, '2026-09-20 18:15:00', '2026-09-20 19:15:00'),
  (73, 10, 6, 1, '2026-09-20 19:45:00', '2026-09-20 21:45:00'),
  (74, 4, 3, 5, '2026-09-20 20:00:00', '2026-09-20 22:00:00'),
  (75, 12, 1, 5, '2026-09-21 12:15:00', '2026-09-21 14:45:00'),
  (76, 2, 2, 2, '2026-09-21 15:00:00', '2026-09-21 16:30:00'),
  (77, 14, 2, 1, '2026-09-21 15:15:00', '2026-09-21 16:15:00'),
  (78, 35, 6, 4, '2026-09-21 17:15:00', '2026-09-21 19:15:00'),
  (79, 1, 5, 5, '2026-09-21 17:30:00', '2026-09-21 18:30:00'),
  (80, 19, 6, 2, '2026-09-21 18:30:00', '2026-09-21 20:30:00'),
  (81, 1, 4, 5, '2026-09-21 20:00:00', '2026-09-21 22:00:00'),
  (82, 4, 3, 3, '2026-09-22 20:15:00', '2026-09-22 22:15:00'),
  (83, 33, 2, 2, '2026-09-23 14:45:00', '2026-09-23 15:45:00'),
  (84, 13, 3, 2, '2026-09-24 11:45:00', '2026-09-24 13:45:00'),
  (85, 18, 2, 1, '2026-09-24 13:00:00', '2026-09-24 15:00:00'),
  (86, 6, 3, 2, '2026-09-24 16:30:00', '2026-09-24 19:00:00'),
  (87, 4, 3, 5, '2026-09-24 17:00:00', '2026-09-24 18:00:00'),
  (88, 1, 4, 4, '2026-09-24 18:15:00', '2026-09-24 19:45:00'),
  (89, 21, 4, 1, '2026-09-24 18:45:00', '2026-09-24 19:45:00'),
  (90, 32, 6, 3, '2026-09-24 19:00:00', '2026-09-24 20:00:00'),
  (91, 17, 1, 4, '2026-09-25 15:00:00', '2026-09-25 17:00:00'),
  (92, 12, 3, 4, '2026-09-25 16:30:00', '2026-09-25 19:30:00'),
  (93, 18, 1, 2, '2026-09-26 12:15:00', '2026-09-26 16:15:00'),
  (94, 20, 3, 1, '2026-09-26 13:15:00', '2026-09-26 14:15:00'),
  (95, 17, 3, 4, '2026-09-26 16:15:00', '2026-09-26 20:15:00'),
  (96, 12, 1, 5, '2026-09-26 16:45:00', '2026-09-26 19:45:00'),
  (97, 20, 1, 1, '2026-09-27 13:00:00', '2026-09-27 14:30:00'),
  (98, 23, 1, 2, '2026-09-27 13:45:00', '2026-09-27 14:45:00'),
  (99, 4, 2, 3, '2026-09-27 14:00:00', '2026-09-27 18:00:00'),
  (100, 14, 2, 2, '2026-09-27 14:00:00', '2026-09-27 17:00:00');
INSERT INTO ocupaciones (id_ocupacion, id_modulo, id_usuario, num_jugadores, fecha_inicio, fecha_fin) VALUES
  (101, 23, 1, 1, '2026-09-27 15:15:00', '2026-09-27 19:15:00'),
  (102, 30, 3, 1, '2026-09-27 16:45:00', '2026-09-27 19:45:00'),
  (103, 18, 4, 1, '2026-09-27 18:00:00', '2026-09-27 21:00:00'),
  (104, 4, 6, 5, '2026-09-27 18:15:00', '2026-09-27 19:15:00'),
  (105, 13, 3, 1, '2026-09-27 18:45:00', '2026-09-27 21:15:00'),
  (106, 18, 5, 1, '2026-09-27 21:45:00', '2026-09-27 23:15:00'),
  (107, 4, 2, 5, '2026-09-28 15:00:00', '2026-09-28 16:00:00'),
  (108, 22, 3, 4, '2026-09-28 17:15:00', '2026-09-28 18:45:00'),
  (109, 1, 6, 3, '2026-09-28 18:15:00', '2026-09-28 20:15:00'),
  (110, 22, 5, 4, '2026-09-28 19:30:00', '2026-09-28 21:30:00'),
  (111, 27, 1, 3, '2026-09-29 15:45:00', '2026-09-29 19:45:00'),
  (112, 7, 1, 5, '2026-09-29 16:00:00', '2026-09-29 17:00:00'),
  (113, 17, 6, 4, '2026-09-29 17:15:00', '2026-09-29 20:15:00'),
  (114, 13, 6, 2, '2026-09-29 17:45:00', '2026-09-29 19:45:00'),
  (115, 22, 4, 4, '2026-09-29 18:00:00', '2026-09-29 21:00:00'),
  (116, 21, 6, 1, '2026-09-29 18:15:00', '2026-09-29 20:15:00'),
  (117, 22, 6, 4, '2026-09-29 22:00:00', '2026-09-29 23:00:00'),
  (118, 32, 2, 4, '2026-10-01 14:15:00', '2026-10-01 15:15:00'),
  (119, 7, 2, 4, '2026-10-01 15:00:00', '2026-10-01 16:30:00'),
  (120, 17, 5, 4, '2026-10-01 18:45:00', '2026-10-01 19:45:00'),
  (121, 17, 1, 4, '2026-10-02 15:00:00', '2026-10-02 18:00:00'),
  (122, 1, 3, 5, '2026-10-02 15:15:00', '2026-10-02 17:15:00'),
  (123, 1, 3, 3, '2026-10-02 18:15:00', '2026-10-02 22:15:00'),
  (124, 4, 3, 3, '2026-10-03 15:00:00', '2026-10-03 18:00:00'),
  (125, 7, 2, 5, '2026-10-03 15:15:00', '2026-10-03 17:15:00'),
  (126, 6, 2, 2, '2026-10-03 15:45:00', '2026-10-03 17:15:00'),
  (127, 8, 6, 2, '2026-10-03 17:00:00', '2026-10-03 18:30:00'),
  (128, 27, 5, 2, '2026-10-03 18:00:00', '2026-10-03 21:00:00'),
  (129, 7, 6, 5, '2026-10-03 18:15:00', '2026-10-03 20:15:00'),
  (130, 7, 3, 3, '2026-10-03 21:00:00', '2026-10-03 22:30:00'),
  (131, 19, 3, 2, '2026-10-04 13:30:00', '2026-10-04 15:00:00'),
  (132, 32, 2, 5, '2026-10-04 15:30:00', '2026-10-04 19:30:00'),
  (133, 8, 2, 2, '2026-10-04 16:30:00', '2026-10-04 20:30:00'),
  (134, 21, 2, 1, '2026-10-04 16:30:00', '2026-10-04 18:30:00'),
  (135, 1, 5, 5, '2026-10-04 18:30:00', '2026-10-04 20:30:00'),
  (136, 14, 1, 2, '2026-10-05 12:45:00', '2026-10-05 13:45:00'),
  (137, 2, 2, 1, '2026-10-05 16:45:00', '2026-10-05 18:45:00'),
  (138, 33, 2, 1, '2026-10-06 14:15:00', '2026-10-06 15:15:00'),
  (139, 20, 4, 1, '2026-10-07 17:45:00', '2026-10-07 19:15:00'),
  (140, 4, 4, 5, '2026-10-07 18:15:00', '2026-10-07 21:15:00'),
  (141, 4, 1, 4, '2026-10-08 11:00:00', '2026-10-08 14:00:00'),
  (142, 14, 5, 1, '2026-10-08 18:00:00', '2026-10-08 19:00:00'),
  (143, 1, 5, 4, '2026-10-08 18:30:00', '2026-10-08 20:00:00'),
  (144, 19, 3, 2, '2026-10-08 20:15:00', '2026-10-08 23:15:00'),
  (145, 13, 2, 2, '2026-10-09 14:30:00', '2026-10-09 16:00:00'),
  (146, 17, 4, 4, '2026-10-09 17:30:00', '2026-10-09 19:30:00'),
  (147, 27, 3, 4, '2026-10-09 18:00:00', '2026-10-09 19:00:00'),
  (148, 1, 3, 3, '2026-10-10 13:00:00', '2026-10-10 14:30:00'),
  (149, 19, 2, 2, '2026-10-10 15:45:00', '2026-10-10 17:15:00'),
  (150, 33, 2, 2, '2026-10-10 16:00:00', '2026-10-10 18:00:00');
INSERT INTO ocupaciones (id_ocupacion, id_modulo, id_usuario, num_jugadores, fecha_inicio, fecha_fin) VALUES
  (151, 12, 3, 5, '2026-10-10 17:00:00', '2026-10-10 20:00:00'),
  (152, 17, 6, 3, '2026-10-10 17:00:00', '2026-10-10 18:00:00'),
  (153, 27, 3, 2, '2026-10-10 18:00:00', '2026-10-10 20:30:00'),
  (154, 4, 5, 3, '2026-10-10 19:30:00', '2026-10-10 20:30:00'),
  (155, 17, 6, 3, '2026-10-10 19:30:00', '2026-10-10 23:30:00'),
  (156, 1, 3, 5, '2026-10-11 14:00:00', '2026-10-11 15:30:00'),
  (157, 13, 2, 1, '2026-10-11 14:30:00', '2026-10-11 17:00:00'),
  (158, 7, 3, 4, '2026-10-11 18:00:00', '2026-10-11 20:00:00'),
  (159, 4, 6, 3, '2026-10-11 18:30:00', '2026-10-11 20:00:00'),
  (160, 25, 4, 1, '2026-10-11 19:30:00', '2026-10-11 20:30:00'),
  (161, 4, 4, 3, '2026-10-11 20:15:00', '2026-10-11 22:15:00'),
  (162, 7, 6, 3, '2026-10-11 20:30:00', '2026-10-11 22:30:00'),
  (163, 17, 1, 2, '2026-10-12 15:30:00', '2026-10-12 17:30:00'),
  (164, 22, 5, 4, '2026-10-12 18:15:00', '2026-10-12 19:15:00'),
  (165, 28, 2, 2, '2026-10-13 16:00:00', '2026-10-13 19:00:00'),
  (166, 2, 2, 2, '2026-10-13 16:15:00', '2026-10-13 18:15:00'),
  (167, 12, 2, 4, '2026-10-13 16:45:00', '2026-10-13 18:45:00'),
  (168, 27, 3, 3, '2026-10-13 19:00:00', '2026-10-13 21:00:00'),
  (169, 4, 6, 5, '2026-10-13 19:45:00', '2026-10-13 21:45:00'),
  (170, 3, 3, 2, '2026-10-14 11:45:00', '2026-10-14 14:45:00'),
  (171, 10, 1, 1, '2026-10-14 12:30:00', '2026-10-14 14:30:00'),
  (172, 1, 1, 4, '2026-10-14 14:30:00', '2026-10-14 16:00:00'),
  (173, 14, 2, 2, '2026-10-14 15:30:00', '2026-10-14 17:00:00'),
  (174, 37, 3, 1, '2026-10-14 20:15:00', '2026-10-14 23:15:00'),
  (175, 37, 3, 2, '2026-10-15 12:00:00', '2026-10-15 14:00:00'),
  (176, 27, 2, 4, '2026-10-15 14:45:00', '2026-10-15 18:45:00'),
  (177, 27, 5, 4, '2026-10-15 19:15:00', '2026-10-15 20:15:00'),
  (178, 30, 2, 1, '2026-10-17 14:00:00', '2026-10-17 15:00:00'),
  (179, 19, 3, 2, '2026-10-17 14:45:00', '2026-10-17 16:45:00'),
  (180, 12, 1, 4, '2026-10-17 15:15:00', '2026-10-17 16:15:00'),
  (181, 27, 4, 2, '2026-10-17 17:00:00', '2026-10-17 18:30:00'),
  (182, 1, 3, 3, '2026-10-17 18:45:00', '2026-10-17 21:45:00'),
  (183, 22, 3, 4, '2026-10-17 19:30:00', '2026-10-17 22:00:00'),
  (184, 17, 3, 4, '2026-10-17 20:30:00', '2026-10-17 22:00:00'),
  (185, 23, 1, 1, '2026-10-18 15:45:00', '2026-10-18 17:15:00'),
  (186, 5, 1, 2, '2026-10-18 16:15:00', '2026-10-18 19:15:00'),
  (187, 1, 3, 3, '2026-10-18 17:30:00', '2026-10-18 20:00:00'),
  (188, 2, 3, 2, '2026-10-18 17:45:00', '2026-10-18 18:45:00'),
  (189, 17, 4, 3, '2026-10-18 19:45:00', '2026-10-18 20:45:00'),
  (190, 1, 5, 5, '2026-10-18 20:15:00', '2026-10-18 23:15:00'),
  (191, 22, 6, 4, '2026-10-19 17:45:00', '2026-10-19 21:45:00'),
  (192, 6, 4, 1, '2026-10-19 18:00:00', '2026-10-19 19:00:00'),
  (193, 17, 5, 4, '2026-10-19 18:00:00', '2026-10-19 20:00:00'),
  (194, 19, 3, 2, '2026-10-19 18:00:00', '2026-10-19 22:00:00'),
  (195, 1, 4, 5, '2026-10-19 18:30:00', '2026-10-19 22:30:00'),
  (196, 6, 3, 2, '2026-10-20 17:45:00', '2026-10-20 19:45:00'),
  (197, 35, 2, 5, '2026-10-21 13:15:00', '2026-10-21 15:15:00'),
  (198, 28, 1, 1, '2026-10-22 16:15:00', '2026-10-22 20:15:00'),
  (199, 4, 5, 5, '2026-10-22 18:30:00', '2026-10-22 19:30:00'),
  (200, 16, 2, 1, '2026-10-23 11:00:00', '2026-10-23 12:00:00');
INSERT INTO ocupaciones (id_ocupacion, id_modulo, id_usuario, num_jugadores, fecha_inicio, fecha_fin) VALUES
  (201, 8, 2, 1, '2026-10-23 11:30:00', '2026-10-23 13:30:00'),
  (202, 1, 3, 5, '2026-10-23 15:00:00', '2026-10-23 17:00:00'),
  (203, 10, 2, 1, '2026-10-23 15:15:00', '2026-10-23 16:15:00'),
  (204, 30, 3, 1, '2026-10-23 15:15:00', '2026-10-23 16:45:00'),
  (205, 27, 1, 4, '2026-10-23 16:45:00', '2026-10-23 18:15:00'),
  (206, 10, 3, 1, '2026-10-23 17:45:00', '2026-10-23 19:45:00'),
  (207, 2, 3, 2, '2026-10-24 13:15:00', '2026-10-24 14:45:00'),
  (208, 1, 2, 5, '2026-10-24 13:45:00', '2026-10-24 14:45:00'),
  (209, 22, 1, 2, '2026-10-24 16:30:00', '2026-10-24 18:00:00'),
  (210, 12, 5, 5, '2026-10-24 18:00:00', '2026-10-24 21:00:00'),
  (211, 13, 1, 2, '2026-10-25 11:45:00', '2026-10-25 14:15:00'),
  (212, 4, 1, 5, '2026-10-25 12:15:00', '2026-10-25 14:15:00'),
  (213, 22, 3, 4, '2026-10-25 12:45:00', '2026-10-25 15:45:00'),
  (214, 1, 2, 5, '2026-10-25 13:00:00', '2026-10-25 14:00:00'),
  (215, 17, 6, 4, '2026-10-25 17:30:00', '2026-10-25 21:30:00'),
  (216, 19, 4, 2, '2026-10-25 17:30:00', '2026-10-25 19:00:00'),
  (217, 7, 3, 4, '2026-10-25 17:45:00', '2026-10-25 19:15:00'),
  (218, 12, 6, 5, '2026-10-25 18:30:00', '2026-10-25 20:30:00'),
  (219, 28, 3, 2, '2026-10-25 19:00:00', '2026-10-25 21:00:00'),
  (220, 13, 3, 2, '2026-10-26 12:30:00', '2026-10-26 13:30:00'),
  (221, 3, 4, 2, '2026-10-26 19:15:00', '2026-10-26 20:15:00'),
  (222, 27, 2, 3, '2026-10-27 15:00:00', '2026-10-27 16:30:00'),
  (223, 4, 3, 5, '2026-10-27 16:45:00', '2026-10-27 18:45:00'),
  (224, 25, 2, 1, '2026-10-28 16:00:00', '2026-10-28 18:00:00'),
  (225, 18, 1, 1, '2026-10-28 16:45:00', '2026-10-28 18:15:00'),
  (226, 17, 5, 3, '2026-10-28 17:00:00', '2026-10-28 19:30:00'),
  (227, 20, 6, 1, '2026-10-28 18:15:00', '2026-10-28 19:15:00'),
  (228, 7, 1, 3, '2026-10-30 14:30:00', '2026-10-30 16:30:00'),
  (229, 27, 2, 4, '2026-10-30 15:00:00', '2026-10-30 16:00:00'),
  (230, 1, 5, 4, '2026-10-30 17:45:00', '2026-10-30 19:15:00'),
  (231, 4, 3, 5, '2026-10-30 18:45:00', '2026-10-30 19:45:00'),
  (232, 18, 2, 2, '2026-10-31 12:15:00', '2026-10-31 16:15:00'),
  (233, 4, 1, 5, '2026-10-31 16:45:00', '2026-10-31 20:45:00'),
  (234, 1, 3, 3, '2026-10-31 19:30:00', '2026-10-31 21:00:00'),
  (235, 7, 4, 5, '2026-10-31 20:15:00', '2026-10-31 22:15:00'),
  (236, 17, 3, 4, '2026-11-01 14:30:00', '2026-11-01 18:30:00'),
  (237, 27, 2, 2, '2026-11-01 14:30:00', '2026-11-01 15:30:00'),
  (238, 1, 2, 3, '2026-11-01 15:00:00', '2026-11-01 16:00:00'),
  (239, 35, 3, 5, '2026-11-01 18:00:00', '2026-11-01 21:00:00'),
  (240, 3, 6, 2, '2026-11-01 19:15:00', '2026-11-01 22:15:00'),
  (241, 9, 4, 2, '2026-11-01 19:30:00', '2026-11-01 20:30:00'),
  (242, 22, 4, 4, '2026-11-02 17:15:00', '2026-11-02 18:15:00'),
  (243, 18, 4, 2, '2026-11-02 18:00:00', '2026-11-02 20:00:00'),
  (244, 22, 1, 4, '2026-11-03 15:00:00', '2026-11-03 16:00:00'),
  (245, 27, 3, 4, '2026-11-03 18:45:00', '2026-11-03 19:45:00'),
  (246, 4, 1, 4, '2026-11-04 16:45:00', '2026-11-04 17:45:00'),
  (247, 12, 4, 4, '2026-11-04 17:00:00', '2026-11-04 20:00:00'),
  (248, 17, 2, 2, '2026-11-05 14:30:00', '2026-11-05 15:30:00'),
  (249, 9, 2, 2, '2026-11-05 16:15:00', '2026-11-05 19:15:00'),
  (250, 28, 1, 2, '2026-11-05 16:30:00', '2026-11-05 17:30:00');

INSERT INTO ocupaciones (id_ocupacion, id_modulo, id_usuario, num_jugadores, fecha_inicio, fecha_fin) VALUES
  (251, 18, 5, 2, '2026-11-05 17:15:00', '2026-11-05 21:15:00'),
  (252, 18, 2, 2, '2026-11-06 13:30:00', '2026-11-06 16:30:00'),
  (253, 12, 3, 5, '2026-11-06 15:15:00', '2026-11-06 17:45:00'),
  (254, 4, 2, 3, '2026-11-06 16:45:00', '2026-11-06 17:45:00'),
  (255, 15, 1, 1, '2026-11-07 15:00:00', '2026-11-07 18:00:00'),
  (256, 28, 6, 2, '2026-11-07 18:00:00', '2026-11-07 19:00:00'),
  (257, 28, 1, 2, '2026-11-08 12:00:00', '2026-11-08 13:30:00'),
  (258, 22, 3, 2, '2026-11-08 12:30:00', '2026-11-08 16:30:00'),
  (259, 35, 2, 3, '2026-11-08 13:15:00', '2026-11-08 14:15:00'),
  (260, 36, 3, 2, '2026-11-08 14:30:00', '2026-11-08 16:30:00'),
  (261, 2, 2, 2, '2026-11-08 16:15:00', '2026-11-08 18:15:00'),
  (262, 17, 3, 4, '2026-11-08 17:15:00', '2026-11-08 18:15:00'),
  (263, 27, 6, 3, '2026-11-08 18:30:00', '2026-11-08 19:30:00'),
  (264, 22, 2, 4, '2026-11-09 10:00:00', '2026-11-09 10:30:00'),
  (265, 9, 1, 1, '2026-11-09 10:15:00', '2026-11-09 11:00:00'),
  (266, 1, 1, 5, '2026-11-09 12:10:00', '2026-11-09 13:00:00'),
  (267, 10, 2, 1, '2026-11-09 12:45:00', '2026-11-09 13:00:00'),
  (268, 12, 3, 4, '2026-11-09 13:30:00', '2026-11-09 14:00:00'),
  (269, 17, 1, 3, '2026-11-09 13:50:00', '2026-11-09 14:00:00'),
  (270, 23, 4, 2, '2026-11-09 14:20:00', '2026-11-09 16:00:00'),
  (271, 30, 5, 1, '2026-11-09 14:40:00', '2026-11-09 16:00:00'),
  (272, 32, 6, 5, '2026-11-09 15:05:00', '2026-11-09 17:00:00'),
  (273, 37, 4, 2, '2026-11-09 15:15:00', '2026-11-09 17:00:00');

-- Ocupaciones abiertas (fecha_fin NULL) para poder probar en la demo el estado "Ocupado"
-- y que solo el usuario responsable pueda liberar el módulo.
INSERT INTO ocupaciones (id_ocupacion, id_modulo, id_usuario, num_jugadores, fecha_inicio, fecha_fin) VALUES
  (274, 5,  2, 2, '2026-11-10 15:30:00', NULL),
  (275, 18, 3, 2, '2026-11-10 15:45:00', NULL),
  (276, 24, 4, 2, '2026-11-10 16:00:00', NULL),
  (277, 32, 5, 4, '2026-11-10 16:10:00', NULL);

-- Personal con roles nuevos (contraseñas en el README).
INSERT INTO usuarios (id_usuario, username, password, nombre, apellido, id_rol) VALUES
  (7, 'gerente', '$2y$10$psmw2FTom0mJjBy7SH6SheAocShZ1rkZfwziEe75quR6p4gQz2/T2', 'Marta', 'Puig Soler', 3),
  (8, 'tecnico', '$2y$10$zC4ovI9MOb/2oHihjY8rSOap0CBdBmZsZkZjSq8bXiXvFfKJkwgU6', 'Óscar', 'Vidal Roca', 4);

-- Clientes de prueba (contraseña de todos: ClienteGaming2026!). Correos de ejemplo.com.
INSERT INTO clientes (id_cliente, email, telefono, password, nombre, apellido) VALUES
  (1, 'ana@ejemplo.com',   '600111222', '$2y$10$zFktNHO.zD8c8BpHZpnTbu3yG6EhGpawq1ej2AxnRAZR.q6oAAM2W', 'Ana', 'López Ruiz'),
  (2, 'marc@ejemplo.com',  '600333444', '$2y$10$zFktNHO.zD8c8BpHZpnTbu3yG6EhGpawq1ej2AxnRAZR.q6oAAM2W', 'Marc', 'Puig Vila'),
  (3, 'sara@ejemplo.com',  NULL,        '$2y$10$zFktNHO.zD8c8BpHZpnTbu3yG6EhGpawq1ej2AxnRAZR.q6oAAM2W', 'Sara', 'Martín Gómez');

-- Almacén: puestos listos (stock), 2 en incidencia (averiados) y 1 con una incidencia ya cerrada.
-- El admin y los gamemasters pueden sacar un puesto listo del almacén y ponerlo en un módulo.
INSERT INTO puestos_juego (id_puesto, codigo, id_modulo) VALUES
  (89, 'PC-ALM-01', NULL),
  (90, 'PC-ALM-02', NULL),
  (91, 'PC-ALM-03', NULL),
  (92, 'PC-ALM-04', NULL),
  (93, 'SIM-ALM-01', NULL),
  (94, 'VR-ALM-01', NULL),
  (95, 'VIP-ALM-01', NULL);

-- Ocupaciones del seed asignadas a admin: se reparten entre los gamemasters (ids 2 a 6).
UPDATE ocupaciones SET id_usuario = 2 + (id_ocupacion MOD 5) WHERE id_usuario = 1;

-- Reservas con fechas RELATIVAS al momento de importar el SQL, para que en la demo
-- siempre haya reservas en curso, pendientes, pasadas y canceladas.
-- @base = ahora redondeado hacia abajo al cuarto de hora.
SET @base = TIMESTAMP(CURDATE(), SEC_TO_TIME(FLOOR(TIME_TO_SEC(CURTIME()) / 900) * 900));
SET @hoy = TIMESTAMP(CURDATE());

INSERT INTO reservas (id_reserva, id_modulo, id_usuario, num_jugadores, fecha_inicio, fecha_fin, cancelada_en, creada_en) VALUES
  -- En curso ahora: el panel las muestra como "Ocupado".
  (1,  1,  2, 4, @base - INTERVAL 30 MINUTE, @base + INTERVAL 90 MINUTE, NULL, @base - INTERVAL 2 DAY),
  (2,  12, 3, 3, @base - INTERVAL 60 MINUTE, @base + INTERVAL 60 MINUTE, NULL, @base - INTERVAL 1 DAY),
  -- Pendientes en las próximas horas: el panel las muestra como "Reservado".
  (3,  2,  2, 2, @base + INTERVAL 2 HOUR,  @base + INTERVAL 4 HOUR,  NULL, @base - INTERVAL 3 HOUR),
  (4,  17, 4, 4, @base + INTERVAL 3 HOUR,  @base + INTERVAL 5 HOUR,  NULL, @base - INTERVAL 5 HOUR),
  (5,  28, 6, 2, @base + INTERVAL 6 HOUR,  @base + INTERVAL 8 HOUR,  NULL, @base - INTERVAL 1 DAY),
  -- Pendientes en otros días (incluida una maratón de 12 h: el local abre 24 h).
  (6,  33, 5, 2, @hoy + INTERVAL 1 DAY + INTERVAL 18 HOUR, @hoy + INTERVAL 1 DAY + INTERVAL 21 HOUR, NULL, @base - INTERVAL 1 DAY),
  (7,  35, 2, 5, @hoy + INTERVAL 2 DAY + INTERVAL 20 HOUR, @hoy + INTERVAL 3 DAY + INTERVAL 8 HOUR,  NULL, @base - INTERVAL 1 DAY),
  -- Cancelada.
  (8,  8,  4, 2, @hoy + INTERVAL 1 DAY + INTERVAL 12 HOUR, @hoy + INTERVAL 1 DAY + INTERVAL 13 HOUR, @base - INTERVAL 1 HOUR, @base - INTERVAL 2 DAY),
  -- Finalizadas (ya forman parte del historial).
  (9,  7,  6, 3, @hoy - INTERVAL 1 DAY + INTERVAL 17 HOUR, @hoy - INTERVAL 1 DAY + INTERVAL 19 HOUR, NULL, @hoy - INTERVAL 3 DAY),
  (10, 22, 3, 4, @hoy - INTERVAL 3 DAY + INTERVAL 22 HOUR, @hoy - INTERVAL 2 DAY + INTERVAL 1 HOUR, NULL, @hoy - INTERVAL 5 DAY),
  (11, 36, 5, 2, @hoy - INTERVAL 2 DAY + INTERVAL 16 HOUR, @hoy - INTERVAL 2 DAY + INTERVAL 18 HOUR + INTERVAL 30 MINUTE, NULL, @hoy - INTERVAL 4 DAY);

-- Reservas de clientes:
--  - hechas por el cliente desde el portal (sin gamemaster: id_usuario NULL)
--  - hechas por un gamemaster y vinculadas a un cliente (id_usuario + id_cliente)
INSERT INTO reservas (id_reserva, id_modulo, id_usuario, id_cliente, num_jugadores, fecha_inicio, fecha_fin, cancelada_en, creada_en) VALUES
  (12, 13, NULL, 1, 2, @hoy + INTERVAL 1 DAY + INTERVAL 17 HOUR, @hoy + INTERVAL 1 DAY + INTERVAL 19 HOUR, NULL, @base - INTERVAL 4 HOUR),
  (13, 30, NULL, 2, 1, @hoy + INTERVAL 3 DAY + INTERVAL 11 HOUR, @hoy + INTERVAL 3 DAY + INTERVAL 13 HOUR + INTERVAL 30 MINUTE, NULL, @base - INTERVAL 1 DAY),
  (14, 4,  NULL, 1, 4, @hoy - INTERVAL 5 DAY + INTERVAL 19 HOUR, @hoy - INTERVAL 5 DAY + INTERVAL 22 HOUR, NULL, @hoy - INTERVAL 8 DAY),
  (15, 18, NULL, 1, 2, @hoy - INTERVAL 6 DAY + INTERVAL 18 HOUR, @hoy - INTERVAL 6 DAY + INTERVAL 20 HOUR, @hoy - INTERVAL 7 DAY, @hoy - INTERVAL 9 DAY);
UPDATE reservas SET id_cliente = 1 WHERE id_reserva IN (3, 9);
UPDATE reservas SET id_cliente = 2 WHERE id_reserva = 10;
-- Algunas partidas sin reserva atendidas por un gamemaster y vinculadas a un cliente.
UPDATE ocupaciones SET id_cliente = 1 WHERE id_ocupacion IN (10, 40, 80, 120);
UPDATE ocupaciones SET id_cliente = 2 WHERE id_ocupacion IN (15, 55);

-- Movimientos de inventario de ejemplo.
INSERT INTO movimientos_puesto (id_puesto, tipo, id_modulo_origen, id_modulo_destino, id_usuario, fecha) VALUES
  (89, 'alta',       NULL, NULL, 1, @hoy - INTERVAL 20 DAY),
  (90, 'alta',       NULL, NULL, 1, @hoy - INTERVAL 20 DAY),
  (91, 'alta',       NULL, NULL, 1, @hoy - INTERVAL 20 DAY),
  (92, 'alta',       NULL, NULL, 1, @hoy - INTERVAL 20 DAY),
  (93, 'alta',       NULL, NULL, 1, @hoy - INTERVAL 15 DAY),
  (94, 'alta',       NULL, NULL, 1, @hoy - INTERVAL 15 DAY),
  (95, 'alta',       NULL, NULL, 1, @hoy - INTERVAL 10 DAY),
  (92, 'asignacion', NULL, 4,    1, @hoy - INTERVAL 9 DAY),
  (92, 'retirada',   4,    NULL, 8, @hoy - INTERVAL 2 DAY),
  (94, 'asignacion', NULL, 25,   1, @hoy - INTERVAL 8 DAY),
  (94, 'retirada',   25,   NULL, 3, @hoy - INTERVAL 1 DAY),
  (95, 'asignacion', NULL, 34,   1, @hoy - INTERVAL 9 DAY),
  (95, 'retirada',   34,   NULL, 8, @hoy - INTERVAL 4 DAY);

-- Incidencias de ejemplo: dos abiertas (en el almacén esperando reparación) y una ya cerrada.
INSERT INTO incidencias_puesto (id_puesto, tipo, descripcion, id_modulo_origen, id_usuario_abre, abierta_en, id_usuario_cierra, cerrada_en, nota_cierre) VALUES
  (92, 'averia',     'No enciende: puede ser la fuente de alimentación.', 4,  8, @hoy - INTERVAL 2 DAY, NULL, NULL, NULL),
  (94, 'periferico', 'Gafas de realidad virtual con una lente rota.',     25, 3, @hoy - INTERVAL 1 DAY, NULL, NULL, NULL),
  (95, 'revision',   'Se calentaba demasiado: revisar ventilación.',      34, 8, @hoy - INTERVAL 4 DAY, 8, @hoy - INTERVAL 3 DAY, 'Limpiado el polvo del ventilador. Funciona bien.');

-- ---------- DATOS PARA LA VIDEOEXPOSICIÓN ----------

-- Los puestos con una incidencia abierta quedan marcados como averiados.
UPDATE puestos_juego SET estado = 'averiado'
WHERE id_puesto IN (SELECT id_puesto FROM incidencias_puesto WHERE cerrada_en IS NULL);

-- Módulo S2-T2A (id 5, Duo): ocupado ahora por 2 jugadores y con un TERCER puesto (PC-ALM-01 sale del almacén).
-- Sirve para el paso 34b: intentar sacar dos puestos de un módulo de tres con 2 jugadores (solo puede salir uno).
UPDATE puestos_juego SET id_modulo = 5 WHERE id_puesto = 89;
INSERT INTO movimientos_puesto (id_puesto, tipo, id_modulo_origen, id_modulo_destino, id_usuario, fecha) VALUES
  (89, 'asignacion', NULL, 5, 1, @hoy - INTERVAL 1 DAY);

-- Una gamemaster con historial variado (carla) para borrarla en el paso 37.
-- No tiene ninguna ocupación abierta, así que el sistema la deja eliminar (mariano sí tiene una y NO se puede).
INSERT INTO usuarios (id_usuario, username, password, nombre, apellido, id_rol) VALUES
  (9, 'carla', '$2y$10$TOS6ImOg2OAj4GclcXOKeehOS7FkWYB0bUz9OvnLKeVhePECXS3vi', 'Carla', 'Navarro Pons', 2);

INSERT INTO ocupaciones (id_ocupacion, id_modulo, id_usuario, num_jugadores, fecha_inicio, fecha_fin) VALUES
  (278, 15, 9, 1, @hoy - INTERVAL 2 DAY + INTERVAL 18 HOUR, @hoy - INTERVAL 2 DAY + INTERVAL 20 HOUR),
  (279, 16, 9, 1, @hoy - INTERVAL 1 DAY + INTERVAL 12 HOUR, @hoy - INTERVAL 1 DAY + INTERVAL 14 HOUR);

INSERT INTO reservas (id_reserva, id_modulo, id_usuario, num_jugadores, fecha_inicio, fecha_fin, cancelada_en, creada_en) VALUES
  -- En curso ahora.
  (16, 9,  9, 2, @base - INTERVAL 30 MINUTE, @base + INTERVAL 90 MINUTE, NULL, @base - INTERVAL 1 DAY),
  -- Pendientes (mañana).
  (17, 10, 9, 1, @hoy + INTERVAL 1 DAY + INTERVAL 10 HOUR, @hoy + INTERVAL 1 DAY + INTERVAL 12 HOUR, NULL, @base - INTERVAL 5 HOUR),
  (18, 14, 9, 2, @hoy + INTERVAL 1 DAY + INTERVAL 20 HOUR, @hoy + INTERVAL 1 DAY + INTERVAL 22 HOUR, NULL, @base - INTERVAL 5 HOUR),
  -- Ya finalizada.
  (19, 11, 9, 1, @hoy - INTERVAL 1 DAY + INTERVAL 9 HOUR, @hoy - INTERVAL 1 DAY + INTERVAL 11 HOUR, NULL, @hoy - INTERVAL 3 DAY);

-- Snapshots: copiamos cómo eran zona, sala, módulo y usuario en el momento del registro.
UPDATE ocupaciones AS o
INNER JOIN modulos AS m ON m.id_modulo = o.id_modulo
INNER JOIN salas AS s ON s.id_sala = m.id_sala
INNER JOIN zonas AS z ON z.id_zona = s.id_zona
INNER JOIN tipos_modulo AS tm ON tm.id_tipo_modulo = m.id_tipo_modulo
INNER JOIN usuarios AS u ON u.id_usuario = o.id_usuario
SET o.nombre_zona_snapshot = z.nombre,
    o.id_zona_snapshot = z.id_zona,
    o.id_sala_snapshot = s.id_sala,
    o.nombre_sala_snapshot = s.nombre,
    o.codigo_modulo_snapshot = m.codigo,
    o.tipo_modulo_snapshot = tm.nombre,
    o.capacidad_modulo_snapshot = tm.capacidad,
    o.nombre_usuario_snapshot = u.nombre,
    o.apellido_usuario_snapshot = u.apellido;

UPDATE reservas AS r
INNER JOIN modulos AS m ON m.id_modulo = r.id_modulo
INNER JOIN salas AS s ON s.id_sala = m.id_sala
INNER JOIN zonas AS z ON z.id_zona = s.id_zona
INNER JOIN tipos_modulo AS tm ON tm.id_tipo_modulo = m.id_tipo_modulo
LEFT JOIN usuarios AS u ON u.id_usuario = r.id_usuario
SET r.nombre_zona_snapshot = z.nombre,
    r.id_zona_snapshot = z.id_zona,
    r.id_sala_snapshot = s.id_sala,
    r.nombre_sala_snapshot = s.nombre,
    r.codigo_modulo_snapshot = m.codigo,
    r.tipo_modulo_snapshot = tm.nombre,
    r.nombre_usuario_snapshot = u.nombre,
    r.apellido_usuario_snapshot = u.apellido;

-- ---------- CONSULTAS DE COMPROBACIÓN (opcionales) ----------
-- Capacidad real de cada módulo (puestos operativos) frente a la nominal del tipo:
-- SELECT m.codigo, tm.capacidad AS nominal, COUNT(p.id_puesto) AS real_operativos
-- FROM modulos m JOIN tipos_modulo tm ON tm.id_tipo_modulo = m.id_tipo_modulo
-- LEFT JOIN puestos_juego p ON p.id_modulo = m.id_modulo AND p.estado = 'operativo'
-- GROUP BY m.id_modulo, m.codigo, tm.capacidad;
--
-- Reservas que se solapan con una franja (así se comprueba la viabilidad):
-- SELECT * FROM reservas WHERE id_modulo = 1 AND cancelada_en IS NULL
--   AND fecha_inicio < '2026-12-31 20:00' AND fecha_fin > '2026-12-31 18:00';
--
-- Ocupaciones y reservas de un gamemaster (antes y después de borrarlo, paso 37):
-- SELECT id_ocupacion, id_usuario, nombre_usuario_snapshot FROM ocupaciones WHERE nombre_usuario_snapshot = 'Carla';
-- SELECT id_reserva, id_usuario, nombre_usuario_snapshot FROM reservas WHERE nombre_usuario_snapshot = 'Carla';
