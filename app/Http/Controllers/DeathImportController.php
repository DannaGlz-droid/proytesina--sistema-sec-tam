<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\Death;
use App\Models\DeathCause;
use App\Models\DeathLocation;
use App\Models\Municipality;
use App\Models\District;
use App\Models\FailedImportRecord;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class DeathImportController extends Controller
{
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls|max:10240', // 10MB, only Excel
        ]);
        // wrap entire import in try/catch so the frontend always receives JSON on error
        try {
            $user = $request->user();
            $file = $request->file('file');
            $originalName = $file->getClientOriginalName();
            // store a copy for record/audit, but prefer reading directly from PHP's uploaded tmp file
            // to avoid platform-specific race/OneDrive issues where stored path may be missing.
            $path = $file->store('tmp_imports');
            $storedAbsPath = storage_path('app/' . ltrim($path, '/\\'));

            // Prefer the PHP uploaded tmp path for immediate reads
            $tmpReal = $file->getRealPath();
            $readPath = null;
            if ($tmpReal && file_exists($tmpReal)) {
                $readPath = $tmpReal;
            } elseif (file_exists($storedAbsPath)) {
                $readPath = $storedAbsPath;
            } else {
                // Nothing available to read; include both expected paths in the error for easier debugging
                throw new \Exception('Uploaded file was not found on disk. Checked tmp: ' . ($tmpReal ?: '(null)') . ' and stored: ' . $storedAbsPath);
            }

            // create import record
            $importId = DB::table('imports')->insertGetId([
                'user_id' => $user ? $user->id : null,
                'original_name' => $originalName,
                'path' => $path,
                'status' => 'processing',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Load the spreadsheet via PhpSpreadsheet and extract sheets as arrays
            $sheetNames = [];
            $sheets = [];
            try {
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($readPath);
                $sheetNames = $spreadsheet->getSheetNames();
                foreach ($spreadsheet->getAllSheets() as $sheetObj) {
                    $sheets[] = $sheetObj->toArray();
                }
            } catch (\Throwable $e) {
                Log::error('Failed loading spreadsheet for import', ['path' => $readPath, 'error' => $e->getMessage()]);
                throw new \Exception('No se pudo leer el archivo de importación: ' . $e->getMessage());
            }

            // VALIDATION: accept extra columns, but require the base death-record structure.
            $hasValidColumns = false;
            $missingRequiredColumns = [];
            foreach ($sheets as $sheetIndex => $sheet) {
                if (empty($sheet)) continue;
                
                $headerRow = $sheet[0] ?? [];
                $headers = array_map(fn ($h) => $this->normalizeImportHeader($h), $headerRow ?: []);
                $missing = $this->missingRequiredImportColumns($headers);

                if (empty($missing)) {
                    $hasValidColumns = true;
                    break;
                }

                if (empty($missingRequiredColumns) || count($missing) < count($missingRequiredColumns)) {
                    $missingRequiredColumns = $missing;
                }
            }
            
            if (!$hasValidColumns) {
                // Delete the temporary file and import record
                Storage::delete($path);
                DB::table('imports')->where('id', $importId)->update(['status' => 'failed']);
                
                $missingMessage = !empty($missingRequiredColumns)
                    ? ' Faltan columnas obligatorias: ' . implode(', ', $missingRequiredColumns) . '.'
                    : '';

                throw new \Exception('El archivo no contiene la estructura requerida para importar defunciones.' . $missingMessage);
            }

            // Preliminary pass: count occurrences of gov_folio across all sheets
            $folioCounts = [];
            $possibleFolioKeys = ['folio','folio_gob','folio_gubernamental','folio_gobierno','id','numero','nfolio','no_folio'];
            foreach ($sheets as $sheet) {
                if (empty($sheet)) continue;
                $tmp = $sheet; // keep original intact
                $headerRow = $tmp[0] ?? [];
                $headers = array_map(function ($h) {
                    return strtolower(trim(str_replace([' ', '_'], '', (string)$h)));
                }, $headerRow ?: []);
                // map index => header key
                $map = [];
                foreach ($headers as $i => $h) $map[$i] = $h;

                // iterate rows (starting at index 1)
                for ($r = 1; $r < count($tmp); $r++) {
                    $row = $tmp[$r];
                    // build assoc for this row minimally to find folio
                    $rowAssoc = [];
                    foreach ($map as $i => $key) {
                        $rowAssoc[$key] = isset($row[$i]) ? $row[$i] : null;
                    }
                    // attempt to find folio using known keys
                    $folio = null;
                    foreach ($possibleFolioKeys as $k) {
                        if (isset($rowAssoc[$k]) && trim((string)$rowAssoc[$k]) !== '') { $folio = trim((string)$rowAssoc[$k]); break; }
                    }
                    if (is_null($folio) && isset($row[0]) && trim((string)$row[0]) !== '') {
                        $folio = trim((string)$row[0]);
                    }
                    if ($folio !== null && $folio !== '') {
                        $folio = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $folio));
                        $folioCounts[$folio] = ($folioCounts[$folio] ?? 0) + 1;
                    }
                }
            }

        // Existing folios are checked during row processing so accumulated files can add only new records
        // and changed records can be reported without overwriting historical data.
        $existingDeathsByFolio = collect();
        
        if (!empty($folioCounts)) {
            $existingDeathsByFolio = Death::whereNotNull('gov_folio')
                ->get([
                    'id',
                    'import_id',
                    'gov_folio',
                    'name',
                    'first_last_name',
                    'second_last_name',
                    'age',
                    'age_years',
                    'age_months',
                    'age_days',
                    'sex',
                    'death_date',
                    'residence_municipality_id',
                    'death_municipality_id',
                    'district_id',
                    'death_district_id',
                    'death_location_id',
                    'death_cause_id',
                    'cie_cause_code',
                    'cie_cause_description',
                ])
                ->keyBy(fn ($death) => strtoupper((string) $death->gov_folio));
        }

        // Prepare municipalities lookup with normalized keys for matching (STRICT mode: do not create fallback)
        $municipalityLookup = [];
        $municipalities = Municipality::all();
        foreach ($municipalities as $m) {
            $key = $this->normalizeMunicipalityName($m->name);
            if (!isset($municipalityLookup[$key])) $municipalityLookup[$key] = $m;
        }

        $districtLookup = $this->buildImportDistrictLookup();

        // Prepare death locations and causes lookup (require existing entries for strict import)
        $deathLocationLookup = [];
        foreach (DeathLocation::all() as $loc) {
            $deathLocationLookup[$this->normalizeDeathLocationName($loc->name)] = $loc;
        }

        $deathCauseLookup = $this->buildAllowedDeathCauseLookup();

        $rowsTotal = 0;
        $rowsImported = 0;
        $rowsFailed = 0;
        $rowsSkippedDuplicates = 0;
        $rowsChangedExisting = 0;
        $rowsConvertedMonths = 0;
        $failedRows = [];
        $importDeathRecords = [];
        $importDifferences = [];

        foreach ($sheets as $sheetIndex => $sheet) {
            if (empty($sheet)) continue;

            // first row as header
            $headerRow = array_shift($sheet);
            $headers = array_map(function ($h) {
                return strtolower(trim(str_replace([' ', '_'], '', (string)$h)));
            }, $headerRow ?: []);

            // map headers to expected keys
            $map = [];
            foreach ($headers as $i => $h) {
                $map[$i] = $h; // keep normalized header
            }

                // Determine cause from sheet name. Causes are a closed catalog; do not create arbitrary causes.
                $causeName = isset($sheetNames[$sheetIndex]) ? trim($sheetNames[$sheetIndex]) : ('Causa ' . ($sheetIndex + 1));

                // Detect default sheet names (Sheet1, Hoja1, Worksheet) — if so, require per-row 'causa' column
                $isDefaultSheetName = false;
                if ($causeName === '' || preg_match('/^(sheet|hoja|worksheet)\d*$/i', $causeName)) {
                    $isDefaultSheetName = true;
                }

            foreach ($sheet as $rowNum => $row) {
                $rowsTotal++;
                $rowAssoc = [];
                foreach ($map as $i => $key) {
                    $rowAssoc[$key] = isset($row[$i]) ? $row[$i] : null;
                }

                // If the entire row is empty (all mapped values blank/null), skip it silently
                $allEmpty = true;
                foreach ($rowAssoc as $v) {
                    if (!is_null($v) && trim((string)$v) !== '') { $allEmpty = false; break; }
                }
                if ($allEmpty) {
                    // we incremented rowsTotal earlier for the loop; subtract it back and skip
                    $rowsTotal--;
                    continue;
                }

                // Normalize and map expected fields
                $name = trim((string)($rowAssoc['nombre'] ?? '')) ?: null;
                // government folio may appear under various header names; also accept first column when header missing
                $folio = null;
                $possibleFolioKeys = ['folio','folio_gob','folio_gubernamental','folio_gobierno','id','numero','nfolio','no_folio'];
                foreach ($possibleFolioKeys as $k) {
                    if (isset($rowAssoc[$k]) && trim((string)$rowAssoc[$k]) !== '') { $folio = trim((string)$rowAssoc[$k]); break; }
                }
                // if still null, attempt to use the raw first cell of the $row array (index 0)
                if (is_null($folio) && isset($row[0]) && trim((string)$row[0]) !== '') {
                    $folio = trim((string)$row[0]);
                }
                if ($folio !== null && $folio !== '') {
                    $folio = strtoupper($folio);
                }
                // Accept both correct header names and older/mistyped ones for backwards compatibility
                $first = trim((string)(($rowAssoc['primerapellido'] ?? $rowAssoc['primerapellid'] ?? ''))) ?: null;
                $second = $this->normalizeOptionalSecondLastName($rowAssoc['segundoapellido'] ?? $rowAssoc['segundoapellid'] ?? null);
                $age = isset($rowAssoc['edad']) ? (int)$rowAssoc['edad'] : null;
                $claveEdad = isset($rowAssoc['claveedadd']) ? trim((string)$rowAssoc['claveedadd']) : null;
                $sex = isset($rowAssoc['sexod']) ? strtoupper(trim((string)$rowAssoc['sexod'])) : null;
                $dateRaw = $rowAssoc['fechadefuncion'] ?? ($rowAssoc['fechadefuncion'] ?? null);
                $residenceMunicipalityName = trim((string)($rowAssoc['municipioresidenciad'] ?? '')) ?: null;
                $residenceDistrictName = trim((string)($rowAssoc['jurisdiccionresidenciad'] ?? $rowAssoc['distritoresidenciad'] ?? '')) ?: null;
                $deathMunicipalityName = trim((string)($rowAssoc['municipiodefunciond'] ?? '')) ?: null;
                $deathDistrictName = trim((string)($rowAssoc['jurisdicciondefunciond'] ?? $rowAssoc['distritodefunciond'] ?? '')) ?: null;
                $siteName = trim((string)($rowAssoc['sitiodefunciond'] ?? '')) ?: null;
                $cieCauseCode = $this->normalizeImportedDetail($rowAssoc['ciecausabasica'] ?? null, true, 32);
                $cieCauseDescription = $this->normalizeImportedDetail($rowAssoc['ciecausabasicad'] ?? null);

                $validationRow = $rowAssoc;
                if ($folio !== null) {
                    $validationRow['folio'] = $folio;
                }
                $validated = $this->validateAndNormalizeImportRow($validationRow);
                $errors = $validated['errors'];
                $name = $validated['name'];
                $first = $validated['first'];
                $second = $validated['second'];
                $folio = $validated['folio'];
                $sex = $validated['sex'];
                $age = $validated['age'];
                $ageYears = $validated['age_years'];
                $ageMonths = $validated['age_months'];
                $ageDays = $validated['age_days'];
                $deathDate = $validated['death_date'];

                // lookup municipalities using normalized exact match first.
                // If not found (likely outside Tamaulipas), use/create a generic 'OTRO' municipality and jurisdiction.
                $residenceMunicipality = null;
                $deathMunicipality = null;

                $otherJur = District::firstOrCreate(['name' => District::OTHER_NAME]);

                if ($residenceMunicipalityName) {
                    $norm = $this->normalizeMunicipalityName($residenceMunicipalityName);
                    if (isset($municipalityLookup[$norm])) {
                        $residenceMunicipality = $municipalityLookup[$norm];
                    } else {
                        // municipality not found in Tamaulipas -> map to OTRO
                        $residenceMunicipality = Municipality::firstOrCreate([
                            'name' => 'OTRO'
                        ], [
                            'district_id' => $otherJur->id
                        ]);
                        $municipalityLookup[$this->normalizeMunicipalityName($residenceMunicipality->name)] = $residenceMunicipality;
                    }
                } else {
                    // No residence municipality provided -> set to OTRO
                    $residenceMunicipality = Municipality::firstOrCreate([
                        'name' => 'OTRO'
                    ], [
                        'district_id' => $otherJur->id
                    ]);
                    $municipalityLookup[$this->normalizeMunicipalityName($residenceMunicipality->name)] = $residenceMunicipality;
                }

                if ($deathMunicipalityName) {
                    $normD = $this->normalizeMunicipalityName($deathMunicipalityName);
                    if (isset($municipalityLookup[$normD])) {
                        $deathMunicipality = $municipalityLookup[$normD];
                    } else {
                        // municipality not found in Tamaulipas -> map to OTRO
                        $deathMunicipality = Municipality::firstOrCreate([
                            'name' => 'OTRO'
                        ], [
                            'district_id' => $otherJur->id
                        ]);
                        $municipalityLookup[$this->normalizeMunicipalityName($deathMunicipality->name)] = $deathMunicipality;
                    }
                } else {
                    // No death municipality provided -> set to OTRO
                    $deathMunicipality = Municipality::firstOrCreate([
                        'name' => 'OTRO'
                    ], [
                        'district_id' => $otherJur->id
                    ]);
                    $municipalityLookup[$this->normalizeMunicipalityName($deathMunicipality->name)] = $deathMunicipality;
                }

                // Resolve against the same closed location catalogue used by manual registration.
                $deathLocation = null;
                if ($siteName) {
                    if (mb_strlen($siteName) > 191) {
                        $errors[] = 'Lugar de defunción: excede 191 caracteres. Reduzca su longitud.';
                    } else {
                        $normSite = $this->normalizeDeathLocationName($siteName);
                        $deathLocation = $deathLocationLookup[$normSite] ?? null;
                        if (!$deathLocation) {
                            $errors[] = 'Lugar de defunción: seleccione una opción permitida.';
                        }
                    }
                } else {
                    $errors[] = 'Lugar de defunción: este campo es obligatorio.';
                }

                // Resolve cause against the closed catalog. Accept row value first, then sheet name.
                $causeCandidates = [
                    $rowAssoc['causa'] ?? null,
                    $rowAssoc['causadefuncion'] ?? null,
                    $rowAssoc['causadefunciond'] ?? null,
                    $isDefaultSheetName ? null : $causeName,
                    $rowAssoc['ciecausabasicad'] ?? null,
                ];
                $deathCause = $this->resolveAllowedDeathCause($causeCandidates, $deathCauseLookup);

                if (!$deathCause) {
                    $causeSource = '';
                    foreach ($causeCandidates as $candidate) {
                        $candidate = is_scalar($candidate) ? trim((string)$candidate) : '';
                        if ($candidate !== '') {
                            $causeSource = $candidate;
                            break;
                        }
                    }

                    $errors[] = $causeSource
                        ? 'Causa de defunción: "' . $causeSource . '" no es una opción válida. Seleccione una causa permitida.'
                        : 'Causa de defunción: no está indicada. Seleccione una causa permitida.';
                }

                // If the folio is duplicated inside the uploaded file, reject ALL its occurrences
                if (!is_null($folio) && isset($folioCounts[$folio]) && $folioCounts[$folio] > 1) {
                    $errors[] = 'Folio: está repetido dentro del archivo. Corrija o elimine las filas duplicadas.';
                }

                // If errors, mark failed
                if (!empty($errors)) {
                    $rowsFailed++;
                    $rowData = array_merge(['sheet' => $causeName, 'row' => $rowNum + 2], $rowAssoc);
                    $failedRows[] = $rowData;
                    $this->storeFailedImportRecord($importId, $rowData, $errors);
                    continue;
                }

                $incomingDistrictId = null;
                if ($residenceMunicipality && $residenceMunicipality->district_id) {
                    $incomingDistrictId = $residenceMunicipality->district_id;
                } elseif ($residenceMunicipality && mb_strtolower(trim($residenceMunicipality->name)) === 'otro') {
                    $incomingDistrictId = District::firstOrCreate(['name' => District::OTHER_NAME])->id;
                } else {
                    $incomingDistrictId = District::firstOrCreate(['name' => District::OTHER_NAME])->id;
                }

                $deathMunicipalityUsesOther = $this->normalizeMunicipalityName($deathMunicipality?->name)
                    === $this->normalizeMunicipalityName('OTRO');
                $incomingDeathDistrict = $deathMunicipalityUsesOther
                    ? null
                    : $this->resolveImportDistrict($deathDistrictName, $districtLookup);
                $incomingDeathDistrictId = $deathMunicipalityUsesOther
                    ? $otherJur->id
                    : ($incomingDeathDistrict?->id ?? $deathMunicipality?->district_id ?? $otherJur->id);

                $externalLocationDetails = [
                    'residence_municipality_external' => $this->externalImportLocationDetail(
                        $residenceMunicipalityName,
                        $residenceMunicipality?->name
                    ),
                    'residence_district_external' => $this->externalImportLocationDetail(
                        $residenceDistrictName,
                        optional($residenceMunicipality?->district)->name ?? $otherJur->name
                    ),
                    'death_municipality_external' => $this->externalImportLocationDetail(
                        $deathMunicipalityName,
                        $deathMunicipality?->name
                    ),
                    'death_district_external' => $this->externalImportLocationDetail(
                        $deathDistrictName,
                        $incomingDeathDistrict?->name ?? optional($deathMunicipality?->district)->name ?? $otherJur->name
                    ),
                ];
                $importedDetails = array_merge($externalLocationDetails, [
                    'cie_cause_code' => $cieCauseCode,
                    'cie_cause_description' => $cieCauseDescription,
                ]);

                // Accumulated files can contain previous folios. Identical records are omitted;
                // changed records are reported for review, but never overwritten automatically.
                $existingDeath = $existingDeathsByFolio->get(strtoupper((string) $folio));
                if ($existingDeath) {
                    $incomingDeathData = [
                        'name' => $name,
                        'first_last_name' => $first,
                        'second_last_name' => $second,
                        'age' => $ageYears ?? $age,
                        'age_years' => $ageYears,
                        'age_months' => $ageMonths,
                        'age_days' => $ageDays,
                        'sex' => $sex,
                        'death_date' => $deathDate ? $deathDate->format('Y-m-d') : null,
                        'residence_municipality_id' => $residenceMunicipality ? $residenceMunicipality->id : null,
                        'death_municipality_id' => $deathMunicipality ? $deathMunicipality->id : null,
                        'district_id' => $incomingDistrictId,
                        'death_district_id' => $incomingDeathDistrictId,
                        'death_location_id' => $deathLocation ? $deathLocation->id : null,
                        'death_cause_id' => $deathCause ? $deathCause->id : null,
                        'cie_cause_code' => $cieCauseCode,
                        'cie_cause_description' => $cieCauseDescription,
                    ];

                    $previousDeathData = $this->deathImportSnapshot($existingDeath);
                    $changedFields = $this->deathImportChangedFields($previousDeathData, $incomingDeathData);
                    $recordResult = $changedFields !== [] ? 'different' : 'unchanged';

                    if ($recordResult === 'different') {
                        $rowsChangedExisting++;
                        $importDifferences[] = [
                            'import_id' => $importId,
                            'death_id' => $existingDeath->id,
                            'source_import_id' => $existingDeath->import_id,
                            'gov_folio' => $folio,
                            'previous_values' => json_encode($previousDeathData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                            'proposed_values' => json_encode($incomingDeathData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                            'changed_fields' => json_encode($changedFields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                            'status' => 'pending',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    } else {
                        $rowsSkippedDuplicates++;
                        // Identical legacy records may safely receive missing descriptive
                        // details without turning the import into an implicit update.
                        $this->enrichImportedDetails($existingDeath, $importedDetails);
                    }

                    $importDeathRecords[] = $this->importDeathRecordPayload(
                        $importId,
                        $existingDeath->id,
                        $existingDeath->import_id,
                        $folio,
                        $recordResult
                    );

                    continue;
                }

                // Create only new deaths.
                $d = new Death();
                $d->name = $name;
                if ($folio) $d->gov_folio = (string)$folio;
                $d->first_last_name = $first;
                $d->second_last_name = $second;
                // keep legacy age as years when available (for compatibility)
                $d->age = $ageYears ?? $age;
                $d->age_years = $ageYears;
                $d->age_months = $ageMonths;
                // Persist days when provided (we added age_days column)
                if (!is_null($ageDays)) {
                    $d->age_days = $ageDays;
                } else {
                    $d->age_days = null;
                }
                $d->sex = $sex;
                $d->death_date = $deathDate ? $deathDate->format('Y-m-d') : null;
                $d->residence_municipality_id = $residenceMunicipality ? $residenceMunicipality->id : null;
                $d->residence_municipality_external = $externalLocationDetails['residence_municipality_external'];
                $d->death_municipality_id = $deathMunicipality->id;
                $d->death_municipality_external = $externalLocationDetails['death_municipality_external'];
                $d->district_id = $incomingDistrictId;
                $d->residence_district_external = $externalLocationDetails['residence_district_external'];
                $d->death_district_id = $incomingDeathDistrictId;
                $d->death_district_external = $externalLocationDetails['death_district_external'];
                $d->death_location_id = $deathLocation ? $deathLocation->id : null;
                $d->death_cause_id = $deathCause->id;
                $d->cie_cause_code = $cieCauseCode;
                $d->cie_cause_description = $cieCauseDescription;
                // Track which import batch this record came from
                $d->import_id = $importId;
                try {
                    $d->save();
                } catch (\Illuminate\Database\QueryException $e) {
                    Log::warning('Import row could not be persisted', [
                        'import_id' => $importId,
                        'row' => $rowNum + 2,
                        'error' => $e->getMessage(),
                    ]);
                    $rowsFailed++;
                    $rowData = array_merge(['sheet' => $causeName, 'row' => $rowNum + 2], $rowAssoc);
                    $failedRows[] = $rowData;
                    $this->storeFailedImportRecord($importId, $rowData, [
                        'Registro: uno o más datos no cumplen el formato permitido. Revise los campos e inténtelo nuevamente.',
                    ]);
                    continue;
                }

                $rowsImported++;
                $importDeathRecords[] = $this->importDeathRecordPayload(
                    $importId,
                    $d->id,
                    $importId,
                    $folio,
                    'added'
                );
            }
        }

        // write failed CSV if any
        $errorCsvPath = null;
        if (!empty($failedRows)) {
            $csvName = 'tmp_imports/errors_' . now()->format('Ymd_His') . '.csv';
            $fp = fopen(storage_path('app/' . $csvName), 'w');
            // header
            $first = reset($failedRows);
            fputcsv($fp, array_keys($first));
            foreach ($failedRows as $r) fputcsv($fp, $r);
            fclose($fp);
            $errorCsvPath = $csvName;
        }

        $recordTraceComplete = false;
        try {
            DB::transaction(function () use ($importDeathRecords, $importDifferences) {
                foreach (array_chunk($importDeathRecords, 500) as $recordChunk) {
                    DB::table('import_death_records')->insert($recordChunk);
                }
                foreach (array_chunk($importDifferences, 500) as $differenceChunk) {
                    DB::table('import_differences')->insert($differenceChunk);
                }
            });
            $recordTraceComplete = true;
        } catch (\Throwable $traceError) {
            Log::error('Import completed without per-record trace', [
                'import_id' => $importId,
                'error' => $traceError->getMessage(),
            ]);
        }

        // update imports table
        DB::table('imports')->where('id', $importId)->update([
            'status' => 'completed',
            'rows_total' => $rowsTotal,
            'rows_imported' => $rowsImported,
            'rows_failed' => $rowsFailed,
            'rows_skipped_duplicates' => $rowsSkippedDuplicates,
            'rows_changed_existing' => $rowsChangedExisting,
            'record_trace_complete' => $recordTraceComplete,
            'error_csv_path' => $errorCsvPath,
            'updated_at' => now(),
        ]);

        // remove stored copy (we intentionally delete the stored copy; we do not touch PHP tmp file)
        try {
            if (isset($path)) Storage::delete($path);
        } catch (\Throwable $__e) {
            Log::warning('Failed deleting stored uploaded file after import', ['path' => $storedAbsPath, 'error' => $__e->getMessage()]);
        }

        return response()->json([
            'ok' => true,
            'import_id' => $importId,
            'total' => $rowsTotal,
            'imported' => $rowsImported,
            'failed' => $rowsFailed,
            'skipped_duplicates' => $rowsSkippedDuplicates,
            'changed_existing' => $rowsChangedExisting,
            'converted_months' => $rowsConvertedMonths,
            'errors_file' => $errorCsvPath ? Storage::url($errorCsvPath) : null,
        ]);
        } catch (\Throwable $e) {
            // log and update import record if possible
            Log::error('Import error: ' . $e->getMessage(), ['exception' => $e]);
            try {
                if (isset($importId)) {
                    DB::table('imports')->where('id', $importId)->update([
                        'status' => 'failed',
                        'error_message' => substr($e->getMessage(), 0, 1000),
                        'updated_at' => now(),
                    ]);
                }
            } catch (\Throwable $__e) {
                // ignore errors updating imports table
                Log::error('Failed updating imports table: ' . $__e->getMessage());
            }
            // remove temp file if created
            try { if (isset($path)) Storage::delete($path); } catch (\Throwable $__) {}

            return response()->json(['ok' => false, 'message' => $e->getMessage(), 'total' => 0, 'imported' => 0, 'failed' => 0], 500);
        }
    }

    /**
     * Reverse/undo an import: delete all deaths that were imported in this batch
     * and mark the import as reversed, tracking who did it and when
     */
    public function reverseImport(Request $request, $importId)
    {
        try {
            $user = $request->user();

            // Only admins can reverse imports
            if (!$user) {
                return response()->json(['ok' => false, 'message' => 'Tu sesión ha expirado. Inicia sesión nuevamente.'], 403);
            }
            
            // El rol puede ser un objeto o un string, obtener el nombre
            $roleName = is_object($user->role) ? $user->role->name : $user->role;
            
            \Log::info("Intento de reversión - Usuario: {$user->name}, Rol: {$roleName}");
            
            if ($roleName !== 'Administrador') {
                return response()->json(['ok' => false, 'message' => 'Necesitas el rol Administrador para revertir una importación.'], 403);
            }

            // Start transaction
            DB::beginTransaction();

            try {
                $import = DB::table('imports')
                    ->where('id', $importId)
                    ->lockForUpdate()
                    ->first();

                if (!$import) {
                    DB::rollBack();
                    return response()->json(['ok' => false, 'message' => 'No se encontró la importación seleccionada.'], 404);
                }

                if ($import->is_reversed) {
                    DB::rollBack();
                    return response()->json(['ok' => false, 'message' => 'Esta importación ya fue revertida.'], 400);
                }

                if ($import->status !== 'completed') {
                    DB::rollBack();
                    return response()->json([
                        'ok' => false,
                        'message' => 'Solo se pueden revertir importaciones completadas.',
                    ], 422);
                }

                $newerActiveQuery = fn () => DB::table('imports')
                    ->whereIn('status', ['processing', 'completed'])
                    ->where('is_reversed', false)
                    ->where(function ($query) use ($import) {
                        $query->where('created_at', '>', $import->created_at)
                            ->orWhere(function ($sameTimestamp) use ($import) {
                                $sameTimestamp->where('created_at', '=', $import->created_at)
                                    ->where('id', '>', $import->id);
                            });
                    });

                $newerActiveImport = null;
                $blockCode = null;

                if ((bool) ($import->record_trace_complete ?? false)) {
                    $dependentImportId = DB::table('import_death_records as trace')
                        ->join('imports as dependent', 'trace.import_id', '=', 'dependent.id')
                        ->where('trace.source_import_id', $import->id)
                        ->whereColumn('trace.source_import_id', '<>', 'trace.import_id')
                        ->whereIn('trace.result', ['unchanged', 'different'])
                        ->where('dependent.status', 'completed')
                        ->where('dependent.is_reversed', false)
                        ->orderByDesc('dependent.created_at')
                        ->orderByDesc('dependent.id')
                        ->value('dependent.id');

                    if ($dependentImportId) {
                        $newerActiveImport = DB::table('imports')
                            ->where('id', $dependentImportId)
                            ->lockForUpdate()
                            ->first();
                        $blockCode = 'dependent_active_import_exists';
                    } else {
                        // If a newer import could not record its trace, keep the safe
                        // stack rule rather than assuming it is unrelated.
                        $newerActiveImport = $newerActiveQuery()
                            ->where(function ($query) {
                                $query->where('status', 'processing')
                                    ->orWhere('record_trace_complete', false);
                            })
                            ->orderByDesc('created_at')
                            ->orderByDesc('id')
                            ->lockForUpdate()
                            ->first();
                        $blockCode = $newerActiveImport ? 'newer_untraced_import_exists' : null;
                    }
                } else {
                    // Historical imports only stored totals. Preserve the conservative
                    // LIFO rule because their real dependencies cannot be reconstructed.
                    $newerActiveImport = $newerActiveQuery()
                        ->orderByDesc('created_at')
                        ->orderByDesc('id')
                        ->lockForUpdate()
                        ->first();
                    $blockCode = $newerActiveImport ? 'newer_active_import_exists' : null;
                }

                if ($newerActiveImport) {
                    $blockMessage = $blockCode === 'dependent_active_import_exists'
                        ? 'No se puede revertir todavía. Una importación activa posterior incluye registros de esta carga; reviértala primero para conservar completos los cortes acumulativos.'
                        : 'No se puede revertir todavía. Existen importaciones activas posteriores sin trazabilidad completa; reviértalas primero para evitar dejar incompletos los cortes acumulativos.';
                    DB::rollBack();
                    return response()->json([
                        'ok' => false,
                        'code' => $blockCode,
                        'message' => $blockMessage,
                        'blocking_import' => [
                            'id' => $newerActiveImport->id,
                            'original_name' => $newerActiveImport->original_name,
                            'created_at' => $newerActiveImport->created_at,
                        ],
                    ], 409);
                }

                // Get all deaths imported with this import_id
                // We assume Death model has import_id field to track source
                $deathsToDelete = Death::where('import_id', $importId)->get();
                $deathCount = $deathsToDelete->count();

                // Delete all deaths from this import
                Death::where('import_id', $importId)->delete();

                // Mark import as reversed
                DB::table('imports')->where('id', $importId)->update([
                    'is_reversed' => true,
                    'reversed_at' => now(),
                    'reversed_by_user_id' => $user->id,
                    'updated_at' => now(),
                ]);

                DB::commit();

                Log::info("Import reversed successfully", [
                    'import_id' => $importId,
                    'reversed_by' => $user->id,
                    'deaths_deleted' => $deathCount,
                ]);

                return response()->json([
                    'ok' => true,
                    'message' => $deathCount === 1
                        ? 'La importación se revirtió y se eliminó 1 registro.'
                        : "La importación se revirtió y se eliminaron {$deathCount} registros.",
                    'deaths_deleted' => $deathCount,
                ]);

            } catch (\Throwable $e) {
                DB::rollBack();
                Log::error("Failed to reverse import: " . $e->getMessage(), ['import_id' => $importId]);
                return response()->json(['ok' => false, 'message' => 'No se pudo revertir la importación. Inténtalo nuevamente.'], 500);
            }

        } catch (\Throwable $e) {
            Log::error("Reverse import error: " . $e->getMessage());
            return response()->json(['ok' => false, 'message' => 'No se pudo revertir la importación. Inténtalo nuevamente.'], 500);
        }
    }

    /**
     * Get list of all imports with their reversal status
     */
    public function getImportHistory()
    {
        $perPage = min(max((int) request()->query('per_page', 25), 1), 5000);
        try {
            $imports = DB::table('imports')
                ->leftJoin('users as creator', 'imports.user_id', '=', 'creator.id')
                ->leftJoin('users as reverser', 'imports.reversed_by_user_id', '=', 'reverser.id')
                ->select([
                    'imports.id',
                    'imports.original_name',
                    'imports.status',
                    'imports.rows_total',
                    'imports.rows_imported',
                    'imports.rows_failed',
                    'imports.rows_skipped_duplicates',
                    'imports.rows_changed_existing',
                    DB::raw("(select count(*) from import_differences where import_differences.import_id = imports.id and import_differences.status = 'pending') as pending_differences"),
                    DB::raw("(select count(*) from import_differences where import_differences.import_id = imports.id and import_differences.status in ('applied', 'kept', 'mixed')) as resolved_differences"),
                    DB::raw("(select count(*) from failed_import_records where failed_import_records.import_id = imports.id and failed_import_records.status = 'pending') as pending_failed_records"),
                    DB::raw("(select count(*) from failed_import_records where failed_import_records.import_id = imports.id and failed_import_records.status = 'corrected') as corrected_failed_records"),
                    DB::raw("(select count(*) from failed_import_records where failed_import_records.import_id = imports.id and failed_import_records.status = 'imported') as imported_failed_records"),
                    DB::raw("(select count(*) from failed_import_records where failed_import_records.import_id = imports.id and failed_import_records.status = 'discarded') as discarded_failed_records"),
                    'imports.record_trace_complete',
                    'imports.error_message',
                    'imports.is_reversed',
                    'imports.created_at',
                    'imports.updated_at',
                    'imports.reversed_at',
                    'imports.user_id',
                    'creator.name as created_by',
                    'creator.first_last_name as created_by_first_last_name',
                    'creator.second_last_name as created_by_second_last_name',
                    'creator.username as created_by_username',
                    'reverser.name as reversed_by',
                    'reverser.first_last_name as reversed_by_first_last_name',
                    'reverser.second_last_name as reversed_by_second_last_name',
                    'reverser.username as reversed_by_username',
                ])
                ->orderBy('imports.created_at', 'desc')
                ->paginate($perPage);

            $importCollection = $imports->getCollection();
            $this->attachImportRecordRelations($importCollection);
            $importCollection->transform(function ($import) {
                $import->failure_reason = $import->status === 'failed'
                    ? $this->publicImportFailureReason($import->error_message ?? null)
                    : null;
                unset($import->error_message);

                return $import;
            });

            return response()->json(['ok' => true, 'data' => $imports]);
        } catch (\Throwable $e) {
            Log::error("Error fetching import history: " . $e->getMessage());
            return response()->json(['ok' => false, 'message' => 'No se pudo cargar el historial de importaciones. Inténtalo nuevamente.'], 500);
        }
    }

    /**
     * Delete multiple import history records
     */
    public function massDelete(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ]);

        $ids = $data['ids'];

        try {
            DB::beginTransaction();

            $imports = DB::table('imports')
                ->whereIn('id', $ids)
                ->get(['id', 'path', 'error_csv_path', 'status', 'rows_imported', 'is_reversed']);

            $blocked = $imports->filter(function ($import) {
                return !$this->canDeleteImportHistory($import);
            });

            if ($blocked->isNotEmpty()) {
                DB::rollBack();

                return response()->json([
                    'ok' => false,
                    'message' => 'Primero revierte las importaciones que tienen registros importados antes de eliminarlas del historial.',
                ], 422);
            }

            $pathsToDelete = [];
            foreach ($imports as $import) {
                if (!empty($import->path)) {
                    $pathsToDelete[] = $import->path;
                }
                if (!empty($import->error_csv_path)) {
                    $pathsToDelete[] = $import->error_csv_path;
                }
            }

            if (!empty($pathsToDelete)) {
                Storage::delete($pathsToDelete);
            }

            $deleted = DB::table('imports')->whereIn('id', $ids)->delete();

            DB::commit();

            return response()->json(['ok' => true, 'deleted' => $deleted]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('massDelete imports error: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => 'No se pudieron eliminar las importaciones del historial. Inténtalo nuevamente.'], 500);
        }
    }

    /**
     * Delete a single import history record (does NOT delete imported deaths).
     */
    public function destroy(Request $request, $importId)
    {
        try {
            DB::beginTransaction();

            $import = DB::table('imports')->where('id', $importId)->first(['id', 'path', 'error_csv_path', 'status', 'rows_imported', 'is_reversed']);
            if (!$import) {
                return response()->json(['ok' => false, 'message' => 'No se encontró la importación seleccionada.'], 404);
            }

            if (!$this->canDeleteImportHistory($import)) {
                DB::rollBack();

                return response()->json([
                    'ok' => false,
                    'message' => 'Primero revierte esta importación antes de eliminarla del historial.',
                ], 422);
            }

            $pathsToDelete = [];
            if (!empty($import->path)) $pathsToDelete[] = $import->path;
            if (!empty($import->error_csv_path)) $pathsToDelete[] = $import->error_csv_path;

            if (!empty($pathsToDelete)) {
                Storage::delete($pathsToDelete);
            }

            $deleted = DB::table('imports')->where('id', $importId)->delete();

            DB::commit();

            return response()->json(['ok' => true, 'deleted' => $deleted]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('destroy import error: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => 'No se pudo eliminar la importación del historial. Inténtalo nuevamente.'], 500);
        }
    }

    private function attachImportRecordRelations($imports): void
    {
        $importIds = $imports->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (empty($importIds)) {
            return;
        }

        $includedFrom = DB::table('import_death_records as trace')
            ->join('imports as source', 'trace.source_import_id', '=', 'source.id')
            ->whereIn('trace.import_id', $importIds)
            ->whereNotNull('trace.source_import_id')
            ->whereColumn('trace.source_import_id', '<>', 'trace.import_id')
            ->whereIn('trace.result', ['unchanged', 'different'])
            ->select([
                'trace.import_id',
                'trace.source_import_id',
                'source.original_name',
                'source.created_at',
            ])
            ->selectRaw('COUNT(*) as records_count')
            ->groupBy('trace.import_id', 'trace.source_import_id', 'source.original_name', 'source.created_at')
            ->get()
            ->groupBy('import_id');

        $includedBy = DB::table('import_death_records as trace')
            ->join('imports as dependent', 'trace.import_id', '=', 'dependent.id')
            ->whereIn('trace.source_import_id', $importIds)
            ->whereColumn('trace.source_import_id', '<>', 'trace.import_id')
            ->whereIn('trace.result', ['unchanged', 'different'])
            ->where('dependent.status', 'completed')
            ->where('dependent.is_reversed', false)
            ->select([
                'trace.source_import_id',
                'trace.import_id',
                'dependent.original_name',
                'dependent.created_at',
            ])
            ->selectRaw('COUNT(*) as records_count')
            ->groupBy('trace.source_import_id', 'trace.import_id', 'dependent.original_name', 'dependent.created_at')
            ->get()
            ->groupBy('source_import_id');

        $activeImports = DB::table('imports')
            ->whereIn('status', ['processing', 'completed'])
            ->where('is_reversed', false)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['id', 'original_name', 'created_at', 'status', 'record_trace_complete']);

        foreach ($imports as $import) {
            $from = collect($includedFrom->get($import->id, []))
                ->sortByDesc('created_at')
                ->values();
            $by = collect($includedBy->get($import->id, []))
                ->sortByDesc('created_at')
                ->values();

            $import->included_from = $from->map(fn ($relation) => [
                'id' => (int) $relation->source_import_id,
                'original_name' => $relation->original_name,
                'created_at' => $relation->created_at,
                'records_count' => (int) $relation->records_count,
            ])->all();
            $import->included_by = $by->map(fn ($relation) => [
                'id' => (int) $relation->import_id,
                'original_name' => $relation->original_name,
                'created_at' => $relation->created_at,
                'records_count' => (int) $relation->records_count,
            ])->all();

            $newerActive = $activeImports->filter(function ($candidate) use ($import) {
                if ((int) $candidate->id === (int) $import->id) {
                    return false;
                }

                $candidateTime = strtotime((string) $candidate->created_at);
                $importTime = strtotime((string) $import->created_at);

                return $candidateTime > $importTime
                    || ($candidateTime === $importTime && (int) $candidate->id > (int) $import->id);
            });

            $blocker = null;
            $blockReason = null;
            if ((bool) $import->record_trace_complete) {
                $blocker = $by->first();
                if ($blocker) {
                    $blockReason = 'included_by_active_import';
                    $blocker = (object) [
                        'id' => $blocker->import_id,
                        'original_name' => $blocker->original_name,
                        'created_at' => $blocker->created_at,
                    ];
                } else {
                    $blocker = $newerActive
                        ->first(fn ($candidate) => !(bool) $candidate->record_trace_complete);
                    $blockReason = $blocker ? 'newer_import_without_trace' : null;
                }
            } else {
                $blocker = $newerActive->first();
                $blockReason = $blocker ? 'legacy_import_without_trace' : null;
            }

            $import->reversal_blocked_by = $blocker ? [
                'id' => (int) $blocker->id,
                'original_name' => $blocker->original_name,
                'created_at' => $blocker->created_at,
            ] : null;
            $import->reversal_block_reason = $blockReason;
        }
    }

    private function canDeleteImportHistory($import): bool
    {
        if ((bool) ($import->is_reversed ?? false)) {
            return true;
        }

        if (($import->status ?? null) === 'processing') {
            return false;
        }

        return (int) ($import->rows_imported ?? 0) === 0;
    }

    /**
     * Convert internal import exceptions into a short, safe explanation for the UI.
     * Never return the original exception because it can contain paths, SQL or
     * third-party library details.
     */
    private function publicImportFailureReason(?string $message): string
    {
        $message = mb_strtolower(trim((string) $message), 'UTF-8');

        if ($message === '') {
            return 'Motivo no disponible';
        }

        if (str_contains($message, 'no contiene la estructura requerida')
            || str_contains($message, 'faltan columnas')
            || str_contains($message, 'columnas obligatorias')
            || str_contains($message, 'encabezad')) {
            return 'Faltan columnas requeridas';
        }

        if (str_contains($message, 'uploaded file was not found')
            || str_contains($message, 'archivo no fue encontrado')
            || str_contains($message, 'file not found')
            || str_contains($message, 'no such file')
            || str_contains($message, 'permission denied')
            || str_contains($message, 'acceso denegado')) {
            return 'No se pudo acceder al archivo';
        }

        if (str_contains($message, 'no se pudo leer el archivo')
            || str_contains($message, 'zip archive')
            || str_contains($message, 'not a valid')
            || str_contains($message, 'invalid file')
            || str_contains($message, 'unsupported format')
            || str_contains($message, 'formato no compatible')
            || str_contains($message, 'corrupt')
            || str_contains($message, 'dañado')
            || str_contains($message, 'encrypted')) {
            return 'Archivo dañado o no compatible';
        }

        return 'Error interno al procesar';
    }

    /**
     * Get failed records for a specific import, with pagination
     */
    public function getFailedRecords($importId)
    {
        try {
            $perPage = min(max((int) request()->query('per_page', 4), 1), 10);
            $search = trim((string) request()->query('search', ''));
            $searchTerms = preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $totalPending = $search === ''
                ? null
                : FailedImportRecord::where('import_id', $importId)
                    ->whereIn('status', ['pending', 'corrected'])
                    ->count();

            $failedRecords = FailedImportRecord::where('import_id', $importId)
                ->whereIn('status', ['pending', 'corrected'])
                ->when($searchTerms !== [], function ($query) use ($searchTerms) {
                    $query->where(function ($searchQuery) use ($searchTerms) {
                        foreach ($searchTerms as $searchTerm) {
                            $searchQuery->where(function ($termQuery) use ($searchTerm) {
                                $term = '%' . $searchTerm . '%';

                                $termQuery->where('error_message', 'like', $term)
                                    ->orWhere('original_row_data', 'like', $term)
                                    ->orWhere('corrected_data', 'like', $term);
                            });
                        }
                    });
                })
                ->orderBy('created_at', 'desc')
                ->paginate($perPage);

            // Present person names exactly as the deaths table does, while
            // keeping the original spreadsheet payload unchanged in storage.
            $records = $failedRecords->getCollection();
            $records->each(function (FailedImportRecord $record) {
                $record->original_row_data = $this->normalizeImportPersonNames(
                    $record->original_row_data ?? []
                );
                $record->corrected_data = $record->corrected_data === null
                    ? null
                    : $this->normalizeImportPersonNames($record->corrected_data);
            });

            $currentValidations = $records
                ->where('status', 'pending')
                ->mapWithKeys(function (FailedImportRecord $record) {
                    $currentData = array_replace(
                        $record->original_row_data ?? [],
                        $record->corrected_data ?? []
                    );

                    return [$record->id => $this->validateAndNormalizeImportRow($currentData)];
                });
            $foliosToCheck = $currentValidations
                ->pluck('folio')
                ->filter()
                ->unique()
                ->values();
            $existingFolios = $foliosToCheck->isEmpty()
                ? collect()
                : Death::whereIn('gov_folio', $foliosToCheck)
                    ->pluck('gov_folio')
                    ->mapWithKeys(fn ($folio) => [strtoupper((string) $folio) => true]);

            $records->transform(function (FailedImportRecord $record) use ($currentValidations, $existingFolios) {

                if ($record->status === 'pending') {
                    $currentValidation = $currentValidations->get($record->id);
                    $currentErrors = $currentValidation['errors'] ?? [];
                    $currentFolio = $currentValidation['folio'] ?? null;
                    if ($currentFolio && $existingFolios->has(strtoupper($currentFolio))) {
                        $currentErrors[] = 'Folio: ya existe en el sistema. Ingrese uno diferente.';
                    }
                    $storedErrors = is_array($record->error_details) && $record->error_details !== []
                        ? $record->error_details
                        : preg_split('/;\s*/', trim((string) $record->error_message), -1, PREG_SPLIT_NO_EMPTY);
                    $completeErrors = array_values(array_unique(array_merge($storedErrors, $currentErrors)));

                    // Complete legacy summaries for the response without mutating
                    // the source row or turning this read endpoint into a write.
                    $record->error_details = $completeErrors;
                    $record->error_message = implode('; ', $completeErrors);
                }

                return $record;
            });

            $totalPending ??= $failedRecords->total();

            $attendedCounts = FailedImportRecord::query()
                ->where('import_id', $importId)
                ->whereIn('status', ['imported', 'discarded'])
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            return response()->json([
                'ok' => true,
                'data' => $failedRecords,
                'total_pending' => $totalPending,
                'total_attended' => (int) ($attendedCounts['imported'] ?? 0) + (int) ($attendedCounts['discarded'] ?? 0),
                'attended_counts' => [
                    'imported' => (int) ($attendedCounts['imported'] ?? 0),
                    'discarded' => (int) ($attendedCounts['discarded'] ?? 0),
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error("Error fetching failed records: " . $e->getMessage());
            return response()->json(['ok' => false, 'message' => 'No se pudieron cargar los registros fallidos. Inténtalo nuevamente.'], 500);
        }
    }

    /**
     * Save corrections to a failed record
     */
    public function saveFailedRecordCorrection(Request $request, $recordId)
    {
        $request->validate([
            'corrected_data' => 'required|array',
        ]);

        try {
            return DB::transaction(function () use ($request, $recordId) {
            $failedRecord = FailedImportRecord::query()->lockForUpdate()->findOrFail($recordId);

            if (! in_array($failedRecord->status, ['pending', 'corrected'], true)) {
                return response()->json(['ok' => false, 'message' => 'Este registro ya fue atendido y no puede corregirse.'], 409);
            }

            $rowData = array_replace(
                $failedRecord->original_row_data ?? [],
                $failedRecord->corrected_data ?? [],
                $request->input('corrected_data', [])
            );
            $rowData = $this->normalizeImportPersonNames($rowData);
            $validated = $this->validateAndNormalizeImportRow($rowData);
            $errors = $validated['errors'];
            $errors = array_merge($errors, $this->validateCorrectionMunicipalities($rowData));

            if ($validated['folio'] && Death::where('gov_folio', $validated['folio'])->exists()) {
                $errors[] = 'Folio: ya existe en el sistema. Ingrese uno diferente.';
            }

            $siteName = trim((string) ($rowData['sitiodefunciond'] ?? $rowData['sitiodefuncion'] ?? ''));
            $deathLocation = null;
            if ($siteName === '') {
                $errors[] = 'Lugar de defunción: este campo es obligatorio.';
            } elseif (mb_strlen($siteName) > 191) {
                $errors[] = 'Lugar de defunción: excede 191 caracteres. Reduzca su longitud.';
            } else {
                $deathLocation = $this->resolveExistingDeathLocation($siteName);
                if (!$deathLocation) {
                    $errors[] = 'Lugar de defunción: seleccione una opción permitida.';
                }
            }

            $causeCandidates = [
                $rowData['causa'] ?? null,
                $rowData['causadefuncion'] ?? null,
                $rowData['causadefunciond'] ?? null,
                $rowData['sheet'] ?? null,
                $rowData['ciecausabasicad'] ?? null,
            ];
            if (!$this->resolveAllowedDeathCause($causeCandidates, $this->buildAllowedDeathCauseLookup())) {
                $causeSource = collect($causeCandidates)
                    ->filter(fn ($candidate) => is_scalar($candidate) && trim((string) $candidate) !== '')
                    ->map(fn ($candidate) => trim((string) $candidate))
                    ->first();
                $errors[] = $causeSource
                    ? 'Causa de defunción: "' . $causeSource . '" no es una opción válida. Seleccione una causa permitida.'
                    : 'Causa de defunción: no está indicada. Seleccione una causa permitida.';
            }

            if ($errors !== []) {
                $errors = array_values(array_unique($errors));
                $this->updateFailedImportErrors($failedRecord, $errors);

                return response()->json([
                    'ok' => false,
                    'message' => 'El registro aún tiene errores de validación.',
                    'errors' => $errors,
                ], 422);
            }

            // Update with corrected data
            $failedRecord->corrected_data = $rowData;
            $failedRecord->error_message = '';
            $failedRecord->error_details = [];
            $failedRecord->status = 'corrected';
            $failedRecord->save();

            return response()->json([
                'ok' => true,
                'message' => 'Los cambios se guardaron correctamente.',
                'data' => $failedRecord,
            ]);
            });
        } catch (\Throwable $e) {
            Log::error("Error saving correction: " . $e->getMessage());
            return response()->json(['ok' => false, 'message' => 'No se pudieron guardar los cambios. Inténtalo nuevamente.'], 500);
        }
    }

    /**
     * Retry a failed record with corrected data
     */
    public function retryFailedRecord(Request $request, $recordId)
    {
        $request->validate([
            'corrected_data' => 'sometimes|array',
        ]);

        try {
            return DB::transaction(function () use ($request, $recordId) {
            $failedRecord = FailedImportRecord::query()->lockForUpdate()->findOrFail($recordId);

            if (! in_array($failedRecord->status, ['pending', 'corrected'], true)) {
                return response()->json(['ok' => false, 'message' => 'Este registro ya fue atendido y no puede importarse de nuevo.'], 409);
            }

            $rowData = array_replace(
                $failedRecord->original_row_data ?? [],
                $failedRecord->corrected_data ?? [],
                $request->input('corrected_data', [])
            );
            $rowData = $this->normalizeImportPersonNames($rowData);
            $validated = $this->validateAndNormalizeImportRow($rowData);
            $errors = $validated['errors'];
            $errors = array_merge($errors, $this->validateCorrectionMunicipalities($rowData));

            if ($validated['folio'] && Death::where('gov_folio', $validated['folio'])->exists()) {
                $errors[] = 'Folio: ya existe en el sistema. Ingrese uno diferente.';
            }

            $siteName = trim((string) ($rowData['sitiodefunciond'] ?? $rowData['sitiodefuncion'] ?? '')) ?: null;
            $deathLocation = null;
            if (!$siteName) {
                $errors[] = 'Lugar de defunción: este campo es obligatorio.';
            } elseif (mb_strlen($siteName) > 191) {
                $errors[] = 'Lugar de defunción: excede 191 caracteres. Reduzca su longitud.';
            } else {
                $deathLocation = $this->resolveExistingDeathLocation($siteName);
                if (!$deathLocation) {
                    $errors[] = 'Lugar de defunción: seleccione una opción permitida.';
                }
            }

            $causeCandidates = [
                $rowData['causa'] ?? null,
                $rowData['causadefuncion'] ?? null,
                $rowData['causadefunciond'] ?? null,
                $rowData['sheet'] ?? null,
                $rowData['ciecausabasicad'] ?? null,
            ];
            $deathCause = $this->resolveAllowedDeathCause(
                $causeCandidates,
                $this->buildAllowedDeathCauseLookup()
            );
            if (!$deathCause) {
                $causeSource = collect($causeCandidates)
                    ->filter(fn ($candidate) => is_scalar($candidate) && trim((string) $candidate) !== '')
                    ->map(fn ($candidate) => trim((string) $candidate))
                    ->first();
                $errors[] = $causeSource
                    ? 'Causa de defunción: "' . $causeSource . '" no es una opción válida. Seleccione una causa permitida.'
                    : 'Causa de defunción: no está indicada. Seleccione una causa permitida.';
            }

            if (!empty($errors)) {
                $this->updateFailedImportErrors($failedRecord, $errors);

                return response()->json([
                    'ok' => false,
                    'message' => 'El registro aún tiene errores de validación.',
                    'errors' => $failedRecord->error_details,
                ], 422);
            }

            $otherDistrict = District::firstOrCreate(['name' => District::OTHER_NAME]);
            $otherMunicipality = Municipality::firstOrCreate(
                ['name' => 'OTRO'],
                ['district_id' => $otherDistrict->id]
            );
            $municipalityLookup = [];
            foreach (Municipality::all() as $municipality) {
                $municipalityLookup[$this->normalizeMunicipalityName($municipality->name)] = $municipality;
            }

            $residenceName = trim((string) ($rowData['municipioresidenciad'] ?? $rowData['municipioresidencia'] ?? ''));
            $residenceDistrictName = trim((string) ($rowData['jurisdiccionresidenciad'] ?? $rowData['distritoresidenciad'] ?? ''));
            $deathMunicipalityName = trim((string) ($rowData['municipiodefunciond'] ?? $rowData['municipiodefuncion'] ?? ''));
            $deathDistrictName = trim((string) ($rowData['jurisdicciondefunciond'] ?? $rowData['distritodefunciond'] ?? ''));
            $cieCauseCode = $this->normalizeImportedDetail($rowData['ciecausabasica'] ?? null, true, 32);
            $cieCauseDescription = $this->normalizeImportedDetail($rowData['ciecausabasicad'] ?? null);
            $residenceMunicipality = $municipalityLookup[$this->normalizeMunicipalityName($residenceName)] ?? $otherMunicipality;
            $deathMunicipality = $municipalityLookup[$this->normalizeMunicipalityName($deathMunicipalityName)] ?? $otherMunicipality;
            $externalLocationDetails = [
                'residence_municipality_external' => $this->externalImportLocationDetail($residenceName, $residenceMunicipality->name),
                'residence_district_external' => $this->externalImportLocationDetail(
                    $residenceDistrictName,
                    optional($residenceMunicipality->district)->name ?? $otherDistrict->name
                ),
                'death_municipality_external' => $this->externalImportLocationDetail($deathMunicipalityName, $deathMunicipality->name),
                'death_district_external' => $this->externalImportLocationDetail(
                    $deathDistrictName,
                    optional($deathMunicipality->district)->name ?? $otherDistrict->name
                ),
            ];
            DB::transaction(function () use (
                $failedRecord,
                $rowData,
                $validated,
                $deathCause,
                $deathLocation,
                $residenceMunicipality,
                $deathMunicipality,
                $otherDistrict,
                $externalLocationDetails,
                $cieCauseCode,
                $cieCauseDescription
            ) {
                $death = new Death();
                $death->import_id = $failedRecord->import_id;
                $death->name = $validated['name'];
                $death->gov_folio = $validated['folio'];
                $death->first_last_name = $validated['first'];
                $death->second_last_name = $validated['second'];
                $death->age = $validated['age_years'] ?? $validated['age'];
                $death->age_years = $validated['age_years'];
                $death->age_months = $validated['age_months'];
                $death->age_days = $validated['age_days'];
                $death->sex = $validated['sex'];
                $death->death_date = $validated['death_date']->format('Y-m-d');
                $death->residence_municipality_id = $residenceMunicipality->id;
                $death->residence_municipality_external = $externalLocationDetails['residence_municipality_external'];
                $death->death_municipality_id = $deathMunicipality->id;
                $death->death_municipality_external = $externalLocationDetails['death_municipality_external'];
                $death->district_id = $residenceMunicipality->district_id ?? $otherDistrict->id;
                $death->residence_district_external = $externalLocationDetails['residence_district_external'];
                $death->death_district_id = $deathMunicipality->district_id ?? $otherDistrict->id;
                $death->death_district_external = $externalLocationDetails['death_district_external'];
                $death->death_location_id = $deathLocation->id;
                $death->death_cause_id = $deathCause->id;
                $death->cie_cause_code = $cieCauseCode;
                $death->cie_cause_description = $cieCauseDescription;
                $death->save();
                $this->recordImportedDeath($death);

                $failedRecord->corrected_data = $rowData;
                $failedRecord->death_id = $death->id;
                $failedRecord->status = 'imported';
                $failedRecord->save();

                $import = DB::table('imports')->where('id', $failedRecord->import_id)->lockForUpdate()->first();
                if ($import) {
                    DB::table('imports')->where('id', $failedRecord->import_id)->update([
                        'rows_imported' => $import->rows_imported + 1,
                        'rows_failed' => max(0, $import->rows_failed - 1),
                        'updated_at' => now(),
                    ]);
                }
            });

            return response()->json([
                'ok' => true,
                'message' => 'El registro se importó correctamente.',
            ]);
            });
        } catch (\Throwable $e) {
            Log::error('Error retrying failed record: ' . $e->getMessage(), ['exception' => $e]);

            return response()->json([
                'ok' => false,
                'message' => 'No se pudo importar el registro. Revisa los datos e inténtalo nuevamente.',
            ], 500);
        }
    }

    /**
     * Previous retry implementation retained temporarily for reference while
     * existing integrations migrate to the shared validation flow.
     */
    private function retryFailedRecordLegacy(Request $request, $recordId)
    {
        try {
            $failedRecord = FailedImportRecord::findOrFail($recordId);

            if ($failedRecord->status === 'discarded') {
                return response()->json(['ok' => false, 'message' => 'Este registro fue descartado y ya no puede importarse.'], 400);
            }

            // Use corrected data if available, otherwise use original
            $rowData = $failedRecord->corrected_data ?? $failedRecord->original_row_data;

            // Validate and import the corrected record
            $errors = [];

            $name = trim((string)($rowData['nombre'] ?? '')) ?: null;
            $first = trim((string)(($rowData['primerapellido'] ?? $rowData['primerapellid'] ?? ''))) ?: null;
            
            // Extract folio - try multiple possible keys and be flexible
            $folio = null;
            $possibleFolioKeys = ['folio', 'folio_gob', 'folio_gubernamental', 'folio_gobierno', 'id', 'numero', 'nfolio', 'no_folio'];
            foreach ($possibleFolioKeys as $k) {
                if (isset($rowData[$k]) && !is_null($rowData[$k]) && trim((string)$rowData[$k]) !== '') { 
                    $folio = trim((string)$rowData[$k]); 
                    break; 
                }
            }

            // Additional cleanup: remove formatting characters but preserve letters and digits.
            if ($folio) {
                $folioClean = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $folio));
                if (preg_match('/^(?:[0-9]{9}|[0-9]{2}[A-Z][0-9]{5}[A-Z][0-9]{8})$/', $folioClean)) {
                    $folio = $folioClean;
                }
            }

            // Validate basic required fields
            if (!$name) $errors[] = 'Nombre vacío';
            if (!$first) $errors[] = 'Primer apellido vacío';
            if (is_null($folio) || !preg_match('/^(?:[0-9]{9}|[0-9]{2}[A-Z][0-9]{5}[A-Z][0-9]{8})$/i', (string)$folio)) {
                $errors[] = 'Folio gubernamental inválido o ausente (se requieren 9 dígitos o el formato alfanumérico de defunción). Folio recibido: ' . ($folio ?? 'vacío');
            }
            
            // Validate age is present (required field)
            $age = isset($rowData['edad_valor']) ? (int)$rowData['edad_valor'] : (isset($rowData['edad']) ? (int)$rowData['edad'] : null);
            if (is_null($age)) {
                $errors[] = 'Edad vacía o inválida';
            }

            // Validate sex is present and valid
            $sex = isset($rowData['sexod']) ? strtoupper(trim((string)$rowData['sexod'])) : null;
            // Accept both M/F and HOMBRE/MUJER
            if ($sex === 'HOMBRE') $sex = 'M';
            elseif ($sex === 'MUJER') $sex = 'F';
            
            if (!$sex || !in_array($sex, ['M', 'F'])) {
                $errors[] = 'Sexo inválido o ausente (debe ser M, F, HOMBRE o MUJER)';
            }

            // Check if folio already exists in database
            if (!empty($folio) && Death::where('gov_folio', $folio)->exists()) {
                $errors[] = 'Folio duplicado detectado en la base de datos';
            }

            if (!empty($errors)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'El registro aún tiene errores de validación',
                    'errors' => $errors,
                ], 422);
            }

            // Import the corrected record following the import() logic
            // For now, we'll create a simplified death record
            $dateRaw = $rowData['fechadefuncion'] ?? null;
            $deathDate = null;
            if ($dateRaw) {
                try {
                    if (is_numeric($dateRaw)) {
                        $deathDate = ExcelDate::excelToDateTimeObject($dateRaw);
                    } else {
                        $deathDate = Carbon::parse($dateRaw);
                    }
                    if (!($deathDate instanceof \Carbon\Carbon)) {
                        $deathDate = Carbon::instance($deathDate);
                    }
                } catch (\Throwable $e) {
                    return response()->json(['ok' => false, 'message' => 'Fecha inválida: ' . $dateRaw], 422);
                }
            }

            // Validate date is not in future
            if ($deathDate && $deathDate->startOfDay()->gt(Carbon::today()->startOfDay())) {
                return response()->json(['ok' => false, 'message' => 'La fecha de defunción no puede ser mayor a hoy'], 422);
            }

            // Check if folio already exists (excluding the current failed record if it was partially created)
            if (!empty($folio)) {
                $existingDeath = Death::where('gov_folio', $folio)
                    ->where('id', '!=', $failedRecord->id)
                    ->exists();
                if ($existingDeath) {
                    $errors[] = 'El folio ya existe en la base de datos';
                }
            }

            if (!empty($errors)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'El registro aún tiene errores de validación',
                    'errors' => $errors,
                ], 422);
            }

            DB::beginTransaction();

            try {
                // Create death record with full validation
                $death = new Death();
                $death->import_id = $failedRecord->import_id;
                $death->name = $name;
                $death->gov_folio = (string)$folio;
                $death->first_last_name = $first;
                $death->second_last_name = $this->normalizeOptionalSecondLastName($rowData['segundoapellido'] ?? $rowData['segundoapellid'] ?? null);
                
                // Handle age fields - check both 'edad' (original) and 'edad_valor' (corrected form)
                // Age was already validated to not be null above
                $death->age = $age;
                $death->age_years = $age;
                
                $sex = isset($rowData['sexod']) ? strtoupper(trim((string)$rowData['sexod'])) : null;
                if ($sex && in_array($sex, ['F','FEM','FEMENINO','MUJER'])) $sex = 'F';
                elseif ($sex && in_array($sex, ['M','MAS','MASC','MASCULINO','HOMBRE'])) $sex = 'M';
                // Sex is already validated above, so this should always be M or F
                $death->sex = $sex;
                
                $death->death_date = $deathDate ? $deathDate->format('Y-m-d') : null;
                
                // Try to find location if provided, otherwise use default
                $siteName = trim((string)($rowData['sitiodefunciond'] ?? '')) ?: null;
                $deathLocation = null;
                if ($siteName) {
                    $deathLocation = DeathLocation::where('name', $siteName)->first();
                    if (!$deathLocation) {
                        $deathLocation = DeathLocation::firstOrCreate(['name' => $siteName]);
                    }
                } else {
                    $deathLocation = DeathLocation::firstOrCreate(['name' => 'NO ESPECIFICADO']);
                }
                $death->death_location_id = $deathLocation->id;
                
                // Resolve cause using the same closed catalog as the main import.
                $sheetCauseName = trim((string)($rowData['sheet'] ?? '')) ?: null;
                $deathCauseLookup = $this->buildAllowedDeathCauseLookup();
                $deathCause = $this->resolveAllowedDeathCause([
                    $rowData['causa'] ?? null,
                    $rowData['causadefuncion'] ?? null,
                    $rowData['causadefunciond'] ?? null,
                    $sheetCauseName,
                    $rowData['ciecausabasicad'] ?? null,
                ], $deathCauseLookup);

                if (!$deathCause) {
                    DB::rollBack();

                    return response()->json([
                        'ok' => false,
                        'message' => 'Causa no reconocida. Use una de las causas permitidas.',
                    ], 422);
                }
                
                $death->death_cause_id = $deathCause->id;
                $death->cie_cause_code = $this->normalizeImportedDetail($rowData['ciecausabasica'] ?? null, true, 32);
                $death->cie_cause_description = $this->normalizeImportedDetail($rowData['ciecausabasicad'] ?? null);
                
                // Set municipalities (try to find them, use OTRO as default)
                $residenceMunicipalityName = trim((string)($rowData['municipioresidenciad'] ?? '')) ?: null;
                $residenceDistrictName = trim((string)($rowData['jurisdiccionresidenciad'] ?? $rowData['distritoresidenciad'] ?? '')) ?: null;
                $deathMunicipalityName = trim((string)($rowData['municipiodefunciond'] ?? '')) ?: null;
                $deathDistrictName = trim((string)($rowData['jurisdicciondefunciond'] ?? $rowData['distritodefunciond'] ?? '')) ?: null;
                $otherJur = District::firstOrCreate(['name' => District::OTHER_NAME]);
                $otherMuni = Municipality::firstOrCreate(['name' => 'OTRO'], ['district_id' => $otherJur->id]);
                
                if ($residenceMunicipalityName) {
                    $residenceMuni = Municipality::where('name', 'like', '%' . $residenceMunicipalityName . '%')->first();
                    $death->residence_municipality_id = $residenceMuni ? $residenceMuni->id : $otherMuni->id;
                } else {
                    $death->residence_municipality_id = $otherMuni->id;
                }
                
                $deathMuni = null;
                if ($deathMunicipalityName) {
                    $deathMuni = Municipality::where('name', 'like', '%' . $deathMunicipalityName . '%')->first();
                    $death->death_municipality_id = $deathMuni ? $deathMuni->id : $otherMuni->id;
                } else {
                    $death->death_municipality_id = $otherMuni->id;
                }
                
                // Set jurisdiction based on residence municipality
                $residenceMuni = Municipality::where('name', 'like', '%' . ($residenceMunicipalityName ?? '') . '%')->first();
                if ($residenceMuni && $residenceMuni->district_id) {
                    $death->district_id = $residenceMuni->district_id;
                } else {
                    // Fallback to OTRO jurisdiction if municipality not found
                    $death->district_id = $otherJur->id;
                }

                $deathMunicipalityUsesOther = !$deathMuni;
                $deathDistrict = $deathMunicipalityUsesOther
                    ? null
                    : $this->resolveImportDistrict($deathDistrictName, $this->buildImportDistrictLookup());
                $death->death_district_id = $deathMunicipalityUsesOther
                    ? $otherJur->id
                    : ($deathDistrict?->id ?? $deathMuni?->district_id ?? $otherJur->id);

                $death->residence_municipality_external = $this->externalImportLocationDetail(
                    $residenceMunicipalityName,
                    $residenceMuni?->name ?? $otherMuni->name
                );
                $death->residence_district_external = $this->externalImportLocationDetail(
                    $residenceDistrictName,
                    optional($residenceMuni?->district)->name ?? $otherJur->name
                );
                $death->death_municipality_external = $this->externalImportLocationDetail(
                    $deathMunicipalityName,
                    $deathMuni?->name ?? $otherMuni->name
                );
                $death->death_district_external = $this->externalImportLocationDetail(
                    $deathDistrictName,
                    $deathDistrict?->name ?? optional($deathMuni?->district)->name ?? $otherJur->name
                );
                
                $death->import_id = $failedRecord->import_id;
                $death->save();
                $this->recordImportedDeath($death);

                // Mark the failed record as imported
                $failedRecord->death_id = $death->id;
                $failedRecord->status = 'imported';
                $failedRecord->save();

                // Update import stats
                $import = DB::table('imports')->where('id', $failedRecord->import_id)->first();
                if ($import) {
                    DB::table('imports')->where('id', $failedRecord->import_id)->update([
                        'rows_imported' => $import->rows_imported + 1,
                        'rows_failed' => max(0, $import->rows_failed - 1),
                        'updated_at' => now(),
                    ]);
                }

                DB::commit();

                Log::info("Failed record imported successfully", [
                    'failed_record_id' => $recordId,
                    'import_id' => $failedRecord->import_id,
                ]);

                return response()->json([
                    'ok' => true,
                    'message' => 'El registro se importó correctamente.',
                    'data' => $death,
                ]);
            } catch (\Throwable $e) {
                DB::rollBack();
                Log::error("Error saving corrected record: " . $e->getMessage());
                return response()->json(['ok' => false, 'message' => 'No se pudo importar el registro. Revisa los datos e inténtalo nuevamente.'], 500);
            }
        } catch (\Throwable $e) {
            Log::error("Error retrying failed record: " . $e->getMessage());
            return response()->json(['ok' => false, 'message' => 'No se pudo importar el registro. Revisa los datos e inténtalo nuevamente.'], 500);
        }
    }

    /**
     * Discard a failed record
     */
    public function discardFailedRecord($recordId)
    {
        try {
            return DB::transaction(function () use ($recordId) {
                $failedRecord = FailedImportRecord::query()->lockForUpdate()->findOrFail($recordId);

                if (! in_array($failedRecord->status, ['pending', 'corrected'], true)) {
                    return response()->json(['ok' => false, 'message' => 'Este registro ya fue atendido y no puede descartarse.'], 409);
                }

                $failedRecord->status = 'discarded';
                $failedRecord->save();

                $import = DB::table('imports')->where('id', $failedRecord->import_id)->lockForUpdate()->first();
                if ($import) {
                    DB::table('imports')->where('id', $failedRecord->import_id)->update([
                        'rows_failed' => max(0, $import->rows_failed - 1),
                        'updated_at' => now(),
                    ]);
                }

                return response()->json([
                    'ok' => true,
                    'message' => 'El registro se descartó.',
                ]);
            });
        } catch (\Throwable $e) {
            Log::error("Error discarding failed record: " . $e->getMessage());
            return response()->json(['ok' => false, 'message' => 'No se pudo descartar el registro. Inténtalo nuevamente.'], 500);
        }
    }

    private function normalizeImportHeader($header): string
    {
        return strtolower(trim(str_replace([' ', '_'], '', (string) $header)));
    }

    private function requiredImportColumns(): array
    {
        return [
            'FOLIO' => ['folio', 'folio_gob', 'folio_gubernamental', 'folio_gobierno', 'id', 'numero', 'nfolio', 'no_folio'],
            'NOMBRE' => ['nombre'],
            'PRIMERAPELLIDO' => ['primerapellido', 'primerapellid'],
            'SEXOD' => ['sexod', 'sexo'],
            'EDAD' => ['edad'],
            'CLAVEEDADD' => ['claveedadd', 'claveedad'],
            'MUNICIPIORESIDENCIAD' => ['municipioresidenciad', 'municipioresidencia'],
            'MUNICIPIODEFUNCIOND' => ['municipiodefunciond', 'municipiodefuncion'],
            'JURISDICCIONDEFUNCIOND' => ['jurisdicciondefunciond', 'jurisdicciondefuncion', 'distritodefunciond', 'distritodefuncion'],
            'FECHADEFUNCION' => ['fechadefuncion'],
            'CIECAUSABASICA' => ['ciecausabasica'],
            'CIECAUSABASICAD' => ['ciecausabasicad'],
            'SITIODEFUNCIOND' => ['sitiodefunciond', 'sitiodefuncion'],
        ];
    }

    private function missingRequiredImportColumns(array $headers): array
    {
        $headerSet = array_flip($headers);
        $missing = [];

        foreach ($this->requiredImportColumns() as $label => $aliases) {
            foreach ($aliases as $alias) {
                if (isset($headerSet[$this->normalizeImportHeader($alias)])) {
                    continue 2;
                }
            }

            $missing[] = $label;
        }

        return $missing;
    }

    private function normalizeOptionalSecondLastName($value): ?string
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return null;
        }

        $normalized = mb_strtoupper($raw);
        $normalized = iconv('UTF-8', 'ASCII//TRANSLIT', $normalized) ?: $normalized;
        $normalized = preg_replace('/[^A-Z0-9]/', '', $normalized);

        if ($normalized === '' || preg_match('/^X+$/', $normalized)) {
            return null;
        }

        if (in_array($normalized, [
            'NA',
            'NOAPLICA',
            'NOAPLICABLE',
            'SINDATO',
            'SEIGNORA',
            'NOESPECIFICADO',
            'SINSEGUNDOAPELLIDO',
        ], true)) {
            return null;
        }

        return $raw;
    }

    /** Validate both municipality selections against the existing catalog. */
    private function validateCorrectionMunicipalities(array $rowData): array
    {
        $knownMunicipalities = Municipality::query()
            ->pluck('name')
            ->mapWithKeys(fn ($name) => [$this->normalizeMunicipalityName((string) $name) => true]);
        $errors = [];
        $fields = [
            ['municipioresidenciad', 'municipioresidencia', 'Municipio de residencia'],
            ['municipiodefunciond', 'municipiodefuncion', 'Municipio de defunción'],
        ];

        foreach ($fields as [$primaryKey, $legacyKey, $label]) {
            $value = trim((string) ($rowData[$primaryKey] ?? $rowData[$legacyKey] ?? ''));
            if ($value === '') {
                $errors[] = $label . ': este campo es obligatorio.';
                continue;
            }

            if (!$knownMunicipalities->has($this->normalizeMunicipalityName($value))) {
                $errors[] = $label . ': seleccione una opción permitida.';
            }
        }

        return $errors;
    }

    /**
     * Validate and normalize the scalar fields shared by the initial import and
     * the manual retry flow. Catalog-backed fields are resolved by the caller.
     *
     * @return array{errors: array<int, string>, name: ?string, first: ?string, second: ?string,
     *     folio: ?string, sex: ?string, age: ?int, age_years: ?int, age_months: ?int,
     *     age_days: ?int, death_date: ?Carbon}
     */
    private function validateAndNormalizeImportRow(array $rowData): array
    {
        $errors = [];
        $name = trim((string) ($rowData['nombre'] ?? '')) ?: null;
        $first = trim((string) ($rowData['primerapellido'] ?? $rowData['primerapellid'] ?? '')) ?: null;
        $second = $this->normalizeOptionalSecondLastName(
            $rowData['segundoapellido'] ?? $rowData['segundoapellid'] ?? null
        );

        if (!$name) {
            $errors[] = 'Nombre: este campo es obligatorio.';
        } elseif (mb_strlen($name) > 191) {
            $errors[] = 'Nombre: excede 191 caracteres. Reduzca su longitud.';
        }

        if (!$first) {
            $errors[] = 'Primer apellido: este campo es obligatorio.';
        } elseif (mb_strlen($first) > 191) {
            $errors[] = 'Primer apellido: excede 191 caracteres. Reduzca su longitud.';
        }

        if ($second !== null && mb_strlen($second) > 191) {
            $errors[] = 'Segundo apellido: excede 191 caracteres. Reduzca su longitud.';
        }

        $folio = null;
        foreach (['folio', 'folio_gob', 'folio_gubernamental', 'folio_gobierno', 'id', 'numero', 'nfolio', 'no_folio'] as $key) {
            if (isset($rowData[$key]) && trim((string) $rowData[$key]) !== '') {
                $folio = strtoupper(preg_replace('/[^A-Z0-9]/i', '', trim((string) $rowData[$key])));
                break;
            }
        }

        if (!$folio || !preg_match('/^(?:[0-9]{9}|[0-9]{2}[A-Z][0-9]{5}[A-Z][0-9]{8})$/', $folio)) {
            $errors[] = 'Folio: ingrese 9 dígitos o un folio alfanumérico de defunción válido.';
        }

        $sexRaw = mb_strtoupper(trim((string) ($rowData['sexod'] ?? $rowData['sexo'] ?? '')));
        $sexNormalized = Str::ascii($sexRaw);
        $sex = null;
        if (in_array($sexNormalized, ['F', 'FEM', 'FEMENINO', 'MUJER', 'FEMALE'], true)) {
            $sex = 'F';
        } elseif (in_array($sexNormalized, ['M', 'MAS', 'MASC', 'MASCULINO', 'HOMBRE', 'MALE'], true)) {
            $sex = 'M';
        } else {
            $errors[] = 'Sexo: seleccione Masculino o Femenino.';
        }

        $ageRaw = array_key_exists('edad_valor', $rowData)
            ? $rowData['edad_valor']
            : ($rowData['edad'] ?? null);
        $age = null;
        if ($ageRaw === null || trim((string) $ageRaw) === '') {
            $errors[] = 'Edad: este campo es obligatorio.';
        } elseif (!is_numeric($ageRaw) || floor((float) $ageRaw) !== (float) $ageRaw) {
            $errors[] = 'Edad: ingrese un número entero.';
        } else {
            $age = (int) $ageRaw;
        }

        $unitRaw = (string) ($rowData['edad_unidad'] ?? $rowData['claveedadd'] ?? $rowData['claveedad'] ?? '');
        $unitNormalized = mb_strtoupper(Str::ascii(trim($unitRaw)));
        $unitNormalized = preg_replace('/[^A-Z0-9]/', '', $unitNormalized) ?? '';
        $ageUnit = null;
        if (str_contains($unitNormalized, 'MES')) {
            $ageUnit = 'meses';
        } elseif (str_contains($unitNormalized, 'DIA')) {
            $ageUnit = 'dias';
        } elseif (str_contains($unitNormalized, 'ANO') || $unitNormalized === 'A' || str_contains($unitNormalized, 'YEAR')) {
            $ageUnit = 'anos';
        } else {
            $errors[] = 'Unidad de edad: seleccione años, meses o días.';
        }

        $ageYears = null;
        $ageMonths = null;
        $ageDays = null;
        if ($age !== null && $ageUnit === 'anos') {
            if ($age < 0 || $age > 150) {
                $errors[] = 'Edad: para años, ingrese un valor entre 0 y 150.';
            } else {
                $ageYears = $age;
            }
        } elseif ($age !== null && $ageUnit === 'meses') {
            if ($age < 0 || $age > 11) {
                $errors[] = 'Edad: para meses, ingrese un valor entre 0 y 11.';
            } else {
                $ageYears = 0;
                $ageMonths = $age;
            }
        } elseif ($age !== null && $ageUnit === 'dias') {
            if ($age < 0 || $age > 30) {
                $errors[] = 'Edad: para días, ingrese un valor entre 0 y 30.';
            } else {
                $ageYears = 0;
                $ageMonths = 0;
                $ageDays = $age;
            }
        }

        $dateRaw = $rowData['fechadefuncion'] ?? null;
        $deathDate = null;
        if ($dateRaw === null || trim((string) $dateRaw) === '') {
            $errors[] = 'Fecha de defunción: este campo es obligatorio.';
        } else {
            try {
                if (!is_numeric($dateRaw) && !preg_match(
                    '/^\d{1,4}[\/.-]\d{1,2}[\/.-]\d{1,4}(?:[ T].*)?$/',
                    trim((string) $dateRaw)
                )) {
                    throw new \InvalidArgumentException('Unsupported date format.');
                }

                $parsedDate = is_numeric($dateRaw)
                    ? ExcelDate::excelToDateTimeObject($dateRaw)
                    : Carbon::parse($dateRaw);
                $deathDate = $parsedDate instanceof Carbon ? $parsedDate : Carbon::instance($parsedDate);

                if ($deathDate->copy()->startOfDay()->gt(Carbon::today())) {
                    $errors[] = 'Fecha de defunción: no puede ser posterior a hoy.';
                }
            } catch (\Throwable $e) {
                $errors[] = 'Fecha de defunción: ingrese una fecha válida.';
            }
        }

        return [
            'errors' => array_values(array_unique($errors)),
            'name' => $name,
            'first' => $first,
            'second' => $second,
            'folio' => $folio,
            'sex' => $sex,
            'age' => $age,
            'age_years' => $ageYears,
            'age_months' => $ageMonths,
            'age_days' => $ageDays,
            'death_date' => $deathDate,
        ];
    }

    private function storeFailedImportRecord(int $importId, array $rowData, array $errors): FailedImportRecord
    {
        $errors = array_values(array_unique(array_filter(array_map('trim', $errors))));

        return FailedImportRecord::create([
            'import_id' => $importId,
            'original_row_data' => $rowData,
            'error_message' => implode('; ', $errors),
            'error_details' => $errors,
            'status' => 'pending',
        ]);
    }

    private function importDeathRecordPayload(
        int $importId,
        ?int $deathId,
        ?int $sourceImportId,
        $folio,
        string $result
    ): array {
        $timestamp = now();

        return [
            'import_id' => $importId,
            'death_id' => $deathId,
            'source_import_id' => $sourceImportId,
            'gov_folio' => $folio !== null ? (string) $folio : null,
            'result' => $result,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ];
    }

    private function recordImportedDeath(Death $death): void
    {
        if (!$death->import_id) {
            return;
        }

        DB::table('import_death_records')->updateOrInsert(
            [
                'import_id' => $death->import_id,
                'death_id' => $death->id,
            ],
            $this->importDeathRecordPayload(
                (int) $death->import_id,
                (int) $death->id,
                (int) $death->import_id,
                $death->gov_folio,
                'added'
            )
        );
    }

    /**
     * Apply the same person-name presentation used by persisted deaths.
     * Alternate spreadsheet headings are included for legacy imports.
     */
    private function normalizeImportPersonNames(array $rowData): array
    {
        foreach ([
            'nombre',
            'primerapellido',
            'primerapellid',
            'segundoapellido',
            'segundoapellid',
        ] as $field) {
            if (!array_key_exists($field, $rowData) || $rowData[$field] === null) {
                continue;
            }

            if (!is_string($rowData[$field]) && !is_numeric($rowData[$field])) {
                continue;
            }

            $rowData[$field] = Death::formatPersonName((string) $rowData[$field]) ?? '';
        }

        return $rowData;
    }

    private function updateFailedImportErrors(FailedImportRecord $record, array $errors): void
    {
        $errors = array_values(array_unique(array_filter(array_map('trim', $errors))));
        $record->error_message = implode('; ', $errors);
        $record->error_details = $errors;
        $record->status = 'pending';
        $record->save();
    }

    /**
     * Closed death-cause catalog accepted by imports.
     */
    private function allowedDeathCauseNames(): array
    {
        return DeathCause::allowedNames();
    }

    /**
     * Build lookup for allowed causes only. This seeds missing catalog entries but never creates arbitrary causes.
     */
    private function buildAllowedDeathCauseLookup(): array
    {
        $lookup = [];

        foreach ($this->allowedDeathCauseNames() as $name) {
            $cause = DeathCause::firstOrCreate(['name' => $name]);
            $lookup[$this->normalizeDeathCauseName($name)] = $cause;
        }

        foreach ($this->deathCauseAliases() as $alias => $canonicalName) {
            $canonicalKey = $this->normalizeDeathCauseName($canonicalName);
            if (isset($lookup[$canonicalKey])) {
                $lookup[$this->normalizeDeathCauseName($alias)] = $lookup[$canonicalKey];
            }
        }

        return $lookup;
    }

    /**
     * Common spelling variants and short labels that should map to the fixed catalog.
     */
    private function deathCauseAliases(): array
    {
        return [
            'PEATON' => 'PEATON RESIDENCIA',
            'PEATON RES' => 'PEATON RESIDENCIA',
            'PEATONES RESIDENCIA' => 'PEATON RESIDENCIA',
            'PEATÓN RESIDENCIA' => 'PEATON RESIDENCIA',
            'VEHICULO DE MOTOR' => 'VEHICULO DE MOTOR RESIDENCIA',
            'VEHICULO MOTOR' => 'VEHICULO DE MOTOR RESIDENCIA',
            'VEHICULOS DE MOTOR RESIDENCIA' => 'VEHICULO DE MOTOR RESIDENCIA',
            'VEHÍCULO DE MOTOR RESIDENCIA' => 'VEHICULO DE MOTOR RESIDENCIA',
            'EXPO FUEGO HUMO RESIDENCIA' => 'EXPO FUEGO Y HUMO RESIDENCIA',
            'EXPOSICION FUEGO HUMO RESIDENCIA' => 'EXPO FUEGO Y HUMO RESIDENCIA',
            'EXPOSICIÓN FUEGO HUMO RESIDENCIA' => 'EXPO FUEGO Y HUMO RESIDENCIA',
            'FUEGO Y HUMO RESIDENCIA' => 'EXPO FUEGO Y HUMO RESIDENCIA',
            'CAIDAS' => 'CAIDAS ACCIDENTALES',
            'CAIDA ACCIDENTAL' => 'CAIDAS ACCIDENTALES',
            'CAÍDAS ACCIDENTALES' => 'CAIDAS ACCIDENTALES',
            'AHOGAMIENTO' => 'AHOGAMIENTO RESIDENCIA',
            'AHOGAMIENTO RES' => 'AHOGAMIENTO RESIDENCIA',
            'ENVENENAMIENTO' => 'ENVENENAMIENTO RES',
            'ENVENENAMIENTO RESIDENCIA' => 'ENVENENAMIENTO RES',
            'ENVENAMIENTO RES' => 'ENVENENAMIENTO RES',
            'OTROS ACIDENTES' => 'OTROS ACCIDENTES',
            'OTROS ACCIDENTEES' => 'OTROS ACCIDENTES',
            'OTRO ACCIDENTE' => 'OTROS ACCIDENTES',
            'OTROS ACCIDENTE' => 'OTROS ACCIDENTES',
            'OTROS ACCIDENTES RESIDENCIA' => 'OTROS ACCIDENTES',
        ];
    }

    /**
     * Resolve a cause from multiple possible sources with typo tolerance, without leaving the allowed catalog.
     */
    private function resolveAllowedDeathCause(array $candidates, array $lookup): ?DeathCause
    {
        $normalizedCandidates = [];

        foreach ($candidates as $candidate) {
            $norm = $this->normalizeDeathCauseName(is_scalar($candidate) ? (string)$candidate : '');
            if ($norm === '') {
                continue;
            }

            $normalizedCandidates[] = $norm;

            if (isset($lookup[$norm])) {
                return $lookup[$norm];
            }

            foreach ($lookup as $key => $cause) {
                if ($key === '' || min(strlen($norm), strlen($key)) < 5) {
                    continue;
                }

                if (str_contains($norm, $key) || str_contains($key, $norm)) {
                    return $cause;
                }
            }
        }

        foreach ($normalizedCandidates as $norm) {
            $bestCause = null;
            $bestScore = 0.0;

            foreach ($lookup as $key => $cause) {
                $maxLength = max(strlen($norm), strlen($key));
                if ($maxLength === 0) {
                    continue;
                }

                $levenshteinScore = 1 - (levenshtein($norm, $key) / $maxLength);
                similar_text($norm, $key, $similarPercent);
                $score = max($levenshteinScore, $similarPercent / 100);

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestCause = $cause;
                }
            }

            if ($bestCause && $bestScore >= 0.82) {
                return $bestCause;
            }
        }

        return null;
    }

    /** @return array<string, mixed> */
    private function deathImportSnapshot(Death $death): array
    {
        return collect([
            'name',
            'first_last_name',
            'second_last_name',
            'age',
            'age_years',
            'age_months',
            'age_days',
            'sex',
            'death_date',
            'residence_municipality_id',
            'death_municipality_id',
            'district_id',
            'death_district_id',
            'death_location_id',
            'death_cause_id',
            'cie_cause_code',
            'cie_cause_description',
        ])->mapWithKeys(function (string $field) use ($death) {
            $value = $death->{$field};
            if ($field === 'death_date' && $value) {
                $value = Carbon::parse($value)->format('Y-m-d');
            }

            return [$field => $value];
        })->all();
    }

    /** @return array<int, string> */
    private function deathImportChangedFields(array $previous, array $incoming): array
    {
        $changed = [];

        foreach (['name', 'first_last_name', 'second_last_name', 'sex', 'cie_cause_code', 'cie_cause_description'] as $field) {
            if ($this->normalizeImportCompareString($previous[$field] ?? null) !== $this->normalizeImportCompareString($incoming[$field] ?? null)) {
                $changed[] = $field;
            }
        }

        foreach ([
            'age',
            'age_years',
            'age_months',
            'age_days',
            'residence_municipality_id',
            'death_municipality_id',
            'district_id',
            'death_district_id',
            'death_location_id',
            'death_cause_id',
        ] as $field) {
            if ($this->normalizeImportCompareInt($previous[$field] ?? null) !== $this->normalizeImportCompareInt($incoming[$field] ?? null)) {
                $changed[] = $field;
            }
        }

        if ($this->normalizeImportCompareDate($previous['death_date'] ?? null) !== $this->normalizeImportCompareDate($incoming['death_date'] ?? null)) {
            $changed[] = 'death_date';
        }

        return $changed;
    }

    private function deathImportDataHasDifferences(Death $death, array $incoming): bool
    {
        return $this->deathImportChangedFields($this->deathImportSnapshot($death), $incoming) !== [];
    }

    private function externalImportLocationDetail(?string $source, ?string $resolvedCatalogName): ?string
    {
        $source = trim(preg_replace('/\s+/u', ' ', (string) $source) ?? '');
        if ($source === '' || $this->normalizeMunicipalityName($source) === $this->normalizeMunicipalityName('OTRO')) {
            return null;
        }

        if ($this->normalizeMunicipalityName($resolvedCatalogName) !== $this->normalizeMunicipalityName('OTRO')) {
            return null;
        }

        return mb_substr($source, 0, 191);
    }

    /** @param array<string, ?string> $details */
    private function enrichImportedDetails(Death $death, array $details): void
    {
        $updates = [];
        foreach ($details as $field => $value) {
            if (($death->{$field} === null || trim((string) $death->{$field}) === '') && $value !== null) {
                $updates[$field] = $value;
            }
        }

        if ($updates !== []) {
            $death->forceFill($updates)->save();
        }
    }

    private function normalizeImportedDetail($value, bool $uppercase = false, ?int $maxLength = null): ?string
    {
        if (!is_scalar($value)) {
            return null;
        }

        $normalized = trim(preg_replace('/\s+/u', ' ', (string) $value) ?? '');
        if ($normalized === '') {
            return null;
        }

        $normalized = $uppercase ? mb_strtoupper($normalized) : $normalized;

        return $maxLength ? mb_substr($normalized, 0, $maxLength) : $normalized;
    }

    private function normalizeImportCompareString($value): string
    {
        if ($value === null) {
            return '';
        }

        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $value)));
    }

    private function normalizeImportCompareInt($value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function normalizeImportCompareDate($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable $e) {
            return trim((string) $value);
        }
    }

    /**
     * Build aliases for the official district catalog so spreadsheet labels such
     * as "Jurisdicción sanitaria VI Mante", "VI - Mante" or "6 Mante" resolve
     * to the same record.
     *
     * @return array<string, District>
     */
    private function buildImportDistrictLookup(): array
    {
        $lookup = [];

        foreach (District::statisticsCatalog() as $district) {
            $normalized = $this->normalizeImportDistrictName($district->name);
            $aliases = [$normalized];

            if (preg_match('/^([IVX]+)\s+(.+)$/', $normalized, $matches)) {
                $number = District::sortOrder($district->name);
                $place = trim($matches[2]);
                $aliases[] = $matches[1];
                $aliases[] = $place;

                if ($number >= 1 && $number <= 12) {
                    $aliases[] = (string) $number;
                    $aliases[] = $number.' '.$place;
                }
            }

            foreach (array_unique(array_filter($aliases)) as $alias) {
                $lookup[$alias] ??= $district;
            }
        }

        return $lookup;
    }

    private function resolveImportDistrict(?string $value, array $lookup): ?District
    {
        $normalized = $this->normalizeImportDistrictName($value);

        return $normalized === '' ? null : ($lookup[$normalized] ?? null);
    }

    private function normalizeImportDistrictName(?string $value): string
    {
        $normalized = mb_strtoupper(Str::ascii(trim((string) $value)));
        $normalized = preg_replace('/\b(?:JURISDICCION|DISTRITO|SANITARIA|NUMERO|NO)\b/u', ' ', $normalized) ?? $normalized;
        $normalized = preg_replace('/[^A-Z0-9]+/u', ' ', $normalized) ?? $normalized;
        $normalized = preg_replace_callback(
            '/\b0+(1[0-2]|[1-9])\b/',
            static fn (array $matches): string => (string) ((int) $matches[1]),
            $normalized
        ) ?? $normalized;

        return trim(preg_replace('/\s+/u', ' ', $normalized) ?? $normalized);
    }

    /**
     * Normalize death-cause labels for matching: uppercase, accentless, punctuation-free.
     */
    private function normalizeDeathCauseName(?string $name): string
    {
        if (!$name) return '';
        $s = mb_strtoupper(trim($name));
        $s = iconv('UTF-8', 'ASCII//TRANSLIT', $s) ?: $s;
        $s = preg_replace('/[^A-Z0-9\s]/', ' ', $s);
        $s = preg_replace('/\s+/', ' ', $s);
        return trim($s);
    }

    private function normalizeDeathLocationName(?string $name): string
    {
        return $this->normalizeDeathCauseName($name);
    }

    private function resolveExistingDeathLocation(?string $name): ?DeathLocation
    {
        $normalizedName = $this->normalizeDeathLocationName($name);
        if ($normalizedName === '') {
            return null;
        }

        return DeathLocation::query()
            ->get()
            ->first(fn (DeathLocation $location) =>
                $this->normalizeDeathLocationName($location->name) === $normalizedName
            );
    }

    /**
     * Normalize municipality name for matching: lowercase, remove accents, articles, common prefixes and punctuation.
     */
    private function normalizeMunicipalityName(?string $name): string
    {
        if (!$name) return '';
        $s = mb_strtolower(trim($name));
        // remove accents
        $s = iconv('UTF-8', 'ASCII//TRANSLIT', $s) ?: $s;
        // remove common prefixes
        $s = preg_replace('/^\b(ciudad|cd|el|la|los|las|san|santa|municipio|muni|mpio)\b\s*/u', '', $s);
        // remove punctuation and non-alphanumeric
        $s = preg_replace('/[^a-z0-9\s]/u', ' ', $s);
        // collapse spaces
        $s = preg_replace('/\s+/', ' ', $s);
        return trim($s);
    }

    /**
     * Find best municipality match from lookup (normalizedKey => Model). Returns ['model'=>Model,'score'=>float] or null.
     */
    private function findBestMunicipalityMatch(string $norm, array $lookup)
    {
        if ($norm === '') return null;
        $bestScore = 0;
        $bestModel = null;
        $lenNorm = mb_strlen($norm);
        foreach ($lookup as $key => $model) {
            // compute levenshtein on ascii versions
            $a = $norm;
            $b = $key;
            $maxLen = max(mb_strlen($a), mb_strlen($b));
            if ($maxLen === 0) continue;
            $dist = levenshtein($a, $b);
            $score = 1 - ($dist / $maxLen);
            // also consider similar_text percentage as tiebreaker
            similar_text($a, $b, $percent);
            $score = max($score, $percent / 100);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestModel = $model;
            }
        }

        // accept only reasonable matches
        if ($bestScore >= 0.65) {
            return ['model' => $bestModel, 'score' => $bestScore];
        }
        return null;
    }
}
