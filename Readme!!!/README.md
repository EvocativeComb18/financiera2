# Cambios realizados, en el servidor local se modificó el docker-compose.yml 
# Los cambios principales fueron
    
volumes:
  db_data:

scheduler:
    image: php:8.2-cli
    container_name: financiera_scheduler
    volumes:
      - .:/var/www/html
    depends_on:
      - mariadb
    entrypoint: [ "sh", "-c", "while true; do php /var/www/html/reports/generate_reports.php --start=$(date -d '7 days ago' +%Y-%m-%d) --end=$(date +%Y-%m-%d); sleep 86400; done" ]


# La carpeta de fpdf se movió hacia la raíz para ser utilizada posteriormente.

# Se creó la carpeta "reports" dentro de la cual hay 1 capeta nueva y 1 nuevo archivo php "generate_reports" usado para generar los reportes semanalmente dentro del sistema
# Dentro de la carpeta output se guardan todos los archivos pdf de los reportes.


# !! Cambios importantes, se aregaron para obtener la semana de pago de forma más eficiente, si embargo, no son necesarios (al menos por el momento)
# Dentro de la base de datos, se agregaron los campos:
    ALTER TABLE pagos
    ADD COLUMN semana INT NOT NULL AFTER fecha_pago,
    ADD COLUMN year INT NOT NULL AFTER semana;
# dentro de la tabla de pagos para llevar un contro semanal más exacto de los pagos realizados.
# # # !! también se agregó un delimitador para obtener la semana y año más especificamente y sin que el usuario las tenga que agregar por si mismo
  DELIMITER //

CREATE TRIGGER set_pago_week_year
BEFORE INSERT ON pagos
FOR EACH ROW
BEGIN
    SET NEW.semana = WEEK(NEW.fecha_pago, 1);
    SET NEW.year = YEAR(NEW.fecha_pago);
END//

DELIMITER ;

  cada pago queda registrado con semana correcta
  aunque se registre tarde, queda bien
  aunque el usuario no lo ponga, se llena solo

  # !! Para su eliminación: ALTER TABLE pagos DROP COLUMN semana, DROP COLUMN year;

# !! se creó la carpeta  /reports y la carpeta /reports/output utilizadas para guardar los archivos pdf que se generan
# Se creó la tabla "cierre_semanal", se ve asi:
CREATE TABLE cierre_semanal (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    cobrador_id BIGINT NOT NULL,
    semana INT NOT NULL,
    year INT NOT NULL,
    total_cobrado DECIMAL(10,2) NOT NULL,
    comision DECIMAL(10,2) NOT NULL,
    fecha_generado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cobrador_id) REFERENCES usuarios(id)
);

# ayuda a procesar la creación de los pdfs, además de trabajar en conjunto con el archivo encontrado en /cierre/generar_cierre.php

# !!Cómo generar los reportes en sistema Docker? 
## Reporte normal, copie y pegue en el cmd, en su carpeta raiz de el proyecto, por ejemplo: cd downloads/financiera-master/financiera.

docker exec -it financiera_web php /var/www/html/reports/generate_reports.php --start=2025-11-01 --end=2025-11-30

#Reporte semanal + comisiones + pagos.

docker exec -it financiera_web php /var/www/html/reports/generate_cierre_semanal.php cobrador=1 semana=46 year=2025

# se adjuntan inserts opcionales para probar el sistema en un entorno local. 

Pago 1.
INSERT INTO pagos (pagare_id, tipo_pago, monto, fecha_pago, semana, year, registrado_por)
VALUES (1, 'total', 500.00, '2025-11-10', WEEK('2025-11-10', 1), YEAR('2025-11-10'), 1);

PAgo 2
INSERT INTO pagos (pagare_id, tipo_pago, monto, fecha_pago, semana, year, registrado_por)
VALUES (1, 'parcial', 300.00, '2025-11-11', WEEK('2025-11-11', 1), YEAR('2025-11-11'), 1);

PAgo 3
INSERT INTO pagos (pagare_id, tipo_pago, monto, fecha_pago, semana, year, registrado_por)
VALUES (2, 'preferente', 700.00, '2025-11-12', WEEK('2025-11-12', 1), YEAR('2025-11-12'), 1);

# Insert Utilizado de Clientes

INSERT INTO clientes (
    nombre_completo,
    fecha_nacimiento,
    email,
    telefono,
    genero,
    id_vendedor,
    ruta_firma,
    estado
) VALUES
('María López Hernández', '1990-04-12', 'maria.lopez@example.com', '5512345678', 'F', NULL, '/firmas/maria_lopez.png', 'Activo'),
('Carlos Ramírez Soto', '1985-09-25', 'carlos.ramirez@example.com', '5523456789', 'M', NULL, '/firmas/carlos_ramirez.png', 'Activo'),
('Lucía Torres Díaz', '1993-02-18', 'lucia.torres@example.com', '5534567890', 'F', NULL, '/firmas/lucia_torres.png', 'Activo');


# Insert utilizado de Prestamos asociados

INSERT INTO prestamos (
    cliente_id,
    monto,
    plazo,
    tasa_interes,
    estado,
    ruta_firma_prestamo,
    fecha_solicitud,
    estado_solicitud,
    monto_autorizado,
    plazo_semanas,
    frecuencia_pago
) VALUES
-- Préstamo de María López
(2, 3200.00, 12, 10.00, 'Pendiente', '/firmas/maria_prestamo.png', '2025-11-02 09:30:00', 'aprobado', 3000.00, 12, 'semanal'),

-- Préstamo de Carlos Ramírez
(3, 4500.00, 20, 11.50, 'Pendiente', '/firmas/carlos_prestamo.png', '2025-11-04 11:00:00', 'pendiente', 4000.00, 20, 'semanal'),

-- Préstamo de Lucía Torres
(4, 2700.00, 10, 9.75, 'Pendiente', '/firmas/lucia_prestamo.png', '2025-11-08 16:15:00', 'pendiente', 2500.00, 10, 'semanal');

