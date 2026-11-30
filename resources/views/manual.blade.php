@extends('layouts.app')
@section('content')
<h1>Manual de Usuario</h1>
<p class="lead">Guia rapida de uso del sistema Car Wash Hernandez &mdash; Proyecto Integrador UES Ciclo II-2026.</p>

<div class="card">
<h2>1. Inicio de sesion</h2>
<p>Acceda a <code>http://localhost:8090</code>. Ingrese su correo y contrasena. Si olvido su contrasena, use el enlace <b>Olvide mi contrasena</b> para recibir un correo de restablecimiento (Mailpit en desarrollo: puerto 8025).</p>
<p><b>Roles disponibles:</b></p>
<div class="scroll"><table>
<thead><tr><th>Rol</th><th>Lectura</th><th>Escritura</th><th>Usuarios</th></tr></thead>
<tbody>
<tr><td><span class="tag">admin</span></td><td>Todo</td><td>Todo</td><td>Crear, editar, eliminar</td></tr>
<tr><td><span class="tag">editor</span></td><td>Todo</td><td>Todo excepto usuarios</td><td>No</td></tr>
<tr><td><span class="tag">viewer</span></td><td>Todo</td><td>Nada</td><td>No</td></tr>
</tbody></table></div>
</div>

<div class="card">
<h2>2. Dashboard (Inicio)</h2>
<p>Muestra un resumen ejecutivo con:</p>
<ul>
<li>Estados financieros (ingresos, costos, gastos, utilidad).</li>
<li>Conciliacion de ingresos por tres metodos.</li>
<li>Rentabilidad por servicio (precio, costo, margen).</li>
<li>Niveles de evidencia del sistema.</li>
</ul>
</div>

<div class="card">
<h2>3. Modulo de Empresa</h2>
<p><b>Ruta:</b> Menu &rarr; Empresa y tasas.</p>
<p>Configure los parametros globales: nombre de la empresa, TMAR (%), ISR (%), metodo de depreciacion predeterminado (linea recta / suma de digitos / saldo decreciente doble), y periodo contable (fecha inicio y fin).</p>
</div>

<div class="card">
<h2>4. Fuentes de Informacion</h2>
<p><b>Ruta:</b> Menu &rarr; Fuentes y evidencias.</p>
<p>Registre cada fuente documental (factura, cotizacion, entrevista, fotografia) con su archivo adjunto (PDF, JPG, PNG, WebP, maximo 5 MB). Estas fuentes se vinculan a los datos del sistema para garantizar trazabilidad. El diagnostico verifica que cada dato clave tenga al menos 2 fuentes.</p>
</div>

<div class="card">
<h2>5. Catalogos (8 modulos CRUD)</h2>
<p><b>Ruta:</b> Menu &rarr; seccion Operacion o Sistemas Contables.</p>
<p>Los 8 modulos comparten una interfaz generica:</p>
<div class="scroll"><table>
<thead><tr><th>Modulo</th><th>Descripcion</th></tr></thead>
<tbody>
<tr><td>Servicios</td><td>Tipos de lavado con precio y ponderacion de costos</td></tr>
<tr><td>Productos</td><td>Insumos con unidad, cantidad y costo</td></tr>
<tr><td>Activos</td><td>Equipos con costo, vida util, valor de salvamento y depreciacion</td></tr>
<tr><td>Alternativas</td><td>Opciones de inversion con flujos de efectivo</td></tr>
<tr><td>Ventas</td><td>Registro de ventas por servicio, fecha y cantidad</td></tr>
<tr><td>Pagos personal</td><td>Registro de pagos a empleados</td></tr>
<tr><td>Pendientes</td><td>Cobros y pagos pendientes</td></tr>
<tr><td>Mantenimientos</td><td>Mantenimiento de activos con costo y fecha</td></tr>
</tbody></table></div>
<p>Cada registro permite vincular fuentes de trazabilidad y asignar niveles de evidencia (confirmado, estimado, supuesto, pendiente).</p>
</div>

<div class="card">
<h2>6. Contabilidad</h2>
<p><b>Libro diario:</b> Cree asientos de partida doble. El sistema valida que la suma de debitos iguale la suma de creditos. Tipos: normal, ajuste, cierre.</p>
<p><b>Libro mayor (Cuentas T):</b> Visualice los movimientos por cuenta contable.</p>
<p><b>Balanza de comprobacion:</b> Verificacion de saldos deudores = saldos acreedores.</p>
<p><b>Hoja de trabajo:</b> 10 columnas &mdash; Balance de Comprobacion, Ajustes, Balance Ajustado, Estado de Resultados y Balance General.</p>
<p><b>Estados financieros:</b> Estado de Resultados y Balance General generados automaticamente desde los saldos contables.</p>
<p><b>Control de caja:</b> Movimientos de la cuenta 1101 (Caja) con saldo acumulado.</p>
</div>

<div class="card">
<h2>7. Sistema de Costos</h2>
<p><b>Ruta:</b> Menu &rarr; Sistema de costos.</p>
<p>Costeo por servicio equivalente que distribuye los 3 elementos del costo entre los servicios:</p>
<ul>
<li><b>MD</b> (Materiales Directos): cuenta 5101.</li>
<li><b>MOD</b> (Mano de Obra Directa): cuenta 5102.</li>
<li><b>CIF</b> (Costos Indirectos de Fabricacion): cuentas 5103 + 5104 + 5105.</li>
</ul>
<p>La distribucion es proporcional por peso configurado en cada servicio.</p>
</div>

<div class="card">
<h2>8. Evaluacion Economica</h2>
<p><b>Ruta:</b> Menu &rarr; seccion Ingenieria Economica.</p>
<p><b>Evaluacion:</b> Calcula por cada alternativa: VPN, TIR, CAUE, B/C, TIRV (antes y despues de impuesto), con flujos detallados y punto de equilibrio.</p>
<p><b>Comparacion:</b> Tabla comparativa + 3 graficas (VPN, TIR vs TMAR, CAUE) + analisis TIR incremental con MCM de horizontes.</p>
<p><b>Depreciacion:</b> Cuadros por activo con 3 metodos (linea recta, suma de digitos, saldo decreciente doble).</p>
<p><b>Sensibilidad:</b> Varia 6 parametros &plusmn;10% y &plusmn;20% para identificar la variable mas sensible.</p>
<p><b>Reemplazo:</b> Compara el CAUE del defensor (activo actual) contra retadores (alternativas), incluyendo vida economica.</p>
<p><b>Verificacion cruzada:</b> Compare los resultados del sistema contra sus calculos manuales. Registre VPN, TIR, CAUE y B/C calculados a mano y el sistema muestra si coinciden.</p>
<p><b>Valor del dinero:</b> Calculadora interactiva de factores P/F, F/P, P/A, A/P, F/A, A/F con tabla completa.</p>
</div>

<div class="card">
<h2>9. Reportes</h2>
<p><b>Informe en pantalla:</b> Resumen ejecutivo con estados financieros, costos y evaluacion.</p>
<p><b>Exportar PDF:</b> Genera un reporte imprimible con DomPDF.</p>
<p><b>Exportar Excel:</b> Descarga un archivo .xlsx con estados financieros, costos y evaluacion de alternativas.</p>
<p><b>Respaldo JSON:</b> Exporta todas las 16 tablas del sistema como archivo JSON descargable.</p>
<p><b>Historial:</b> Bitacora de todas las acciones realizadas en el sistema.</p>
</div>

<div class="card">
<h2>10. Gestion de Usuarios (solo admin)</h2>
<p><b>Ruta:</b> Menu &rarr; Gestion de usuarios.</p>
<p>Crear, editar y eliminar usuarios del sistema. Protecciones: no puede eliminarse a si mismo ni al ultimo administrador. Las contrasenas se almacenan con hash bcrypt.</p>
</div>

<div class="card">
<h2>11. Diagnostico</h2>
<p><b>Ruta:</b> Menu &rarr; Diagnostico y conciliacion.</p>
<p>Verifica la integridad del sistema: conciliacion de ingresos por 3 metodos, niveles de evidencia por entidad, y campos que necesitan mas fuentes documentales (minimo 2 por campo clave).</p>
</div>

<div class="card">
<h2>12. Contabilizar Ventas</h2>
<p>Desde el catalogo de ventas, el boton <b>Contabilizar ventas pendientes</b> procesa todas las ventas que aun no tienen asiento contable y genera un asiento unico (debito a caja 1101, credito a ingresos 4101/4102).</p>
</div>

<div class="card" style="background:#f0f8ff;border-left:4px solid #2b4e70">
<h2>Referencia rapida de teclas y accesos</h2>
<div class="scroll"><table>
<thead><tr><th>Accion</th><th>Ruta</th></tr></thead>
<tbody>
<tr><td>Dashboard</td><td><code>/</code></td></tr>
<tr><td>Libro diario</td><td><code>/contabilidad/diario</code></td></tr>
<tr><td>Estados financieros</td><td><code>/contabilidad/estados</code></td></tr>
<tr><td>Costos</td><td><code>/costos</code></td></tr>
<tr><td>Evaluacion</td><td><code>/inversion/evaluacion</code></td></tr>
<tr><td>Comparacion</td><td><code>/inversion/comparar</code></td></tr>
<tr><td>Verificacion cruzada</td><td><code>/inversion/verificacion</code></td></tr>
<tr><td>PDF</td><td><code>/reportes/pdf</code></td></tr>
<tr><td>Excel</td><td><code>/reportes/excel</code></td></tr>
<tr><td>Respaldo JSON</td><td><code>/respaldo/exportar</code></td></tr>
</tbody></table></div>
</div>

@endsection
