@extends('layouts.app')

@section('content')
<h1>Ayuda</h1>
<p class="lead">Guía de uso del sistema Car Wash Hernández.</p>

<section class="card">
    <h2>Inicio de sesión</h2>
    <p>Ingresa con tu correo y contraseña. Si olvidaste la contraseña, usa el enlace de recuperación en la pantalla de acceso.</p>
    <p>El administrador puede registrar y modificar datos y gestionar usuarios. El perfil de solo lectura puede consultar los módulos y descargar informes.</p>
</section>

<section class="card">
    <h2><a href="{{ route('dashboard') }}">Inicio</a></h2>
    <p>Consulta los ingresos en libros, los costos, el resultado del período y la rentabilidad por servicio.</p>
</section>

<section class="card">
    <h2><a href="{{ route('catalogo', ['modulo' => 'ventas']) }}">Operación</a></h2>
    <ul>
        <li><b>Ventas.</b> Consulta las ventas y su estado. Para ingresar una venta, pulsa <b>Registrar venta</b>.</li>
        <li><b>Inventario.</b> Consulta insumos, unidades y costos. El registro de ventas requiere actualizar el inventario por separado.</li>
        <li><b>Personal y pagos.</b> Lleva el registro de pagos a trabajadores.</li>
        <li><b>Cobros y pagos.</b> Revisa lo que deben los clientes y lo que se debe a los proveedores.</li>
        <li><b>Equipos.</b> Consulta los activos, los mantenimientos y los cuadros de depreciación. Hay tres métodos disponibles para consultar cada activo.</li>
    </ul>
    <h3>Contabilizar las ventas</h3>
    <ol>
        <li>En <b>Ventas</b>, pulsa <b>Revisar lote</b> para revisar las ventas pendientes del período y los movimientos del asiento. Selecciona un solo mes por lote.</li>
        <li>Abre <b>Consultar libro diario</b> y comprueba si las ventas ya forman parte de los ingresos reconstruidos.</li>
        <li>Elige la fecha, marca la casilla de verificación y pulsa <b>Confirmar asiento</b>. El enlace al asiento quedará en la fila de cada venta contabilizada.</li>
    </ol>
</section>

<section class="card">
    <h2><a href="{{ route('diario') }}">Contabilidad</a></h2>
    <p><b>Movimientos.</b> Registra asientos normales, de ajuste o de cierre en el Libro diario. El sistema valida que el Debe y el Haber cuadren. Consulta los movimientos por cuenta en el Libro mayor y los saldos inicial y final de la cuenta 1101 en Caja. El período de consulta comienza el 1 de octubre de 2026 y llega hasta hoy. Puedes cambiarlo con Desde y Hasta. En Nuevo asiento puedes agregar filas y crear una cuenta contable sin salir del formulario.</p>
    <p><b>Cierre contable.</b> Comprueba los saldos en la Balanza de comprobación, revisa la Hoja de trabajo de 10 columnas y consulta el Estado de resultados y el Balance general en Estados financieros.</p>
</section>

<section class="card">
    <h2><a href="{{ route('costos') }}">Costos y servicios</a></h2>
    <p>En <b>Costos por servicio</b>, consulta la distribución de materiales directos (5101), mano de obra directa (5102) y costos indirectos (5103, 5104 y 5105). En el <b>Catálogo de servicios</b> se definen los precios, volúmenes y factores usados para distribuir el costo.</p>
</section>

<section class="card">
    <h2><a href="{{ route('decisiones.index') }}">Inversiones</a></h2>
    <p>En <b>Decisiones</b>, crea el estudio, define sus supuestos y registra las opciones desde <b>Alternativas</b>. Si tienes permisos de administrador, puedes usar <b>Eliminar</b> y confirmar para retirar una propuesta del listado. Sigue con <b>Evaluación económica</b> para revisar indicadores y flujos de cada opción, y con <b>Comparación</b> para ver los resultados en conjunto.</p>
    <p>En <b>Análisis complementario</b> puedes consultar cómo cambian los indicadores en distintos escenarios de Sensibilidad, comparar el equipo actual con posibles reemplazos, contrastar los resultados con cálculos manuales en Verificación cruzada y consultar los factores de Valor del dinero.</p>
</section>

<section class="card">
    <h2><a href="{{ route('reportes') }}">Reportes y evidencias</a></h2>
    <p>En <b>Informe y exportaciones</b>, elige el período y la propuesta. Usa <b>Aplicar filtros</b> para actualizar la vista previa o descarga el mismo informe en <b>PDF</b> o <b>Excel</b>. La pantalla también enlaza a los anexos disponibles y a la verificación cruzada.</p>
    <p>En las pantallas con indicadores, abre <b>Ver proceso matemático</b> para consultar las fórmulas y los valores utilizados. En <b>Valor del dinero</b> también puedes calcular la amortización de un préstamo y el costo ponderado de sus fuentes de financiamiento.</p>
    <p>En <b>Fuentes y evidencias</b> se registran las facturas, cotizaciones, entrevistas y fotografías. Se admiten archivos PDF, JPG, PNG o WebP de hasta 5 MB. <b>Diagnóstico y conciliación</b> muestra las diferencias de ingresos y los datos clave que requieren más fuentes.</p>
</section>

<section class="card">
    <h2>Configuración e historial</h2>
    <p>En <a href="{{ route('empresa') }}">Configuración</a> se definen los datos del negocio, el período del estudio y las tasas de evaluación. El <a href="{{ route('historial') }}">Historial</a> contiene la bitácora de acciones.</p>
    @if(auth()->user()->isAdmin())
        <p>La sección <a href="{{ route('usuarios.index') }}">Usuarios</a> permite administrar cuentas y sus permisos.</p>
    @endif
</section>
@endsection
