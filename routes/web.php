<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\FuenteController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\ContabilidadController;
use App\Http\Controllers\InversionController;
use App\Http\Controllers\DecisionInversionController;
use App\Http\Controllers\OperacionController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PasswordResetController;

Route::get('/login',[AuthController::class,'form'])->name('login');
Route::post('/login',[AuthController::class,'entrar'])->name('entrar');

// ── Password Reset (sin autenticación) ──
Route::get('/forgot-password',[PasswordResetController::class,'showForgotForm'])->name('password.request');
Route::post('/forgot-password',[PasswordResetController::class,'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}',[PasswordResetController::class,'showResetForm'])->name('password.reset');
Route::post('/reset-password',[PasswordResetController::class,'resetPassword'])->name('password.update');

Route::middleware('auth')->group(function(){
 Route::post('/calculos/{pagina}',[\App\Http\Controllers\EscenarioController::class,'calcular'])->name('escenario');
 Route::post('/logout',[AuthController::class,'salir'])->name('logout');

 // ── Vistas de solo lectura: todos los roles ──
 Route::get('/',[DashboardController::class,'index'])->name('dashboard');
 Route::get('/empresa',[EmpresaController::class,'index'])->name('empresa');
 Route::get('/fuentes',[FuenteController::class,'index'])->name('fuentes');
 Route::get('/fuentes/{id}/archivo',[FuenteController::class,'archivo'])->whereNumber('id')->name('fuentes.archivo');
 Route::get('/catalogos/{modulo}',[CatalogoController::class,'index'])->name('catalogo');
 Route::get('/contabilidad/diario',[ContabilidadController::class,'diario'])->name('diario');
 Route::get('/contabilidad/mayor',[ContabilidadController::class,'mayor'])->name('mayor');
 Route::get('/contabilidad/balanza',[ContabilidadController::class,'balanza'])->name('balanza');
 Route::get('/contabilidad/hoja',[ContabilidadController::class,'hoja'])->name('hoja');
 Route::get('/contabilidad/estados',[ContabilidadController::class,'estados'])->name('estados');
 Route::get('/contabilidad/caja',[ContabilidadController::class,'caja'])->name('caja');
 Route::get('/costos',[ContabilidadController::class,'costos'])->name('costos');
 Route::get('/activos/depreciacion',[InversionController::class,'activosDepreciacion'])->name('activos.depreciacion');
 Route::get('/inversion/decisiones',[DecisionInversionController::class,'index'])->name('decisiones.index');
 Route::get('/inversion/evaluacion',[InversionController::class,'evaluacion'])->name('evaluacion');
 Route::get('/inversion/comparar',[InversionController::class,'comparar'])->name('comparar');
 Route::get('/inversion/verificacion',[InversionController::class,'verificacion'])->name('verificacion');
 Route::get('/inversion/sensibilidad',[InversionController::class,'sensibilidad'])->name('sensibilidad');
 Route::get('/inversion/reemplazo',[InversionController::class,'reemplazo'])->name('reemplazo');
 Route::get('/inversion/valor-tiempo',[InversionController::class,'valorTiempo'])->name('valor.tiempo');
 Route::get('/manual',[DashboardController::class,'manual'])->name('manual');
 Route::get('/reportes',[ReporteController::class,'index'])->name('reportes');
 Route::get('/historial',[ReporteController::class,'historial'])->name('historial');
 Route::get('/reportes/pdf',[ReporteController::class,'exportarPdf'])->name('reportes.pdf');
 Route::get('/reportes/excel',[ReporteController::class,'exportarExcel'])->name('reportes.excel');

 // ── Escritura: solo editor y admin ──
 Route::middleware('role:editor')->group(function(){
  Route::post('/empresa',[EmpresaController::class,'guardar'])->name('empresa.guardar');
  Route::post('/empresa/inversion',[EmpresaController::class,'guardarInversion'])->name('empresa.inversion.guardar');
  Route::post('/activos/depreciacion',[ContabilidadController::class,'aplicarDepreciacion'])->name('activos.depreciacion.aplicar');
  Route::post('/fuentes',[FuenteController::class,'guardar'])->name('fuentes.guardar');
  Route::delete('/fuentes/{id}',[FuenteController::class,'borrar'])->whereNumber('id')->name('fuentes.borrar');
  Route::post('/catalogos/{modulo}',[CatalogoController::class,'guardar'])->name('catalogo.guardar');
  Route::delete('/catalogos/{modulo}/{id}',[CatalogoController::class,'borrar'])->whereNumber('id')->name('catalogo.borrar');
  Route::post('/contabilidad/diario',[ContabilidadController::class,'guardar'])->name('diario.guardar');
  Route::post('/contabilidad/diario/cuentas',[ContabilidadController::class,'guardarCuenta'])->name('diario.cuentas.guardar');
  Route::delete('/contabilidad/diario/{id}',[ContabilidadController::class,'borrar'])->whereNumber('id')->name('diario.borrar');
  Route::post('/costos/volumen',[ContabilidadController::class,'volumen'])->name('costos.volumen');
  Route::get('/inversion/decisiones/nueva',[DecisionInversionController::class,'crear'])->name('decisiones.crear');
  Route::get('/inversion/decisiones/{decision}/editar',[DecisionInversionController::class,'editar'])->whereNumber('decision')->name('decisiones.editar');
  Route::post('/inversion/decisiones',[DecisionInversionController::class,'guardar'])->name('decisiones.guardar');
  Route::put('/inversion/decisiones/{decision}',[DecisionInversionController::class,'guardar'])->whereNumber('decision')->name('decisiones.actualizar');
  Route::delete('/inversion/decisiones/{decision}',[DecisionInversionController::class,'eliminar'])->whereNumber('decision')->name('decisiones.eliminar');
  Route::post('/inversion/verificacion',[InversionController::class,'guardarVerificacion'])->name('verificacion.guardar');
  Route::get('/ventas/revisar',[OperacionController::class,'revisarVentas'])->name('ventas.revisar');
  Route::post('/ventas/contabilizar',[OperacionController::class,'contabilizarVentas'])->name('ventas.contabilizar');
 });

 // ── Administración de usuarios: solo admin ──
 Route::middleware('role:admin')->group(function(){
  Route::get('/usuarios',[UserController::class,'index'])->name('usuarios.index');
  Route::post('/usuarios',[UserController::class,'store'])->name('usuarios.store');
  Route::put('/usuarios/{user}',[UserController::class,'update'])->name('usuarios.update');
  Route::delete('/usuarios/{user}',[UserController::class,'destroy'])->name('usuarios.destroy');
 });
});
