SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET CHARACTER SET utf8mb4;

DROP DATABASE IF EXISTS torneo_futbol;

CREATE DATABASE torneo_futbol
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE torneo_futbol;

CREATE TABLE usuario (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(120) NOT NULL UNIQUE,
    contrasena_hash VARCHAR(255) NOT NULL,
    rol ENUM('ADMIN', 'DUENO', 'JUGADOR') NOT NULL,
    estado ENUM('ACTIVO', 'INACTIVO') DEFAULT 'ACTIVO',
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE inicio_sesion (
    id_sesion INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NULL,
    correo_intento VARCHAR(120),
    fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP,
    ip VARCHAR(45),
    resultado ENUM('EXITOSO', 'FALLIDO') NOT NULL,
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)
);

CREATE TABLE torneo (
    id_torneo INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NULL,
    estado ENUM('PROGRAMADO', 'ACTIVO', 'FINALIZADO') DEFAULT 'PROGRAMADO'
);

CREATE TABLE equipo (
    id_equipo INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    entrenador VARCHAR(100),
    logo VARCHAR(255) NULL,
    fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('ACTIVO', 'INACTIVO') DEFAULT 'ACTIVO'
);

CREATE TABLE equipo_usuario (
    id_equipo_usuario INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    id_equipo INT NOT NULL,
    rol_equipo ENUM('DUENO', 'ENTRENADOR') NOT NULL,
    fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario),
    FOREIGN KEY (id_equipo) REFERENCES equipo(id_equipo)
);

CREATE TABLE jugador (
    id_jugador INT AUTO_INCREMENT PRIMARY KEY,
    id_equipo INT NOT NULL,
    id_usuario INT NULL,
    nombre VARCHAR(100) NOT NULL,
    edad INT,
    posicion VARCHAR(50),
    numero_camiseta INT,
    estado ENUM('ACTIVO', 'INACTIVO') DEFAULT 'ACTIVO',
    FOREIGN KEY (id_equipo) REFERENCES equipo(id_equipo),
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)
);

CREATE TABLE torneo_equipo (
    id_torneo_equipo INT AUTO_INCREMENT PRIMARY KEY,
    id_torneo INT NOT NULL,
    id_equipo INT NOT NULL,
    fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('INSCRITO', 'ELIMINADO') DEFAULT 'INSCRITO',
    UNIQUE KEY torneo_equipo_unico (id_torneo, id_equipo),
    FOREIGN KEY (id_torneo) REFERENCES torneo(id_torneo),
    FOREIGN KEY (id_equipo) REFERENCES equipo(id_equipo)
);

CREATE TABLE partido (
    id_partido INT AUTO_INCREMENT PRIMARY KEY,
    id_torneo INT NOT NULL,
    id_equipo_local INT NOT NULL,
    id_equipo_visitante INT NOT NULL,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    marcador_local INT DEFAULT 0,
    marcador_visitante INT DEFAULT 0,
    estado ENUM('PROGRAMADO', 'JUGADO', 'CANCELADO') DEFAULT 'PROGRAMADO',
    FOREIGN KEY (id_torneo) REFERENCES torneo(id_torneo),
    FOREIGN KEY (id_equipo_local) REFERENCES equipo(id_equipo),
    FOREIGN KEY (id_equipo_visitante) REFERENCES equipo(id_equipo)
);

CREATE TABLE tarjeta (
    id_tarjeta INT AUTO_INCREMENT PRIMARY KEY,
    id_partido INT NOT NULL,
    id_jugador INT NOT NULL,
    tipo ENUM('AMARILLA', 'ROJA') NOT NULL,
    minuto INT NOT NULL,
    FOREIGN KEY (id_partido) REFERENCES partido(id_partido),
    FOREIGN KEY (id_jugador) REFERENCES jugador(id_jugador)
);

CREATE TABLE tabla_posicion (
    id_posicion INT AUTO_INCREMENT PRIMARY KEY,
    id_torneo_equipo INT NOT NULL,
    partidos_jugados INT DEFAULT 0,
    partidos_ganados INT DEFAULT 0,
    partidos_empatados INT DEFAULT 0,
    partidos_perdidos INT DEFAULT 0,
    goles_favor INT DEFAULT 0,
    goles_contra INT DEFAULT 0,
    diferencia_goles INT DEFAULT 0,
    puntos INT DEFAULT 0,
    FOREIGN KEY (id_torneo_equipo) REFERENCES torneo_equipo(id_torneo_equipo)
);

INSERT INTO usuario (nombre, correo, contrasena_hash, rol) VALUES
('Administrador Liga', 'admin@liga.com', SHA2('admin123', 256), 'ADMIN'),
('Dueño Halcones FC', 'dueno@halcones.com', SHA2('dueno123', 256), 'DUENO'),
('Jugador Halcones FC', 'jugador@halcones.com', SHA2('jugador123', 256), 'JUGADOR');

INSERT INTO torneo (nombre, fecha_inicio, fecha_fin, estado) VALUES
('Torneo Apertura 2026', '2026-06-01', '2026-08-30', 'ACTIVO');

INSERT INTO equipo (nombre, entrenador, logo) VALUES
('Halcones FC', 'Carlos López', NULL),
('Tigres del Norte', 'Miguel Santos', NULL),
('Leones Rojos', 'Jorge Martínez', NULL),
('Águilas Azules', 'Raúl Hernández', NULL);

INSERT INTO equipo_usuario (id_usuario, id_equipo, rol_equipo) VALUES
(2, 1, 'DUENO');

INSERT INTO jugador (id_equipo, id_usuario, nombre, edad, posicion, numero_camiseta) VALUES
(1, 3, 'Luis Pérez', 21, 'Delantero', 9),
(1, NULL, 'Juan Gómez', 23, 'Portero', 1),
(1, NULL, 'Pedro Torres', 22, 'Defensa', 4),
(2, NULL, 'Mario Ruiz', 24, 'Delantero', 10),
(2, NULL, 'Alex Flores', 20, 'Mediocampista', 8),
(3, NULL, 'Diego Luna', 25, 'Defensa', 5),
(4, NULL, 'Hugo Ramírez', 19, 'Portero', 12);

INSERT INTO torneo_equipo (id_torneo, id_equipo) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4);

INSERT INTO partido 
(id_torneo, id_equipo_local, id_equipo_visitante, fecha, hora, marcador_local, marcador_visitante, estado) 
VALUES
(1, 1, 2, '2026-06-05', '18:00:00', 2, 1, 'JUGADO'),
(1, 3, 4, '2026-06-06', '19:00:00', 0, 0, 'JUGADO'),
(1, 1, 3, '2026-06-12', '18:00:00', 0, 0, 'PROGRAMADO');

INSERT INTO tarjeta (id_partido, id_jugador, tipo, minuto) VALUES
(1, 1, 'AMARILLA', 35),
(1, 4, 'ROJA', 70);