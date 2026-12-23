<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;

// Raíz: si está autenticado redirige al panel de reportes, si no al login
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('reportes.index')
        : redirect()->route('login');
});

// Superficie aislada para pruebas visuales. Solo existe cuando APP_ENV=testing y
// evita que las capturas dependan del motor o de los registros de la base real.
if (app()->environment('testing')) {
    Route::get('__e2e/estadisticas/graficas', function () {
        return view('estadisticas.graficas', [
            'municipalities' => collect(),
            'causes' => collect(),
            'districts' => collect([
                (object) ['id' => 1, 'display_name' => 'I · Victoria'],
                (object) ['id' => 2, 'display_name' => 'II · Tampico'],
            ]),
            'deathLocations' => collect([
                (object) ['id' => 1, 'display_name' => 'Hogar'],
                (object) ['id' => 2, 'display_name' => 'Vía pública'],
            ]),
            'sexes' => collect([
                (object) ['value' => 'F', 'label' => 'Femenino'],
                (object) ['value' => 'M', 'label' => 'Masculino'],
            ]),
            'municipiosLabels' => [],
            'municipiosCounts' => [],
            'mesLabels' => [],
            'mesCounts' => [],
            'generoLabels' => [],
            'generoCounts' => [],
            'causaLabels' => [],
            'causaCounts' => [],
            'edadLabels' => [],
            'edadCounts' => [],
        ]);
    })->middleware(['auth', 'role:Administrador,Coordinador'])
        ->name('testing.estadisticas.graficas');
}

// CONTROLADORES  ---------------------------------------------------

// ========== RUTAS PROTEGIDAS (REQUIEREN AUTENTICACIÓN) ==========
Route::middleware('auth')->group(function () {
    Route::redirect('/profile', 'usuario/miperfil')->name('profile.redirect');

    // ========== GESTIÓN DE USUARIOS (Solo Administrador) ==========
    Route::middleware('role:Administrador')->group(function () {
        Route::get('usuario/gestion-de-usuarios', [UserController::class, 'index'])->name('user.user-gestion');
        Route::post('usuario/gestion-de-usuarios/datatable', [UserController::class, 'dataTable'])->name('user.datatable');
        Route::post('usuario/gestion-de-usuarios/mass-delete', [UserController::class, 'massDelete'])->name('user.massDelete');
        Route::get('usuario/gestion-de-usuarios/registro', [UserController::class, 'create'])->name('user.create');
        Route::post('/usuario/gestion-de-usuarios/store', [UserController::class, 'store'])->name('user.store');
        Route::get('/usuario/gestion-de-usuarios/actualizar-registro/{user}', [UserController::class, 'edit'])->name('user.edit');
        Route::put('/usuario/gestion-de-usuarios/actualizar-registro/{user}', [UserController::class, 'update'])->name('user.update');
        Route::get('usuario/gestion-de-usuarios/actualizar-contrasena/{user?}', [UserController::class, 'password'])->name('user.update-password');
        Route::put('usuario/gestion-de-usuarios/actualizar-contrasena/{user}', [UserController::class, 'updatePassword'])->name('user.update-password.update');
        Route::delete('/usuario/gestion-de-usuarios/eliminar/{user}', [UserController::class, 'destroy'])->name('user.destroy');
    });

    // ========== ESTADÍSTICAS (Administrador y Coordinador) ==========
    Route::middleware('role:Administrador,Coordinador')->group(function () {
        Route::get('estadisticas/datos', [App\Http\Controllers\DeathController::class, 'datos'])->name('statistic.data');
        Route::post('estadisticas/datos/datatable', [App\Http\Controllers\DeathController::class, 'dataTable'])->name('statistic.datatable');
        Route::get('estadisticas/datos/export', [App\Http\Controllers\DeathExportController::class, 'export'])->name('statistic.export');
        Route::post('estadisticas/import', [App\Http\Controllers\DeathImportController::class, 'import'])->name('statistic.import');
        Route::post('estadisticas/datos/mass-delete', [App\Http\Controllers\DeathController::class, 'massDelete'])->name('statistic.massDelete');
        Route::get('estadisticas/registro', [App\Http\Controllers\DeathController::class, 'create'])->name('statistic.create');
        Route::post('estadisticas/store', [App\Http\Controllers\DeathController::class, 'store'])->name('statistic.store');
        Route::get('estadisticas/actualizar-registro/{death}', [App\Http\Controllers\DeathController::class, 'edit'])->name('statistic.edit');
        Route::put('estadisticas/actualizar-registro/{death}', [App\Http\Controllers\DeathController::class, 'update'])->name('statistic.update');
        Route::delete('estadisticas/datos/{death}', [App\Http\Controllers\DeathController::class, 'destroy'])->name('statistic.destroy');
        Route::get('estadisticas/graficas', [App\Http\Controllers\StatisticsController::class, 'index'])->name('estadisticas.graficas');
        Route::get('estadisticas/charts-data', [App\Http\Controllers\StatisticsController::class, 'chartsData'])->name('estadisticas.charts-data');
        Route::get('api/default-date-range', [App\Http\Controllers\StatisticsController::class, 'getDefaultDateRangeApi'])->name('api.default-date-range');
        Route::get('api/chart/{chartType?}', [App\Http\Controllers\StatisticsController::class, 'getChartData'])->name('api.chart.data');
    });

    // ========== HISTORIAL DE IMPORTACIONES (Solo Administrador) ==========
    Route::middleware('role:Administrador')->group(function () {
        Route::get('estadisticas/historial-importaciones', function () {
            return view('estadisticas.import-history');
        })->name('statistic.import-history-view');
        Route::get('estadisticas/importaciones/{importId}/registros-fallidos', function ($importId) {
            $municipalities = \App\Models\Municipality::all();
            $districts = \App\Models\District::statisticsCatalog();
            $locations = \App\Models\DeathLocation::all();
            $causes = \App\Models\DeathCause::allowedCatalog();
            $import = \Illuminate\Support\Facades\DB::table('imports')->find($importId);
            $importFileName = $import->original_name ?? 'Importación #' . $importId;
            return view('estadisticas.failed-imports', [
                'importId' => $importId,
                'importFileName' => $importFileName,
                'municipalities' => $municipalities,
                'districts' => $districts,
                'jurisdictions' => $districts,
                'locations' => $locations,
                'causes' => $causes,
            ]);
        })->name('statistic.failed-imports-view');
        Route::get('estadisticas/importaciones/{importId}/diferencias', [App\Http\Controllers\ImportDifferenceController::class, 'index'])
            ->name('statistic.import-differences-view');
        Route::get('api/estadisticas/historial-importaciones', [App\Http\Controllers\DeathImportController::class, 'getImportHistory'])->name('statistic.import-history');
        Route::post('api/estadisticas/importaciones/mass-delete', [App\Http\Controllers\DeathImportController::class, 'massDelete'])->name('statistic.import-history.massDelete');
        Route::post('api/estadisticas/revertir-importacion/{importId}', [App\Http\Controllers\DeathImportController::class, 'reverseImport'])->name('statistic.reverse-import');
        // Delete single import history entry (does NOT delete imported deaths)
        Route::post('api/estadisticas/importaciones/{importId}/delete', [App\Http\Controllers\DeathImportController::class, 'destroy'])->name('statistic.import-history.delete');
        
        // Failed records management
        Route::get('api/estadisticas/importaciones/{importId}/registros-fallidos', [App\Http\Controllers\DeathImportController::class, 'getFailedRecords'])->name('statistic.failed-records');
        Route::post('api/estadisticas/registros-fallidos/{recordId}/corregir', [App\Http\Controllers\DeathImportController::class, 'saveFailedRecordCorrection'])->name('statistic.save-correction');
        Route::post('api/estadisticas/registros-fallidos/{recordId}/reintentar', [App\Http\Controllers\DeathImportController::class, 'retryFailedRecord'])->name('statistic.retry-failed');
        Route::post('api/estadisticas/registros-fallidos/{recordId}/descartar', [App\Http\Controllers\DeathImportController::class, 'discardFailedRecord'])->name('statistic.discard-failed');
        Route::get('api/estadisticas/importaciones/{importId}/diferencias', [App\Http\Controllers\ImportDifferenceController::class, 'list'])
            ->name('statistic.import-differences');
        Route::post('api/estadisticas/diferencias/{differenceId}/resolver', [App\Http\Controllers\ImportDifferenceController::class, 'resolve'])
            ->name('statistic.resolve-import-difference');
        Route::post('api/estadisticas/importaciones/{importId}/diferencias/resolver-lote', [App\Http\Controllers\ImportDifferenceController::class, 'resolveBatch'])
            ->name('statistic.resolve-import-differences-batch');
        Route::post('api/estadisticas/importaciones/{importId}/diferencias/reabrir-lote', [App\Http\Controllers\ImportDifferenceController::class, 'reopenBatch'])
            ->name('statistic.reopen-import-differences-batch');
        Route::post('api/estadisticas/diferencias/{differenceId}/deshacer', [App\Http\Controllers\ImportDifferenceController::class, 'undo'])
            ->name('statistic.undo-import-difference');
        Route::post('api/estadisticas/diferencias/{differenceId}/reabrir', [App\Http\Controllers\ImportDifferenceController::class, 'reopen'])
            ->name('statistic.reopen-import-difference');
    });

    // ========== REPORTES - VER PUBLICACIONES (Todos los roles autenticados) ==========
    Route::get('reportes/publicaciones', [App\Http\Controllers\ReportController::class, 'index'])->name('reportes.index');
    Route::get('reportes/file/{file}/preview', [App\Http\Controllers\ReportController::class, 'previewFile'])->name('reportes.file.preview');

    // ========== REPORTES - CREAR, EDITAR, ELIMINAR (Administrador, Coordinador y Operador - NO Invitado) ==========
    Route::middleware('role:Administrador,Coordinador,Operador')->group(function () {
        // Crear reportes (formularios)
        Route::get('reportes/registro/seguridad-vial', [App\Http\Controllers\ReportController::class, 'createSeguridadVial'])->name('reportes.seguridad-vial');
        Route::get('reportes/registro/observatorio-de-lesiones', [App\Http\Controllers\ReportController::class, 'createObservatorio'])->name('reportes.observatorio-de-lesiones');
        Route::get('reportes/registro/alcoholimetria', [App\Http\Controllers\ReportController::class, 'createAlcoholimetria'])->name('reportes.alcoholimetria');
        Route::get('reportes/registro/grupos-vulnerables', [App\Http\Controllers\ReportController::class, 'createGruposVulnerables'])->name('reportes.grupos-vulnerables');

        // Guardar reportes
        Route::post('reportes/seguridad-vial/store', [App\Http\Controllers\ReportController::class, 'storeSeguridadVial'])->name('reportes.seguridad-vial.store');
        Route::post('reportes/observatorio/store', [App\Http\Controllers\ReportController::class, 'storeObservatorio'])->name('reportes.observatorio.store');
        Route::post('reportes/alcoholimetria/store', [App\Http\Controllers\ReportController::class, 'storeAlcoholimetria'])->name('reportes.alcoholimetria.store');
        Route::post('reportes/grupos-vulnerables/store', [App\Http\Controllers\ReportController::class, 'storeGruposVulnerables'])->name('reportes.grupos-vulnerables.store');

        // Editar reportes
        Route::get('reportes/seguridad-vial/{publication}/edit', [App\Http\Controllers\ReportController::class, 'editSeguridadVial'])->name('reportes.seguridad-vial.edit');
        Route::put('reportes/seguridad-vial/{publication}', [App\Http\Controllers\ReportController::class, 'updateSeguridadVial'])->name('reportes.seguridad-vial.update');
        Route::get('reportes/observatorio/{publication}/edit', [App\Http\Controllers\ReportController::class, 'editObservatorio'])->name('reportes.observatorio.edit');
        Route::put('reportes/observatorio/{publication}', [App\Http\Controllers\ReportController::class, 'updateObservatorio'])->name('reportes.observatorio.update');
        Route::get('reportes/alcoholimetria/{publication}/edit', [App\Http\Controllers\ReportController::class, 'editAlcoholimetria'])->name('reportes.alcoholimetria.edit');
        Route::put('reportes/alcoholimetria/{publication}', [App\Http\Controllers\ReportController::class, 'updateAlcoholimetria'])->name('reportes.alcoholimetria.update');
        Route::get('reportes/grupos-vulnerables/{publication}/edit', [App\Http\Controllers\ReportController::class, 'editGruposVulnerables'])->name('reportes.grupos-vulnerables.edit');
        Route::put('reportes/grupos-vulnerables/{publication}', [App\Http\Controllers\ReportController::class, 'updateGruposVulnerables'])->name('reportes.grupos-vulnerables.update');

        // Eliminar reportes y archivos
        Route::delete('reportes/{publication}', [App\Http\Controllers\ReportController::class, 'destroy'])->name('reportes.destroy');
        Route::post('reportes/mass-delete', [App\Http\Controllers\ReportController::class, 'massDeleteReports'])->name('reportes.massDelete');
        Route::delete('reportes/file/{file}', [App\Http\Controllers\ReportController::class, 'destroyFile'])->name('reportes.file.delete');
        
        // Descargar archivos
        Route::get('reportes/file/{file}/download', [App\Http\Controllers\ReportController::class, 'downloadFile'])->name('reportes.file.download');
        Route::get('reportes/{publication}/download-all', [App\Http\Controllers\ReportController::class, 'downloadAllFiles'])->name('reportes.download-all');
        Route::post('reportes/mass-download-files', [App\Http\Controllers\ReportController::class, 'massDownloadFiles'])->name('reportes.massDownloadFiles');
    });

    // ========== COMENTARIOS (Administrador, Coordinador y Operador en sus propias publicaciones) ==========
    Route::middleware('role:Administrador,Coordinador,Operador')->group(function () {
        Route::post('reportes/{publication}/comentarios', [App\Http\Controllers\ReportController::class, 'storeComment'])->name('reportes.comentarios.store');
        Route::post('reportes/{publication}/comentarios/mark-seen', [App\Http\Controllers\ReportController::class, 'markCommentsSeen'])->name('reportes.comentarios.mark-seen');
        Route::delete('reportes/comentarios/{comment}', [App\Http\Controllers\ReportController::class, 'destroyComment'])->name('reportes.comentarios.destroy');
    });

    // ========== APROBACIÓN/RECHAZO DE REPORTES (Solo Administrador y Coordinador) ==========
    Route::middleware('role:Administrador,Coordinador')->group(function () {
        Route::post('reportes/{publication}/aprobar', [App\Http\Controllers\ReportController::class, 'approve'])->name('reportes.approve');
        Route::post('reportes/{publication}/rechazar', [App\Http\Controllers\ReportController::class, 'reject'])->name('reportes.reject');
    });

    // ========== REENVIAR REPORTES RECHAZADOS (Operador puede reenviar sus propios reportes) ==========
    Route::middleware('role:Administrador,Coordinador,Operador')->group(function () {
        Route::post('reportes/{publication}/reenviar', [App\Http\Controllers\ReportController::class, 'resubmit'])->name('reportes.resubmit');
    });

    // ========== NOTIFICACIONES (Todos los usuarios autenticados) ==========
    Route::get('notificaciones', [App\Http\Controllers\ReportController::class, 'getNotifications'])->name('notificaciones.get');
    Route::post('notificaciones/{id}/marcar-leida', [App\Http\Controllers\ReportController::class, 'markNotificationRead'])->name('notificaciones.mark-read');
    Route::post('notificaciones/marcar-todas-leidas', [App\Http\Controllers\ReportController::class, 'markAllNotificationsRead'])->name('notificaciones.mark-all-read');

    // ========== PERFIL Y UTILIDADES (Todos los usuarios autenticados) ==========
    Route::get('usuario/miperfil/propuesta', [App\Http\Controllers\UserProfileController::class, 'showProposal'])->name('usuario.miperfil-propuesta');
    Route::get('usuario/miperfil', [App\Http\Controllers\UserProfileController::class, 'show'])->name('usuario.miperfil');
    Route::post('usuario/miperfil/upload-photo', [App\Http\Controllers\UserProfileController::class, 'uploadPhoto'])->name('usuario.upload-photo');
    Route::delete('usuario/miperfil/delete-photo', [App\Http\Controllers\UserProfileController::class, 'deletePhoto'])->name('usuario.delete-photo');
    
    // API endpoints for autocomplete (todos los roles con acceso a reportes)
    Route::middleware('role:Administrador,Coordinador,Operador')->group(function () {
        Route::get('api/users/search', [App\Http\Controllers\UserController::class, 'search'])->name('api.users.search');
        Route::get('api/municipalities/search', [App\Http\Controllers\MunicipalityController::class, 'search'])->name('api.municipalities.search');
        Route::get('api/districts/search', [App\Http\Controllers\DistrictController::class, 'search'])->name('api.districts.search');
        Route::post('api/municipalities', [App\Http\Controllers\MunicipalityController::class, 'store'])->name('api.municipalities.store');
        Route::get('api/causes/search', [App\Http\Controllers\LookupController::class, 'searchCauses'])->name('api.causes.search');
        Route::get('api/locations/search', [App\Http\Controllers\LookupController::class, 'searchLocations'])->name('api.locations.search');
        Route::get('api/reportes/grupos-vulnerables/{publication}', [App\Http\Controllers\ReportController::class, 'getGruposVulnerablesData'])->name('api.reportes.grupos-vulnerables');
    });
});

// total: 13

require __DIR__.'/auth.php';
