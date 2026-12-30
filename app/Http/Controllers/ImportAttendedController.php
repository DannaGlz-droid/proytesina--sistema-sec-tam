<?php

namespace App\Http\Controllers;

use App\Models\Death;
use App\Models\DeathCause;
use App\Models\DeathLocation;
use App\Models\District;
use App\Models\FailedImportRecord;
use App\Models\Municipality;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class ImportAttendedController extends Controller
{
    private const ORIGINAL_FIELD_LABELS = [
        'folio' => ['Persona', 'Folio'],
        'govfolio' => ['Persona', 'Folio'],
        'foliogob' => ['Persona', 'Folio'],
        'nombre' => ['Persona', 'Nombre(s)'],
        'primerapellido' => ['Persona', 'Apellido paterno'],
        'primerapellid' => ['Persona', 'Apellido paterno'],
        'apellidopaterno' => ['Persona', 'Apellido paterno'],
        'segundoapellido' => ['Persona', 'Apellido materno'],
        'segundoapellid' => ['Persona', 'Apellido materno'],
        'apellidomaterno' => ['Persona', 'Apellido materno'],
        'sexod' => ['Persona', 'Sexo'],
        'sexo' => ['Persona', 'Sexo'],
        'edad' => ['Persona', 'Edad'],
        'edadvalor' => ['Persona', 'Edad'],
        'claveedadd' => ['Persona', 'Unidad de edad'],
        'claveedad' => ['Persona', 'Unidad de edad'],
        'edadunidad' => ['Persona', 'Unidad de edad'],
        'estadoconyugald' => ['Persona', 'Estado conyugal'],
        'escolaridadd' => ['Persona', 'Escolaridad'],
        'afiliaciond' => ['Persona', 'Afiliación'],
        'claveocupacionhabituald' => ['Persona', 'Ocupación habitual'],
        'entidadresidencia' => ['Ubicación', 'Clave de entidad de residencia'],
        'entidadresidenciad' => ['Ubicación', 'Entidad de residencia'],
        'municipioresidenciad' => ['Ubicación', 'Municipio de residencia'],
        'municipioresidencia' => ['Ubicación', 'Municipio de residencia'],
        'jurisdiccionresidenciad' => ['Ubicación', 'Jurisdicción de residencia'],
        'distritoresidenciad' => ['Ubicación', 'Distrito de residencia'],
        'entidaddefuncion' => ['Ubicación', 'Clave de entidad de defunción'],
        'entidaddefunciond' => ['Ubicación', 'Entidad de defunción'],
        'municipiodefunciond' => ['Ubicación', 'Municipio de defunción'],
        'municipiodefuncion' => ['Ubicación', 'Municipio de defunción'],
        'jurisdicciondefunciond' => ['Ubicación', 'Jurisdicción de defunción'],
        'jurisdicciondefuncion' => ['Ubicación', 'Jurisdicción de defunción'],
        'distritodefunciond' => ['Ubicación', 'Distrito de defunción'],
        'distritodefuncion' => ['Ubicación', 'Distrito de defunción'],
        'fechadefuncion' => ['Defunción', 'Fecha de defunción'],
        'sitiodefunciond' => ['Defunción', 'Lugar de defunción'],
        'sitiodefuncion' => ['Defunción', 'Lugar de defunción'],
        'causa' => ['Defunción', 'Causa de defunción'],
        'causadefuncion' => ['Defunción', 'Causa de defunción'],
        'causadefunciond' => ['Defunción', 'Causa de defunción'],
        'ciecausabasica' => ['Defunción', 'Código CIE'],
        'ciecausabasicad' => ['Defunción', 'Descripción CIE'],
    ];

    public function index(Request $request, int $importId)
    {
        $import = DB::table('imports')->find($importId);
        abort_unless($import, 404);

        $showAttended = $request->query('estado') === 'atendidos';
        $pendingCount = FailedImportRecord::query()
            ->where('import_id', $importId)
            ->whereIn('status', ['pending', 'corrected'])
            ->count();
        $counts = [
            'imported' => FailedImportRecord::query()
                ->where('import_id', $importId)
                ->where('status', 'imported')
                ->count(),
            'discarded' => FailedImportRecord::query()
                ->where('import_id', $importId)
                ->where('status', 'discarded')
                ->count(),
        ];

        $municipalities = Municipality::all();
        $districts = District::statisticsCatalog();
        $locations = DeathLocation::all();
        $causes = DeathCause::allowedCatalog();
        $viewData = [
            'importId' => $importId,
            'importFileName' => $import->original_name,
            'municipalities' => $municipalities,
            'districts' => $districts,
            'jurisdictions' => $districts,
            'locations' => $locations,
            'causes' => $causes,
            'showAttended' => $showAttended,
            'pendingCount' => $pendingCount,
            'attendedCounts' => $counts,
        ];

        if (!$showAttended) {
            return view('estadisticas.failed-imports', $viewData);
        }

        $type = in_array($request->query('tipo'), ['importados', 'descartados'], true)
            ? $request->query('tipo')
            : 'todos';
        $statuses = match ($type) {
            'importados' => ['imported'],
            'descartados' => ['discarded'],
            default => ['imported', 'discarded'],
        };
        $search = trim((string) $request->query('search', ''));
        $searchTerms = preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $requestedPerPage = (int) $request->query('per_page', 4);
        $perPage = in_array($requestedPerPage, [4, 6, 10], true) ? $requestedPerPage : 4;

        $records = FailedImportRecord::query()
            ->where('import_id', $importId)
            ->whereIn('status', $statuses)
            ->when($searchTerms !== [], function ($query) use ($searchTerms) {
                foreach ($searchTerms as $searchTerm) {
                    $query->where(function ($termQuery) use ($searchTerm) {
                        $term = '%' . $searchTerm . '%';
                        $termQuery->where('error_message', 'like', $term)
                            ->orWhere('original_row_data', 'like', $term)
                            ->orWhere('corrected_data', 'like', $term);
                    });
                }
            })
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = $records->getCollection()->map(function (FailedImportRecord $record) {
            $data = array_replace($record->original_row_data ?? [], $record->corrected_data ?? []);
            $originalMeta = [];
            $originalGroups = array_fill_keys(['Persona', 'Ubicación', 'Defunción', 'Otros datos'], []);
            foreach ($record->original_row_data ?? [] as $key => $value) {
                $normalizedKey = str_replace(['_', ' ', '-'], '', mb_strtolower((string) $key));
                $displayValue = is_scalar($value)
                    ? (string) $value
                    : ($value === null ? '' : (json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: ''));
                $field = ['value' => $displayValue !== '' ? $displayValue : 'Sin dato'];

                if (in_array($normalizedKey, ['sheet', 'row'], true)) {
                    $originalMeta[] = ['label' => $normalizedKey === 'sheet' ? 'Hoja' : 'Fila'] + $field;
                    continue;
                }

                [$group, $label] = self::ORIGINAL_FIELD_LABELS[$normalizedKey]
                    ?? ['Otros datos', Str::of((string) $key)->replace(['_', '-'], ' ')->headline()->toString()];
                $originalGroups[$group][] = ['label' => $label] + $field;
            }
            $originalGroups = collect($originalGroups)
                ->filter(fn (array $fields) => $fields !== [])
                ->map(fn (array $fields, string $label) => ['label' => $label, 'fields' => $fields])
                ->values()
                ->all();
            $ageValue = $this->value($data, ['edad_valor', 'edad']);
            $ageUnit = Str::lower(Str::ascii($this->value($data, ['edad_unidad', 'claveedadd', 'claveedad'])));
            $ageSuffix = str_contains($ageUnit, 'mes') ? 'meses'
                : (str_contains($ageUnit, 'dia') ? 'días'
                    : ((str_contains($ageUnit, 'ano') || $ageUnit === 'a' || str_contains($ageUnit, 'year')) ? 'años' : ''));
            $detailGroups = [
                'Persona' => [
                    'Sexo' => ['sexod', 'sexo', 'sex'],
                    'Municipio de residencia' => ['municipioresidenciad', 'municipioresidencia'],
                ],
                'Defunción' => [
                    'Municipio de defunción' => ['municipiodefunciond', 'municipiodefuncion'],
                    'Lugar de defunción' => ['sitiodefunciond', 'sitiodefuncion'],
                    'Fecha de defunción' => ['fechadefuncion'],
                    'Causa de defunción' => ['causa', 'causadefuncion', 'causadefunciond'],
                    'Código CIE' => ['ciecausabasica'],
                ],
            ];
            $details = collect($detailGroups)
                ->map(function ($fields, $group) use ($data, $ageValue, $ageSuffix) {
                    $items = collect($fields)
                        ->map(fn ($keys, $label) => ['label' => $label, 'value' => $this->value($data, $keys)])
                        ->filter(fn ($field) => $field['value'] !== '')
                        ->values()
                        ->all();
                    if ($group === 'Persona' && $ageValue !== '') {
                        array_splice($items, 1, 0, [[
                            'label' => 'Edad',
                            'value' => trim($ageValue.' '.$ageSuffix),
                        ]]);
                    }

                    return ['label' => $group, 'fields' => $items];
                })
                ->filter(fn ($group) => $group['fields'] !== [])
                ->values()
                ->all();

            return [
                'record' => $record,
                'folio' => $this->value($data, ['folio', 'gov_folio', 'folio_gob']),
                'name' => Death::formatPersonName(trim(implode(' ', array_filter([
                    $this->value($data, ['nombre', 'name']),
                    $this->value($data, ['primerapellido', 'apellidopaterno', 'first_last_name']),
                    $this->value($data, ['segundoapellido', 'apellidomaterno', 'second_last_name']),
                ])))) ?? '',
                'death' => null,
                'details' => $details,
                'originalMeta' => $originalMeta,
                'originalGroups' => $originalGroups,
            ];
        });

        $deathIds = $rows->pluck('record.death_id')->filter()->unique()->values();
        $folios = $rows->filter(fn ($row) => $row['record']->status === 'imported')
            ->pluck('folio')->filter()->unique()->values();
        $traceDeathIds = DB::table('import_death_records')
            ->where('import_id', $importId)
            ->whereIn('gov_folio', $folios)
            ->whereNotNull('death_id')
            ->pluck('death_id', 'gov_folio');
        $deathIds = $deathIds->merge($traceDeathIds->values())->unique()->values();
        $deaths = Death::query()
            ->where(function ($query) use ($importId, $deathIds, $folios) {
                $query->whereIn('id', $deathIds)
                    ->orWhere(function ($fallback) use ($importId, $folios) {
                        $fallback->where('import_id', $importId)->whereIn('gov_folio', $folios);
                    });
            })
            ->get(['id', 'import_id', 'gov_folio']);
        $deathsById = $deaths->keyBy('id');
        $deathsByFolio = $deaths->where('import_id', $importId)->keyBy('gov_folio');

        $rows = $rows->map(function ($row) use ($deathsById, $deathsByFolio, $traceDeathIds) {
            if ($row['record']->status === 'imported') {
                $row['death'] = $deathsById->get($row['record']->death_id)
                    ?? $deathsById->get($traceDeathIds->get($row['folio']))
                    ?? $deathsByFolio->get($row['folio']);
            }

            return $row;
        });

        return view('estadisticas.failed-imports', array_merge($viewData, compact('records', 'rows', 'type', 'search', 'perPage')));
    }

    private function value(array $data, array $keys): string
    {
        $normalized = [];
        foreach ($data as $key => $value) {
            if (is_scalar($value)) {
                $normalized[str_replace(['_', ' '], '', mb_strtolower((string) $key))] = trim((string) $value);
            }
        }

        foreach ($keys as $key) {
            $value = $normalized[str_replace('_', '', mb_strtolower($key))] ?? '';
            if ($value !== '') return $value;
        }

        return '';
    }

}
