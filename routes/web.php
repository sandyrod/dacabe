<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

//Route::group(['middleware' => 'httpCache:60'], function() {
//Route::get('/', 'LandingController@index');
Route::get('get-calendar', 'LandingController@getCalendarDetail');
//});


Route::get('privacy', 'LandingController@privacy');
Route::get('dacabe', 'LandingController@indexDacabe');
Route::get('lista-vendedores', 'LandingController@vendedores');
Route::group(['middleware' => ['auth', 'role:vendedor']], function () {
    //Route::get('vendedor/lista-precios', [App\Http\Controllers\Vendedor\ListaPreciosController::class, 'index'])->name('vendedor.lista-precios.index');
    //Route::get('vendedor/lista-precios/pdf', [App\Http\Controllers\Vendedor\ListaPreciosController::class, 'pdf'])->name('vendedor.lista-precios.pdf');
});
Route::get('vendedor/lista-precios', [App\Http\Controllers\Vendedor\ListaPreciosController::class, 'index'])->name('vendedor.lista-precios.index');
    Route::get('vendedor/lista-precios/pdf', [App\Http\Controllers\Vendedor\ListaPreciosController::class, 'pdf'])->name('vendedor.lista-precios.pdf');
Route::get('admin/lista-precios', 'Admin\ListaPreciosController@index')->name('admin.lista-precios.index');
Route::get('admin/lista-precios/pdf', 'Admin\ListaPreciosController@pdf')->name('admin.lista-precios.pdf');
Route::get('vendedor/clientes', 'App\Http\Controllers\Vendedor\MisClientesController@index')->name('vendedor.clientes.index');
Route::get('vendedor/{codigo_vendedor?}', 'LandingController@vendedor');
Route::get('catalogo', 'LandingController@catalogoFull');
Route::get('lista-productos', 'LandingController@catalogoFullRecargo');
Route::get('catalogo/{vendedor_id?}', 'LandingController@catalogo');
Route::get('catalogo/{vendedor_id?}/{categoria?}', 'LandingController@catalogo');

Route::get('catalogo-productos/categoria/{categoria?}', 'LandingController@catalogoCategoria');
Route::get('catalogo-productos/{producto?}', 'LandingController@catalogoProducto');

if (env('APP_NAME') == 'SDCLOUD') {
    Route::get('/', 'LandingController@index');
} else {
    Route::get('/', function () {
        return view('auth.login');
    });
}

Route::get('login', function () {
    return view('auth.login');
});

Auth::routes(['register' => false]);

Route::group(['middleware' => 'auth'], function () {
    Route::get('/inicio', 'HomeController@index')->name('inicio');
    Route::get('/manager-dashboard', 'ManagerDashboardController@index')->name('manager.dashboard');
    Route::get('/manager-dashboard/signals', 'ManagerDashboardController@refreshSignals')->name('manager.dashboard.signals');
    Route::get('/facturacion-dashboard', 'FacturacionDashboardController@index')->name('facturacion.dashboard');



    Route::get('comisiones-recibidas', ['as' => 'comisiones.recibidas', 'uses' => 'Admin\ComisionVendedorController@comisionesRecibidas']);
    Route::get('comisiones/todos-ids', 'Admin\ComisionVendedorController@getTodosIds')->name('comisiones.todos_ids');
    Route::get('comisiones/estado-cuenta', 'Admin\ComisionVendedorController@estadoCuenta')->name('comisiones.estado_cuenta');
    Route::get('comisiones/mi-estado-cuenta', 'Admin\ComisionVendedorController@miEstadoCuenta')->name('comisiones.mi_estado_cuenta');
    Route::get('comisiones/saldo-vendedor/{correo}', 'Admin\ComisionVendedorController@saldoVendedor')->name('comisiones.saldo_vendedor');
    Route::get('comisiones/estado-cuenta-vendedor/{correo}', 'Admin\ComisionVendedorController@estadoCuentaVendedor')->name('comisiones.estado_cuenta_vendedor');
    Route::resource('comisiones', 'Admin\ComisionVendedorController')->only(['index', 'update']);
    Route::get('comisiones/exportar', ['as' => 'comisiones.exportar', 'uses' => 'Admin\ComisionVendedorController@exportar']);
    Route::post('comisiones/{pedidoId}/editar-monto', ['as' => 'comisiones.editar_monto', 'uses' => 'Admin\ComisionVendedorController@updateMontoComision']);
    Route::post('comisiones/{pedidoId}/aprobar', ['as' => 'comisiones.aprobar', 'uses' => 'Admin\ComisionVendedorController@aprobar']);
    Route::post('comisiones/{pedidoId}/rechazar', ['as' => 'comisiones.rechazar', 'uses' => 'Admin\ComisionVendedorController@rechazar']);
    Route::get('comisiones/{pedidoId}/detalles', ['as' => 'comisiones.detalles', 'uses' => 'Admin\ComisionVendedorController@getDetalles']);
    Route::get('comisiones/{pedidoId}/pago', ['as' => 'comisiones.pago', 'uses' => 'Admin\ComisionVendedorController@getDetallePago']);
    Route::get('comisiones/{pedidoId}/pago-comision', ['as' => 'comisiones.pago_comision', 'uses' => 'Admin\ComisionVendedorController@getComisionPagoDetalle']);
    
    // Inventario Inicial Routes
    Route::get('inventario-inicial', 'Admin\InventarioInicialController@index')->name('admin.inventario.inicial');
    Route::post('inventario-inicial', 'Admin\InventarioInicialController@store')->name('admin.inventario.inicial.store');
    Route::get('inventario-inicial/records', 'Admin\InventarioInicialController@getRecords')->name('admin.inventario.inicial.records');
    Route::get('inventario-inicial/stats', 'Admin\InventarioInicialController@getStats')->name('admin.inventario.inicial.stats');
    Route::delete('inventario-inicial/{id}', 'Admin\InventarioInicialController@destroy')->name('admin.inventario.inicial.destroy');
    Route::get('productos/search', 'Admin\InventarioInicialController@searchProductos')->name('admin.productos.search');
    Route::post('comisiones/{pedidoId}/confirmar-recibido', ['as' => 'comisiones.confirmar_recibido', 'uses' => 'Admin\ComisionVendedorController@confirmarRecibido']);
    Route::post('comisiones/confirmar-recibido-lote', ['as' => 'comisiones.confirmar_recibido_lote', 'uses' => 'Admin\ComisionVendedorController@confirmarRecibidoLote']);
    Route::get('comisiones/{identificador}/comisiones-grupo', ['as' => 'comisiones.grupo_detalle', 'uses' => 'Admin\ComisionVendedorController@getComisionesGrupo']);

    Route::get('comisiones/destinos', ['as' => 'comisiones.destinos', 'uses' => 'Admin\ComisionVendedorController@getPagoDestinos']);
    Route::get('comisiones/bancos', ['as' => 'comisiones.bancos', 'uses' => 'Admin\ComisionVendedorController@getPagoBancos']);
    Route::get('debug-banks', function() {
        $banks = DB::connection('mysql')->table('banks')->select('codigo', 'nombre')->orderBy('nombre')->get();
        return response()->json($banks);
    })->name('debug.banks');


    // Rutas para pagos de vendedores
    Route::match(['get', 'post'], 'vendedores/pagos/index', 'App\Http\Controllers\VendedorPagoController@index')
        ->name('vendedores.pagos.index');

    Route::get('vendedores/pagos/clientes', 'App\Http\Controllers\VendedorPagoController@clientes')
        ->name('vendedores.pagos.clientes');

    Route::get('vendedores/pagos/pedidos/{cliente}', 'App\Http\Controllers\VendedorPagoController@getPedidosCliente')
        ->name('vendedores.pagos.pedidos');

    Route::post('vendedores/pagos/pedidos/{pedido}/retencion', 'App\Http\Controllers\VendedorPagoController@actualizarRetencionPedido')
        ->name('vendedores.pagos.pedidos.retencion');

    Route::get('vendedores/pagos/pedidos/revision/{cliente}', 'App\Http\Controllers\VendedorPagoController@getPedidosClienteRevision')
        ->name('vendedores.pagos.pedidos.revision');

    // Rutas para gestión de pedidos sin cruce
    Route::get('vendedores/pagos/pedidos-sin-cruce', 'App\Http\Controllers\VendedorPagoController@getPedidosSinCruce')
        ->name('vendedores.pagos.pedidos.sin.cruce');

    Route::get('vendedores/pagos/buscar-cliente', 'App\Http\Controllers\VendedorPagoController@buscarClienteRelacion')
        ->name('vendedores.pagos.buscar.cliente');

    Route::get('vendedores/pagos/relacionar-cliente', 'App\Http\Controllers\VendedorPagoController@relacionarCliente')
        ->name('vendedores.pagos.relacionar.cliente');

    // Rutas para sincronización de clientes
    Route::get('vendedores/sincronizar-clientes', 'App\Http\Controllers\SincronizarClientesController@index')
        ->name('sincronizar.clientes.index');

    Route::get('sincronizar/clientes/get-pedidos-sin-cruce', 'App\Http\Controllers\SincronizarClientesController@getPedidosSinCruce')
        ->name('sincronizar.clientes.get.pedidos.sin.cruce');


    Route::get('sincronizar/clientes/buscar-cliente', 'App\Http\Controllers\SincronizarClientesController@buscarCliente')
        ->name('sincronizar.clientes.buscar.cliente');

    // Historial de pedidos para vendedores
    Route::get('vendedor/dashboard/logros', 'App\Http\Controllers\Vendedor\DashboardLogrosController@index')->name('vendedor.dashboard.logros');
    Route::get('vendedor/pedidos/historial', [App\Http\Controllers\Vendedor\PedidoHistorialController::class, 'index'])->name('vendedor.pedidos.historial');
    Route::get('vendedor/pedidos/historial/exportar', [App\Http\Controllers\Vendedor\PedidoHistorialController::class, 'exportExcel'])->name('vendedor.pedidos.historial.exportar');

    Route::post('sincronizar/clientes/relacionar-cliente', 'App\Http\Controllers\SincronizarClientesController@relacionarCliente')
        ->name('sincronizar.clientes.relacionar.cliente');

    Route::post('sincronizar/clientes/asignar/{pedidoId}', 'App\Http\Controllers\SincronizarClientesController@asignarCliente')
        ->name('sincronizar.clientes.asignar');

    Route::get('vendedores/pagos/pedidos/aprobadas/{cliente}', 'App\Http\Controllers\VendedorPagoController@getPedidosClientePagadas')
        ->name('vendedores.pagos.pedidos.aprobadas');

    Route::get('vendedores/pagos/pedidos-en-revision/{cliente}', 'App\Http\Controllers\VendedorPagoController@getPedidosEnRevision')
        ->name('vendedores.pagos.pedidos-en-revision');

    Route::get('vendedores/pagos/metodo/{cliente}', 'App\Http\Controllers\VendedorPagoController@metodoPago')
        ->name('vendedores.pagos.metodo');

    Route::post('vendedores/pagos/metodo/redirect', 'App\Http\Controllers\VendedorPagoController@redirectToIndex')
        ->name('vendedores.pagos.metodo.redirect');

    Route::post('vendedores/pagos/procesar/{cliente}', 'App\Http\Controllers\VendedorPagoController@procesarPago')
        ->name('vendedores.pagos.procesar');

    Route::get('vendedores/pagos/{pedido}', 'App\Http\Controllers\VendedorPagoController@show')
        ->name('vendedores.pagos.show');

    Route::post('vendedores/pagos', 'App\Http\Controllers\VendedorPagoController@store')
        ->name('vendedores.pagos.store');

    Route::post('vendedores/pagos/multiple', 'App\Http\Controllers\VendedorPagoController@storeMultiple')
        ->name('vendedores.pagos.storeMultiple');

    Route::post('vendedores/pagos/confirmar', 'App\Http\Controllers\VendedorPagoController@mostrarConfirmacion')
        ->name('vendedores.pagos.confirmar');

    Route::get('vendedores/pagos/print', 'App\Http\Controllers\VendedorPagoController@print')
        ->name('vendedores.pagos.print');

    Route::get('vendedores/pagos/comprobante/{pago}', 'App\Http\Controllers\VendedorPagoController@mostrarComprobante')
        ->name('vendedores.pagos.mostrarComprobante');

    Route::get('vendedores/pagos/comprobante-pedido/{pedido}', 'App\Http\Controllers\VendedorPagoController@mostrarComprobantePedido')
        ->name('vendedores.pagos.mostrarComprobantePedido');

    Route::post('vendedores/pedidos/{pedido}/subir-retencion', 'App\Http\Controllers\VendedorPagoController@subirComprobanteRetencion')
        ->name('vendedores.pedidos.subir.retencion');

    // NUEVAS RUTAS REPLICADAS (v2)
    Route::group(['prefix' => 'vendedores/pagos-v2', 'as' => 'vendedores.pagos_new.'], function () {
        Route::get('clientes', 'VendedorPagoReplicadoController@clientes')->name('clientes');
        Route::get('pedidos/{cliente}', 'VendedorPagoReplicadoController@getPedidosCliente')->name('pedidos');
        Route::get('pedidos/revision/{cliente}', 'VendedorPagoReplicadoController@getPedidosClienteRevision')->name('pedidos.revision');
        Route::get('pedidos/aprobadas/{cliente}', 'VendedorPagoReplicadoController@getPedidosClientePagadas')->name('pedidos.aprobadas');
        Route::get('metodo/{cliente}', 'VendedorPagoReplicadoController@metodoPago')->name('metodo');
        Route::post('index', 'VendedorPagoReplicadoController@index')->name('index');
        Route::post('store', 'VendedorPagoReplicadoController@store')->name('store');
    });

    // Rutas para pagos recibidos (PagosController)
    Route::get('pagos/pendientes', 'PagosController@pendientes')->name('pagos.pendientes');
    Route::post('pagos/{id}/cambiar-estatus', 'PagosController@cambiarEstatus')->name('pagos.cambiarEstatus');
    Route::get('pagos/{id}/detalle', 'PagosController@detalle')->name('pagos.detalle');
    Route::post('pagos/{id}/aprobar-retencion', 'PagosController@aprobarRetencion')->name('pagos.aprobarRetencion');
    Route::get('pedidos/{id}/ver-factura', 'PagosController@verFacturaPedido')->name('pedidos.ver.factura');
});

Route::group(['prefix' => 'admin/configuracion/ocr', 'middleware' => ['auth']], function () {
    Route::get('/', 'Admin\OcrSettingsController@index')->name('admin.ocr.settings');
    Route::get('/modelos', 'Admin\OcrSettingsController@models')->middleware('throttle:30,1')->name('admin.ocr.models');
    Route::post('/', 'Admin\OcrSettingsController@update')->middleware('throttle:30,1')->name('admin.ocr.update');
    Route::post('/proveedores', 'Admin\OcrSettingsController@updateProviders')->middleware('throttle:30,1')->name('admin.ocr.providers.update');
});

Route::group(['prefix' => 'admin/compras', 'middleware' => ['auth']], function () {
    Route::get('/', 'Admin\CompraController@index')->name('admin.compras.index');
    Route::get('/crear', 'Admin\CompraController@create')->name('admin.compras.create');
    Route::post('/facturas/analizar', 'Admin\CompraController@analyzeInvoice')
        ->middleware('throttle:10,1')
        ->name('admin.compras.facturas.analizar');
    Route::get('/productos/buscar', 'Admin\CompraController@searchProducts')
        ->middleware('throttle:30,1')
        ->name('admin.compras.productos.buscar');
    Route::post('/proveedores/{id}/productos', 'Admin\CompraController@associateSupplierProduct')
        ->whereNumber('id')
        ->name('admin.compras.proveedores.productos.store');
    Route::get('/{id}', 'Admin\CompraController@show')->whereNumber('id')->name('admin.compras.show');
    Route::get('/{id}/factura', 'Admin\CompraController@invoiceImage')->whereNumber('id')->name('admin.compras.factura');
    Route::get('/{id}/imprimir', 'Admin\CompraController@print')->whereNumber('id')->name('admin.compras.print');
    Route::get('/{id}/editar', 'Admin\CompraController@edit')->whereNumber('id')->name('admin.compras.edit');
    Route::post('/proveedores', 'Admin\CompraController@storeSupplier')->name('admin.compras.proveedores.store');
    Route::put('/proveedores/{id}', 'Admin\CompraController@updateSupplier')->name('admin.compras.proveedores.update');
    Route::post('/', 'Admin\CompraController@store')->name('admin.compras.store');
    Route::put('/{id}', 'Admin\CompraController@update')->whereNumber('id')->name('admin.compras.update');
    Route::delete('/{id}', 'Admin\CompraController@destroy')->whereNumber('id')->name('admin.compras.destroy');
    Route::post('/{id}/recibir', 'Admin\CompraController@receive')->whereNumber('id')->name('admin.compras.recibir');
});

Route::get('users/card', ['as' => 'users.card', 'uses' => 'UsersController@showCardList']);
Route::get('users/print', ['as' => 'users.print', 'uses' => 'UsersController@showPrintList']);
Route::get('users/{user_id}/permissions', ['as' => 'users.permissions', 'uses' => 'UsersController@editPermissions']);
Route::post('users/permissions', ['as' => 'users.permissions', 'uses' => 'UsersController@updatePermissions']);
Route::post('users/impersonate', 'UsersController@impersonate')->name('users.impersonate');
Route::post('users/impersonate/stop', 'UsersController@stopImpersonating')->name('users.impersonate.stop');
Route::resource('users', 'UsersController');

Route::post('descuento-global/update', ['as' => 'descuento-global.update', 'uses' => 'OrderInvenController@actualizarDescuentoGlobal']);
Route::get('descuento-global', ['as' => 'descuento-global', 'uses' => 'OrderInvenController@verDescuentoGlobal']);

Route::resource('roles', 'RolesController')->except(['show']);
Route::post('roles/set-active', ['as' => 'roles.setActiveRole', 'uses' => 'RolesController@setActiveRole']);
Route::get('roles/print', ['as' => 'roles.print', 'uses' => 'RolesController@showPrintList']);

Route::resource('permissions', 'PermissionsController')->except(['show']);
Route::get('permissions/print', ['as' => 'permissions.print', 'uses' => 'PermissionsController@showPrintList']);

Route::post('companies/change-status/{status}', 'CompaniesController@changeStatus');
Route::get('companies/print', ['as' => 'companies.print', 'uses' => 'CompaniesController@showPrintList']);
Route::resource('companies', 'CompaniesController');
Route::get('companies/get-permissions/{id}', 'CompaniesController@getPermissions');
Route::post('companies/set-permissions', 'CompaniesController@setPermissions');

Route::get('company-status/print', ['as' => 'company-status.print', 'uses' => 'CompanyStatusController@showPrintList']);
Route::resource('company-status', 'CompanyStatusController');

Route::get('categories/print', ['as' => 'categories.print', 'uses' => 'CategoriesController@showPrintList']);
Route::resource('categories', 'CategoriesController');
Route::resource('banks', 'BankController');

//Route::get('posts/print', ['as' => 'posts.print', 'uses' => 'PostsController@showPrintList']);
//Route::resource('posts','PostsController');

Route::get('modules/print', ['as' => 'modules.print', 'uses' => 'ModulesController@showPrintList']);
Route::resource('modules', 'ModulesController')->except(['show']);

Route::get('master-key', ['as' => 'serials.masterkey', 'uses' => 'SerialsController@masterKey']);
Route::get('serials/print', ['as' => 'serials.print', 'uses' => 'SerialsController@showPrintList']);
Route::resource('serials', 'SerialsController')->except(['show', 'destroy', 'update']);

Route::get('commands/print', ['as' => 'commands.print', 'uses' => 'CommandsController@showPrintList']);
Route::resource('commands', 'CommandsController')->except(['show']);

Route::get('drugstores/print', ['as' => 'drugstores.print', 'uses' => 'DrugstoresController@showPrintList']);
Route::resource('drugstores', 'DrugstoresController')->except(['show']);

Route::get('ftp/print', ['as' => 'ftp.print', 'uses' => 'FtpController@showPrintList']);
Route::resource('ftp', 'FtpController')->except(['show']);

Route::get('themes/print', ['as' => 'themes.print', 'uses' => 'ThemesController@showPrintList']);
Route::resource('themes', 'ThemesController')->except(['show']);

Route::get('landings/print', ['as' => 'landings.print', 'uses' => 'LandingsController@showPrintList']);
Route::resource('landings', 'LandingsController')->except(['show']);

Auth::routes();

Route::get('/home', 'HomeController@index')->name('home');
Route::get('/dacabe', 'LandingController@dacabe')->name('dacabe');

Route::get('products', 'InvenController@getProductsSearch');
Route::get('get-products', 'InvenController@getProducts');

Route::get('get-company-indicators', 'CompaniesController@getCompanyIndicators');
Route::get('get-farmax-details', 'CompaniesController@getFarmaxDownloads');

Route::get('fabioss', 'PagesController@getFabios');
Route::get('menu/{landing?}', 'PagesController@getLandingMenu');

Route::get('andrea-valentina', 'PagesController@getAndrea');

// Vista pública de contenido de caja (QR)
Route::get('logistica/caja/{token}', 'Admin\LogisticaController@publicShow')->name('logistica.public.show');
Route::get('15-de-andrea', 'PagesController@getAndrea2');

Route::get('crew-anchor', 'PagesController@getCrewAnchor');


// PEDIDOS
Route::get('tasa-bcv', 'HomeController@getBcvRate');
Route::get('get-tasa-bcv', 'HomeController@getBcvRateNew');
Route::get('tasa-bcv/saved', 'HomeController@getLastRate');
Route::get('ultima-tasa-bcv', 'HomeController@getLastRate');
Route::post('store-tasa-bcv', 'HomeController@storeRate')->name('tasa-bcv.store');
Route::get('get-discount', 'HomeController@getLastDiscount');

Route::get('unimed/print', ['as' => 'unimed.print', 'uses' => 'UnimedController@showPrintList']);
Route::resource('unimed', 'UnimedController')->except(['show']);

Route::get('dpto/print', ['as' => 'dpto.print', 'uses' => 'DptoController@showPrintList']);
Route::resource('dpto', 'DptoController')->except(['show']);

Route::get('order-clients/print', ['as' => 'order-clients.print', 'uses' => 'OrderClientsController@showPrintList']);
Route::resource('order-clients', 'OrderClientsController')->except(['show']);

Route::get('tipprod/print', ['as' => 'tipprod.print', 'uses' => 'TipprodController@showPrintList']);
Route::resource('tipprod', 'TipprodController')->except(['show']);

Route::get('zonas/print', ['as' => 'zonas.print', 'uses' => 'ZonasController@showPrintList']);
Route::resource('zonas', 'ZonasController')->except(['show']);

Route::get('vendedores/print', ['as' => 'vendedores.print', 'uses' => 'VendedoresController@showPrintList']);
Route::get('vendedores/cumpleaneros-mes', 'VendedoresController@birthdaysThisMonth')->name('vendedores.cumpleaneros.mes');
Route::patch('vendedores/{vendedor}/estatus', ['as' => 'vendedores.estatus', 'uses' => 'VendedoresController@updateStatus']);
Route::post('vendedores/meta-mensual', ['as' => 'vendedores.meta.mensual.guardar', 'uses' => 'VendedoresController@guardarMetaMensual']);
Route::resource('vendedores', 'VendedoresController')->except(['show']);

Route::get('administradores/print', ['as' => 'administradores.print', 'uses' => 'AdministradoresController@showPrintList']);
Route::resource('administradores', 'AdministradoresController')->except(['show']);

Route::get('productos-futuros/print', ['as' => 'productos-futuros.print', 'uses' => 'ProductosFuturosController@showPrintList']);
Route::resource('productos-futuros', 'ProductosFuturosController')->except(['show']);

Route::post('marketing/process-marketing/{id?}', ['as' => 'process-marketing', 'uses' => 'MarketingController@processMarketing']);
Route::resource('marketing', 'MarketingController');
Route::post('update-marketing-detail', ['as' => 'update-marketing-detail', 'uses' => 'MarketingController@updateMarketingDetail']);
Route::post('delete-marketing-detail', ['as' => 'delete-marketing-detail', 'uses' => 'MarketingController@deleteMarketingDetail']);

Route::post('guardar-descuento', ['as' => 'guardar-descuento', 'uses' => 'OrderInvenController@guardarDescuento']);

// Move the export route outside the auth group temporarily for testing
Route::get('order-inven/export-products', ['as' => 'order-inven.export-products', 'uses' => 'OrderInvenController@exportProducts']);

Route::group(['middleware' => 'auth'], function () {
    Route::post('get-order-inven', ['as' => 'get-order-inven', 'uses' => 'OrderInvenController@getProducts']);
    Route::get('order-inven/print', ['as' => 'order-inven.print', 'uses' => 'OrderInvenController@showPrintList']);
    Route::get('shoppingcart', ['as' => 'shoppingcart', 'uses' => 'OrderInvenController@shoppingcart']);
    Route::resource('order-inven', 'OrderInvenController')->except(['show']);

    Route::get('modificar-precios', 'OrderInvenPriceController@index')->name('order-inven.modify-prices');
    Route::post('update-product-price', 'OrderInvenPriceController@updatePrice')->name('order-inven.update-price');
    Route::post('batch-update-prices', 'OrderInvenPriceController@batchUpdate')->name('order-inven.batch-update');

    Route::get('modificar-comisiones', 'OrderInvenPriceController@indexComision')->name('order-inven.modify-comisiones');
    Route::post('batch-update-comisiones', 'OrderInvenPriceController@batchUpdateComision')->name('order-inven.batch-update-comisiones');
});
Route::post('store-inven-photo', ['as' => 'store-inven-photo', 'uses' => 'OrderInvenController@storePhoto']);

Route::post('add-to-cart', ['as' => 'add-to-cart', 'uses' => 'PedidosController@addToCart']);
Route::get('vendedor/pagos/cliente/{rif}', ['as' => 'vendedor.pagos.cliente', 'uses' => 'VendedorPagoController@cliente']);
Route::post('vendedor/pagos/confirmar', ['as' => 'vendedor.pagos.confirmar', 'uses' => 'VendedorPagoController@mostrarConfirmacion']);
Route::post('vendedor/pagos/procesar/{rif}', ['as' => 'vendedores.pagos.procesar', 'uses' => 'VendedorPagoController@procesarPago']);
Route::get('drop-order', ['as' => 'drop-order', 'uses' => 'PedidosController@dropOrder']);
Route::get('view-cart', ['as' => 'view-cart', 'uses' => 'PedidosController@viewCart']);
Route::get('view-order/{order_id?}', ['as' => 'view-order', 'uses' => 'PedidosController@viewOrder']);
Route::post('modify-qty', ['as' => 'modify-qty', 'uses' => 'PedidosController@modifyQty']);
Route::post('delete-item', ['as' => 'delete-item', 'uses' => 'PedidosController@deleteItem']);
Route::post('search-client', ['as' => 'search-client', 'uses' => 'PedidosController@searchClient']);
Route::post('validate-client-association', ['as' => 'validate-client-association', 'uses' => 'PedidosController@validateClientAssociation']);
Route::post('save-order', ['as' => 'save-order', 'uses' => 'PedidosController@saveOrder']);
Route::post('update-order-products', ['as' => 'update-order-products', 'uses' => 'PedidosController@updateOrderProducts']);
Route::get('get-seller-balance/{seller_id?}', ['as' => 'get-seller-balance', 'uses' => 'PedidosController@getSellerBalance']);
Route::post('order-save-payment', ['as' => 'order-save-payment', 'uses' => 'PedidosController@orderSavePayment']);
Route::post('order-delete-payment', ['as' => 'order-delete-payment', 'uses' => 'PedidosController@orderDeletePayment']);
Route::get('print-order/{order_id?}', ['as' => 'print-order', 'uses' => 'PedidosController@printOrder']);
Route::get('print-order-ticket/{order_id?}', ['as' => 'print-order-ticket', 'uses' => 'PedidosController@printOrderTicket']);
Route::get('orders-pending-by-seller/{seller_id}', ['as' => 'orders-pending-by-seller', 'uses' => 'PedidosController@getOrderPendingBySeller']);
Route::post('update-estatus-order', ['as' => 'update-estatus-order', 'uses' => 'PedidosController@updateEstatusOrder']);

Route::get('seller-balance-print/{seller_id}', ['as' => 'seller-balance-print', 'uses' => 'PedidosController@sellerBalancePrint']);

Route::get('pedidos/print', ['as' => 'pedidos.print', 'uses' => 'PedidosController@showPrintList']);
Route::resource('pedidos', 'PedidosController')->except(['show']);
Route::get('pedidos/pdf-mail/{id}', 'PedidosController@generateEmailPdf');
Route::get('pedidos/verify-client/{id}', 'PedidosController@verifyClient');
Route::get('pedidos/pdf/{id}', 'PedidosController@generatePdf');

// DESPACHOS
Route::get('despachos/print', ['as' => 'despachos.print', 'uses' => 'DespachosController@showPrintList']);
Route::resource('despachos', 'DespachosController')->except(['show']);
Route::post('despachos/dispatch', ['as' => 'despachos.dispatch', 'uses' => 'DespachosController@dispatchOrder']);

// GASTOS
Route::get('branches/print', ['as' => 'branches.print', 'uses' => 'BranchesController@showPrintList']);
Route::resource('branches', 'branchesController')->except(['show']);
Route::get('expense-groups/print', ['as' => 'expense-groups.print', 'uses' => 'ExpenseGroupsController@showPrintList']);
Route::resource('expense-groups', 'ExpenseGroupsController')->except(['show']);
Route::get('expenses/print', ['as' => 'expenses.print', 'uses' => 'ExpensesController@showPrintList']);
Route::resource('expenses', 'ExpensesController')->except(['show']);
Route::get('expense-statistics', ['as' => 'expense-statistics', 'uses' => 'ExpensesController@showStatistics']);
Route::post('get-expense-statistics', ['as' => 'get-expense-statistics', 'uses' => 'ExpensesController@getExpensesController']);

Route::resource('descuentos', 'DescuentosController')->except(['show']);
Route::get('descuentos/print', ['as' => 'descuentos.print', 'uses' => 'DescuentosController@showPrintList']);

Route::resource('pago_destinos', 'PagoDestinosController')->except(['show']);
Route::get('pago_destinos/print', ['as' => 'pago_destinos.print', 'uses' => 'PagoDestinosController@showPrintList']);

Route::get('consulta-cliente/{rif?}', ['as' => 'consulta-cliente', 'uses' => 'PedidosController@verifyClientSeniat']);
Route::post('consulta-cliente-seniat', ['as' => 'consulta-cliente-seniat', 'uses' => 'PedidosController@verifyClientSeniatNew']);

Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'role:admin|admin_pedidos|gerente|vendedor|facturacion_dacabe']], function () {
    Route::get('busqueda-global', 'Admin\GlobalSearchController')
        ->middleware('throttle:30,1')
        ->name('admin.global-search');
    Route::get('logistica/dashboard', 'Admin\LogisticaController@dashboard')->name('admin.logistica.dashboard');
    Route::get('logistica/clientes/{rif}/pedidos', 'Admin\LogisticaController@getPedidosCliente')->name('admin.logistica.pedidos_cliente');
    Route::post('logistica/auto-bultos-sugeridos', 'Admin\LogisticaController@autoCrearBultosSugeridos')->name('admin.logistica.auto_bultos_sugeridos');
    Route::post('logistica/lote/cerrar', 'Admin\LogisticaController@cerrarLoteCliente')->name('admin.logistica.lote.cerrar');
    Route::post('logistica/lote/status', 'Admin\LogisticaController@updateLoteStatus')->name('admin.logistica.lote.update_status');
    Route::get('logistica/lote/{clienteRif}/{bultoCodigo}', 'Admin\LogisticaController@loteEtiquetas')->name('admin.logistica.lote.etiquetas');
    Route::get('logistica/{id}/label', 'Admin\LogisticaController@label')->name('admin.logistica.label');
    Route::post('logistica/{id}/status', 'Admin\LogisticaController@updateStatus')->name('admin.logistica.update_status');
    Route::resource('logistica', 'Admin\LogisticaController')->names('admin.logistica');

    Route::resource('pagos', 'Admin\PagoController')->only(['index']);
    Route::get('pagos/aprobar', ['as' => 'pagos.aprobar', 'uses' => 'Admin\PagoController@aprobar']);
    Route::get('conciliacion-bancaria', 'Admin\ConciliacionLibroBancoController@index')->name('admin.conciliacion_bancaria.index');
    Route::post('conciliacion-bancaria/saldo-inicial', 'Admin\ConciliacionLibroBancoController@saveSaldoInicial')->name('admin.conciliacion_bancaria.saldo_inicial');
    Route::post('conciliacion-bancaria/entradas', 'Admin\ConciliacionLibroBancoController@storeEntrada')->name('admin.conciliacion_bancaria.entradas.store');
    Route::post('conciliacion-bancaria/entradas/{entrada}', 'Admin\ConciliacionLibroBancoController@updateEntrada')->name('admin.conciliacion_bancaria.entradas.update');
    Route::post('conciliacion-bancaria/entradas/{entrada}/delete', 'Admin\ConciliacionLibroBancoController@destroyEntrada')->name('admin.conciliacion_bancaria.entradas.destroy');
    Route::post('conciliacion-bancaria/conceptos', 'Admin\ConciliacionLibroBancoController@storeConcepto')->name('admin.conciliacion_bancaria.conceptos.store');
    Route::get('conciliacion-bancaria/export', 'Admin\ConciliacionLibroBancoController@export')->name('admin.conciliacion_bancaria.export');

    Route::get('auditoria-pagos', 'Admin\ConciliacionBancariaController@index')->name('admin.auditoria_pagos.index');
    Route::post('auditoria-pagos/{pago}/reclasificar', 'Admin\ConciliacionBancariaController@reclasificar')->name('admin.auditoria_pagos.reclasificar');
    Route::get('conciliacion-bancaria-anterior', 'Admin\ConciliacionBancariaController@index')->name('admin.conciliacion_bancaria_legacy.index');
    Route::post('conciliacion-bancaria-anterior/{pago}/reclasificar', 'Admin\ConciliacionBancariaController@reclasificar')->name('admin.conciliacion_bancaria_legacy.reclasificar');
    Route::get('cuentas-por-cobrar', ['as' => 'admin.cuentas_por_cobrar.index', 'uses' => 'Admin\CuentasPorCobrarController@index']);
    Route::get('pagos/export', ['as' => 'pagos.export', 'uses' => 'Admin\PagoController@export']);
    Route::get('pagos/trazabilidad/{pedido_id}', ['as' => 'pagos.trazabilidad', 'uses' => 'Admin\PagoController@trazabilidad']);
    Route::get('productos/movimiento', 'Admin\ProductMovementController@index')->name('admin.productos.movimiento');
    Route::get('productos/auditoria', 'Admin\ProductAuditController@index')->name('admin.productos.auditoria');
    Route::get('productos/auditoria/detalle/{codigo}', 'Admin\ProductAuditController@detalleProducto')->name('admin.productos.auditoria.detalle');
    Route::get('productos/auditoria/export', 'Admin\ProductAuditController@export')->name('admin.productos.auditoria.export');
    Route::get('pedidos/detalle-ajax/{pedidoId}', 'Admin\ProductAuditController@getDetallePedidoAjax')->name('admin.pedidos.detalle.ajax');
    Route::get('pedidos-gestion', 'Admin\PedidoGestionController@index')->name('admin.pedidos.gestion');
    Route::get('pedidos-editor', 'Admin\PedidoEditorController@index')->name('admin.pedidos_editor.index');
    Route::get('pedidos-editor/create', 'Admin\PedidoEditorController@create')->name('admin.pedidos_editor.create');
    Route::post('pedidos-editor', 'Admin\PedidoEditorController@store')->name('admin.pedidos_editor.store');
    Route::get('pedidos-editor/{pedido}/edit', 'Admin\PedidoEditorController@edit')->name('admin.pedidos_editor.edit');
    Route::put('pedidos-editor/{pedido}', 'Admin\PedidoEditorController@update')->name('admin.pedidos_editor.update');
    Route::post('pedidos-editor/productos', 'Admin\PedidoEditorController@productos')->name('admin.pedidos_editor.productos');
    Route::post('pedidos-editor/{pedido}/items', 'Admin\PedidoEditorController@storeItem')->name('admin.pedidos_editor.items.store');
    Route::put('pedidos-editor/{pedido}/items/{item}', 'Admin\PedidoEditorController@updateItem')->name('admin.pedidos_editor.items.update');
    Route::delete('pedidos-editor/{pedido}/items/{item}', 'Admin\PedidoEditorController@destroyItem')->name('admin.pedidos_editor.items.destroy');
    Route::post('toggle-factura-order', 'Admin\PedidoGestionController@toggleFactura')->name('admin.pedidos.toggleFactura');
    Route::post('update-retention-order', 'Admin\PedidoGestionController@updateRetention')->name('admin.pedidos.updateRetention');
    Route::post('update-dias-credito-order', 'Admin\PedidoGestionController@updateDiasCredito')->name('admin.pedidos.updateDiasCredito');
    Route::post('anular-pedido', 'Admin\PedidoGestionController@anularPedido')->name('admin.pedidos.anular');
    Route::post('pedidos/{pedidoId}/factura-pdf', 'Admin\PedidoGestionController@subirFacturaPdf')->name('admin.pedidos.factura_pdf');
    Route::post('marcar-pagado-pedido', 'Admin\PedidoGestionController@marcarPagado')->name('admin.pedidos.marcarPagado');

    // Ajustes de pedido (cargos / notas de crédito)
    Route::get('pedidos/{pedidoId}/ajustes', 'Admin\PedidoGestionController@getAjustes')->name('admin.pedidos.ajustes.index');
    Route::post('pedidos/{pedidoId}/ajustes', 'Admin\PedidoGestionController@storeAjuste')->name('admin.pedidos.ajustes.store');
    Route::delete('pedidos-ajustes/{ajusteId}', 'Admin\PedidoGestionController@destroyAjuste')->name('admin.pedidos.ajustes.destroy');

    Route::get('pedidos-iva-modificar', 'Admin\PedidoIvaController@index')->name('admin.pedidos.iva.modificar');
    Route::post('pedidos-iva-batch-update', 'Admin\PedidoIvaController@batchUpdate')->name('admin.pedidos.iva.batch-update');
    Route::get('pedidos-iva-calcular/{id}', 'Admin\PedidoIvaController@calcularIvaBase')->name('admin.pedidos.iva.calcular');

    // Gestión de comprobantes de retención
    Route::get('retenciones', 'Admin\RetencionController@index')->name('admin.retenciones.index');
    Route::get('retenciones/{pedido}/detalle', 'Admin\RetencionController@detalle')->name('admin.retenciones.detalle');
    Route::post('retenciones/{pedido}/aprobar', 'Admin\RetencionController@aprobar')->name('admin.retenciones.aprobar');
    Route::post('retenciones/{pedido}/rechazar', 'Admin\RetencionController@rechazar')->name('admin.retenciones.rechazar');

    // Configuración de bultos por producto
    Route::get('producto-bultos', 'Admin\ProductoBultoController@index')->name('admin.producto_bultos.index');
    Route::get('producto-bultos/buscar', 'Admin\ProductoBultoController@buscarProductos')->name('admin.producto_bultos.buscar');
    Route::post('producto-bultos', 'Admin\ProductoBultoController@store')->name('admin.producto_bultos.store');
    Route::put('producto-bultos/{id}', 'Admin\ProductoBultoController@update')->name('admin.producto_bultos.update');
    Route::delete('producto-bultos/{id}', 'Admin\ProductoBultoController@destroy')->name('admin.producto_bultos.destroy');

    // Reportes gerenciales de inventario
    Route::get('reportes/inventario', 'Admin\ReporteInventarioController@index')->name('admin.reportes.inventario');
    Route::get('reportes/inventario-deposito', 'Admin\ReporteInventarioController@porDeposito')->name('admin.reportes.inventario.deposito');
    Route::get('reportes/inventario-dashboard', 'Admin\ReporteInventarioController@dashboard')->name('admin.reportes.inventario.dashboard');
    Route::get('reportes/clientes-inactivos', 'Admin\ReporteClientesInactivosController@index')->name('admin.reportes.clientes.inactivos');
    Route::get('reportes/analisis-vendedores', 'Admin\ReporteAnalisisVendedoresController@index')->name('admin.reportes.vendedores.analisis');
    Route::post('reportes/analisis-vendedores/meta', 'Admin\ReporteAnalisisVendedoresController@guardarMetaPeriodo')->name('admin.reportes.vendedores.analisis.meta.guardar');
    Route::get('reportes/mejores-clientes-vendedor', 'Admin\ReporteMejoresClientesController@index')->name('admin.reportes.clientes.mejores-vendedor');
    Route::get('reportes/clientes-multivendedor', 'Admin\ReporteClientesVendedorController@multivendedor')->name('admin.reportes.clientes.multivendedor');
    Route::get('reportes/clientes-por-vendedor', 'Admin\ReporteClientesVendedorController@porVendedor')->name('admin.reportes.clientes.por-vendedor');
    Route::get('reportes/clientes-por-vendedor/pdf', 'Admin\ReporteClientesVendedorController@exportPdf')->name('admin.reportes.clientes.por-vendedor.pdf');
    Route::get('reportes/vendedor-360', 'Admin\ReporteVendedor360Controller@index')->name('admin.reportes.vendedor.360');
    Route::get('reportes/vendedor-360/export/excel', 'Admin\ReporteVendedor360Controller@exportExcel')->name('admin.reportes.vendedor.360.export.excel');
    Route::get('reportes/vendedor-360/export/pdf', 'Admin\ReporteVendedor360Controller@exportPdf')->name('admin.reportes.vendedor.360.export.pdf');
    Route::get('reportes/cliente-360', 'Admin\ReporteCliente360Controller@index')->name('admin.reportes.cliente.360');
    Route::get('reportes/cliente-360/export/excel', 'Admin\ReporteCliente360Controller@exportExcel')->name('admin.reportes.cliente.360.export.excel');
    Route::get('reportes/cliente-360/export/pdf', 'Admin\ReporteCliente360Controller@exportPdf')->name('admin.reportes.cliente.360.export.pdf');
    Route::get('reportes/producto-360', 'Admin\ReporteProducto360Controller@index')->name('admin.reportes.producto.360');
    Route::get('reportes/producto-360/export/excel', 'Admin\ReporteProducto360Controller@exportExcel')->name('admin.reportes.producto.360.export.excel');
    Route::get('reportes/producto-360/export/pdf', 'Admin\ReporteProducto360Controller@exportPdf')->name('admin.reportes.producto.360.export.pdf');

    // Gestión de asociaciones cliente-vendedor
    Route::resource('cliente-vendedor', 'Admin\ClienteVendedorController')->only(['index', 'store', 'destroy']);

    // Historial de tasas BCV
    Route::get('tasas/historico', 'Admin\PagoController@tasasHistorico')->name('admin.tasas.historico');
});

// Gestión de clientes
Route::middleware(['auth', 'role:admin|admin_user|admin_pedidos'])->prefix('admin')->group(function () {
    Route::get('clientes/exportar', 'Admin\ClienteController@export')->name('admin.clientes.export');
    Route::get('clientes/desde-pedido/{pedidoId}', 'Admin\ClienteController@createFromOrder')->name('admin.clientes.create-from-order');
    Route::resource('clientes', 'Admin\ClienteController')->except(['show'])->names('admin.clientes');
});

Route::middleware('auth')->prefix('admin/inventario')->name('admin.inventario.')->group(function () {
    Route::get('ajustes', 'Admin\InventoryAdjustmentController@index')->name('ajustes.index');
    Route::post('ajustes', 'Admin\InventoryAdjustmentController@store')->name('ajustes.store');
});
