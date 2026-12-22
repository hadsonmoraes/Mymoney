<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecurrenceController;
use Illuminate\Support\Facades\Auth;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return redirect('/login');
});

Auth::routes();

Route::middleware('auth')->group(function () {
    // Precisa de autenticação
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::get('/cadastro/create', [HomeController::class, 'create'])->name('contas.create');
    Route::post('/cadastro', [HomeController::class, 'store'])->name('contas.store');
    Route::get('/contas/{id}', [HomeController::class, 'show'])->name('contas.show');
    Route::get('/contas/edit/{id}', [HomeController::class, 'edit'])->name('contas.edit');
    Route::put('/contas/update/{id}', [HomeController::class, 'update'])->name('contas.update');
    Route::delete('/contas/delete/{id}', [HomeController::class, 'destroy'])->name('contas.destroy');
    Route::post('/contas/{id}/cancelar-recorrencia', [HomeController::class, 'cancelFixed'])->name('contas.cancelar-recorrencia');
    Route::post('/contas/{id}/repetir', [HomeController::class, 'repeat'])->name('contas.repeat');
    Route::post('/contas/{id}/situacao', [HomeController::class, 'updateSituation'])->name('contas.situacao');
    Route::post('/user/sidebar-toggle', [profileController::class, 'toggleSidebar'])->name('usuario.sidebar.toggle');
    Route::post('/user/dark-mode', [profileController::class, 'darkMode'])->name('usuario.darkmode');

    Route::get('/dashboard', [DashboardController::class, 'dashboard'])->name('dashboard');

    // Gestão de recorrências
    Route::post('/recorrencias/gerar-agora', [RecurrenceController::class, 'generateNow'])->name('recorrencias.generate');
    Route::get('/recorrencias', [RecurrenceController::class, 'index'])->name('recorrencias.index');
    Route::get('/recorrencias/{id}/editar', [RecurrenceController::class, 'edit'])->name('recorrencias.edit');
    Route::put('/recorrencias/{id}', [RecurrenceController::class, 'update'])->name('recorrencias.update');
    Route::post('/recorrencias/{id}/pausar', [RecurrenceController::class, 'pause'])->name('recorrencias.pause');
    Route::post('/recorrencias/{id}/retomar', [RecurrenceController::class, 'resume'])->name('recorrencias.resume');
    Route::post('/recorrencias/{id}/cancelar', [RecurrenceController::class, 'cancel'])->name('recorrencias.cancel');

    Route::get('/category', [CategoryController::class, 'index'])->name('category.index');
    Route::get('/category/create', [CategoryController::class, 'create'])->name('category.create');
    Route::post('/category/store', [CategoryController::class, 'store'])->name('category.store');
    Route::get('/category/edit/{id}', [CategoryController::class, 'edit'])->name('category.edit');
    Route::put('/category/update/{id}', [CategoryController::class, 'update'])->name('category.update');
    Route::delete('/category/delete/{id}', [CategoryController::class, 'destroy'])->name('category.destroy');

    Route::get('/profile/edit/{id}', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/update/{id}', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/gerar-csv', [HomeController::class, 'gerarCsv'])->name('contas.gerar-csv');

    // Importação de lançamentos via Excel / CSV
    Route::get('/contas/importar/modelo', [HomeController::class, 'downloadImportTemplate'])->name('contas.importar.modelo');
    Route::post('/contas/importar/preview', [HomeController::class, 'importExcelPreview'])->name('contas.importar.preview');
    Route::post('/contas/importar/confirm', [HomeController::class, 'importExcelConfirm'])->name('contas.importar.confirm');

    // Central de Lembretes Internos
    Route::get('/lembretes', [\App\Http\Controllers\NotificationController::class, 'index'])->name('lembretes.index');
    Route::post('/lembretes/{id}/lida', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('lembretes.read');
    Route::post('/lembretes/marcar-todas-lidas', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('lembretes.read-all');
    Route::post('/lembretes/configuracoes', [\App\Http\Controllers\NotificationController::class, 'updateSettings'])->name('lembretes.settings');
});
