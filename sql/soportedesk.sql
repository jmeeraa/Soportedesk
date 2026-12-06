-- ============================================================
-- SoporteDesk · Gestor de incidencias IT
-- Script de creación de la base de datos y datos de ejemplo
-- ============================================================

SET NAMES utf8mb4;

DROP DATABASE IF EXISTS soportedesk;
CREATE DATABASE soportedesk CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE soportedesk;

-- Usuarios: los "usuario" abren incidencias y los "tecnico" las gestionan
CREATE TABLE tbl_usuarios (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  nombre    VARCHAR(60)  NOT NULL,
  email     VARCHAR(100) NOT NULL UNIQUE,
  password  VARCHAR(255) NOT NULL,
  rol       ENUM('usuario', 'tecnico') NOT NULL DEFAULT 'usuario',
  creado    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE tbl_categorias (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  nombre  VARCHAR(45) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE tbl_etiquetas (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  nombre  VARCHAR(45) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE tbl_incidencias (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  titulo        VARCHAR(100)  NOT NULL,
  descripcion   VARCHAR(2000) NOT NULL,
  id_categoria  INT NOT NULL,
  prioridad     ENUM('baja', 'media', 'alta', 'critica') NOT NULL DEFAULT 'media',
  estado        ENUM('abierta', 'en_curso', 'resuelta', 'cerrada') NOT NULL DEFAULT 'abierta',
  id_usuario    INT NOT NULL,
  id_tecnico    INT NULL,
  captura       VARCHAR(255) NULL,
  creada        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizada   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_categoria) REFERENCES tbl_categorias(id),
  FOREIGN KEY (id_usuario)   REFERENCES tbl_usuarios(id),
  FOREIGN KEY (id_tecnico)   REFERENCES tbl_usuarios(id)
) ENGINE=InnoDB;

-- Tabla intermedia N:M (una incidencia tiene varias etiquetas)
CREATE TABLE tbl_incidencias_etiquetas (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  id_incidencia  INT NOT NULL,
  id_etiqueta    INT NOT NULL,
  FOREIGN KEY (id_incidencia) REFERENCES tbl_incidencias(id),
  FOREIGN KEY (id_etiqueta)   REFERENCES tbl_etiquetas(id)
) ENGINE=InnoDB;

CREATE TABLE tbl_comentarios (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  id_incidencia  INT NOT NULL,
  id_usuario     INT NOT NULL,
  texto          VARCHAR(1000) NOT NULL,
  creado         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_incidencia) REFERENCES tbl_incidencias(id),
  FOREIGN KEY (id_usuario)    REFERENCES tbl_usuarios(id)
) ENGINE=InnoDB;

-- Historial: cada cambio importante de una incidencia queda registrado
CREATE TABLE tbl_historial (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  id_incidencia  INT NOT NULL,
  id_usuario     INT NOT NULL,
  accion         VARCHAR(150) NOT NULL,
  creado         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_incidencia) REFERENCES tbl_incidencias(id),
  FOREIGN KEY (id_usuario)    REFERENCES tbl_usuarios(id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Datos de ejemplo
-- Técnico:  tecnico@soportedesk.local / Tecnico123
-- Usuaria:  ana@soportedesk.local     / Usuario123
-- ------------------------------------------------------------
INSERT INTO tbl_usuarios (nombre, email, password, rol) VALUES
('Laura Técnica', 'tecnico@soportedesk.local', '$2y$10$tTu/FWJMro/e54CjX1AEuutS9mn38KXKo4d5a2R0OO.SoVeE3dEmu', 'tecnico'),
('Ana García',    'ana@soportedesk.local',     '$2y$10$NENlm96DUwFMAuVPAnKhPe2X46uoawmvT0kRk/XHbzDYJcpKTX46y', 'usuario'),
('Marc Puig',     'marc@soportedesk.local',    '$2y$10$NENlm96DUwFMAuVPAnKhPe2X46uoawmvT0kRk/XHbzDYJcpKTX46y', 'usuario');

INSERT INTO tbl_categorias (nombre) VALUES
('Hardware'), ('Software'), ('Red y conectividad'), ('Cuentas y accesos'), ('Impresoras'), ('Correo');

INSERT INTO tbl_etiquetas (nombre) VALUES
('Portátil'), ('Sobremesa'), ('Wifi'), ('VPN'), ('Teletrabajo'), ('Licencias'), ('SAP'), ('Bloquea mi trabajo');

INSERT INTO tbl_incidencias (titulo, descripcion, id_categoria, prioridad, estado, id_usuario, id_tecnico, creada, actualizada) VALUES
('No conecta la VPN desde casa', 'Desde esta mañana la VPN da error de autenticación al conectar desde casa. En la oficina funciona bien.', 3, 'alta', 'en_curso', 2, 1, NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 1 DAY),
('La impresora de la planta 2 imprime en blanco', 'Las hojas salen en blanco aunque el tóner está nuevo. Ya he probado a apagarla y encenderla.', 5, 'media', 'abierta', 3, NULL, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY),
('Necesito acceso a la transacción de pedidos en SAP', 'Me han cambiado de departamento y necesito permisos para crear pedidos de compra en SAP.', 4, 'media', 'resuelta', 2, 1, NOW() - INTERVAL 5 DAY, NOW() - INTERVAL 3 DAY),
('El portátil se apaga solo', 'El portátil se apaga sin avisar cuando lleva un rato encendido. Se calienta mucho por la parte de abajo.', 1, 'critica', 'abierta', 3, NULL, NOW() - INTERVAL 3 HOUR, NOW() - INTERVAL 3 HOUR);

INSERT INTO tbl_incidencias_etiquetas (id_incidencia, id_etiqueta) VALUES
(1, 4), (1, 5), (1, 8), (2, 2), (3, 7), (4, 1), (4, 8);

INSERT INTO tbl_comentarios (id_incidencia, id_usuario, texto, creado) VALUES
(1, 1, 'Hola Ana, he revisado tu cuenta y el certificado de la VPN había caducado. Te envío uno nuevo.', NOW() - INTERVAL 1 DAY),
(3, 1, 'Permisos asignados al rol de compras. Cierra sesión en SAP y vuelve a entrar.', NOW() - INTERVAL 3 DAY),
(3, 2, '¡Funciona! Gracias.', NOW() - INTERVAL 3 DAY);

INSERT INTO tbl_historial (id_incidencia, id_usuario, accion, creado) VALUES
(1, 2, 'Incidencia creada', NOW() - INTERVAL 2 DAY),
(1, 1, 'Asignada a Laura Técnica', NOW() - INTERVAL 1 DAY),
(1, 1, 'Estado: abierta → en curso', NOW() - INTERVAL 1 DAY),
(2, 3, 'Incidencia creada', NOW() - INTERVAL 1 DAY),
(3, 2, 'Incidencia creada', NOW() - INTERVAL 5 DAY),
(3, 1, 'Estado: abierta → resuelta', NOW() - INTERVAL 3 DAY),
(4, 3, 'Incidencia creada', NOW() - INTERVAL 3 HOUR);
