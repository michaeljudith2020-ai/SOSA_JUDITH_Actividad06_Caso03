USE merma_imprenta;
INSERT INTO sedes(nombre) VALUES('Centro'),('Sur');
-- Contraseña común de demostración: password
INSERT INTO cuentas(nombre,usuario,password_hash,rol,sede_id) VALUES
('Operador Centro','operador.centro','$2y$12$lRdqbzoQYGQN.PM8JIsyD.9TQOlXTPfG0Qki7uWrtlP3.ukQqyWcO','operador',1),
('Jefe Centro','jefe.centro','$2y$12$lRdqbzoQYGQN.PM8JIsyD.9TQOlXTPfG0Qki7uWrtlP3.ukQqyWcO','jefe',1),
('Auditor Centro','auditor.centro','$2y$12$lRdqbzoQYGQN.PM8JIsyD.9TQOlXTPfG0Qki7uWrtlP3.ukQqyWcO','auditoria',1),
('Operador Sur','operador.sur','$2y$12$lRdqbzoQYGQN.PM8JIsyD.9TQOlXTPfG0Qki7uWrtlP3.ukQqyWcO','operador',2),
('Jefe Sur','jefe.sur','$2y$12$lRdqbzoQYGQN.PM8JIsyD.9TQOlXTPfG0Qki7uWrtlP3.ukQqyWcO','jefe',2),
('Auditor Sur','auditor.sur','$2y$12$lRdqbzoQYGQN.PM8JIsyD.9TQOlXTPfG0Qki7uWrtlP3.ukQqyWcO','auditoria',2);
INSERT INTO tirajes(codigo,sede_id,creado_por,origen,estado,version) VALUES('TIR-CEN-001',1,1,'Orden de producción OP-001','revision',1),('TIR-SUR-001',2,4,'Orden de producción OP-002','revision',1);
INSERT INTO partes(tiraje_id,resma_codigo,entregados,utiles,descartados,devueltos,motivo) VALUES
(1,'A',500,450,30,20,'Corte'),(1,'B',500,405,15,80,'Mancha'),
(2,'C',500,450,30,20,'Corte'),(2,'D',500,405,15,80,'Mancha');
INSERT INTO historial(tiraje_id,cuenta_id,accion,version,detalle) VALUES(1,1,'enviar_revision',1,'Datos iniciales para práctica'),(2,4,'enviar_revision',1,'Datos iniciales para práctica');
