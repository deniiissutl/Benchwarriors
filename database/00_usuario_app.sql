-- =====================================================================
--  BENCH WARRIORS · Usuario de MariaDB/MySQL para la aplicación
--  Se ejecuta con un usuario administrador (root…). Se puede repetir
--  sin problema: si el usuario ya existía, le vuelve a poner la contraseña.
--  Debe coincidir con includes/config.php.
-- =====================================================================

CREATE USER IF NOT EXISTS 'benchwarriors'@'localhost' IDENTIFIED BY 'benchwarriors';
CREATE USER IF NOT EXISTS 'benchwarriors'@'127.0.0.1' IDENTIFIED BY 'benchwarriors';

-- Por si ya existía con otra contraseña
ALTER USER 'benchwarriors'@'localhost' IDENTIFIED BY 'benchwarriors';
ALTER USER 'benchwarriors'@'127.0.0.1' IDENTIFIED BY 'benchwarriors';

GRANT SELECT, INSERT, UPDATE, DELETE ON benchwarriors.* TO 'benchwarriors'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON benchwarriors.* TO 'benchwarriors'@'127.0.0.1';

FLUSH PRIVILEGES;
