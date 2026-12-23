# Evidencias – SOSA JUDITH – Actividad 06 Caso 03

**Proyecto:** Merma de papel en una imprenta (`SOSA_JUDITH_Actividad06_Caso03`)  
**Estudiante:** Judith Sosa  
**Entorno:** Windows / Laragon (Apache + MySQL) / Visual Studio Code / PHP + MySQLi + PDO  

---

## 1. Capturas incluidas en `capturas/`

| Archivo | Descripción | Estado |
|---|---|---|
| `capturas/01-entorno-bd.png` | Laragon con Apache y MySQL activos y base de datos `merma_imprenta` | ✅ Incluida |
| `capturas/03-devolucion-correccion.png` | Flujo de devolución para corrección con motivo | ✅ Incluida |
| `capturas/04-expediente-resmas.png` | Expediente con las dos resmas (A y B) | ✅ Incluida (nombre corregido) |
| `capturas/06-p01-5-sin-incidencia.png` | Resultado P01: 5 % exacto y sin incidencia | ✅ Incluida |
| `capturas/08-reporte-y-csv.png` | Reporte de resumen en pantalla y archivo CSV | ✅ Incluida |
| `capturas/10-terminal-mysqli.png` | Terminal con `php sql/04-verificacion-mysqli-solo-lectura.php` | ✅ Incluida |
| `capturas/12-calcular-merma.png` | Prueba matemática local `php pruebas/calcular-merma.php` | ✅ Incluida |

---

## 2. Matriz de pruebas P01–P08 y variación individual

| Prueba | Cuenta / Sede | Resultado esperado | Resultado real | Evidencia / Captura | Commit Git |
|---|---|---|---|---|---|
| **P01** | `operador.centro` / `jefe.centro` (Centro) | Consumo 900, descartes 45, merma 5.000 % exacto, sin incidencia, regresan 100 | Verificado en navegador | `capturas/06-p01-5-sin-incidencia.png` | `[Pendiente]` |
| **P02** | Centro | A: 449/31/20, B: 405/15/80 → 46 descartes (5.111… %), 1 incidencia | `[Pendiente]` | `[Pendiente: p02-merma-46-incidencia.png]` | `[Pendiente]` |
| **P03** | Centro | Redistribuir devolución de B a A (A devuelve 100, B 0) → rechazo de cierre | `[Pendiente]` | `[Pendiente: p03-redistribucion-devoluciones.png]` | `[Pendiente]` |
| **P04** | Centro | Motivo de descarte de B vacío → bloquea cierre y conserva stock | `[Pendiente]` | `[Pendiente: p04-sin-motivo-b.png]` | `[Pendiente]` |
| **P05** | `jefe.sur` / `auditor.sur` (Sur) | Abrir ID de Centro → HTTP 403; reporte y CSV no exponen Centro | `[Pendiente]` | `[Pendiente: p05-acceso-ajeno-403.png]` | `[Pendiente]` |
| **P06** | BD de pruebas | Fallo parcial → ROLLBACK completo sin cambios ni clave consumida; luego envío exitoso | `[Pendiente]` | `[Pendiente: p06-falla-parcial-rollback.png]` | `[Pendiente]` |
| **P07** | Centro | Reintento igual recupera resultado; misma clave con cambio → HTTP 409 | `[Pendiente]` | `[Pendiente: p07-reintento-y-409.png]` | `[Pendiente]` |
| **P08** | Dos sesiones autorizadas | Dos confirmaciones v1 con claves distintas → una pasa a v2, otra recibe 409 | `[Pendiente]` | `[Pendiente: p08-concurrencia-409.png]` | `[Pendiente]` |
| **Variación individual** | Centro | B: 395/15/90 → consumo 890, merma 45/890 = 5.056179… %, genera incidencia | `[Pendiente]` | `[Pendiente: var-b-10-utiles-devueltos.png]` | `[Pendiente]` |

---

## 3. Verificaciones adicionales y diagramas

- **Verificación MySQLi solo lectura:** `php sql/04-verificacion-mysqli-solo-lectura.php` (`capturas/10-terminal-mysqli.png`)
- **Prueba matemática local:** `php pruebas/calcular-merma.php` (`capturas/12-calcular-merma.png`)
- **Diagramas UML:** `diagramas/01-casos-uso.mmd`, `diagramas/02-secuencia.mmd`, `diagramas/03-clases.mmd`
