USE merma_imprenta;
DROP PROCEDURE IF EXISTS sp_resumen_merma;
DELIMITER $$
CREATE PROCEDURE sp_resumen_merma(IN p_sede INT,IN p_desde DATE,IN p_hasta DATE)
BEGIN
 SELECT t.codigo,s.nombre AS sede,DATE(r.creado_en) AS fecha,
        SUM(r.pliegos_consumidos) AS pliegos_consumidos,
        SUM(r.descartados) AS descartados,SUM(r.devueltos) AS devueltos,
        CASE WHEN SUM(r.pliegos_consumidos)>0
             THEN 100*SUM(r.descartados)/SUM(r.pliegos_consumidos) ELSE 0 END AS merma_porcentaje,
        MAX(r.incidencia) AS incidencia
 FROM resultados r JOIN tirajes t ON t.id=r.tiraje_id JOIN sedes s ON s.id=t.sede_id
 WHERE t.sede_id=p_sede AND DATE(r.creado_en) BETWEEN p_desde AND p_hasta
 GROUP BY t.id,s.nombre,DATE(r.creado_en) ORDER BY fecha DESC,t.codigo;
END$$
DELIMITER ;
