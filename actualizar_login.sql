-- Ejecutar UNA SOLA VEZ en phpMyAdmin (base de datos gustoff) si NO quieres volver a importar gustoff.sql.
-- 1) Arregla el inicio de sesión: guarda las contraseñas con hash (antes estaban en texto plano).
--    admin@gustoff.com   -> Admin123
--    usuario@gustoff.com -> User456
UPDATE usuarios SET clave_hash = '$2y$10$zAg6HpeEjK8oAFmE9AGiB.dHmIrqkKzD25Ljqblov1zRAVFciiO3S' WHERE correo = 'admin@gustoff.com';
UPDATE usuarios SET clave_hash = '$2y$10$vQwnqKIRL0lvD1fd7WY6T.HzNbja/cLVDjGVMmrt2lI/a7m5zBwNu' WHERE correo = 'usuario@gustoff.com';

-- 2) Registro de accesos para que el administrador vea quién ingresa.
CREATE TABLE IF NOT EXISTS accesos (
  id_acceso int(11) NOT NULL AUTO_INCREMENT,
  id_usuario int(11) DEFAULT NULL,
  correo varchar(120) NOT NULL,
  nombre varchar(100) DEFAULT NULL,
  rol varchar(20) DEFAULT NULL,
  evento enum('ingreso','fallido','salida') NOT NULL DEFAULT 'ingreso',
  ip varchar(45) DEFAULT NULL,
  navegador varchar(255) DEFAULT NULL,
  fecha timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id_acceso),
  KEY id_usuario (id_usuario),
  KEY fecha (fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
