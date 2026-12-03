<?php
/** Esquema del CRUD: exclusivamente estos módulos/campos son editables desde el navegador. */
return [
 'niveles'=>['confirmado'=>'Confirmado con evidencia','estimado'=>'Dato de entrevista','supuesto'=>'Dato de referencia','pendiente'=>'Pendiente de verificar'],
 'fichas_fabricantes' => [
    'https://www.vidri.com.sv/producto/478884/pulidora-orbital-254-cm-10-pulgada-120-v---110w.html'
        => 'https://www.ryobitools.com/es-us/products/33287164783',
    'https://www.vidri.com.sv/producto/164132/pasta-para-carro-gold-de-311-g.html'
        => 'https://www.meguiars.com/products/automotive/paint/meguiars-gold-class-paste-car-wax-g7014j-11oz',
    'https://www.vidri.com.sv/producto/483195/pulidora-inalambrica-1524-mm-6-pulgadas-20v---40-ah.html'
        => 'https://ronixtools.com/en/product/20v-brushless-cordless-polisher/',
 ],
 'modulos'=>[
  'servicios'=>['titulo'=>'Catálogo de servicios','descripcion'=>'Precios, volumen y factores del lavado; MD/MOD/CIF se calculan desde el libro diario.',
   'campos'=>['nombre'=>['Nombre','text'],'precio'=>['Precio unitario ($)','money'],'lavados_mes'=>['Cantidad del periodo','count'],'peso'=>['Peso de equivalencia','number'],'es_adicional'=>['Es adicional','boolean'],'nota'=>['Justificación / nota','textarea'],'nivel'=>['Nivel de evidencia','nivel']]],
  'productos'=>['titulo'=>'Productos e inventario','descripcion'=>'Inventario referencial. La existencia no se descuenta automáticamente por registrar ventas.',
   'campos'=>['nombre'=>['Nombre','text'],'categoria'=>['Categoría','text'],'unidad'=>['Unidad','text'],'costo'=>['Costo unitario ($)','money'],'frecuencia_dias'=>['Frecuencia de compra (días)','count'],'precio_venta'=>['Precio venta ($)','money'],'comprado_mes'=>['Comprado en el período','number'],'vendido_mes'=>['Vendido en el período','number'],'nota'=>['Observaciones','textarea'],'nivel'=>['Evidencia','nivel']]],
  'activos'=>['titulo'=>'Activos del negocio','descripcion'=>'Al guardar un activo se regenera el ajuste mensual de depreciación y el costeo.',
   'campos'=>['nombre'=>['Nombre','text'],'fecha_adq'=>['Fecha de adquisición (si se conoce)','date'],'costo'=>['Costo histórico ($)','money'],'vida_util'=>['Vida útil (años)','integer'],'categoria_equipo'=>['Categoría del equipo','text'],'valor_salvamento'=>['Salvamento ($)','money'],'valor_mercado'=>['Valor de mercado actual ($)','money'],'vida_restante'=>['Vida útil restante (años)','integer'],'cao_anual'=>['CAO anual — Costo Anual de Operación ($)','money'],'dep_acum_previa'=>['Depreciación acumulada previa ($)','money'],'dep_previa_hasta'=>['Depreciación previa reconocida hasta','date'],'nota'=>['Notas de origen','textarea'],'nivel'=>['Evidencia del costo','nivel'],'nivel_vida'=>['Evidencia de vida útil','nivel']]],
  'alternativas'=>['titulo'=>'Alternativas de inversión','descripcion'=>'Registra la inversión y los flujos previstos de cada alternativa.',
   'campos'=>['nombre'=>['Alternativa','text'],'descripcion'=>['Descripción','textarea'],'costo_inicial'=>['Inversión inicial ($)','money'],'vida_util'=>['Vida útil (años)','integer'],'valor_salvamento'=>['Salvamento ($)','money'],'lavados_mes'=>['Servicios adicionales por mes','count'],'servicio_id'=>['Servicio base','servicio'],'precio_proyectado'=>['Precio proyectado por servicio ($)','money'],'precio_actual'=>['Precio actual que se sustituye ($)','money'],'costo_por_servicio'=>['Costo variable por servicio ($)','money'],'energia_anual'=>['Energía adicional anual ($)','money'],'mantenimiento_anual'=>['Mantenimiento anual ($)','money'],'ahorro_anual'=>['Ahorro anual ($)','money'],'dep_mercado'=>['Caída anual del valor de mercado (%)','percent'],'categoria_equipo'=>['Categoría del equipo','text'],'marca_modelo'=>['Marca/modelo','text'],'voltaje'=>['Voltaje','text'],'presion_psi'=>['Presión (PSI)','text'],'garantia'=>['Garantía','text'],'notas'=>['Observaciones','textarea'],'nivel'=>['Evidencia','nivel']]],
  'ventas'=>['titulo'=>'Ventas','descripcion'=>'Consulta las ventas registradas y su estado contable.',
   'campos'=>['fecha'=>['Fecha','date'],'servicio_id'=>['Servicio','servicio'],'cantidad'=>['Cantidad','count'],'precio_unit'=>['Precio unitario ($)','money'],'domicilio'=>['A domicilio','boolean'],'nota'=>['Nota','textarea'],'nivel'=>['Evidencia','nivel']]],
  'pagos_personal'=>['titulo'=>'Personal y pagos','descripcion'=>'Registro operativo: al guardar no se crea automáticamente un asiento. Registre el pago en Libro diario para evitar duplicaciones.',
   'campos'=>['fecha'=>['Fecha','date'],'trabajador'=>['Trabajador','text'],'dias'=>['Días trabajados','number'],'tarifa'=>['Tarifa diaria ($)','money'],'extra'=>['Bonificación ($)','money'],'nota'=>['Observación','textarea'],'nivel'=>['Evidencia','nivel']]],
  'pendientes'=>['titulo'=>'Cuentas por cobrar/pagar','descripcion'=>'Registro operativo. Los saldos son informativos; contabilice manualmente para mantener la partida doble.',
   'campos'=>['tipo'=>['Tipo','tipo_pendiente'],'tercero'=>['Cliente o proveedor','text'],'fecha'=>['Fecha','date'],'concepto'=>['Concepto','textarea'],'monto'=>['Monto ($)','money'],'abonado'=>['Total abonado ($)','money'],'cuenta_contra'=>['Cuenta contrapartida','cuenta'],'nivel'=>['Evidencia','nivel']]],
  'mantenimientos'=>['titulo'=>'Mantenimiento de equipos','descripcion'=>'Registro operativo; para los costos registre el asiento correspondiente en el Libro diario.',
   'campos'=>['fecha'=>['Fecha','date'],'activo_id'=>['Equipo','activo'],'tipo'=>['Tipo','text'],'costo'=>['Costo ($)','money'],'descripcion'=>['Descripción','textarea'],'nivel'=>['Evidencia','nivel']]],
 ],
 'campos_traza'=>['alternativas'=>['costo_inicial','vida_util','valor_salvamento','lavados_mes','precio_proyectado','precio_actual','costo_por_servicio','energia_anual','mantenimiento_anual','ahorro_anual'],
                   'servicios'=>['precio']],
];
