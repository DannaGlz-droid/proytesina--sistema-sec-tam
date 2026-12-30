<?php

use App\Models\Death;
use App\Models\DeathCause;
use App\Models\DeathLocation;
use App\Models\District;
use App\Models\FailedImportRecord;
use App\Models\ImportDifference;
use App\Models\Municipality;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('shows attended results and links imported records to their deaths', function (): void {
    $admin = User::factory()->create(['role_id' => Role::create(['name' => 'Administrador'])->id]);
    $district = District::create(['name' => 'I - VICTORIA']);
    $municipality = Municipality::create(['name' => 'Victoria', 'district_id' => $district->id]);
    $location = DeathLocation::create(['name' => 'Hogar']);
    $cause = DeathCause::create(['name' => 'Otros accidentes']);
    $importId = DB::table('imports')->insertGetId([
        'user_id' => $admin->id,
        'original_name' => 'atendidos.xlsx',
        'status' => 'completed',
        'rows_total' => 3,
        'rows_imported' => 1,
        'rows_failed' => 0,
        'rows_skipped_duplicates' => 0,
        'rows_changed_existing' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $death = Death::create([
        'import_id' => $importId,
        'gov_folio' => '333333337',
        'name' => 'María',
        'first_last_name' => 'López',
        'age' => 38,
        'sex' => 'F',
        'death_date' => '2025-10-03',
        'residence_municipality_id' => $municipality->id,
        'death_municipality_id' => $municipality->id,
        'district_id' => $district->id,
        'death_location_id' => $location->id,
        'death_cause_id' => $cause->id,
    ]);
    $imported = FailedImportRecord::create([
        'import_id' => $importId,
        'death_id' => $death->id,
        'original_row_data' => ['folio' => '333333336', 'nombre' => 'MARIA', 'primerapellido' => 'LOPEZ'],
        'corrected_data' => ['folio' => '333333337'],
        'error_message' => 'Folio inválido',
        'status' => 'imported',
    ]);
    FailedImportRecord::create([
        'import_id' => $importId,
        'original_row_data' => [
            'folio' => '333333338',
            'nombre' => 'JUAN',
            'sexod' => 'HOMBRE',
            'edad' => 13,
            'municipiodefunciond' => 'VICTORIA',
        ],
        'error_message' => 'Edad: para meses, ingrese un valor entre 0 y 11.; Causa de defunción: "OTRO" no es una opción válida.',
        'error_details' => [
            'Edad: para meses, ingrese un valor entre 0 y 11.',
            'Causa de defunción: "OTRO" no es una opción válida.',
        ],
        'status' => 'discarded',
    ]);
    ImportDifference::create([
        'import_id' => $importId,
        'death_id' => $death->id,
        'gov_folio' => $death->gov_folio,
        'previous_values' => ['name' => 'María'],
        'proposed_values' => ['name' => 'Maria'],
        'changed_fields' => ['name'],
        'status' => 'kept',
    ]);

    $url = route('statistic.failed-imports-view', ['importId' => $importId, 'estado' => 'atendidos']);
    $this->actingAs($admin)->get($url)
        ->assertOk()
        ->assertSee('id="failed-imports-attended-count">2</span>', false)
        ->assertSee('class="failed-imports-panel-navigation"', false)
        ->assertSee('class="import-attended-type-row"', false)
        ->assertSee('Resultado:')
        ->assertSee('class="ui-button ui-button--secondary" href="' . $url . '"', false)
        ->assertSee('Todos <span>2</span>', false)
        ->assertSee('id="search-failed-imports"', false)
        ->assertSee('id="per-page-failed-imports-button"', false)
        ->assertSee('aria-label="Filtrar registros atendidos"', false)
        ->assertSee('class="import-attended-record import-attended-record--discarded"', false)
        ->assertSee('class="import-attended-record import-attended-record--imported"', false)
        ->assertSee('aria-haspopup="dialog"', false)
        ->assertSee('Ver detalles</button>', false)
        ->assertSee('role="dialog"', false)
        ->assertDontSee('class="import-attended-summary"', false)
        ->assertSee('Edad: para meses, ingrese un valor entre 0 y 11.; Causa de defunción: &quot;OTRO&quot; no es una opción válida.', false)
        ->assertSeeInOrder(['Motivo del fallo', 'Datos al descartarlo'])
        ->assertDontSee('<details class="import-attended-record">', false)
        ->assertDontSee('class="import-attended-inline-date"', false)
        ->assertDontSee('class="import-attended-record-detail"', false)
        ->assertSee('Mostrando <span class="font-semibold text-gray-900">1-2</span> de <span class="font-semibold text-gray-900">2</span>', false)
        ->assertSee('class="fb-pagination"', false)
        ->assertSee('Datos al descartarlo')
        ->assertSee('<h4>Persona</h4>', false)
        ->assertSee('<h4>Defunción</h4>', false)
        ->assertSee('<dt>Folio</dt>', false)
        ->assertSee('<dt>Nombre(s)</dt>', false)
        ->assertSee('VICTORIA')
        ->assertSee('Motivo del fallo')
        ->assertDontSee('class="import-attended-imported-summary"', false)
        ->assertSee('class="import-attended-field"', false)
        ->assertDontSee('diferencia revisada')
        ->assertDontSee(route('statistic.import-differences-view', ['importId' => $importId, 'estado' => 'resueltas']))
        ->assertSee(route('statistic.edit', ['death' => $death->id]), false)
        ->assertSee('333333337')
        ->assertSee('333333338')
        ->assertSee('Maria Lopez')
        ->assertSee('Juan')
        ->assertDontSee('>MARIA LOPEZ<', false)
        ->assertDontSee('Solo consulta');

    expect($imported->fresh()->original_row_data['nombre'])->toBe('MARIA');
    expect($imported->fresh()->original_row_data['primerapellido'])->toBe('LOPEZ');

    $this->actingAs($admin)->get(route('statistic.failed-imports-view', ['importId' => $importId]))
        ->assertOk()
        ->assertSee('1 importado · 1 descartado.')
        ->assertSee('Ver atendidos');

    $this->actingAs($admin)->get($url.'&tipo=importados')
        ->assertOk()->assertSee('Importados <span>1</span>', false)->assertSee('333333337')->assertDontSee('333333338');
    $this->actingAs($admin)->get($url.'&tipo=descartados')
        ->assertOk()->assertSee('Descartados <span>1</span>', false)->assertSee('333333338')->assertDontSee('333333337');

    $imported->death_id = null;
    $imported->save();
    $this->actingAs($admin)->get($url.'&tipo=importados')
        ->assertOk()->assertSee(route('statistic.edit', ['death' => $death->id]), false);

    DB::table('import_death_records')->insert([
        'import_id' => $importId,
        'death_id' => $death->id,
        'source_import_id' => $importId,
        'gov_folio' => '333333337',
        'result' => 'added',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $death->gov_folio = '333333339';
    $death->save();
    $this->actingAs($admin)->get($url.'&tipo=importados')
        ->assertOk()->assertSee(route('statistic.edit', ['death' => $death->id]), false);

    $imported->death_id = $death->id;
    $imported->save();
    $this->actingAs($admin)->get($url.'&tipo=importados')
        ->assertOk()->assertSee(route('statistic.edit', ['death' => $death->id]), false);
    expect($imported->fresh()->death_id)->toBe($death->id);

    $death->delete();
    $this->actingAs($admin)->get($url.'&tipo=importados')
        ->assertOk()
        ->assertSee('La defunción ya no está disponible en Datos.')
        ->assertDontSee('Abrir defunción');
});

it('searches and paginates attended records while preserving the type filter', function (): void {
    $admin = User::factory()->create(['role_id' => Role::create(['name' => 'Administrador'])->id]);
    $importId = DB::table('imports')->insertGetId([
        'user_id' => $admin->id,
        'original_name' => 'atendidos.xlsx',
        'status' => 'completed',
        'rows_total' => 6,
        'rows_imported' => 0,
        'rows_failed' => 0,
        'rows_skipped_duplicates' => 0,
        'rows_changed_existing' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    foreach (range(1, 5) as $number) {
        FailedImportRecord::create([
            'import_id' => $importId,
            'original_row_data' => ['folio' => '77777777'.$number, 'nombre' => 'PERSONA '.$number],
            'error_message' => $number === 5 ? 'Folio especial' : 'Folio inválido',
            'status' => 'discarded',
        ]);
    }
    FailedImportRecord::create([
        'import_id' => $importId,
        'original_row_data' => ['folio' => '888888888', 'nombre' => 'PERSONA 6'],
        'error_message' => 'Folio inválido',
        'status' => 'imported',
    ]);

    $url = route('statistic.failed-imports-view', ['importId' => $importId, 'estado' => 'atendidos']);
    $this->actingAs($admin)->get($url)
        ->assertOk()
        ->assertSee('Mostrar</span>', false)
        ->assertSee('777777775')
        ->assertSee('Ver detalles</button>', false)
        ->assertSee('Detalles del descarte')
        ->assertDontSee('777777771');

    $this->actingAs($admin)->get($url.'&tipo=descartados&per_page=6')
        ->assertOk()
        ->assertSee('Descartados <span>5</span>', false)
        ->assertSee('id="per-page-failed-imports-label">6</strong>', false)
        ->assertSee('777777771')
        ->assertDontSee('888888888');

    $this->actingAs($admin)->get($url.'&tipo=descartados&search=especial&per_page=6')
        ->assertOk()
        ->assertSee('value="especial"', false)
        ->assertSee('777777775')
        ->assertDontSee('777777774')
        ->assertSee('tipo=descartados', false)
        ->assertSee('per_page=6', false);

    $this->actingAs($admin)->get($url.'&tipo=descartados&search=inexistente&per_page=6')
        ->assertOk()
        ->assertSee('No se encontraron registros')
        ->assertSee('Limpiar búsqueda')
        ->assertSee('tipo=descartados', false);
});

it('keeps the full original failed row available behind the discarded details summary', function (): void {
    $admin = User::factory()->create(['role_id' => Role::create(['name' => 'Administrador'])->id]);
    $importId = DB::table('imports')->insertGetId([
        'user_id' => $admin->id,
        'original_name' => 'atendidos.xlsx',
        'status' => 'completed',
        'rows_total' => 1,
        'rows_imported' => 0,
        'rows_failed' => 0,
        'rows_skipped_duplicates' => 0,
        'rows_changed_existing' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    FailedImportRecord::create([
        'import_id' => $importId,
        'original_row_data' => [
            'sheet' => 'Hoja1',
            'row' => 8,
            'folio' => '333333338',
            'nombre' => 'JUAN',
            'edad' => 13,
            'claveedadd' => 'DÍAS',
            'municipioresidenciad' => 'ALTAMIRA',
            'fechadefuncion' => '2/5/2020',
            'observaciones' => '<script>nota original</script>',
            'dato_vacio' => null,
        ],
        'corrected_data' => ['edad' => 14],
        'error_message' => 'Edad inválida',
        'status' => 'discarded',
    ]);

    $this->actingAs($admin)
        ->get(route('statistic.failed-imports-view', ['importId' => $importId, 'estado' => 'atendidos']))
        ->assertOk()
        ->assertSee('<dt>Edad</dt><dd>14 días</dd>', false)
        ->assertSee('<summary>Ver datos originales del archivo', false)
        ->assertSee('<dt>Hoja</dt><dd>Hoja1</dd>', false)
        ->assertSee('<dt>Fila</dt><dd>8</dd>', false)
        ->assertSee('<h4>Persona</h4>', false)
        ->assertSee('<dt>Edad</dt><dd>13</dd>', false)
        ->assertSee('<dt>Unidad de edad</dt><dd>DÍAS</dd>', false)
        ->assertSee('<h4>Ubicación</h4>', false)
        ->assertSee('<dt>Municipio de residencia</dt><dd>ALTAMIRA</dd>', false)
        ->assertSee('<h4>Defunción</h4>', false)
        ->assertSee('<dt>Fecha de defunción</dt><dd>2/5/2020</dd>', false)
        ->assertSee('<h4>Otros datos</h4>', false)
        ->assertSee('<dt>Dato Vacio</dt><dd>Sin dato</dd>', false)
        ->assertSee('&lt;script&gt;nota original&lt;/script&gt;', false)
        ->assertDontSee('<script>nota original</script>', false);
});

it('does not expose attended imports to non-administrators', function (): void {
    $role = Role::create(['name' => 'Coordinador']);
    $user = User::factory()->create(['role_id' => $role->id]);

    $this->actingAs($user)
        ->get(route('statistic.failed-imports-view', ['importId' => 1, 'estado' => 'atendidos']))
        ->assertRedirect()
        ->assertSessionHas('error', 'No tienes permisos para acceder a esta sección.');
});
