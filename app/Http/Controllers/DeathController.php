<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Death;
use App\Models\DeathCause;
use App\Models\Municipality;
use App\Models\District;
use App\Models\DeathLocation;
use App\Services\DeathFilterService;
use App\Services\StatisticsAnalysisService;
use App\Support\CatalogLabel;
use App\Support\FilterDateRange;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Arr;

class DeathController extends Controller
{
    public function __construct(
        private readonly DeathFilterService $deathFilters,
        private readonly StatisticsAnalysisService $statisticsAnalysis,
    ) {}

    /**
     * DataTables server-side endpoint for AJAX requests.
     */
    public function dataTable(Request $request)
    {
        $this->validateDateFilters($request);

        // DataTables parameters
        $draw = (int) $request->input('draw', 1);
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 25);
        $searchValue = trim((string) $request->input('search.value', ''));
        
        // Order parameters
        $orderColumnIndex = $request->input('order.0.column', 0);
        $orderDir = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        
        // Read the column name sent by DataTables so the server keeps matching the
        // visible table even when related values are grouped into one cell.
        $allowedOrderColumns = ['id', 'gov_folio', 'name', 'first_last_name', 'second_last_name', 'age', 'sex', 'death_date'];
        $requestedOrderColumn = $request->input("columns.{$orderColumnIndex}.name", 'id');
        $orderColumn = in_array($requestedOrderColumn, $allowedOrderColumns, true)
            ? $requestedOrderColumn
            : 'id';
        
        // Build query
        $query = Death::query();
        
        // Apply search
        if ($searchValue !== '') {
            $searchTerms = preg_split('/\s+/u', $searchValue, -1, PREG_SPLIT_NO_EMPTY) ?: [];

            $query->where(function ($searchQuery) use ($searchTerms) {
                foreach ($searchTerms as $searchTerm) {
                    $searchQuery->where(function ($termQuery) use ($searchTerm) {
                        $term = "%{$searchTerm}%";

                        $termQuery->where('gov_folio', 'like', $term)
                            ->orWhere('name', 'like', $term)
                            ->orWhere('first_last_name', 'like', $term)
                            ->orWhere('second_last_name', 'like', $term)
                            ->orWhere('cie_cause_code', 'like', $term)
                            ->orWhere('cie_cause_description', 'like', $term)
                            ->orWhereHas('deathCause', function ($causeQuery) use ($term) {
                                $causeQuery->where('name', 'like', $term);
                            });

                        if (is_numeric($searchTerm)) {
                            $termQuery->orWhere('age', (int) $searchTerm);
                        }
                    });
                }
            });
        }
        
        $normalizedFilters = $this->deathFilters->normalize($request->all());
        $selectedOrigin = $normalizedFilters['origin'];
        $normalizedFilters['origin'] = null;
        $this->deathFilters->apply($query, $normalizedFilters);
        $this->statisticsAnalysis->applyRequestedScope($query, $request->all());

        // Keep the origin facet in sync with every table refinement. Its counts
        // include all origins under the current filters, before selecting one.
        $analysisContext = $this->statisticsAnalysis->context($request->all());
        $originOptions = $analysisContext ? $this->getAnalysisOriginOptions($query) : [];
        $originTotal = collect($originOptions)->sum('records');
        $this->deathFilters->applyOrigin($query, $selectedOrigin);
        
        // Get total count
        $recordsTotal = Death::count();
        $recordsFiltered = $query->count();
        
        // Apply ordering and pagination
        $deaths = $query->with(['deathCause', 'deathMunicipality', 'residenceMunicipality', 'district', 'deathDistrict', 'deathLocation']);
        
        // Special handling for age ordering: calculate total days
        if ($orderColumn === 'age') {
            $deaths->orderByRaw("(COALESCE(age_years, 0) * 365 + COALESCE(age_months, 0) * 30 + COALESCE(age_days, 0)) {$orderDir}");
        } else {
            $deaths->orderBy($orderColumn, $orderDir);
        }
        
        $deaths = $deaths
                        ->skip($start)
                        ->take($length)
                        ->get();

        // Format data for DataTables. Include `id` so the client can build checkboxes for bulk operations.
        $data = $deaths->map(function ($death) {
            // Calcular edad total en días para ordenamiento numérico
            $ageDaysTotal = 0;
            if ($death->age_years) {
                $ageDaysTotal += $death->age_years * 365;
            }
            if ($death->age_months) {
                $ageDaysTotal += $death->age_months * 30;
            }
            if ($death->age_days) {
                $ageDaysTotal += $death->age_days;
            }
            
            return [
                'id' => $death->id,
                'gov_folio' => $this->displayValue($death->gov_folio),
                'name' => $this->displayValue($death->name_formatted),
                'first_last_name' => $this->displayValue($death->first_last_name_formatted),
                'second_last_name' => $this->displayValue($death->second_last_name_formatted),
                'age' => $ageDaysTotal,  // Valor numérico en días para ordenamiento
                'age_display' => $death->pretty_age ?? '—',  // Valor formateado para mostrar
                'sex' => $this->displaySex($death->sex),
                'death_date' => $death->death_date ? $death->death_date->format('d/m/Y') : '—',
                'residence_municipality' => $this->displayMunicipality(optional($death->residenceMunicipality)->name),
                'residence_municipality_external' => $death->residence_municipality_external
                    ? $this->displayMunicipality($death->residence_municipality_external)
                    : null,
                'death_municipality' => $this->displayMunicipality(optional($death->deathMunicipality)->name),
                'death_municipality_external' => $death->death_municipality_external
                    ? $this->displayMunicipality($death->death_municipality_external)
                    : null,
                'district' => $this->displayDistrict(optional($death->district)->name),
                'residence_district_external' => $death->residence_district_external
                    ? $this->displayDistrict($death->residence_district_external)
                    : null,
                'death_district' => $this->displayDistrict(optional($death->deathDistrict)->name),
                'death_district_external' => $death->death_district_external
                    ? $this->displayDistrict($death->death_district_external)
                    : null,
                'death_location' => $this->displayLocation(optional($death->deathLocation)->name),
                'death_cause' => $this->displayCause(optional($death->deathCause)->name),
                'cie_cause_code' => $death->cie_cause_code ?: null,
                'cie_cause_description' => $death->cie_cause_description ?: null,
                'actions' => view('estadisticas.partials.table-actions', compact('death'))->render(),
            ];
        });

        // End format
        
        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'originOptions' => $originOptions,
            'originTotal' => $originTotal,
            'data' => $data,
        ]);
    }

    //
    public function index(Request $request)
    {
        $this->validateDateFilters($request);

        // Validate and normalize incoming filter/pagination params
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'in:25,50,100,250'],
            'sort' => ['nullable', 'string'],
            'dateRange' => ['nullable', 'string'],
            'year' => ['nullable', 'string', 'max:255'],
            'month' => ['nullable', 'string'],
            'selectedMonths' => ['nullable', 'array'],
            'selectedMonths.*' => ['nullable', 'string'],
            'quarter' => ['nullable', 'in:1,2,3,4'],
            'startDate' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'endDate' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'distrito' => ['nullable', 'string'],
            'distritoDefuncion' => ['nullable', 'string'],
            'jurisdiccion' => ['nullable', 'string'],
            'municipio' => ['nullable', 'string'],
            'municipioDefuncion' => ['nullable', 'string'],
            'lugar' => ['nullable', 'integer', 'exists:death_locations,id'],
            'sexo' => ['nullable', 'string'],
            'edad' => ['nullable', 'string'],
            'causa' => ['nullable', 'string'],
            'analysis_type' => ['nullable', 'in:municipios,tendencias,edades,genero,causas,distritoes,lugares,comparativa'],
            'comparativa_type' => ['nullable', 'in:residencia-defuncion,distrito-residencia-defuncion,genero-causa,edad-causa,lugar-causa,lugar-municipio'],
            'municipio_type' => ['nullable', 'in:defuncion,residencia'],
            'analysis_excluded' => ['nullable', 'boolean'],
            'origin' => ['nullable', 'string', 'regex:/^(manual|import:\d+)$/'],
        ]);

    $perPage = isset($validated['per_page']) ? (int) $validated['per_page'] : 25;
    $q = $validated['q'] ?? null;
    // Default sort: newest records first by insertion (id desc)
    $sort = $validated['sort'] ?? $request->input('sort', 'id_desc');

        $query = Death::query();

        // Simple text search (name or parts of the name or age if numeric)
        if ($q) {
            $query->where(function ($qry) use ($q) {
                $qry->where('name', 'like', "%{$q}%")
                    ->orWhere('first_last_name', 'like', "%{$q}%")
                    ->orWhere('second_last_name', 'like', "%{$q}%");

                if (is_numeric($q)) {
                    $qry->orWhere('age', (int) $q);
                }
            });
        }

        $normalizedFilters = $this->deathFilters->normalize($request->all());
        $selectedOrigin = $normalizedFilters['origin'];
        $normalizedFilters['origin'] = null;
        $this->deathFilters->apply($query, $normalizedFilters);
        $this->statisticsAnalysis->applyRequestedScope($query, $request->all());

        $analysisContext = $this->statisticsAnalysis->context($request->all());
        $analysisOriginOptions = $analysisContext ? $this->getAnalysisOriginOptions($query) : [];
        $analysisTotal = collect($analysisOriginOptions)->sum('records');
        $availableOriginValues = collect($analysisOriginOptions)->pluck('value')->all();
        $selectedOriginValue = (string) ($request->input('origin') ?? '');
        if (!in_array($selectedOriginValue, $availableOriginValues, true)) {
            $selectedOrigin = null;
            $selectedOriginValue = '';
        }
        $this->deathFilters->applyOrigin($query, $selectedOrigin);

        // Allowed sorts
        $allowedSorts = [
            'death_date_desc' => ['death_date', 'desc'],
            'death_date_asc' => ['death_date', 'asc'],
            'age_asc' => ['age', 'asc'],
            'age_desc' => ['age', 'desc'],
            'name_asc' => ['name', 'asc'],
            'name_desc' => ['name', 'desc'],
            'id_desc' => ['id', 'desc'],
            'id_asc' => ['id', 'asc'],
        ];

        $orderBy = $allowedSorts[$sort] ?? $allowedSorts['death_date_desc'];

        $deaths = $query->with([
            'deathCause',
            'deathMunicipality',
            'district',
            'deathDistrict',
            'deathLocation',
        ]);

        // Apply primary order
        $deaths = $deaths->orderBy($orderBy[0], $orderBy[1]);

        // Add deterministic tiebreaker: if primary order is not by id, also order by id desc
        if ($orderBy[0] !== 'id') {
            $deaths = $deaths->orderBy('id', 'desc');
        }

        $deaths = $deaths->paginate($perPage)->withQueryString();

        // Lookup data used by filters (small lists)
        $causes = DeathCause::allowedCatalog();
        $districts = District::statisticsCatalog();
        $municipalities = Municipality::all();
        $deathLocations = DeathLocation::active()->orderBy('name')->get();

        // Get count of unresolved import failures
        $unresolvedFailures = DB::table('import_failures')
            ->where('is_resolved', false)
            ->count();

        $analysisFilterLabels = $analysisContext ? $this->deathFilters->describe($request->all()) : [];
        $analysisFilterChips = $analysisContext ? $this->deathFilters->chips($request->all()) : [];

        return view('estadisticas.datos', compact(
            'deaths',
            'causes',
            'districts',
            'municipalities',
            'deathLocations',
            'unresolvedFailures',
            'analysisContext',
            'analysisFilterLabels',
            'analysisFilterChips',
            'analysisOriginOptions',
            'analysisTotal',
            'selectedOriginValue'
        ));
    }

    /**
     * Alias used by some routes: forward to index
     */
    public function datos(Request $request)
    {
        return $this->index($request);
    }

    public function create()
    {
        // Show the form for creating a new death record
        $causes = DeathCause::allowedCatalog();
        $districts = District::statisticsCatalog();
        $municipalities = Municipality::all();
        $locations = DeathLocation::all();

        return view('estadisticas.acciones.registro', compact('causes', 'districts', 'municipalities', 'locations'));
    }

    /**
     * Store a newly created death record.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            // gov_folio: accept 9-digit folios and the alphanumeric defunction format.
            'gov_folio' => ['required','string','regex:/^(?:[0-9]{9}|[0-9]{2}[A-Za-z][0-9]{5}[A-Za-z][0-9]{8})$/','unique:deaths,gov_folio'],
            'name' => ['required','string','max:191'],
            'first_last_name' => ['required','string','max:191'],
            'second_last_name' => ['nullable','string','max:191'],
            // Accept either the legacy 'age' or the new composite fields
            'age' => ['nullable','integer','min:0','max:150'],
            'edad_valor' => ['required','integer','min:0','max:150'],
            'edad_unidad' => ['required','string','in:anos,meses,dias'],
            'sex' => ['required','in:masculino,femenino,hombre,mujer,M,F,male,female'],
            'residence_municipality_id' => ['required','integer',function($attribute, $value, $fail) {
                if ($value != 0 && !\DB::table('municipalities')->where('id', $value)->exists()) {
                    $fail('El municipio seleccionado no es válido.');
                }
            }],
            'death_municipality_id' => ['required','integer',function($attribute, $value, $fail) {
                if ($value != 0 && !\DB::table('municipalities')->where('id', $value)->exists()) {
                    $fail('El municipio seleccionado no es válido.');
                }
            }],
            'district_id' => $this->allowedStatisticsDistrictValidationRules(),
            'death_location_id' => ['required','integer','exists:death_locations,id'],
            'death_cause_id' => $this->allowedDeathCauseValidationRules(),
            'death_date' => ['required','date','before_or_equal:today'],
        ], [
            'gov_folio.regex' => 'Ingrese 9 dígitos o el folio alfanumérico oficial.',
            'gov_folio.unique' => 'Este folio ya está registrado.',
        ]);

        // Normalize sex values to short form if possible
        $sex = strtolower($data['sex']);
        if (in_array($sex, ['masculino','hombre','m'])) $data['sex'] = 'M';
        elseif (in_array($sex, ['femenino','mujer','f'])) $data['sex'] = 'F';
        else $data['sex'] = strtoupper(substr($sex,0,1));

        // Convert "No encontrado" (id=0) to NULL for foreign keys
        if ($data['residence_municipality_id'] == 0) {
            $data['residence_municipality_id'] = null;
        }
        if ($data['death_municipality_id'] == 0) {
            $data['death_municipality_id'] = null;
        }

        // Determine age_years/age_months from composite inputs if provided
        $ageYears = null;
        $ageMonths = null;
        $ageDays = null;
        $ageForLegacy = $data['age'] ?? null;

        if (array_key_exists('edad_valor', $data) && $data['edad_valor'] !== null && $data['edad_valor'] !== '' && !empty($data['edad_unidad'])) {
            $valor = (int) $data['edad_valor'];
            $unidad = $data['edad_unidad'];
            if ($unidad === 'meses') {
                $ageYears = 0;
                $ageMonths = $valor;
                $ageForLegacy = 0;
            } elseif ($unidad === 'dias') {
                $ageYears = 0;
                $ageMonths = 0;
                $ageDays = $valor;
                $ageForLegacy = 0;
            } else {
                // 'anos'
                $ageYears = $valor;
                $ageMonths = null;
                $ageForLegacy = $valor;
            }
        } else {
            // Fallback: use legacy 'age' field if present
            if (!is_null($ageForLegacy)) {
                $ageYears = (int) $ageForLegacy;
                $ageMonths = null;
            }
        }

        // For manual registration: do not accept 12 or more months — ask user to use years
        if (!is_null($ageMonths) && $ageMonths >= 12) {
            return Redirect::back()->withInput()->withErrors(['edad_valor' => 'Si la unidad es "meses", el valor debe ser menor a 12; para 12 o más use años.']);
        }

        // For manual registration: days must be between 0 and 30
        if (!is_null($ageDays)) {
            if ($ageDays < 0) {
                return Redirect::back()->withInput()->withErrors(['edad_valor' => 'Si la unidad es "días", el valor debe ser mayor o igual a 0.']);
            }
            if ($ageDays > 30) {
                return Redirect::back()->withInput()->withErrors(['edad_valor' => 'Si la unidad es "días", el valor debe ser menor o igual a 30.']);
            }
        }
        // Determine jurisdiction: derive from residence municipality when possible
        // If not found, use explicit `district_id` from the form; otherwise assign OTRO.
        $districtId = null;
        if (!empty($data['residence_municipality_id'])) {
            $resMun = Municipality::find($data['residence_municipality_id']);
            if ($resMun && $resMun->district_id) $districtId = $resMun->district_id;
        }
        if (is_null($districtId) && !empty($data['district_id'])) {
            $districtId = $data['district_id'];
        }
        if (is_null($districtId)) {
            $defaultJur = District::firstOrCreate(['name' => District::OTHER_NAME]);
            $districtId = $defaultJur->id;
        }

        $deathDistrictId = null;
        if (!empty($data['death_municipality_id'])) {
            $deathMunicipality = Municipality::find($data['death_municipality_id']);
            $deathDistrictId = $deathMunicipality?->district_id;
        }
        if (is_null($deathDistrictId)) {
            $deathDistrictId = District::firstOrCreate(['name' => District::OTHER_NAME])->id;
        }

        // Create record
        $death = Death::create([
            'gov_folio' => $data['gov_folio'],
            'name' => $data['name'],
            'first_last_name' => $data['first_last_name'],
            'second_last_name' => $data['second_last_name'] ?? null,
            'age' => $ageForLegacy ?? null,
            'age_years' => $ageYears,
            'age_months' => $ageMonths,
            'age_days' => $ageDays ?? null,
            'sex' => $data['sex'],
            'death_date' => $data['death_date'],
            'residence_municipality_id' => $data['residence_municipality_id'] ?? null,
            'death_municipality_id' => $data['death_municipality_id'] ?? null,
            'district_id' => $districtId,
            'death_district_id' => $deathDistrictId,
            'death_location_id' => $data['death_location_id'] ?? null,
            'death_cause_id' => $data['death_cause_id'],
        ]);

        return Redirect::route('statistic.data')->with('success', 'Registro de defunción creado correctamente.');
    }

    /**
     * Update the specified death record.
     */
    public function update(Request $request, Death $death)
    {
        $data = $request->validate([
            // gov_folio: accept 9-digit folios and the alphanumeric defunction format.
            'gov_folio' => ['required','string','regex:/^(?:[0-9]{9}|[0-9]{2}[A-Za-z][0-9]{5}[A-Za-z][0-9]{8})$/','unique:deaths,gov_folio,' . $death->id],
            'name' => ['required','string','max:191'],
            'first_last_name' => ['required','string','max:191'],
            'second_last_name' => ['nullable','string','max:191'],
            // Accept either the legacy 'age' or the new composite fields
            'age' => ['nullable','integer','min:0','max:150'],
            'edad_valor' => ['required','integer','min:0','max:150'],
            'edad_unidad' => ['required','string','in:anos,meses,dias'],
            'sex' => ['required','in:M,F,masculino,femenino,hombre,mujer,m,f'],
            'residence_municipality_id' => ['required','integer',function($attribute, $value, $fail) {
                if ($value != 0 && !\DB::table('municipalities')->where('id', $value)->exists()) {
                    $fail('El municipio seleccionado no es válido.');
                }
            }],
            'death_municipality_id' => ['required','integer',function($attribute, $value, $fail) {
                if ($value != 0 && !\DB::table('municipalities')->where('id', $value)->exists()) {
                    $fail('El municipio seleccionado no es válido.');
                }
            }],
            'district_id' => $this->allowedStatisticsDistrictValidationRules(),
            'death_location_id' => ['required','integer','exists:death_locations,id'],
            'death_cause_id' => $this->allowedDeathCauseValidationRules(),
            'death_date' => ['required','date','before_or_equal:today'],
        ], [
            'gov_folio.regex' => 'Ingrese 9 dígitos o el folio alfanumérico oficial.',
            'gov_folio.unique' => 'Este folio ya está registrado.',
        ]);

        // Normalize sex values to short form if possible
        $sex = strtolower($data['sex']);
        if (in_array($sex, ['masculino','hombre','m'])) $data['sex'] = 'M';
        elseif (in_array($sex, ['femenino','mujer','f'])) $data['sex'] = 'F';
        else $data['sex'] = strtoupper(substr($sex,0,1));

        // Convert "No encontrado" (id=0) to NULL for foreign keys
        if ($data['residence_municipality_id'] == 0) {
            $data['residence_municipality_id'] = null;
        }
        if ($data['death_municipality_id'] == 0) {
            $data['death_municipality_id'] = null;
        }

        // Determine age_years/age_months from composite inputs if provided
        $ageYears = null;
        $ageMonths = null;
        $ageDays = null;
        $ageForLegacy = $data['age'] ?? null;

        if (array_key_exists('edad_valor', $data) && $data['edad_valor'] !== null && $data['edad_valor'] !== '' && !empty($data['edad_unidad'])) {
            $valor = (int) $data['edad_valor'];
            $unidad = $data['edad_unidad'];
            if ($unidad === 'meses') {
                $ageYears = 0;
                $ageMonths = $valor;
                $ageForLegacy = 0;
            } elseif ($unidad === 'dias') {
                $ageYears = 0;
                $ageMonths = 0;
                $ageDays = $valor;
                $ageForLegacy = 0;
            } else {
                $ageYears = $valor;
                $ageMonths = null;
                $ageForLegacy = $valor;
            }
        } else {
            if (!is_null($ageForLegacy)) {
                $ageYears = (int) $ageForLegacy;
                $ageMonths = null;
            }
        }

        // For manual update: do not accept 12 or more months — ask user to use years
        if (!is_null($ageMonths) && $ageMonths >= 12) {
            return Redirect::back()->withInput()->withErrors(['edad_valor' => 'Si la unidad es "meses", el valor debe ser menor a 12; para 12 o más use años.']);
        }

        // For manual update: days must be between 0 and 30
        if (!is_null($ageDays)) {
            if ($ageDays < 0) {
                return Redirect::back()->withInput()->withErrors(['edad_valor' => 'Si la unidad es "días", el valor debe ser mayor o igual a 0.']);
            }
            if ($ageDays > 30) {
                return Redirect::back()->withInput()->withErrors(['edad_valor' => 'Si la unidad es "días", el valor debe ser menor o igual a 30.']);
            }
        }
        // Determine jurisdiction: derive from residence municipality when possible
        // If not found, use explicit `district_id` from the form; otherwise assign OTRO.
        $districtId = null;
        if (!empty($data['residence_municipality_id'])) {
            $resMun = Municipality::find($data['residence_municipality_id']);
            if ($resMun && $resMun->district_id) $districtId = $resMun->district_id;
        }
        if (is_null($districtId) && !empty($data['district_id'])) {
            $districtId = $data['district_id'];
        }
        if (is_null($districtId)) {
            $defaultJur = District::firstOrCreate(['name' => District::OTHER_NAME]);
            $districtId = $defaultJur->id;
        }

        $deathDistrictId = null;
        if (!empty($data['death_municipality_id'])) {
            $deathMunicipality = Municipality::find($data['death_municipality_id']);
            $deathDistrictId = $deathMunicipality?->district_id;
        }
        if (is_null($deathDistrictId)) {
            $deathDistrictId = District::firstOrCreate(['name' => District::OTHER_NAME])->id;
        }

        // Update record
        $death->update([
            'gov_folio' => $data['gov_folio'],
            'name' => $data['name'],
            'first_last_name' => $data['first_last_name'],
            'second_last_name' => $data['second_last_name'] ?? null,
            'age' => $ageForLegacy ?? null,
            'age_years' => $ageYears,
            'age_months' => $ageMonths,
            'age_days' => $ageDays ?? null,
            'sex' => $data['sex'],
            'death_date' => $data['death_date'],
            'residence_municipality_id' => $data['residence_municipality_id'] ?? null,
            'death_municipality_id' => $data['death_municipality_id'] ?? null,
            'district_id' => $districtId,
            'death_district_id' => $deathDistrictId,
            'death_location_id' => $data['death_location_id'] ?? null,
            'death_cause_id' => $data['death_cause_id'],
        ]);

        return Redirect::route('statistic.data')->with('success', 'Registro de defunción actualizado correctamente.');
    }

    public function edit(Death $death)
    {
        // Show the form for editing an existing death record
        $causes = DeathCause::allowedCatalog();
        $districts = District::statisticsCatalog();
        $municipalities = Municipality::all();
        $locations = DeathLocation::all();

        // The update view expects a variable named $defuncion (existing views use Spanish variable)
        $defuncion = $death;
        return view('estadisticas.acciones.actualizar-registro', compact('defuncion', 'causes', 'districts', 'municipalities', 'locations'));
    }

    private function allowedDeathCauseValidationRules(): array
    {
        return [
            'required',
            'integer',
            function ($attribute, $value, $fail) {
                $isAllowed = DeathCause::query()
                    ->whereKey($value)
                    ->whereIn('name', DeathCause::allowedNames())
                    ->exists();

                if (!$isAllowed) {
                    $fail('La causa seleccionada no es válida.');
                }
            },
        ];
    }

    private function allowedStatisticsDistrictValidationRules(): array
    {
        return [
            'nullable',
            'integer',
            function ($attribute, $value, $fail) {
                if ($value === null || $value === '') {
                    return;
                }

                $allowedIds = District::statisticsCatalog()->pluck('id')->map(fn ($id) => (int) $id)->all();

                if (!in_array((int) $value, $allowedIds, true)) {
                    $fail('El distrito seleccionado no es válido.');
                }
            },
        ];
    }

    private function getAnalysisOriginOptions($query): array
    {
        $groups = (clone $query)
            ->select('deaths.import_id', DB::raw('COUNT(*) as records'))
            ->groupBy('deaths.import_id')
            ->get();
        $importNames = DB::table('imports')
            ->whereIn('id', $groups->pluck('import_id')->filter()->unique()->values())
            ->pluck('original_name', 'id');

        return $groups
            ->map(function ($group) use ($importNames): array {
                $records = (int) $group->records;
                if ($group->import_id === null) {
                    return [
                        'value' => 'manual',
                        'label' => 'Captura manual',
                        'records' => $records,
                        'type' => 'manual',
                    ];
                }

                $importId = (int) $group->import_id;

                return [
                    'value' => "import:{$importId}",
                    'label' => $importNames->get($importId) ?: "Importación #{$importId}",
                    'records' => $records,
                    'type' => 'import',
                ];
            })
            ->sortBy(fn (array $origin) => [
                $origin['type'] === 'manual' ? 1 : 0,
                -$origin['records'],
                mb_strtolower($origin['label'], 'UTF-8'),
            ])
            ->values()
            ->all();
    }

    private function displayValue($value): string
    {
        $value = is_string($value) ? trim($value) : $value;

        return ($value === null || $value === '') ? '—' : (string) $value;
    }

    private function displayMunicipality($value): string
    {
        $value = $this->displayValue($value);

        return $value === '—' ? $value : CatalogLabel::municipality($value);
    }

    private function displayDistrict($value): string
    {
        $value = $this->displayValue($value);

        if ($value === '—') {
            return $value;
        }

        return CatalogLabel::district($value);
    }

    private function displayCause($value): string
    {
        $value = $this->displayValue($value);

        return $value === '—' ? $value : CatalogLabel::cause($value);
    }

    private function displayLocation($value): string
    {
        $value = $this->displayValue($value);

        return $value === '—' ? $value : CatalogLabel::location($value);
    }

    private function displaySex($value): string
    {
        $value = $this->displayValue($value);

        if ($value === '—') {
            return $value;
        }

        return match (mb_strtoupper($value, 'UTF-8')) {
            'M', 'MASCULINO', 'HOMBRE' => 'M',
            'F', 'FEMENINO', 'MUJER' => 'F',
            default => Death::formatPersonName($value),
        };
    }

    private function validateDateFilters(Request $request): void
    {
        FilterDateRange::validate($request, 'startDate', 'endDate');

        if ($request->has('selectedMonths')) {
            $request->merge([
                'selectedMonths' => Arr::wrap($request->input('selectedMonths')),
            ]);
        }

        $validator = Validator::make($request->only([
            'dateRange',
            'year',
            'selectedMonths',
            'quarter',
        ]), [
            'dateRange' => ['nullable', 'in:all,year,years,month,months,multiple-months,quarter,custom'],
            'year' => ['nullable', 'string', 'max:255'],
            'selectedMonths' => ['nullable', 'array'],
            'selectedMonths.*' => ['string', 'in:01,02,03,04,05,06,07,08,09,10,11,12,1,2,3,4,5,6,7,8,9'],
            'quarter' => ['nullable', 'in:1,2,3,4'],
        ], [
            'dateRange.in' => 'Seleccione un periodo válido.',
            'selectedMonths.array' => 'Seleccione meses válidos.',
            'selectedMonths.*.in' => 'Seleccione meses válidos.',
            'quarter.in' => 'Seleccione un trimestre válido.',
        ]);

        $validator->after(function ($validator) use ($request) {
            $mode = match ((string) $request->input('dateRange', 'all')) {
                'year' => 'years',
                'month', 'multiple-months' => 'months',
                default => (string) $request->input('dateRange', 'all'),
            };

            if (!in_array($mode, ['years', 'months', 'quarter'], true)) {
                return;
            }

            $yearInput = trim((string) $request->input('year', ''));
            if ($yearInput === '') {
                $validator->errors()->add('year', 'Indique el año o periodo que desea consultar.');
                return;
            }

            $years = $this->filterYearsFromInput($yearInput);
            if ($years === null) {
                $validator->errors()->add(
                    'year',
                    'Use años entre 1950 y '.now()->year.'; puede separarlos por comas o indicar un periodo en orden ascendente.'
                );
                return;
            }

            if ($mode === 'months') {
                $months = collect((array) $request->input('selectedMonths', []))
                    ->map(fn ($month) => (int) $month)
                    ->filter(fn ($month) => $month >= 1 && $month <= 12)
                    ->unique()
                    ->values();

                if ($months->isEmpty()) {
                    $validator->errors()->add('selectedMonths', 'Seleccione al menos un mes.');
                    return;
                }

                if (in_array(now()->year, $years, true) && $months->contains(fn ($month) => $month > now()->month)) {
                    $validator->errors()->add('selectedMonths', 'No puede seleccionar un mes futuro del año actual.');
                }
            }

            if ($mode === 'quarter') {
                $quarter = (int) $request->input('quarter', 0);
                if ($quarter < 1 || $quarter > 4) {
                    $validator->errors()->add('quarter', 'Seleccione un trimestre.');
                    return;
                }

                $quarterStartMonth = (($quarter - 1) * 3) + 1;
                if (in_array(now()->year, $years, true) && $quarterStartMonth > now()->month) {
                    $validator->errors()->add('quarter', 'No puede seleccionar un trimestre futuro del año actual.');
                }
            }
        });

        $validator->validate();
    }

    private function filterYearsFromInput(string $value): ?array
    {
        if (!preg_match('/^\s*\d{4}(?:\s*-\s*\d{4})?(?:\s*,\s*\d{4}(?:\s*-\s*\d{4})?)*\s*$/', $value)) {
            return null;
        }

        $years = [];
        foreach (preg_split('/\s*,\s*/', trim($value)) ?: [] as $part) {
            $limits = preg_split('/\s*-\s*/', $part) ?: [];
            $start = (int) ($limits[0] ?? 0);
            $end = (int) ($limits[1] ?? $start);

            if ($start < 1950 || $end > now()->year || $start > $end) {
                return null;
            }

            $years = array_merge($years, range($start, $end));
        }

        return array_values(array_unique($years));
    }

    public function show(Death $death)
    {
        // Show details of a specific death record
        return view('estadisticas.show', compact('death'));
    }

    public function destroy(Request $request, Death $death)
    {
        // Delete the specified death record
        $death->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'message' => 'El registro de defunción se eliminó correctamente.',
            ]);
        }

        return Redirect::route('statistic.data')->with('success', 'Registro de defunción eliminado correctamente.');
    }

    /**
     * Mass delete deaths by ids (AJAX)
     */
    public function massDelete(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer']
        ]);

        $ids = $data['ids'];

        try {
            DB::beginTransaction();
            $deleted = Death::whereIn('id', $ids)->delete();
            DB::commit();

            return response()->json(['ok' => true, 'deleted' => $deleted]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('massDelete deaths error: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => 'No se pudieron eliminar los registros de defunción. Inténtalo nuevamente.'], 500);
        }
    }

}
