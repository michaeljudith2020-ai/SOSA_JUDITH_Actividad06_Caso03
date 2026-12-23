# SOSA_JUDITH_Actividad06_Caso03
**Actividad 06 – Caso 03: Merma de papel en una imprenta**  
IESTP Benjamín Franklin · Taller de Programación Web · Ing. Fernando Leandro Flores Coayla

## Requisitos
- PHP 8.1 o superior (recomendado PHP 8.2), extensiones PDO y pdo_mysql.
- MySQL 8.0 o superior.
- Composer 2.
- Laragon o entorno equivalente.

## Instalación en Laragon (Windows)
1. Descomprime esta carpeta dentro de `C:\laragon\www\` y conserva el nombre `SOSA_JUDITH_Actividad06_Caso03`.
2. Abre Laragon y pulsa **Start All**. Comprueba que Apache y MySQL estén activos.
3. Abre HeidiSQL desde Laragon. Ejecuta el contenido completo de `sql/01-instalacion.sql`.
4. Ejecuta después `sql/02-datos-prueba.sql` y `sql/03-procedimiento-resumen.sql`, en ese orden.
5. Abre una terminal en la carpeta del proyecto. Ejecuta `composer install`.
6. Abre `config/ejemplo.php` y revisa los valores locales de conexión. Si tu MySQL tiene otra contraseña o puerto, edita esos valores y guarda el archivo.
7. En el navegador visita `http://localhost/SOSA_JUDITH_Actividad06_Caso03/public/`.

## Cuentas de demostración
Contraseña para todas: `password`
- `operador.centro` – operador, sede Centro.
- `jefe.centro` – jefe, sede Centro.
- `auditor.centro` – auditoría, sede Centro.
- `operador.sur`, `jefe.sur`, `auditor.sur` – roles equivalentes de sede Sur.

## Recorrido recomendado
1. Entra como `operador.centro`.
2. Abre el tiraje de demostración `TIR-CEN-001` (ya está en revisión) para inspeccionar los datos iniciales; para practicar un envío nuevo, crea un tiraje y registra dos resmas.
3. Para enviar un borrador, introduce código de resma y cantidades. La suma útil + descartado + devuelto debe igualar lo entregado; el motivo es obligatorio si hay descartes.
4. Sal y entra como `jefe.centro`. Abre el expediente enviado. El jefe no puede aprobar un tiraje propio.
5. Confirma con una clave de envío de 12–80 caracteres. El sistema bloquea el tiraje, vuelve a comprobar versión y contenido, calcula merma y registra resultado, devoluciones, incidencia si corresponde, confirmación e historial dentro de una transacción.
6. Entra como `auditor.centro` o `jefe.centro` y consulta el resumen por fechas. Exporta CSV desde el mismo filtro.
7. Prueba sede Sur intentando abrir un ID de Centro. Debe responder 403 y no revelar los datos.
8. Ejecuta la verificación MySQLi: `php sql/04-verificacion-mysqli-solo-lectura.php`.

## Regla de merma
Consumo = útiles + descartados. Merma (%) = descartados / consumo × 100. La devolución se excluye del consumo y solo ella genera movimiento de retorno al almacén. La incidencia se crea si el valor exacto supera 5%; 5% exacto no genera incidencia.

## Pruebas
La matriz P01–P08, la variación individual y las consultas están en `pruebas/`. Para repetir pruebas, restaura la base desde los SQL de instalación y datos. En pruebas de concurrencia o fallo parcial utiliza una base de pruebas separada y dos sesiones/conexiones.

## Git
Desde la carpeta del proyecto:
```bash
git init
git add .
git commit -m "Actividad 06 Caso 03 - control de merma"
git branch -M main
git remote add origin https://github.com/TU-USUARIO/SOSA_JUDITH_Actividad06_Caso03.git
git push -u origin main
```
Crea primero el repositorio vacío en GitHub y reemplaza `TU-USUARIO` por tu usuario real. No puedo crear un repositorio remoto dentro de tu cuenta sin acceso/autorización; el comando deja preparado el enlace.

## Alcance y revisión honesta
Este paquete es una base funcional de demostración para ejecutar el flujo principal, con SQL, arquitectura, reporte, CSV y documentación. La guía exige además evidencias reales, concurrencia P08, fallo inducido P06, validación completa de todos los escenarios y diagramas ajustados: deben ejecutarse y documentarse antes de entregar. El formulario web permite capturar dos resmas por envío; para P03/P04/P06/P08 se requiere preparar los datos o inyectar el fallo en un entorno de pruebas. No presentar resultados esperados como si fueran resultados ya ejecutados.
