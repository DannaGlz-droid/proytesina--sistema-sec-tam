@extends('layouts.principal')
@section('title', 'Datos de Defunciones')
@section('content')

    @include('components.header-admin')
    @include('components.nav-estadisticas')

    <div class="users-management-page statistics-data-page px-4 lg:pl-10 pt-5 lg:pt-7 pb-8 lg:pb-10">
        <x-ui.page-header
            class="users-management-header statistics-data-header"
            title="Datos de defunciones"
            description="Consulte, filtre e importe los registros que integran la operación estadística."
        >
            <x-slot:actions>
                <a href="{{ route('statistic.import-history-view') }}" class="users-page-create-btn">
                    <i class="fas fa-clock-rotate-left" aria-hidden="true"></i>
                    Historial de importaciones
                </a>
                <button id="statistics-import-open" type="button" class="users-page-create-btn" aria-haspopup="dialog" aria-controls="statistics-import-dialog">
                    <i class="fas fa-file-arrow-up" aria-hidden="true"></i>
                    <span>Importar Excel</span>
                </button>
                <a href="{{ route('statistic.create') }}"
                   class="users-page-create-btn"
                   data-deaths-table-return="{{ route('statistic.data') }}">
                    <i class="fas fa-plus" aria-hidden="true"></i>
                    Registrar defunción
                </a>
            </x-slot:actions>
        </x-ui.page-header>

        @if($analysisContext)
            @php
                $analysisCount = $analysisTotal;
                $analysisCsvUrl = route('statistic.export').'?'.http_build_query(array_merge(request()->query(), ['format' => 'csv']));
                $isExcludedReview = $analysisContext['excluded'];
                $statisticsGraphsPath = parse_url(route('estadisticas.graficas'), PHP_URL_PATH);
                $requestedReturnTo = request('return_to');
                $analysisReturnUrl = is_string($requestedReturnTo)
                    && str_starts_with($requestedReturnTo, $statisticsGraphsPath)
                    && ! str_starts_with($requestedReturnTo, '//')
                        ? $requestedReturnTo
                        : route('estadisticas.graficas');
            @endphp
        @endif

        <div class="space-y-4">
            <div class="min-w-0">
                <x-ui.data-table.panel class="users-table-card statistics-table-card" label="Datos de defunciones">
                    @if($analysisContext)
                        <section id="statisticsAnalysisContext" class="statistics-analysis-context {{ $isExcludedReview ? 'is-warning' : '' }}" aria-labelledby="statistics-analysis-title">
                            <div class="statistics-analysis-context__icon" aria-hidden="true">
                                <i class="fas {{ $isExcludedReview ? 'fa-triangle-exclamation' : 'fa-chart-column' }}"></i>
                            </div>
                            <div class="statistics-analysis-context__body">
                                <div class="statistics-analysis-context__headline">
                                    <p id="statistics-analysis-title" class="statistics-analysis-context__title">
                                        @if($isExcludedReview)
                                            {{ number_format($analysisCount) }} {{ $analysisCount === 1 ? 'registro excluido' : 'registros excluidos' }} de “{{ $analysisContext['label'] }}”
                                        @else
                                            {{ $analysisContext['label'] }}
                                        @endif
                                    </p>
                                    @unless($isExcludedReview)
                                        <span id="statistics-analysis-count" class="statistics-analysis-context__count">
                                            {{ number_format($analysisCount) }} {{ $analysisCount === 1 ? 'registro' : 'registros' }}
                                        </span>
                                    @endunless
                                </div>
                                @if($isExcludedReview)
                                    <p class="statistics-analysis-context__description">
                                        Estos registros no cuentan con todos los campos necesarios para formar parte de la gráfica.
                                    </p>
                                @endif
                                @if(collect($analysisFilterLabels)->contains(fn ($label) => str_starts_with($label, 'Periodo:') || str_starts_with($label, 'Año:')))
                                    <div class="statistics-analysis-context__meta">
                                        <div class="statistics-analysis-context__filters" aria-label="Periodo de la gráfica">
                                            @foreach($analysisFilterLabels as $filterLabel)
                                                @php($isPeriodLabel = str_starts_with($filterLabel, 'Periodo:') || str_starts_with($filterLabel, 'Año:'))
                                                @if($isPeriodLabel)
                                                    <span class="is-period">
                                                        <i class="far fa-calendar" aria-hidden="true"></i>
                                                        {{ trim(Illuminate\Support\Str::after($filterLabel, ':')) }}
                                                    </span>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                            <div class="statistics-analysis-context__actions">
                                <a href="{{ $analysisReturnUrl }}" class="ui-button ui-button--secondary statistics-analysis-context__secondary">
                                    <i class="fas fa-arrow-left" aria-hidden="true"></i> Volver a gráficas
                                </a>
                                <a id="statistics-analysis-csv" href="{{ $analysisCsvUrl }}" class="ui-button ui-button--secondary statistics-analysis-context__download">
                                    <i class="fas fa-file-csv" aria-hidden="true"></i> Descargar CSV
                                </a>
                            </div>
                        </section>
                    @endif
                    <x-ui.data-table.toolbar>
                        <x-filtros.defunciones :districts="$districts" :municipalities="$municipalities" :causes="$causes" :death-locations="$deathLocations" :inherited-filter-chips="$analysisFilterChips ?? []">
                            @if($analysisContext && $analysisOriginOptions)
                                <div class="statistics-origin-filter">
                                    <label for="statistics-origin-filter" class="sr-only">Origen de los registros</label>
                                    <x-filtros.select
                                        id="statistics-origin-filter"
                                        class="statistics-origin-filter__select"
                                        placeholder="Origen"
                                        variant="compact"
                                        :searchable="count($analysisOriginOptions) > 7"
                                        :auto-init="false"
                                    >
                                        <option value="" data-records="{{ number_format($analysisCount) }}" data-short-label="Todos" @selected($selectedOriginValue === '')>
                                            Todos los orígenes
                                        </option>
                                        @foreach($analysisOriginOptions as $origin)
                                            <option value="{{ $origin['value'] }}" data-records="{{ number_format($origin['records']) }}" data-short-label="{{ $origin['label'] }}" @selected($selectedOriginValue === $origin['value'])>
                                                {{ $origin['label'] }}
                                            </option>
                                        @endforeach
                                    </x-filtros.select>
                                </div>
                            @endif
                        </x-filtros.defunciones>
                        <x-ui.data-table.bulk-actions id="bulk-selection-bar-deaths" count-id="bulk-selected-count-deaths">
                            <button id="clear-selected-deaths" type="button" class="hidden text-xs font-semibold text-slate-600 hover:underline whitespace-nowrap">Quitar selección</button>
                            <button id="bulk-delete-deaths" type="button" class="app-table-bulk-danger items-center gap-2" style="display:none;">
                                <i class="fas fa-trash" aria-hidden="true"></i><span>Eliminar</span>
                            </button>
                        </x-ui.data-table.bulk-actions>
                    </x-ui.data-table.toolbar>

                    <!-- Table wrapper -->
                    <x-ui.data-table.viewport>
                    <div class="users-table-refresh-progress" aria-hidden="true"></div>
                    <span id="statistics-table-status" class="sr-only" role="status" aria-live="polite" aria-atomic="true"></span>
                    <x-ui.data-table.table id="deaths-table">
                        <thead class="text-xs">
                            <tr>
                                <th scope="col" class="app-cell-check dt-checkbox-cell whitespace-nowrap text-xs">
                                    <label class="users-checkbox-hitbox" for="select-all-deaths">
                                        <input id="select-all-deaths" type="checkbox" aria-label="Seleccionar todas las defunciones visibles" />
                                    </label>
                                </th>
                                <th scope="col" class="px-3 py-2 whitespace-nowrap text-xs">Folio</th>
                                <th scope="col" class="px-3 py-2 whitespace-nowrap text-xs">Persona</th>
                                <th scope="col" class="px-3 py-2 whitespace-nowrap text-xs">
                                    <span class="statistics-column-label--full">Fecha de defunción</span>
                                    <span class="statistics-column-label--short" aria-hidden="true">Fecha def.</span>
                                </th>
                                <th scope="col" class="px-3 py-2 whitespace-nowrap text-xs" aria-label="Municipio de residencia" title="Municipio de residencia">Residencia</th>
                                <th scope="col" class="px-3 py-2 whitespace-nowrap text-xs" aria-label="Municipio de defunción" title="Municipio de defunción">Defunción</th>
                                <th scope="col" class="px-3 py-2 whitespace-nowrap text-xs">Lugar</th>
                                <th scope="col" class="px-3 py-2 whitespace-nowrap text-xs">Causa</th>
                                <th scope="col" class="dt-actions-cell px-3 py-2 whitespace-nowrap text-xs text-center" data-orderable="false"><span class="sr-only">Acciones</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- DataTables will populate this via AJAX -->
                        </tbody>
                    </x-ui.data-table.table>
                    </x-ui.data-table.viewport>
                        
                    <!-- Custom pagination -->
                    <x-ui.data-table.footer
                        class="users-table-footer statistics-table-footer"
                        info-id="dt-info"
                        pagination-id="dt-pagination"
                        initial-text="Mostrando 0-0 de 0"
                    />
                </x-ui.data-table.panel>
                <script>
                    (function restoreDeathsTableSnapshot() {
                        const scope = '{{ auth()->id() }}';
                        const snapshotKey = `sistema-sec-tam.deaths-table-snapshot.v1.${scope}`;
                        const intentKey = `sistema-sec-tam.deaths-table-restore-intent.v1.${scope}`;

                        try {
                            const intent = JSON.parse(sessionStorage.getItem(intentKey) || 'null');
                            const snapshot = JSON.parse(sessionStorage.getItem(snapshotKey) || 'null');
                            const currentTarget = `${window.location.pathname}${window.location.search}`;
                            const validIntent = intent
                                && Number.isFinite(intent.createdAt)
                                && Date.now() - intent.createdAt <= 30 * 60 * 1000
                                && intent.target === currentTarget;
                            const validSnapshot = snapshot
                                && snapshot.target === currentTarget
                                && Number.isFinite(snapshot.savedAt)
                                && Date.now() - snapshot.savedAt <= 30 * 60 * 1000
                                && typeof snapshot.html === 'string';
                            const navigation = window.performance?.getEntriesByType?.('navigation')?.[0];
                            const isHardReload = navigation?.type === 'reload';

                            window.shouldRestoreDeathsTableState = Boolean(validSnapshot && !isHardReload);
                            window.deathsTableRestoreReason = validIntent ? 'detail-return' : 'section-return';
                            if (!window.shouldRestoreDeathsTableState) return;

                            const card = document.querySelector('.statistics-table-card');
                            if (!card) return;

                            const template = document.createElement('template');
                            template.innerHTML = snapshot.html;
                            const snapshotTable = template.content.querySelector('#deaths-table');
                            template.content.querySelectorAll('[id]').forEach(element => {
                                if (element !== snapshotTable) element.removeAttribute('id');
                            });
                            template.content.querySelectorAll('a, button, input, select, textarea').forEach(element => {
                                element.setAttribute('tabindex', '-1');
                                element.setAttribute('aria-hidden', 'true');
                            });

                            const overlay = document.createElement('div');
                            overlay.id = 'deaths-table-restore-snapshot';
                            overlay.className = 'users-table-restore-snapshot';
                            overlay.setAttribute('aria-hidden', 'true');
                            overlay.appendChild(template.content);
                            card.classList.add('is-restoring-snapshot');
                            card.style.height = `${Math.max(Number(snapshot.height) || 1, 1)}px`;
                            card.style.overflow = 'hidden';
                            card.appendChild(overlay);
                            window.deathsTableSnapshotFallback = window.setTimeout(() => {
                                overlay.remove();
                                card.classList.remove('is-restoring-snapshot');
                                card.style.removeProperty('height');
                                card.style.removeProperty('overflow');
                            }, 8000);
                        } catch (error) {
                            try { sessionStorage.removeItem(snapshotKey); } catch (storageError) {}
                        }
                    })();
                </script>
                </div>
            </div>
    </div>

        <x-ui.dialog
            id="statistics-import-dialog"
            size="task"
            labelledby="statistics-import-title"
            describedby="statistics-import-description"
            class="statistics-import-dialog"
            panel-class="statistics-import-dialog-card"
            :overlay-attributes="['class' => 'statistics-import-dialog-overlay', 'data-import-close' => '']"
        >
                <header class="ui-dialog__header statistics-import-dialog-header">
                    <div class="ui-dialog__heading">
                        <div class="ui-dialog__title-row statistics-import-dialog-title-row">
                            <i class="fas fa-file-arrow-up" aria-hidden="true"></i>
                            <h2 id="statistics-import-title" class="ui-dialog__title">Importar datos</h2>
                        </div>
                        <p id="statistics-import-description" class="ui-dialog__description">Seleccione el archivo oficial de defunciones que desea cargar.</p>
                    </div>
                    <button type="button" class="ui-dialog__close statistics-import-dialog-close" data-import-close aria-label="Cerrar">
                        <i class="fas fa-times" aria-hidden="true"></i>
                    </button>
                </header>

                <div class="ui-dialog__body statistics-import-dialog-body">
                    <div class="statistics-import-field">
                        <p id="statistics-import-field-label" class="statistics-import-field-label">
                            <span id="statistics-import-field-copy">Archivo de defunciones</span> <span class="statistics-import-required" aria-hidden="true">*</span>
                        </p>
                        <button
                            id="statistics-import-dropzone"
                            type="button"
                            class="statistics-import-dropzone"
                            aria-labelledby="statistics-import-field-label statistics-import-dropzone-action"
                            aria-describedby="statistics-import-help"
                        >
                            <i class="fas fa-cloud-arrow-up" aria-hidden="true"></i>
                            <span class="statistics-import-dropzone-copy">
                                <span><strong id="statistics-import-dropzone-action">Seleccionar archivo</strong> o arrástrelo aquí</span>
                                <small id="statistics-import-help">Un archivo XLSX o XLS · máximo 10 MB</small>
                            </span>
                        </button>
                        <input id="fileInput" type="file" accept=".xlsx,.xls" class="hidden">

                        <div id="statistics-import-file" class="statistics-import-file hidden" aria-live="polite">
                            <span class="statistics-import-file-icon"><i class="far fa-file-excel" aria-hidden="true"></i></span>
                            <span class="statistics-import-file-copy">
                                <strong id="statistics-import-file-name"></strong>
                                <small class="statistics-import-file-meta">
                                    <span id="statistics-import-file-format" class="statistics-import-file-format"></span>
                                    <span id="statistics-import-file-size"></span>
                                </small>
                            </span>
                            <button id="statistics-import-remove" type="button" aria-label="Quitar archivo" title="Quitar archivo">
                                <i class="fas fa-times" aria-hidden="true"></i>
                            </button>
                        </div>

                        <p id="statistics-import-error" class="statistics-inline-error hidden" role="alert">
                            <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
                            <span id="statistics-import-error-text"></span>
                        </p>
                    </div>
                </div>

                <footer class="ui-dialog__actions statistics-import-dialog-actions">
                    <button id="statistics-import-cancel" type="button" class="ui-button ui-button--secondary" data-import-close>Cancelar</button>
                    <button id="statistics-import-submit" type="button" class="ui-button ui-button--primary" disabled>
                        <span data-import-default>Importar datos</span>
                        <span data-import-loading class="hidden items-center gap-2"><i class="fas fa-spinner fa-spin" aria-hidden="true"></i><span>Procesando…</span></span>
                    </button>
                </footer>
        </x-ui.dialog>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    function notifyDeaths(message, type = 'success', duration = 3500, options = {}) {
        if (typeof window.showToast === 'function') {
            window.showToast(message, type, duration, options);
            return;
        }

        console[type === 'error' ? 'error' : 'log'](message);
    }

    function pluralizeEs(count, singular, plural) {
        return Number(count) === 1 ? singular : plural;
    }

    function escapeDeathCell(value) {
        return String(value ?? '').replace(/[&<>"']/g, function(character) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[character];
        });
    }

    function renderDeathLocation(municipality, district, externalMunicipality, externalDistrict) {
        const isExternal = Boolean(externalMunicipality || externalDistrict);
        const municipalityLabel = externalMunicipality || municipality || '—';
        const districtLabel = externalDistrict || district || 'Sin distrito';
        const classification = isExternal
            ? '<span class="statistics-location__classification" title="Clasificación: Otro">Otro</span><span aria-hidden="true"> · </span>'
            : '';

        return `<div class="statistics-location">
            <div class="statistics-location__primary">
                <strong>${escapeDeathCell(municipalityLabel)}</strong>
            </div>
            <div class="statistics-location__secondary">${classification}<span>${escapeDeathCell(districtLabel)}</span></div>
        </div>`;
    }

    function renderDeathCauseCell(row) {
        const category = row.death_cause || '—';
        if (!row.cie_cause_code && !row.cie_cause_description) {
            return escapeDeathCell(category);
        }

        const code = row.cie_cause_code
            ? `<span class="statistics-cause-code">${escapeDeathCell(row.cie_cause_code)}</span>`
            : '';
        const description = formatDeathCauseDescription(row.cie_cause_description);

        if (!description) {
            return `<div class="statistics-cause-static">
                <span class="statistics-cause-toggle__category">${escapeDeathCell(category)}</span>
                ${code}
            </div>`;
        }

        const interactiveCode = row.cie_cause_code
            ? escapeDeathCell(row.cie_cause_code)
            : 'Ver detalle';

        return `<div class="statistics-cause">
            <span class="statistics-cause-toggle__category">${escapeDeathCell(category)}</span>
            <button type="button" class="statistics-cause-toggle" aria-expanded="false" aria-haspopup="dialog" aria-label="Ver causa específica de ${escapeDeathCell(category)}" title="Ver causa específica">
                <span>${interactiveCode}</span>
                <i class="fas fa-info-circle" aria-hidden="true"></i>
            </button>
            <div class="statistics-cause-popover hidden" role="dialog" aria-label="Causa específica de ${escapeDeathCell(category)}">
                <div class="statistics-cause-popover__header">Causa específica</div>
                <p>${escapeDeathCell(description)}</p>
            </div>
        </div>`;
    }

    function formatDeathCauseDescription(value) {
        const description = String(value || '').trim();
        if (!description) return '';

        const upper = description.toLocaleUpperCase('es-MX');
        const lower = description.toLocaleLowerCase('es-MX');
        if (description !== upper || description === lower) return description;

        return lower.charAt(0).toLocaleUpperCase('es-MX') + lower.slice(1);
    }

    function buildDeathImportErrorMessage(rawMessage) {
        var message = String(rawMessage || '').trim();
        if (!message) {
            return 'No se pudo importar el archivo. Revisa el formato e intenta nuevamente.';
        }

        var lower = message.toLowerCase();
        if (lower.includes('estructura requerida') || lower.includes('columnas obligatorias')) {
            return 'El archivo no tiene las columnas requeridas. Revisa que sea el formato oficial de defunciones.';
        }

        if (lower.includes('xlsx') || lower.includes('xls') || lower.includes('mimes')) {
            return 'El archivo debe ser Excel (.xlsx o .xls).';
        }

        if (lower.includes('10 mb') || lower.includes('10240') || lower.includes('tamaño') || lower.includes('size')) {
            return 'El archivo supera el límite de 10 MB.';
        }

        if (lower.includes('causa')) {
            return 'No se pudo reconocer la causa del archivo. Revisa el nombre de la hoja.';
        }

        if (message.length > 140) {
            return 'No se pudo importar el archivo. Revisa el formato e intenta nuevamente.';
        }

        return message;
    }

    // Importación de Excel en un diálogo breve, sin abandonar el listado.
    var importOpen = document.getElementById('statistics-import-open');
    var importDialog = document.getElementById('statistics-import-dialog');
    var importCard = importDialog ? importDialog.querySelector('.statistics-import-dialog-card') : null;
    var importTitle = document.getElementById('statistics-import-title');
    var importDescription = document.getElementById('statistics-import-description');
    var importFieldCopy = document.getElementById('statistics-import-field-copy');
    var fileInput = document.getElementById('fileInput');
    var dropArea = document.getElementById('statistics-import-dropzone');
    var importSubmit = document.getElementById('statistics-import-submit');
    var importCancel = document.getElementById('statistics-import-cancel');
    var importRemove = document.getElementById('statistics-import-remove');
    var importFile = document.getElementById('statistics-import-file');
    var importFileName = document.getElementById('statistics-import-file-name');
    var importFileFormat = document.getElementById('statistics-import-file-format');
    var importFileSize = document.getElementById('statistics-import-file-size');
    var importError = document.getElementById('statistics-import-error');
    var importErrorText = document.getElementById('statistics-import-error-text');
    var importDefault = importSubmit ? importSubmit.querySelector('[data-import-default]') : null;
    var importLoading = importSubmit ? importSubmit.querySelector('[data-import-loading]') : null;
    var importCloseControls = importDialog ? Array.from(importDialog.querySelectorAll('[data-import-close]')) : [];
    var selectedImportFile = null;
    var importPreviousFocus = null;
    var deathImporting = false;
    var deathImportAwaitingDiscard = false;
    var importContinuationReturnUrl = null;
    var importHistoryPath = new URL(@json(route('statistic.import-history-view')), window.location.origin).pathname;
    var importDocumentOverflow = null;

    function lockDeathImportDocument() {
        if (importDocumentOverflow) return;

        var documentSurface = document.querySelector('.app-document-surface');
        importDocumentOverflow = {
            html: document.documentElement.style.overflow,
            body: document.body.style.overflow,
            surface: documentSurface ? documentSurface.style.overflow : null
        };

        document.documentElement.style.overflow = 'hidden';
        document.body.style.overflow = 'hidden';
        if (documentSurface) documentSurface.style.overflow = 'hidden';
    }

    function unlockDeathImportDocument() {
        if (!importDocumentOverflow) return;

        var documentSurface = document.querySelector('.app-document-surface');
        document.documentElement.style.overflow = importDocumentOverflow.html;
        document.body.style.overflow = importDocumentOverflow.body;
        if (documentSurface && importDocumentOverflow.surface !== null) {
            documentSurface.style.overflow = importDocumentOverflow.surface;
        }
        importDocumentOverflow = null;
    }

    function setDeathImportError(message) {
        if (!importError) return;
        if (importErrorText) importErrorText.textContent = message || '';
        importError.classList.toggle('hidden', !message);
    }

    function formatDeathImportSize(bytes) {
        if (!Number.isFinite(bytes) || bytes <= 0) return '0 KB';
        if (bytes < 1024 * 1024) return Math.max(1, Math.round(bytes / 1024)) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(2).replace(/\.00$/, '') + ' MB';
    }

    function resetDeathImportSelection() {
        selectedImportFile = null;
        if (fileInput) fileInput.value = '';
        if (importFile) importFile.classList.add('hidden');
        if (importFileName) importFileName.textContent = '';
        if (importFileFormat) importFileFormat.textContent = '';
        if (importFileSize) importFileSize.textContent = '';
        if (importSubmit) importSubmit.disabled = true;
        setDeathImportError('');
    }

    function selectDeathImportFile(file) {
        setDeathImportError('');
        if (!file) return;

        if (!/\.(xlsx|xls)$/i.test(file.name)) {
            resetDeathImportSelection();
            setDeathImportError('Seleccione un archivo Excel en formato XLSX o XLS.');
            dropArea?.focus();
            return;
        }

        if (file.size > 10 * 1024 * 1024) {
            resetDeathImportSelection();
            setDeathImportError('El archivo supera el límite de 10 MB.');
            dropArea?.focus();
            return;
        }

        selectedImportFile = file;
        if (importFileName) importFileName.textContent = file.name;
        var extension = file.name.split('.').pop().toUpperCase();
        if (importFileFormat) importFileFormat.textContent = extension;
        if (importFileSize) importFileSize.textContent = formatDeathImportSize(file.size);
        if (importFile) importFile.classList.remove('hidden');
        if (importSubmit) importSubmit.disabled = false;
        importSubmit?.focus();
    }

    function configureDeathImportDialog(mode) {
        var copy = {
            corregido: {
                title: 'Importar corrección',
                description: 'Seleccione el archivo corregido. Se registrará como una importación nueva.',
                field: 'Archivo',
                action: 'Importar'
            },
            nuevamente: {
                title: 'Volver a importar',
                description: 'Seleccione el archivo. Se validará como una importación nueva.',
                field: 'Archivo',
                action: 'Importar'
            }
        }[mode] || {
            title: 'Importar datos',
            description: 'Seleccione el archivo oficial de defunciones que desea cargar.',
            field: 'Archivo de defunciones',
            action: 'Importar datos'
        };

        if (importTitle) importTitle.textContent = copy.title;
        if (importDescription) importDescription.textContent = copy.description;
        if (importFieldCopy) importFieldCopy.textContent = copy.field;
        if (importDefault) importDefault.textContent = copy.action;
    }

    function resolveImportContinuationReturn(rawUrl) {
        if (!rawUrl) return null;

        try {
            var returnUrl = new URL(rawUrl, window.location.origin);
            if (returnUrl.origin !== window.location.origin || returnUrl.pathname !== importHistoryPath) return null;
            return `${returnUrl.pathname}${returnUrl.search}`;
        } catch (error) {
            return null;
        }
    }

    function returnFromImportContinuation() {
        if (!importContinuationReturnUrl) return false;
        window.location.assign(importContinuationReturnUrl);
        return true;
    }

    function openDeathImportDialog(mode) {
        if (!importDialog) return;
        configureDeathImportDialog(mode);
        importPreviousFocus = document.activeElement;
        importDialog.classList.remove('hidden');
        importDialog.classList.add('flex');
        importDialog.setAttribute('aria-hidden', 'false');
        document.body.classList.add('statistics-import-dialog-open');
        lockDeathImportDocument();
        window.requestAnimationFrame(function () {
            importDialog.classList.add('is-open');
            dropArea?.focus();
        });
    }

    function closeDeathImportDialog() {
        if (!importDialog || deathImporting) return;
        var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        importDialog.classList.remove('is-open');
        importDialog.classList.add('is-closing');
        window.setTimeout(function () {
            importDialog.classList.add('hidden');
            importDialog.classList.remove('flex', 'is-closing');
            importDialog.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('statistics-import-dialog-open');
            unlockDeathImportDocument();
            resetDeathImportSelection();
            if (importPreviousFocus && document.contains(importPreviousFocus)) importPreviousFocus.focus();
        }, reduceMotion ? 0 : 120);
    }

    async function requestCloseDeathImportDialog() {
        if (deathImporting || deathImportAwaitingDiscard) return;
        if (!selectedImportFile) {
            if (!returnFromImportContinuation()) closeDeathImportDialog();
            return;
        }

        deathImportAwaitingDiscard = true;
        var confirmed = await window.confirmDialog({
            title: 'Descartar archivo',
            question: '¿Deseas cerrar la importación?',
            description: 'El archivo seleccionado no se importará.',
            confirmText: 'Descartar',
            cancelText: 'Continuar importando',
            variant: 'warning'
        });
        deathImportAwaitingDiscard = false;
        if (confirmed) {
            if (!returnFromImportContinuation()) closeDeathImportDialog();
        }
        else importSubmit?.focus();
    }

    function setDeathImporting(isImporting) {
        deathImporting = isImporting;
        if (importDefault) importDefault.classList.toggle('hidden', isImporting);
        if (importLoading) {
            importLoading.classList.toggle('hidden', !isImporting);
            importLoading.classList.toggle('flex', isImporting);
        }
        if (fileInput) fileInput.disabled = isImporting;
        if (dropArea) {
            dropArea.disabled = isImporting;
            dropArea.setAttribute('aria-busy', isImporting ? 'true' : 'false');
        }
        if (importSubmit) importSubmit.disabled = isImporting || !selectedImportFile;
        if (importRemove) importRemove.disabled = isImporting;
        if (importCancel) importCancel.disabled = isImporting;
        importCloseControls.forEach(function (control) { control.disabled = isImporting; });
        if (importCard) importCard.setAttribute('aria-busy', isImporting ? 'true' : 'false');
    }

    importOpen?.addEventListener('click', function () { openDeathImportDialog(); });
    importCloseControls.forEach(function (control) { control.addEventListener('click', requestCloseDeathImportDialog); });
    dropArea?.addEventListener('click', function () { fileInput?.click(); });
    importRemove?.addEventListener('click', function () {
        resetDeathImportSelection();
        dropArea?.focus();
    });
    fileInput?.addEventListener('change', function (event) { selectDeathImportFile(event.target.files[0]); });

    var importContinuationParams = new URLSearchParams(window.location.search);
    var importContinuationMode = importContinuationParams.get('importar');
    if (['corregido', 'nuevamente'].includes(importContinuationMode)) {
        importContinuationReturnUrl = resolveImportContinuationReturn(importContinuationParams.get('return_to'));
        openDeathImportDialog(importContinuationMode);
        var cleanImportUrl = new URL(window.location.href);
        cleanImportUrl.searchParams.delete('importar');
        cleanImportUrl.searchParams.delete('return_to');
        window.history.replaceState(window.history.state, '', cleanImportUrl);
    }

    if (dropArea) {
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(function (eventName) {
            dropArea.addEventListener(eventName, function (event) {
                event.preventDefault();
                event.stopPropagation();
            });
        });
        ['dragenter', 'dragover'].forEach(function (eventName) {
            dropArea.addEventListener(eventName, function () { dropArea.classList.add('is-dragging'); });
        });
        ['dragleave', 'drop'].forEach(function (eventName) {
            dropArea.addEventListener(eventName, function () { dropArea.classList.remove('is-dragging'); });
        });
        dropArea.addEventListener('drop', function (event) {
            var files = event.dataTransfer ? event.dataTransfer.files : null;
            if (!files || !files.length) return;
            if (files.length > 1) {
                setDeathImportError('Seleccione un solo archivo para cada importación.');
                return;
            }
            selectDeathImportFile(files[0]);
        });
    }

    importDialog?.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            event.preventDefault();
            requestCloseDeathImportDialog();
            return;
        }
        if (event.key !== 'Tab') return;

        var focusable = Array.from(importDialog.querySelectorAll('button:not([disabled]), input:not([disabled]), [href], [tabindex]:not([tabindex="-1"])'))
            .filter(function (element) { return !element.classList.contains('hidden') && element.offsetParent !== null; });
        if (!focusable.length) return;
        var first = focusable[0];
        var last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    importSubmit?.addEventListener('click', function () {
        var file = selectedImportFile;
        if (!file || deathImporting) return;

        var fd = new FormData();
        fd.append('file', file);
        fd.append('_token', '{{ csrf_token() }}');

        var url = '{{ route("statistic.import") }}';
        var importSucceeded = false;
        setDeathImportError('');
        setDeathImporting(true);
        fetch(url, { method: 'POST', body: fd, headers: {} })
            .then(function (res) {
                return res.text().then(function (text) {
                    try { return JSON.parse(text); } catch (e) { return { ok: false, message: text || 'Respuesta no JSON del servidor' }; }
                });
            })
            .then(function (json) {
                if (!json) {
                    setDeathImportError('No se pudo confirmar la importación. Intente nuevamente.');
                    notifyDeaths('No se pudo confirmar la importación. Intenta nuevamente.', 'error');
                    return;
                }
                if (json.ok === false) {
                    var serverMsg = json.message || (json.error_message ? json.error_message : 'Error en el servidor');
                    console.warn('Detalle de importación:', serverMsg);
                    if (importError) {
                        importError.textContent = buildDeathImportErrorMessage(serverMsg);
                        importError.classList.remove('hidden');
                    }
                    notifyDeaths(buildDeathImportErrorMessage(serverMsg), 'error', 5000);
                    if (json.errors_file) console.info('Archivo de errores:', json.errors_file);
                    return;
                }

                var total = typeof json.total !== 'undefined' ? json.total : 0;
                var imported = typeof json.imported !== 'undefined' ? json.imported : 0;
                var failed = typeof json.failed !== 'undefined' ? json.failed : 0;
                var skippedDuplicates = typeof json.skipped_duplicates !== 'undefined' ? Number(json.skipped_duplicates) : 0;
                var changedExisting = typeof json.changed_existing !== 'undefined' ? Number(json.changed_existing) : 0;

                var msg = failed > 0
                    ? 'Importación finalizada con errores'
                    : (changedExisting > 0 ? 'Importación finalizada con diferencias' : 'Importación finalizada');
                var summaryParts = [];

                if (imported > 0) {
                    summaryParts.push(imported + ' ' + pluralizeEs(imported, 'registro guardado', 'registros guardados'));
                }

                if (failed > 0) {
                    summaryParts.push(failed === 1
                        ? '1 registro no se guardó'
                        : failed + ' registros no se guardaron');
                }

                if (skippedDuplicates > 0) {
                    summaryParts.push(skippedDuplicates + ' ' + pluralizeEs(skippedDuplicates, 'folio existente omitido', 'folios existentes omitidos'));
                }

                if (changedExisting > 0) {
                    summaryParts.push(changedExisting + ' ' + pluralizeEs(changedExisting, 'folio existente con cambios', 'folios existentes con cambios'));
                }

                if (summaryParts.length === 0) {
                    summaryParts.push('No se guardaron registros');
                }

                var importSummary = summaryParts.join(' · ') + '.';
                var importId = Number(json.import_id || 0);
                var reviewAction = null;

                if (importId > 0 && failed > 0) {
                    reviewAction = {
                        label: 'Revisar errores',
                        onClick: function () {
                            window.location.href = @json(route('statistic.failed-imports-view', ['importId' => '__IMPORT_ID__']))
                                .replace('__IMPORT_ID__', String(importId));
                        }
                    };
                } else if (importId > 0 && changedExisting > 0) {
                    reviewAction = {
                        label: 'Revisar diferencias',
                        onClick: function () {
                            window.location.href = @json(route('statistic.import-differences-view', ['importId' => '__IMPORT_ID__']))
                                .replace('__IMPORT_ID__', String(importId));
                        }
                    };
                } else if ((failed > 0 || changedExisting > 0) && importId <= 0) {
                    reviewAction = {
                        label: 'Ver historial',
                        onClick: function () {
                            window.location.href = @json(route('statistic.import-history-view'));
                        }
                    };
                }

                notifyDeaths(
                    msg,
                    (failed > 0 || changedExisting > 0) ? 'warning' : 'success',
                    reviewAction ? 8000 : 5000,
                    {
                        description: importSummary,
                        ...(reviewAction ? { action: reviewAction } : {})
                    }
                );
                // Reload DataTables instead of full page reload
                if (window.deathsTable) {
                    window.deathsTable.ajax.reload();
                } else {
                    notifyDeaths('Los datos se guardaron, pero la tabla no se actualizó. Recarga la vista para ver los cambios.', 'info', 4500);
                }
                importSucceeded = true;
            })
            .catch(function (err) {
                console.error(err);
                if (importError) {
                    importError.textContent = 'No se pudo subir el archivo. Intente nuevamente.';
                    importError.classList.remove('hidden');
                }
                notifyDeaths('No se pudo subir el archivo. Intenta nuevamente.', 'error');
            })
            .finally(function () {
                setDeathImporting(false);
                if (importSucceeded) closeDeathImportDialog();
            });
    });

    // Initialize DataTables
    if (!window.jQuery || !$.fn.DataTable) {
        console.error('jQuery or DataTables not loaded');
        return;
    }

    const deathsTableStorageScope = '{{ auth()->id() }}';
    const deathsTableContextKey = `sistema-sec-tam.deaths-table-context.v1.${deathsTableStorageScope}`;
    const deathsTableRestoreIntentKey = `sistema-sec-tam.deaths-table-restore-intent.v1.${deathsTableStorageScope}`;
    const deathsTableSnapshotKey = `sistema-sec-tam.deaths-table-snapshot.v1.${deathsTableStorageScope}`;
    const deathsRestoreIntentTtl = 30 * 60 * 1000;

    function removeDeathsTableRestoreSnapshot() {
        window.clearTimeout(window.deathsTableSnapshotFallback);
        document.getElementById('deaths-table-restore-snapshot')?.remove();
        const card = document.querySelector('.statistics-table-card');
        card?.classList.remove('is-restoring-snapshot');
        card?.style.removeProperty('height');
        card?.style.removeProperty('overflow');
    }

    function saveDeathsTableRenderSnapshot() {
        const card = document.querySelector('.statistics-table-card');
        if (!card || document.getElementById('deaths-table-restore-snapshot')) return;

        try {
            const clone = card.cloneNode(true);
            clone.querySelectorAll('.users-row-menu:not(.hidden)').forEach(menu => menu.classList.add('hidden'));
            sessionStorage.setItem(deathsTableSnapshotKey, JSON.stringify({
                target: `${window.location.pathname}${window.location.search}`,
                savedAt: Date.now(),
                height: card.offsetHeight,
                html: clone.outerHTML
            }));
        } catch (error) {
            // La tabla sigue funcionando si el almacenamiento no está disponible.
        }
    }

    window.saveDeathsTableRenderSnapshot = saveDeathsTableRenderSnapshot;

    function readDeathsTableContext() {
        try {
            return JSON.parse(sessionStorage.getItem(deathsTableContextKey) || '{}');
        } catch (error) {
            return {};
        }
    }

    function shouldRestoreDeathsTableContext() {
        try {
            const intent = JSON.parse(sessionStorage.getItem(deathsTableRestoreIntentKey) || 'null');
            sessionStorage.removeItem(deathsTableRestoreIntentKey);
            const currentTarget = `${window.location.pathname}${window.location.search}`;
            const navigation = window.performance?.getEntriesByType?.('navigation')?.[0];
            const snapshot = JSON.parse(sessionStorage.getItem(deathsTableSnapshotKey) || 'null');
            const validIntent = intent
                && Number.isFinite(intent.createdAt)
                && Date.now() - intent.createdAt <= deathsRestoreIntentTtl
                && intent.target === currentTarget;
            const validSnapshot = snapshot
                && snapshot.target === currentTarget
                && Number.isFinite(snapshot.savedAt)
                && Date.now() - snapshot.savedAt <= deathsRestoreIntentTtl;

            return Boolean(validIntent || navigation?.type === 'reload'
                || (validSnapshot && navigation?.type !== 'reload'));
        } catch (error) {
            try { sessionStorage.removeItem(deathsTableRestoreIntentKey); } catch (storageError) {}
            return false;
        }
    }

    const restoreDeathsTableContext = shouldRestoreDeathsTableContext();
    const deathsTableContext = restoreDeathsTableContext ? readDeathsTableContext() : {};
    if (!restoreDeathsTableContext) {
        try { sessionStorage.removeItem(deathsTableContextKey); } catch (error) {}
    }

    // Get current URL parameters for filters
    const urlParams = new URLSearchParams(window.location.search);
    const filterData = {};
    // Normalize repeated params like selectedMonths[] into arrays and strip bracket notation
    for (const [rawKey, value] of urlParams.entries()) {
        let key = rawKey;
        if (key.endsWith('[]')) {
            key = key.slice(0, -2);
            if (!Array.isArray(filterData[key])) filterData[key] = [];
            filterData[key].push(value);
            continue;
        }
        // handle keys like selectedMonths[0]=01
        const bracketIndex = key.indexOf('[');
        if (bracketIndex !== -1) {
            key = key.substring(0, bracketIndex);
            if (!Array.isArray(filterData[key])) filterData[key] = [];
            filterData[key].push(value);
            continue;
        }
        // single value
        filterData[key] = value;
    }

    if (restoreDeathsTableContext && deathsTableContext.filters && typeof deathsTableContext.filters === 'object') {
        Object.assign(filterData, deathsTableContext.filters);
    }

    function setDeathFilterValue(target, rawKey, value) {
        if (value === null || value === undefined || value === '') return;

        let key = rawKey;
        if (key.endsWith('[]')) {
            key = key.slice(0, -2);
        }

        const bracketIndex = key.indexOf('[');
        if (bracketIndex !== -1) {
            key = key.substring(0, bracketIndex);
        }

        if (target[key] !== undefined) {
            if (!Array.isArray(target[key])) {
                target[key] = [target[key]];
            }
            target[key].push(value);
            return;
        }

        target[key] = value;
    }

    function readDeathFiltersFromForm() {
        const form = document.getElementById('filters-form');
        const data = {};
        if (!form) return data;

        const formData = new FormData(form);
        for (const [key, value] of formData.entries()) {
            setDeathFilterValue(data, key, value);
        }

        if (data.dateRange === 'all') {
            delete data.dateRange;
        }

        const dateMode = data.dateRange || 'all';
        const selectedMonths = Array.isArray(data.selectedMonths)
            ? data.selectedMonths.filter(Boolean)
            : (data.selectedMonths ? [data.selectedMonths] : []);
        const dateCriterionIsComplete = dateMode === 'years'
            ? Boolean(data.year)
            : dateMode === 'months'
                ? Boolean(data.year) && selectedMonths.length > 0
                : dateMode === 'quarter'
                    ? Boolean(data.year) && Boolean(data.quarter)
                    : dateMode === 'custom'
                        ? Boolean(data.startDate || data.endDate)
                        : false;

        if (dateMode !== 'all' && !dateCriterionIsComplete) {
            ['dateRange', 'year', 'month', 'selectedMonths', 'quarter', 'startDate', 'endDate']
                .forEach(key => delete data[key]);
        }

        return data;
    }

    function buildDeathFilterQuery(data) {
        const params = new URLSearchParams();

        Object.entries(data).forEach(([key, value]) => {
            if (Array.isArray(value)) {
                value.forEach(item => {
                    if (item !== null && item !== undefined && item !== '') {
                        params.append(key + '[]', item);
                    }
                });
                return;
            }

            if (value !== null && value !== undefined && value !== '') {
                params.set(key, value);
            }
        });

        return params;
    }

    function refreshDeathResultsFromFilterData() {
        const params = buildDeathFilterQuery(filterData);
        const nextUrl = params.toString()
            ? `${window.location.pathname}?${params.toString()}`
            : window.location.pathname;
        window.history.pushState({}, '', nextUrl);

        const csvParams = new URLSearchParams(params);
        csvParams.set('format', 'csv');
        const csvAction = document.getElementById('statistics-analysis-csv');
        if (csvAction) csvAction.href = `{{ route('statistic.export') }}?${csvParams.toString()}`;

        clearVisibleDeathSelection();
        setAnalysisCountLoading();
        window.deathsTable?.ajax.reload();
    }

    function removeFiltersFromAnalysisReturn(returnKeys) {
        if (!filterData.return_to || !returnKeys.length) return;

        const returnUrl = new URL(filterData.return_to, window.location.origin);
        [...new Set(returnKeys)].forEach(key => returnUrl.searchParams.delete(key));
        filterData.return_to = `${returnUrl.pathname}${returnUrl.search}`;

        const returnAction = document.querySelector('.statistics-analysis-context__secondary');
        if (returnAction) returnAction.href = filterData.return_to;
    }

    const statisticsDataFilterCatalogIds = {
        districts: @json(collect($districts ?? [])->mapWithKeys(fn ($district) => [(string) $district->name => (string) $district->id])->all()),
        municipalities: @json(collect($municipalities ?? [])->mapWithKeys(fn ($municipality) => [(string) $municipality->name => (string) $municipality->id])->all()),
    };

    function deathFilterValues(data, key) {
        const value = data[key];
        if (value === null || value === undefined || value === '') return [];
        return (Array.isArray(value) ? value : [value])
            .map(item => String(item).trim())
            .filter(Boolean);
    }

    function resolveDeathFilterCatalogIds(data, canonicalKey, aliasKey, catalog) {
        const canonicalValues = deathFilterValues(data, canonicalKey);
        if (canonicalValues.length) return canonicalValues;

        return deathFilterValues(data, aliasKey)
            .map(value => /^\d+$/.test(value) ? value : (catalog[value] || ''))
            .filter(Boolean);
    }

    function replaceAnalysisReturnValues(returnUrl, key, values) {
        returnUrl.searchParams.delete(key);
        [...new Set(values)].forEach(value => returnUrl.searchParams.append(key, value));
    }

    function syncAnalysisReturnFromDataFilters() {
        if (!filterData.return_to) return;

        const returnUrl = new URL(filterData.return_to, window.location.origin);
        const metric = returnUrl.searchParams.get('metric') || filterData.analysis_type || '';
        const residenceDistricts = resolveDeathFilterCatalogIds(
            filterData,
            'district_ids',
            'distrito',
            statisticsDataFilterCatalogIds.districts
        );
        const deathDistricts = resolveDeathFilterCatalogIds(
            filterData,
            'death_district_ids',
            'distritoDefuncion',
            statisticsDataFilterCatalogIds.districts
        );
        const deathLocations = deathFilterValues(filterData, 'death_location_ids').length
            ? deathFilterValues(filterData, 'death_location_ids')
            : deathFilterValues(filterData, 'lugar');

        if (metric === 'municipios') {
            replaceAnalysisReturnValues(returnUrl, 'residence_district', residenceDistricts);
            replaceAnalysisReturnValues(returnUrl, 'death_district', deathDistricts);
            replaceAnalysisReturnValues(returnUrl, 'death_location', deathLocations);
        }

        filterData.return_to = `${returnUrl.pathname}${returnUrl.search}`;
        const returnAction = document.querySelector('.statistics-analysis-context__secondary');
        if (returnAction) returnAction.href = filterData.return_to;
    }

    document.addEventListener('statistics-analysis-filter-clear', event => {
        const fields = Array.isArray(event.detail?.fields) ? event.detail.fields : [];
        const returnKeys = Array.isArray(event.detail?.return_keys) ? event.detail.return_keys : [];
        fields.forEach(key => delete filterData[key]);
        removeFiltersFromAnalysisReturn(returnKeys);

        if (event.detail?.reload !== false) refreshDeathResultsFromFilterData();
    });

    function applyDeathFiltersWithoutReload() {
        const nextFilters = readDeathFiltersFromForm();
        const tableFilterKeys = [
            'dateRange', 'year', 'month', 'selectedMonths', 'quarter', 'startDate', 'endDate',
            'distrito', 'distritoDefuncion', 'jurisdiccion', 'municipio', 'municipioDefuncion', 'lugar', 'sexo', 'edad', 'causa'
        ];

        // Remove only filters owned by this panel. Parameters inherited from the
        // chart describe the analysis scope and must survive table refinements.
        tableFilterKeys.forEach(key => delete filterData[key]);
        Object.assign(filterData, nextFilters);
        syncAnalysisReturnFromDataFilters();
        refreshDeathResultsFromFilterData();
    }

    // Setup CSRF token for AJAX requests
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    const bulkSelectionBarDeaths = document.getElementById('bulk-selection-bar-deaths');
    const tableToolbarDeaths = bulkSelectionBarDeaths?.closest('.app-table-toolbar');

    if (bulkSelectionBarDeaths && tableToolbarDeaths) {
        tableToolbarDeaths.insertAdjacentElement('afterend', bulkSelectionBarDeaths);
    }

    function deathsStateRow(kind, title, message, actionLabel = '') {
        const stateKind = kind === 'search' ? 'no-results' : kind;
        const icon = kind === 'error' ? 'fa-triangle-exclamation' : (kind === 'search' ? 'fa-magnifying-glass' : 'fa-table-list');
        const action = actionLabel
            ? `<button class="users-table-state-action" type="button" data-deaths-state-action="${kind}">${actionLabel}</button>`
            : '';
        return `<tr class="users-table-state-row users-table-state-row--${stateKind}"><td colspan="9"><div class="users-table-state users-table-state--${stateKind}" role="${kind === 'error' ? 'alert' : 'status'}"><i class="fas ${icon}" aria-hidden="true"></i><strong>${title}</strong><span>${message}</span>${action}</div></td></tr>`;
    }

    const deathsCard = document.querySelector('.statistics-table-card');
    const deathsTableBody = document.querySelector('#deaths-table tbody');
    const deathsStatus = document.getElementById('statistics-table-status');
    const deathsSearchControl = document.getElementById('dt-search-deaths')?.closest('.users-filter-search');
    const analysisRecordCount = document.getElementById('statistics-analysis-count');
    let deathsHasDrawn = false;
    let deathsRefreshTimer = null;
    let settledAnalysisCountText = analysisRecordCount?.textContent.trim() || '';
    let originRefreshSequence = 0;

    function setAnalysisCountLoading() {
        if (!analysisRecordCount) return;
        analysisRecordCount.classList.add('is-updating');
        analysisRecordCount.textContent = 'Actualizando…';
    }

    function settleAnalysisCount(total, originLabel = '') {
        if (!analysisRecordCount) return;
        if (total === null || total === undefined || total === '') {
            analysisRecordCount.textContent = settledAnalysisCountText;
            analysisRecordCount.classList.remove('is-updating');
            return;
        }
        const numericTotal = Number(total);
        if (!Number.isFinite(numericTotal)) {
            analysisRecordCount.textContent = settledAnalysisCountText;
            analysisRecordCount.classList.remove('is-updating');
            return;
        }

        const formattedTotal = new Intl.NumberFormat('es-MX').format(numericTotal);
        settledAnalysisCountText = `${formattedTotal} ${numericTotal === 1 ? 'registro' : 'registros'}`;
        analysisRecordCount.textContent = settledAnalysisCountText;
        analysisRecordCount.classList.remove('is-updating');

        if (deathsStatus && originLabel) {
            deathsStatus.textContent = `${settledAnalysisCountText} de ${originLabel}`;
        }
    }

    function setDeathsRefreshing(refreshing, message = '') {
        window.clearTimeout(deathsRefreshTimer);
        if (!deathsCard) return;
        if (!refreshing) {
            deathsCard.classList.remove('is-refreshing', 'is-search-refresh');
            deathsCard.setAttribute('aria-busy', 'false');
            deathsTableBody?.removeAttribute('inert');
            if (deathsStatus && message) deathsStatus.textContent = message;
            return;
        }
        if (!deathsHasDrawn) return;
        const isSearchRefresh = deathsSearchControl?.classList.contains('is-searching') || false;
        deathsCard.setAttribute('aria-busy', 'true');
        deathsTableBody?.setAttribute('inert', '');
        deathsRefreshTimer = window.setTimeout(function () {
            deathsCard.classList.toggle('is-search-refresh', isSearchRefresh);
            deathsCard.classList.add('is-refreshing');
            if (deathsStatus) deathsStatus.textContent = isSearchRefresh ? 'Buscando defunciones' : 'Actualizando defunciones';
        }, 150);
    }

    $('#deaths-table').on('preXhr.dt', function() {
        setDeathsRefreshing(true);
    });
    $('#deaths-table').on('draw.dt error.dt', function() {
        setDeathsRefreshing(false, 'Datos actualizados');
        deathsSearchControl?.classList.remove('is-searching');
        document.getElementById('dt-search-deaths')?.setAttribute('aria-busy', 'false');
    });

    const initialDeathsPageLength = [10, 25, 50, 100].includes(Number(deathsTableContext.pageLength))
        ? Number(deathsTableContext.pageLength)
        : 10;
    const initialDeathsPage = Number.isInteger(Number(deathsTableContext.page)) && Number(deathsTableContext.page) >= 0
        ? Number(deathsTableContext.page)
        : 0;
    const initialDeathsSearch = typeof deathsTableContext.search === 'string'
        ? deathsTableContext.search
        : '';
    const savedDeathsOrder = Array.isArray(deathsTableContext.order) && deathsTableContext.order.length
        ? deathsTableContext.order
        : [[3, 'desc']];

    function saveDeathsTableContext(api) {
        try {
            const info = api.page.info();
            sessionStorage.setItem(deathsTableContextKey, JSON.stringify({
                page: info.page,
                pageLength: info.length,
                search: api.search(),
                order: api.order(),
                filters: filterData
            }));
        } catch (error) {
            // Session storage is an enhancement; the fallback URL still works.
        }
    }

    function syncDeathsPageLengthControl(value) {
        const normalizedValue = String(value);
        const select = document.getElementById('dt-per-page-deaths');
        const label = document.getElementById('dt-per-page-deaths-label');
        const menu = document.getElementById('dt-per-page-deaths-menu');

        if (select) select.value = normalizedValue;
        if (label) label.textContent = normalizedValue;
        menu?.querySelectorAll('.users-page-size-option').forEach(option => {
            const isSelected = option.dataset.value === normalizedValue;
            option.classList.toggle('is-active', isSelected);
            option.setAttribute('aria-selected', String(isSelected));
        });
    }

    $('#dt-search-deaths').val(initialDeathsSearch);
    $('#dt-clear-deaths-btn').toggleClass('hidden', !initialDeathsSearch);
    syncDeathsPageLengthControl(initialDeathsPageLength);

    // Initialize DataTables with server-side processing
    window.deathsTable = $('#deaths-table').DataTable({
        serverSide: true,
        processing: false,
        scrollX: false,
        autoWidth: false,
        deferredRender: true,
        searching: true,  // Enable DataTables search
        lengthChange: false, // Disable DataTables length (use custom)
        dom: 't', // Only show table
        displayStart: initialDeathsPage * initialDeathsPageLength,
        search: { search: initialDeathsSearch },
        ajax: {
            url: '{{ route('statistic.datatable') }}',
            type: 'POST',
            data: function(d) {
                // Include filter parameters from URL/form
                return $.extend({}, d, filterData);
            },
            error: function(xhr, error, thrown) {
                console.error('DataTables AJAX error:', error, thrown);
                removeDeathsTableRestoreSnapshot();
                settleAnalysisCount(null);
                setDeathsRefreshing(false, 'No se pudieron cargar los datos');
                deathsSearchControl?.classList.remove('is-searching');
                document.getElementById('dt-search-deaths')?.setAttribute('aria-busy', 'false');
                $('#deaths-table tbody').html(deathsStateRow('error', 'No se pudieron cargar los datos', 'Verifique su conexión e intente nuevamente.', 'Reintentar'));
                notifyDeaths('No se pudieron cargar las defunciones. Intenta nuevamente.', 'error');
            }
        },
        columns: [
            { data: 'id', name: 'id', orderable: false, searchable: false, width: '2.4rem', className: 'dt-checkbox-cell', render: function(data, type, row) { return '<label class="users-checkbox-hitbox"><input class="row-check" data-id="'+data+'" type="checkbox" aria-label="Seleccionar defunción '+data+'" /></label>'; } },
            { data: 'gov_folio', name: 'gov_folio', type: 'string', className: 'statistics-folio-cell', render: function(data) { return `<span class="statistics-folio">${escapeDeathCell(data || '—')}</span>`; } },
            { data: null, name: 'name', orderable: false, render: function(data, type, row) {
                const fullName = [row.name, row.first_last_name, row.second_last_name].filter(Boolean).join(' ') || 'Sin nombre';
                const details = [row.age_display, row.sex].filter(Boolean).join(' · ') || 'Sin datos demográficos';
                return `<div class="statistics-person"><strong title="${escapeDeathCell(fullName)}">${escapeDeathCell(fullName)}</strong><span>${escapeDeathCell(details)}</span></div>`;
            } },
            { data: 'death_date', name: 'death_date' },
            { data: null, name: 'residence_municipality_id', orderable: false, render: function(data, type, row) {
                return renderDeathLocation(
                    row.residence_municipality,
                    row.district,
                    row.residence_municipality_external,
                    row.residence_district_external
                );
            } },
            { data: null, name: 'death_municipality_id', orderable: false, render: function(data, type, row) {
                return renderDeathLocation(
                    row.death_municipality,
                    row.death_district,
                    row.death_municipality_external,
                    row.death_district_external
                );
            } },
            { data: 'death_location', name: 'death_location_id', orderable: false },
            { data: null, name: 'death_cause_id', orderable: false, render: function(data, type, row) {
                return renderDeathCauseCell(row);
            } },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, width: '2.75rem', className: 'dt-actions-cell' }
        ],
        columnDefs: [
            { targets: [0], className: 'app-cell-check app-cell-nowrap' },
            { targets: [1, 3, 8], className: 'app-cell-nowrap' },
            { targets: [1], className: 'app-cell-wrap app-cell-strong' },
            { targets: [2, 4, 5, 6, 7], className: 'app-cell-wrap' }
        ],
        pageLength: initialDeathsPageLength,
        order: savedDeathsOrder,
        language: {
            emptyTable: '<div class="users-table-state users-table-state--empty" role="status"><i class="fas fa-table-list" aria-hidden="true"></i><strong>Aún no hay defunciones registradas</strong><span>Importe un archivo o registre una defunción para comenzar.</span></div>',
            loadingRecords: '<div class="users-table-skeleton" role="status" aria-label="Cargando defunciones"><span class="sr-only">Cargando defunciones</span><div></div><div></div><div></div><div></div><div></div></div>',
            processing: 'Procesando...',
            zeroRecords: '<div class="users-table-state users-table-state--no-results" role="status"><i class="fas fa-search" aria-hidden="true"></i><strong>No encontramos resultados</strong><span>Prueba con otra búsqueda o elimina los filtros aplicados.</span><button class="users-table-state-action" type="button" data-deaths-state-action="search">Limpiar búsqueda y filtros</button></div>'
        },
        drawCallback: function(settings) {
            if (typeof closeDeathActionMenus === 'function') closeDeathActionMenus();
            if (typeof closeDeathCausePopover === 'function') closeDeathCausePopover();
            const tableInfo = this.api().page.info();
            if (tableInfo.recordsDisplay === 0) {
                const stateRow = document.querySelector('#deaths-table tbody tr');
                const stateKind = tableInfo.recordsTotal === 0 ? 'empty' : 'no-results';
                stateRow?.classList.add('users-table-state-row', `users-table-state-row--${stateKind}`);
            }
            deathsHasDrawn = true;
            setDeathsRefreshing(false, 'Tabla actualizada');
            syncStatisticsOriginOptions(settings.json?.originOptions, settings.json?.originTotal);
            settleAnalysisCount(tableInfo.recordsDisplay);
            updateCustomInfoDeaths(this.api());
            updateCustomPaginationDeaths(this.api());
            saveDeathsTableContext(this.api());
            window.requestAnimationFrame(() => {
                removeDeathsTableRestoreSnapshot();
                saveDeathsTableRenderSnapshot();
            });
            // Ensure bulk-delete visibility is refreshed after each draw
            try { toggleBulkDeleteButton(); } catch (e) { console.error('toggleBulkDeleteButton error', e); }
            // Uncheck header select-all when page changes (to avoid stale state)
            try { $('#select-all-deaths').prop('checked', false).prop('indeterminate', false); } catch (e) {}
        }
    });

    const statisticsOriginFilter = document.getElementById('statistics-origin-filter');

    function bindStatisticsOriginMenu(instance) {
        if (!instance || instance.__statisticsToolbarMenuBound) return;

        instance.__statisticsToolbarMenuBound = true;
        instance.on('dropdown_open', () => {
            document.dispatchEvent(new CustomEvent('statistics-toolbar-menu-open', {
                detail: { source: 'origin' },
            }));
        });
    }

    let originMetadata = new Map();

    function initializeStatisticsOriginSelect() {
        if (!statisticsOriginFilter) return false;
        if (statisticsOriginFilter.tomselect) {
            bindStatisticsOriginMenu(statisticsOriginFilter.tomselect);
            return true;
        }
        if (!window.AppFilterSelect) return false;
        const originIsSearchable = statisticsOriginFilter.options.length > 8;
        originMetadata = new Map(Array.from(statisticsOriginFilter.options).map((option) => [
            option.value,
            {
                records: option.dataset.records || '',
                shortLabel: option.dataset.shortLabel || option.text,
            },
        ]));

        const instance = window.AppFilterSelect.init(statisticsOriginFilter, {
            searchable: originIsSearchable,
            plugins: originIsSearchable ? { dropdown_input: {} } : {},
            allowEmptyOption: true,
            maxOptions: 200,
            render: {
                item: (data, escape) => `
                    <div class="statistics-origin-select__item">
                        <i class="fas fa-file-import" aria-hidden="true"></i>
                        <span>Origen:</span>
                        <strong>${escape(originMetadata.get(String(data.value))?.shortLabel || data.text)}</strong>
                        <b>${escape(originMetadata.get(String(data.value))?.records || '')}</b>
                    </div>`,
                option: (data, escape) => `
                    <div class="statistics-origin-select__option">
                        <span title="${escape(data.text)}">${escape(data.text)}</span>
                        <strong>${escape(originMetadata.get(String(data.value))?.records || '')}</strong>
                    </div>`,
            },
        });

        instance?.wrapper.classList.add('statistics-origin-tom-select');
        bindStatisticsOriginMenu(instance);
        return Boolean(instance);
    }

    function syncStatisticsOriginOptions(options, total) {
        if (!statisticsOriginFilter || !Array.isArray(options)) return;

        const formatter = new Intl.NumberFormat('es-MX');
        const nextMetadata = new Map();
        const normalizedOptions = options.map(origin => {
            const value = String(origin.value || '');
            const records = Number(origin.records || 0);
            const label = String(origin.label || 'Origen');
            const metadata = {
                records: formatter.format(records),
                shortLabel: label,
                text: label,
            };
            nextMetadata.set(value, metadata);
            return { value, text: label, ...metadata };
        });

        // Keep known origins visible with zero so a temporary combination of
        // filters does not make options jump in and out of the control.
        originMetadata.forEach((metadata, value) => {
            if (!value || nextMetadata.has(value)) return;
            const zeroMetadata = { ...metadata, records: '0' };
            nextMetadata.set(value, zeroMetadata);
            normalizedOptions.push({ value, text: metadata.text || metadata.shortLabel, ...zeroMetadata });
        });

        const totalRecords = Number.isFinite(Number(total)) ? Number(total) : 0;
        const allMetadata = {
            records: formatter.format(totalRecords),
            shortLabel: 'Todos',
            text: 'Todos los orígenes',
        };
        nextMetadata.set('', allMetadata);
        originMetadata = nextMetadata;

        const instance = statisticsOriginFilter.tomselect;
        if (!instance) {
            Array.from(statisticsOriginFilter.options).forEach(option => {
                const metadata = originMetadata.get(option.value);
                if (metadata) option.dataset.records = metadata.records;
            });
            return;
        }

        const selectedValue = String(instance.getValue() || '');
        instance.clearOptions();
        instance.addOption([
            { value: '', text: allMetadata.text, ...allMetadata },
            ...normalizedOptions,
        ]);
        instance.refreshOptions(false);
        instance.setValue(originMetadata.has(selectedValue) ? selectedValue : '', true);
        instance.refreshItems();
    }

    if (!initializeStatisticsOriginSelect()) {
        window.addEventListener('app-filter-select:ready', initializeStatisticsOriginSelect, { once: true });
        let originSelectAttempts = 0;
        const originSelectTimer = window.setInterval(() => {
            originSelectAttempts += 1;
            if (initializeStatisticsOriginSelect() || originSelectAttempts >= 40) {
                window.clearInterval(originSelectTimer);
            }
        }, 100);
    }

    document.addEventListener('statistics-toolbar-menu-open', event => {
        if (event.detail?.source !== 'origin') {
            statisticsOriginFilter?.tomselect?.close();
        }
    });

    statisticsOriginFilter?.addEventListener('change', function() {
        const refreshSequence = ++originRefreshSequence;
        const selectedOption = this.options[this.selectedIndex];
        const selectedOriginLabel = selectedOption?.dataset.shortLabel || selectedOption?.text?.trim() || 'origen seleccionado';

        if (this.value) filterData.origin = this.value;
        else delete filterData.origin;

        const params = buildDeathFilterQuery(filterData);
        const nextUrl = params.toString()
            ? `${window.location.pathname}?${params.toString()}`
            : window.location.pathname;
        window.history.replaceState({}, '', nextUrl);

        const csvParams = new URLSearchParams(params);
        csvParams.set('format', 'csv');
        const csvAction = document.getElementById('statistics-analysis-csv');
        if (csvAction) csvAction.href = `{{ route('statistic.export') }}?${csvParams.toString()}`;

        clearVisibleDeathSelection();
        setAnalysisCountLoading();
        window.deathsTable.ajax.reload(function(json) {
            if (refreshSequence !== originRefreshSequence) return;
            settleAnalysisCount(json?.recordsFiltered, selectedOriginLabel);
        });
    });

    // Ensure button state is correct after initialization
    try { toggleBulkDeleteButton(); } catch (e) {}

    // Match the pilot: typing prepares the query; Enter executes it.
    $('#dt-search-deaths').on('input', function() {
        $('#dt-clear-deaths-btn').toggleClass('hidden', !this.value.trim());
    }).on('keydown', function(e) {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const query = this.value.trim();
        if (window.deathsTable.search() === query) return;
        deathsSearchControl?.classList.add('is-searching');
        this.setAttribute('aria-busy', 'true');
        window.deathsTable.search(query).draw();
    });

    $('#deaths-table tbody').on('click', '[data-deaths-state-action]', function() {
        if (this.dataset.deathsStateAction === 'error') {
            deathsHasDrawn = false;
            window.deathsTable.ajax.reload();
            return;
        }
        $('#dt-search-deaths').val('');
        $('#dt-clear-deaths-btn').addClass('hidden');
        window.deathsTable.search('');
        document.getElementById('limpiarFiltros')?.click();
    });

    var deathCausePopoverController = null;

    function initializeDeathCausePopover() {
        if (deathCausePopoverController) return deathCausePopoverController;

        deathCausePopoverController = window.AppDataTable?.initRowActions({
            table: document.getElementById('deaths-table'),
            triggerSelector: '.statistics-cause-toggle',
            actionsSelector: '.statistics-cause',
            menuSelector: '.statistics-cause-popover',
            spacing: 8,
            horizontalAlign: 'start',
        }) || null;

        return deathCausePopoverController;
    }

    if (!initializeDeathCausePopover()) {
        window.addEventListener('app:data-table-ready', initializeDeathCausePopover, { once: true });
    }

    function closeDeathCausePopover() {
        deathCausePopoverController?.close();
    }

    var deathRowActionsController = null;

    function initializeDeathRowActions() {
        if (deathRowActionsController) return deathRowActionsController;

        deathRowActionsController = window.AppDataTable?.initRowActions({
            table: document.getElementById('deaths-table'),
        }) || null;

        return deathRowActionsController;
    }

    if (!initializeDeathRowActions()) {
        window.addEventListener('app:data-table-ready', initializeDeathRowActions, { once: true });
    }

    function closeDeathActionMenus() {
        deathRowActionsController?.close();
    }

    // Checkbox selection: select-all for visible page
    $('#select-all-deaths').on('change', function() {
        const checked = $(this).is(':checked');
        $('#deaths-table tbody .row-check').prop('checked', checked);
        toggleBulkDeleteButton();
    });

    // Delegate click for row checkboxes (as they are rendered by DataTables)
    $('#deaths-table tbody').on('change', '.row-check', function() {
        // If any checkbox unchecked, uncheck select-all header
        if (!$(this).is(':checked')) {
            $('#select-all-deaths').prop('checked', false).prop('indeterminate', false);
        }
        toggleBulkDeleteButton();
    });

    function toggleBulkDeleteButton() {
        const visibleChecks = $('#deaths-table tbody .row-check');
        const checkedCount = visibleChecks.filter(':checked').length;
        const any = checkedCount > 0;
        const allSelected = visibleChecks.length > 0 && checkedCount === visibleChecks.length;
        const selectAll = $('#select-all-deaths');

        visibleChecks.each(function() {
            const isSelected = this.checked;
            $(this).closest('tr')
                .toggleClass('is-selected', isSelected)
                .attr('aria-selected', isSelected ? 'true' : 'false');
        });

        selectAll.prop('checked', allSelected);
        selectAll.prop('indeterminate', any && !allSelected);

        if (any) {
            $('#bulk-selection-bar-deaths').removeClass('hidden').addClass('flex');
            $('#clear-selected-deaths').removeClass('hidden');
            $('#bulk-selected-count-deaths')
                .text(checkedCount + ' seleccionada' + (checkedCount === 1 ? '' : 's'));
            $('#bulk-delete-deaths').css('display', 'flex');
        } else {
            $('#bulk-selection-bar-deaths').addClass('hidden').removeClass('flex');
            $('#clear-selected-deaths').addClass('hidden');
            $('#bulk-selected-count-deaths').text('');
            $('#bulk-delete-deaths').css('display', 'none');
        }
    }

    function clearVisibleDeathSelection() {
        $('#deaths-table tbody .row-check').prop('checked', false);
        $('#select-all-deaths').prop('checked', false).prop('indeterminate', false);
        toggleBulkDeleteButton();
    }

    $('#clear-selected-deaths').on('click', function() {
        clearVisibleDeathSelection();
    });

    function reloadDeathsAfterDeletion() {
        window.deathsTable.ajax.reload(function(json) {
            const pageInfo = window.deathsTable.page.info();
            const currentPageIsEmpty = Array.isArray(json?.data) && json.data.length === 0;

            // A filtered result may legitimately become empty. Only step back when
            // deleting the final row from a later, otherwise populated page.
            if (currentPageIsEmpty && pageInfo.page > 0 && pageInfo.recordsDisplay > 0) {
                window.deathsTable.page('previous').draw('page');
            }
        }, false);
    }

    $('body')
        .off('submit.deathsDelete', '.js-delete-death-form')
        .on('submit.deathsDelete', '.js-delete-death-form', async function(event) {
            event.preventDefault();
            event.stopPropagation();

            const form = this;
            const confirmed = await window.confirmDeleteDialog({
                title: form.dataset.confirmTitle || 'Eliminar registro',
                subject: form.dataset.confirmSubject || 'este registro',
                description: form.dataset.confirmDescription || 'El registro dejará de estar disponible de forma permanente.'
            });

            if (!confirmed) return;

            $.ajax({
                url: form.action,
                method: 'POST',
                data: $(form).serialize(),
                success: function(res) {
                    if (!res || res.ok !== true) {
                        notifyDeaths(res?.message || 'No se pudo eliminar el registro. Inténtalo nuevamente.', 'error');
                        return;
                    }

                    notifyDeaths(res.message || 'El registro de defunción se eliminó correctamente.', 'success');
                    clearVisibleDeathSelection();
                    reloadDeathsAfterDeletion();
                },
                error: function(xhr) {
                    console.error(xhr);
                    notifyDeaths(
                        xhr.responseJSON?.message || 'No se pudo eliminar el registro. Inténtalo nuevamente.',
                        'error',
                        4500
                    );
                }
            });
        });

    // Bulk delete action
    $('#bulk-delete-deaths').on('click', async function() {
        const ids = [];
        $('#deaths-table tbody .row-check:checked').each(function() {
            const id = $(this).data('id');
            if (id) ids.push(id);
        });
        if (!ids.length) {
            notifyDeaths('Selecciona al menos un registro.', 'warning');
            return;
        }

        const confirmed = await window.confirmDeleteDialog({
            title: 'Eliminar registros',
            subject: ids.length + ' registro' + (ids.length === 1 ? '' : 's'),
            description: 'Los registros seleccionados dejarán de estar disponibles de forma permanente.'
        });

        if (!confirmed) return;

        $.ajax({
            url: '{{ route('statistic.massDelete') }}',
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            data: { ids: ids },
            success: function(res) {
                if (res && res.ok) {
                    const deletedRecords = Number(res.deleted || 0);
                    notifyDeaths(
                        deletedRecords === 1
                            ? 'Se eliminó 1 registro.'
                            : `Se eliminaron ${deletedRecords} registros.`,
                        'success'
                    );
                    reloadDeathsAfterDeletion();
                    // reset header checkbox
                    clearVisibleDeathSelection();
                } else {
                    notifyDeaths('No se pudieron eliminar los registros. Inténtalo nuevamente.', 'error');
                    console.error(res);
                }
            },
            error: function(xhr) {
                console.error(xhr);
                const msg = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'No se pudieron eliminar los registros. Intenta nuevamente.';
                notifyDeaths(msg, 'error', 4500);
            }
        });
    });

    $('#dt-clear-deaths-btn').on('click', function() {
        $('#dt-search-deaths').val('');
        window.AppDataTable?.focusSearch(document.getElementById('dt-search-deaths'));
        deathsSearchControl?.classList.add('is-searching');
        document.getElementById('dt-search-deaths')?.setAttribute('aria-busy', 'true');
        window.deathsTable.search('').draw();
        $(this).addClass('hidden');
    });

    // Custom per-page change
    $('#dt-per-page-deaths').on('change', function() {
        window.deathsTable.page.len(parseInt(this.value)).draw();
    });

    // Function to update custom info text
    function updateCustomInfoDeaths(api) {
        const info = api.page.info();
        const start = info.recordsDisplay === 0 ? 0 : info.start + 1;
        const end = info.end;
        const filteredTotal = info.recordsDisplay; // number of records after filtering
        const totalAll = info.recordsTotal; // total records without filtering
        let text = `Mostrando <span class="font-semibold text-gray-900">${start}-${end}</span> de <span class="font-semibold text-gray-900">${filteredTotal}</span>`;
        if (filteredTotal !== totalAll) {
            text += ` <span class="text-sm text-gray-500">(de ${totalAll} totales)</span>`;
        }
        $('#dt-info').removeClass('is-loading').html(text);
    }

    // Function to build custom pagination
    function updateCustomPaginationDeaths(api) {
        const info = api.page.info();
        const current = info.page + 1;
        const pages = info.pages;
        const pageButton = function(page) {
            return page === current
                ? `<span class="fb-page-btn fb-page-num fb-page-active" aria-current="page">${page}</span>`
                : `<a href="#" data-page="${page - 1}" class="dt-page-link-deaths fb-page-btn fb-page-num">${page}</a>`;
        };
        const ellipsis = () => '<span class="fb-page-btn fb-page-num fb-page-ellipsis">...</span>';
        let html = '<div class="fb-pagination" role="navigation" aria-label="Paginación de defunciones">';

        html += current === 1 || pages === 0
            ? '<span class="fb-page-btn fb-page-first fb-page-disabled">Anterior</span>'
            : `<a href="#" data-page="${current - 2}" class="dt-page-link-deaths fb-page-btn fb-page-first">Anterior</a>`;

        const compactMobilePagination = window.matchMedia('(max-width: 639px)').matches;

        if (compactMobilePagination && pages > 5) {
            if (current <= 3) {
                for (let page = 1; page <= 3; page++) html += pageButton(page);
                html += ellipsis() + pageButton(pages);
            } else if (current >= pages - 2) {
                html += pageButton(1) + ellipsis();
                for (let page = pages - 2; page <= pages; page++) html += pageButton(page);
            } else {
                html += pageButton(1) + ellipsis();
                html += pageButton(current);
                html += ellipsis() + pageButton(pages);
            }
        } else if (pages <= 5) {
            for (let page = 1; page <= pages; page++) html += pageButton(page);
        } else if (current <= 3) {
            for (let page = 1; page <= 5; page++) html += pageButton(page);
            html += ellipsis() + pageButton(pages);
        } else if (current >= pages - 2) {
            html += pageButton(1) + ellipsis();
            for (let page = pages - 4; page <= pages; page++) html += pageButton(page);
        } else {
            html += pageButton(1) + ellipsis();
            for (let page = current - 1; page <= current + 1; page++) html += pageButton(page);
            html += ellipsis() + pageButton(pages);
        }

        html += current === pages || pages === 0
            ? '<span class="fb-page-btn fb-page-last fb-page-disabled">Siguiente</span>'
            : `<a href="#" data-page="${current}" class="dt-page-link-deaths fb-page-btn fb-page-last">Siguiente</a>`;
        html += '</div>';
        $('#dt-pagination').html(html);

        // Attach click handlers to pagination links
        $('#dt-pagination').find('a.fb-page-btn').on('click', function(e) {
            e.preventDefault();
            window.deathsTable.page(parseInt($(this).data('page'))).draw('page');
        });
    }

    // Apply filters without refreshing the full page.
    $('#filters-form').on('submit', function(e) {
        e.preventDefault();

        const dateRange = document.getElementById('dateRange')?.value;
        const year = document.getElementById('year')?.value?.trim();
        const startDate = document.getElementById('startDate')?.value;
        const endDate = document.getElementById('endDate')?.value;
        const selectedMonths = document.querySelectorAll('input[name="selectedMonths[]"]:checked');
        const quarter = document.getElementById('quarter')?.value;
        const filterError = document.getElementById('statistics-filter-error');

        if (filterError) {
            filterError.textContent = '';
            filterError.classList.add('hidden');
        }

        const hasSelectedMonths = selectedMonths.length > 0;
        const hasSelectedQuarter = Boolean(quarter);
        const currentYear = {{ now()->year }};
        const currentMonth = {{ now()->month }};
        const yearInput = document.getElementById('year');
        const quarterInput = document.getElementById('quarter');

        [yearInput, quarterInput, ...document.querySelectorAll('input[name="selectedMonths[]"]')]
            .forEach(control => control?.removeAttribute('aria-invalid'));

        const rejectDateFilter = (control, message) => {
            control?.setAttribute('aria-invalid', 'true');
            if (filterError) {
                filterError.textContent = message;
                filterError.dataset.errorSource = 'date-period';
                filterError.classList.remove('hidden');
            }
            if (control?.tomselect) control.tomselect.focus();
            else control?.focus();
            notifyDeaths(message, 'warning');
        };

        const parseFilterYears = value => {
            if (!/^\s*\d{4}(?:\s*-\s*\d{4})?(?:\s*,\s*\d{4}(?:\s*-\s*\d{4})?)*\s*$/.test(value)) {
                return null;
            }

            const years = [];
            for (const part of value.trim().split(/\s*,\s*/)) {
                const limits = part.split(/\s*-\s*/).map(Number);
                const first = limits[0];
                const last = limits[1] ?? first;
                if (first < 1950 || last > currentYear || first > last) return null;
                for (let value = first; value <= last; value += 1) years.push(value);
            }

            return [...new Set(years)];
        };

        if (['years', 'months', 'quarter'].includes(dateRange)) {
            if (!year) {
                rejectDateFilter(yearInput, 'Indique el año o periodo que desea consultar.');
                return;
            }

            const years = parseFilterYears(year);
            if (!years) {
                rejectDateFilter(
                    yearInput,
                    `Use años entre 1950 y ${currentYear}; puede separarlos por comas o indicar un periodo en orden ascendente.`
                );
                return;
            }

            if (dateRange === 'months') {
                if (!hasSelectedMonths) {
                    rejectDateFilter(document.querySelector('.statistics-month-options input'), 'Seleccione al menos un mes.');
                    return;
                }

                const hasFutureMonth = years.includes(currentYear)
                    && Array.from(selectedMonths).some(input => Number(input.value) > currentMonth);
                if (hasFutureMonth) {
                    const futureMonth = Array.from(selectedMonths).find(input => Number(input.value) > currentMonth);
                    rejectDateFilter(futureMonth, 'No puede seleccionar un mes futuro del año actual.');
                    return;
                }
            }

            if (dateRange === 'quarter') {
                if (!hasSelectedQuarter) {
                    rejectDateFilter(quarterInput, 'Seleccione un trimestre.');
                    return;
                }

                const quarterStartMonth = ((Number(quarter) - 1) * 3) + 1;
                if (years.includes(currentYear) && quarterStartMonth > currentMonth) {
                    rejectDateFilter(quarterInput, 'No puede seleccionar un trimestre futuro del año actual.');
                    return;
                }
            }
        }

        applyDeathFiltersWithoutReload();
        this.dispatchEvent(new CustomEvent('statistics:filters-applied'));
    });
});
</script>
@endpush

 
