-- Consultas de inspección; todas son de solo lectura.
SELECT t.codigo,t.estado,t.version,s.nombre sede,c.usuario operador
FROM tirajes t JOIN sedes s ON s.id=t.sede_id JOIN cuentas c ON c.id=t.creado_por ORDER BY t.id;
SELECT t.codigo,p.resma_codigo,p.entregados,p.utiles,p.descartados,p.devueltos,p.motivo,
       (p.utiles+p.descartados+p.devueltos=p.entregados) AS cuadra
FROM partes p JOIN tirajes t ON t.id=p.tiraje_id ORDER BY t.id,p.id;
SELECT * FROM resultados ORDER BY id DESC;
SELECT * FROM incidencias ORDER BY id DESC;
SELECT * FROM movimientos_almacen ORDER BY id DESC;
SELECT clave,huella,cuenta_id,tiraje_id,resultado_id FROM confirmaciones ORDER BY id DESC;
