-- =====================================================================
--  BENCH WARRIORS · Usuario de MariaDB/MySQL para la aplicación
--  Se ejecuta una sola vez, con un usuario administrador (root…).
--  Debe coincidir con includes/config.php.
-- =====================================================================

CREATE USER IF NOT EXISTS 'benchwarriors'@'localhost' IDENTIFIED BY 'benchwarriors';
CREATE USER IF NOT EXISTS 'benchwarriors'@'127.0.0.1' IDENTIFIED BY 'benchwarriors';

GRANT SELECT, INSERT, UPDATE, DELETE ON benchwarriors.* TO 'benchwarriors'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON benchwarriors.* TO 'benchwarriors'@'127.0.0.1';

FLUSH PRIVILEGES;
