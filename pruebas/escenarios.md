# Matriz de pruebas P01–P08 y variación individual

Restaurar la base con `sql/01-instalacion.sql` y `sql/02-datos-prueba.sql` (y `sql/03-procedimiento-resumen.sql`) antes de cada caso, salvo continuidad indicada.

- **Sede Centro:** tiraje `TIR-CEN-001`, versión `1`, estado `revision`.
- **Cuentas Centro:** `operador.centro` prepara; `jefe.centro` (cuenta distinta) confirma.
- **Sede Sur:** debe usar sus propias cuentas (`operador.sur`, `jefe.sur`, `auditor.sur`).
- **Contraseña común de prueba:** `password`.

## Escenarios de prueba

| Prueba | Preparación / acción | Resultado esperado | Captura sugerida |
|---|---|---|---|
| **P01** | A: 450 útiles, 30 descarte, 20 devuelto. B: 405 útiles, 15 descarte, 80 devuelto. Cerrar. | Consumo 900, descartes 45, merma 5.000%; sin incidencia; regresan 100. | `p01-merma-5-exacto.png` |
| **P02** | En A cambia un útil por descarte: A 449/31/20; B igual (405/15/80). | Consumo 900, descartes 46; 5.111111…%; una incidencia. | `p02-merma-46-incidencia.png` |
| **P03** | Intercambia la devolución de B a A sin cambiar otros totales (A devuelve 100, B 0). | Rechazo por reglas de correspondencia de resma/entrega o validación de datos de línea; no cierre. | `p03-redistribucion-devoluciones.png` |
| **P04** | Deja motivo de descarte de B vacío. | Bloquea cierre; sin resultado ni movimiento de almacén. | `p04-sin-motivo-b.png` |
| **P05** | Inicia como jefe/auditor Sur e intenta abrir ID de Centro y consultar/exportar. | HTTP 403 o listado vacío; no filtra ni expone Centro. | `p05-acceso-ajeno-403.png` |
| **P06** | En entorno de pruebas, provoca fallo de escritura después de crear resultado y antes de terminar. | ROLLBACK completo: sin resultado, movimientos, incidencia ni clave consumida. Retirar fallo y reenviar. | `p06-falla-parcial-rollback.png` |
| **P07** | Tras P01 repite misma clave, cuenta, tiraje y contenido; después cambia contenido con esa clave. | Primer reintento recupera resultado original; contenido cambiado recibe 409; sin segundo movimiento. | `p07-reintento-y-409.png` |
| **P08** | Dos sesiones autorizadas confirman versión 1 con claves distintas. | Una confirma y avanza a versión 2; la otra recibe 409. Resumen y CSV coinciden. | `p08-concurrencia-409.png` |

## Variación individual

En B transformar **10 útiles en devoluciones**:
- **B queda:** `395` útiles, `15` descartados y `90` devueltos.
- **Descartes totales:** permanecen en `45` (30 + 15).
- **Consumo:** baja de `900` a `890` (450 + 30 + 395 + 15).
- **Merma:** `45 / 890 × 100 = 5.056179…%`, por tanto **supera el 5% y genera incidencia**.
- **Verificación:** contrastar con `resultados.porcentaje_merma` e `incidencias` en MySQL.
- **Captura sugerida:** `var-b-10-utiles-devueltos.png`.

## Evidencia requerida por prueba

Para cada escenario (P01–P08 y variación individual) registrar en `evidencias.md`:

- Cuenta y sede utilizada.
- Datos de entrada y pasos ejecutados.
- Resultado esperado vs. resultado real observado.
- Consulta SQL usada para verificación y estado de las tablas antes/después.
- Respuesta HTTP y captura de pantalla del navegador (guardada en `capturas/`).
- Hash/ID del commit Git correspondiente.