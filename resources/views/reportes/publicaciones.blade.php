@extends('layouts.principal')
@section('title', 'Reportes')
@section('content')

    @include('components.header-admin')
    @include('components.nav-reportes')

    @php
        $activeFilterCount = collect(['status', 'district_id', 'date_filter'])->filter(fn ($key) => request()->filled($key))->count()
            + (request('order_by', 'updated_at:desc') !== 'updated_at:desc' ? 1 : 0);
        $hasActiveCriteria = request()->filled('q') || $activeFilterCount > 0 || request('tipo', 'todos') !== 'todos';
        $districtLabel = optional($districts->firstWhere('id', request('district_id')))->display_name;
    @endphp

    <main class="users-management-page reports-publications-page px-4 lg:pl-10 pt-5 lg:pt-7 pb-8 lg:pb-10">
        <x-ui.page-header
            class="reports-publications-header"
            title="Centro de control"
            description="Monitoree y administre los reportes registrados en el sistema."
        />

        <x-ui.data-table.panel id="reportes-publicaciones-panel" class="users-table-card reports-table-card" label="Listado de reportes">
            <nav class="reports-type-tabs" aria-label="Tipos de reporte">
                @foreach([
                    'todos' => 'Todos',
                    'seguridad_vial' => 'Seguridad vial',
                    'observatorio' => 'Observatorio',
                    'alcoholimetria' => 'Alcoholimetría',
                    'grupos-vulnerables' => 'Grupos vulnerables',
                ] as $typeValue => $typeLabel)
                    <button type="button"
                            data-tipo="{{ $typeValue }}"
                            class="tab-filter {{ request('tipo', 'todos') === $typeValue ? 'is-active' : '' }}"
                            aria-pressed="{{ request('tipo', 'todos') === $typeValue ? 'true' : 'false' }}">
                        {{ $typeLabel }}
                    </button>
                @endforeach
            </nav>

            <x-ui.data-table.toolbar>
                <form id="reports-filter-form" method="GET" action="{{ route('reportes.index') }}" class="users-filter-form">
                    <input type="hidden" name="tipo" id="filter-tipo-input" value="{{ request('tipo', 'todos') }}">

                    <div class="users-filter-topbar">
                    <div class="users-filter-popover-wrap">
                        <x-filtros.boton
                            id="reports-filter-toggle"
                            controls="reports-filter-panel"
                            :count="$activeFilterCount"
                            count-id="reports-filter-count"
                            class="app-standard-filter-toggle"
                        />

                        <x-filtros.panel
                            id="reports-filter-panel"
                            title-id="reports-filter-title"
                            :clear-href="route('reportes.index', array_filter(['tipo' => request('tipo', 'todos'), 'q' => request('q'), 'per_page' => request('per_page')]))"
                            cancel-id="reports-filter-cancel"
                            apply-type="submit"
                            class="app-standard-filter-panel"
                        >
                            <x-slot:beforeBody>
                            <div class="reports-filter-native-controls" aria-hidden="true">
                                <select name="status" tabindex="-1">
                                    @foreach(['' => 'Todos', 'pendiente' => 'Pendiente', 'aprobado' => 'Aprobado', 'rechazado' => 'Rechazado'] as $value => $label)
                                        <option value="{{ $value }}" {{ request('status') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <select name="date_filter" tabindex="-1">
                                    @foreach(['' => 'Todas las fechas', 'hoy' => 'Hoy', 'semana' => 'Esta semana', 'mes' => 'Este mes', '3meses' => 'Últimos 3 meses', 'anio' => 'Este año'] as $value => $label)
                                        <option value="{{ $value }}" {{ request('date_filter') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <select name="order_by" tabindex="-1">
                                    @foreach(['updated_at:desc' => 'Última actualización', 'created_at:desc' => 'Creación, recientes', 'created_at:asc' => 'Creación, antiguos', 'titulo:asc' => 'Título, A-Z', 'titulo:desc' => 'Título, Z-A', 'usuario:asc' => 'Usuario, A-Z', 'usuario:desc' => 'Usuario, Z-A'] as $value => $label)
                                        <option value="{{ $value }}" {{ request('order_by', 'updated_at:desc') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            </x-slot:beforeBody>

                                @foreach([
                                    'status' => ['label' => 'Estado', 'value' => request('status', ''), 'options' => ['' => 'Todos', 'pendiente' => 'Pendiente', 'aprobado' => 'Aprobado', 'rechazado' => 'Rechazado']],
                                    'date_filter' => ['label' => 'Periodo', 'value' => request('date_filter', ''), 'options' => ['' => 'Todas las fechas', 'hoy' => 'Hoy', 'semana' => 'Esta semana', 'mes' => 'Este mes', '3meses' => 'Últimos 3 meses', 'anio' => 'Este año']],
                                ] as $target => $filter)
                                    <div class="users-filter-section {{ $filter['value'] !== '' ? 'is-open' : '' }}" data-reports-filter-section data-filter-section="{{ $target }}">
                                        <button type="button" class="users-filter-section-toggle" data-reports-filter-section-toggle data-filter-section-toggle>
                                            <i class="fas {{ $filter['value'] !== '' ? 'fa-chevron-down' : 'fa-chevron-right' }}" aria-hidden="true"></i>
                                            <span>{{ $filter['label'] }}</span>
                                        </button>
                                        <div class="users-filter-section-content">
                                            <div class="users-filter-options">
                                                @foreach($filter['options'] as $value => $label)
                                                    <button type="button" class="users-filter-option {{ $loop->first ? 'users-filter-option--all' : '' }}" data-reports-filter-target="{{ $target }}" data-reports-filter-value="{{ $value }}" data-filter-target="{{ $target }}" data-filter-value="{{ $value }}">
                                                        <span class="users-filter-check"><i class="fas fa-check" aria-hidden="true"></i></span>
                                                        <span>{{ $label }}</span>
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endforeach

                                <div class="users-filter-section {{ request()->filled('district_id') ? 'is-open' : '' }}" data-reports-filter-section data-filter-section="district">
                                    <button type="button" class="users-filter-section-toggle" data-reports-filter-section-toggle data-filter-section-toggle>
                                        <i class="fas {{ request()->filled('district_id') ? 'fa-chevron-down' : 'fa-chevron-right' }}" aria-hidden="true"></i>
                                        <span>Distrito</span>
                                    </button>
                                    <div class="users-filter-section-content">
                                        <x-filtros.select id="district_id" name="district_id" placeholder="Todos">
                                            <option value="">Todos</option>
                                            @foreach($districts as $district)
                                                <option value="{{ $district->id }}" {{ (string) request('district_id') === (string) $district->id ? 'selected' : '' }}>{{ $district->display_name }}</option>
                                            @endforeach
                                        </x-filtros.select>
                                    </div>
                                </div>

                                <div class="users-filter-section {{ request('order_by', 'updated_at:desc') !== 'updated_at:desc' ? 'is-open' : '' }}" data-reports-filter-section data-filter-section="order">
                                    <button type="button" class="users-filter-section-toggle" data-reports-filter-section-toggle data-filter-section-toggle>
                                        <i class="fas {{ request('order_by', 'updated_at:desc') !== 'updated_at:desc' ? 'fa-chevron-down' : 'fa-chevron-right' }}" aria-hidden="true"></i>
                                        <span>Orden</span>
                                    </button>
                                    <div class="users-filter-section-content">
                                        <div class="users-filter-options">
                                            @foreach(['updated_at:desc' => 'Última actualización', 'created_at:desc' => 'Creación, recientes', 'created_at:asc' => 'Creación, antiguos', 'titulo:asc' => 'Título, A-Z', 'titulo:desc' => 'Título, Z-A', 'usuario:asc' => 'Usuario, A-Z', 'usuario:desc' => 'Usuario, Z-A'] as $value => $label)
                                                <button type="button" class="users-filter-option {{ $loop->first ? 'users-filter-option--all' : '' }}" data-reports-filter-target="order_by" data-reports-filter-value="{{ $value }}" data-filter-target="order_by" data-filter-value="{{ $value }}">
                                                    <span class="users-filter-check"><i class="fas fa-check" aria-hidden="true"></i></span>
                                                    <span>{{ $label }}</span>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                        </x-filtros.panel>
                    </div>

                    @if($publications->isNotEmpty())
                    <div class="reports-toolbar-selection">
                        <label class="reports-select-page-control reports-select-page-control--toolbar" for="select-all-reports">
                            <input id="select-all-reports" type="checkbox" aria-label="Seleccionar todos los reportes visibles">
                            <span>Seleccionar página</span>
                        </label>
                    </div>
                    @endif

                    <x-ui.data-table.search
                        id="search"
                        clear-id="clear-reports-search"
                        name="q"
                        :value="request('q')"
                        placeholder="Buscar por título o autor..."
                        label="Buscar reportes"
                        :clear-visible="request()->filled('q')"
                    />

                    <x-ui.data-table.page-size
                        id="per-page-reports"
                        button-id="per-page-reports-button"
                        label-id="per-page-reports-label"
                        menu-id="per-page-reports-menu"
                        name="per_page"
                        :options="[12, 24, 48]"
                        :selected="(int) request('per_page', 12)"
                    />
                    </div>

                    @if($activeFilterCount > 0)
                    <div class="ui-data-table__filter-chips users-filter-chips" aria-label="Filtros activos" aria-live="polite">
                        @if(request()->filled('status'))
                            <span class="users-filter-chip">
                                <button type="button" class="users-filter-chip-label" data-open-filter-section="status" data-focus-filter="status" aria-label="Editar filtro Estado">Estado: {{ ucfirst(request('status')) }}</button>
                                <button type="button" class="users-filter-chip-remove" data-clear-report-filter-url="{{ route('reportes.index', request()->except(['status', 'page'])) }}" aria-label="Quitar filtro Estado"><i class="fas fa-times" aria-hidden="true"></i></button>
                            </span>
                        @endif
                        @if(request()->filled('district_id'))
                            <span class="users-filter-chip">
                                <button type="button" class="users-filter-chip-label" data-open-filter-section="district" data-focus-filter="district_id" aria-label="Editar filtro Distrito">Distrito: {{ $districtLabel ?? 'Seleccionado' }}</button>
                                <button type="button" class="users-filter-chip-remove" data-clear-report-filter-url="{{ route('reportes.index', request()->except(['district_id', 'page'])) }}" aria-label="Quitar filtro Distrito"><i class="fas fa-times" aria-hidden="true"></i></button>
                            </span>
                        @endif
                        @if(request()->filled('date_filter'))
                            <span class="users-filter-chip">
                                <button type="button" class="users-filter-chip-label" data-open-filter-section="date_filter" data-focus-filter="date_filter" aria-label="Editar filtro Periodo">Periodo: {{ ['hoy' => 'Hoy', 'semana' => 'Esta semana', 'mes' => 'Este mes', '3meses' => 'Últimos 3 meses', 'anio' => 'Este año'][request('date_filter')] ?? request('date_filter') }}</button>
                                <button type="button" class="users-filter-chip-remove" data-clear-report-filter-url="{{ route('reportes.index', request()->except(['date_filter', 'page'])) }}" aria-label="Quitar filtro Periodo"><i class="fas fa-times" aria-hidden="true"></i></button>
                            </span>
                        @endif
                        @if(request('order_by', 'updated_at:desc') !== 'updated_at:desc')
                            <span class="users-filter-chip">
                                <button type="button" class="users-filter-chip-label" data-open-filter-section="order" data-focus-filter="order_by" aria-label="Editar filtro Orden">Orden: {{ ['created_at:desc' => 'Creación, recientes', 'created_at:asc' => 'Creación, antiguos', 'titulo:asc' => 'Título, A-Z', 'titulo:desc' => 'Título, Z-A', 'usuario:asc' => 'Usuario, A-Z', 'usuario:desc' => 'Usuario, Z-A'][request('order_by')] ?? 'Última actualización' }}</button>
                                <button type="button" class="users-filter-chip-remove" data-clear-report-filter-url="{{ route('reportes.index', array_merge(request()->except(['order_by', 'page']), ['order_by' => 'updated_at:desc'])) }}" aria-label="Quitar filtro Orden"><i class="fas fa-times" aria-hidden="true"></i></button>
                            </span>
                        @endif
                    </div>
                    @endif
                </form>
            </x-ui.data-table.toolbar>

            @if($publications->isNotEmpty())
            <div id="bulk-toolbar" class="ui-data-table__bulk-actions reports-bulk-toolbar app-table-bulk-inline hidden items-center gap-3" role="group" aria-label="Selección de reportes visibles">
                <div class="reports-bulk-summary">
                    <span id="selected-count" class="app-table-selection-count whitespace-nowrap"></span>
                </div>
                <span class="reports-bulk-context">En esta página</span>
                <div id="reports-bulk-actions" class="reports-bulk-actions">
                    <button id="bulk-download-files" type="button" class="reports-bulk-action reports-bulk-action--download" title="Descargar archivos seleccionados">
                        <i class="fas fa-download" aria-hidden="true"></i><span>Descargar archivos</span>
                    </button>
                    <button id="clear-selection" type="button" class="reports-bulk-action reports-bulk-action--clear" title="Quitar selección">Quitar selección</button>
                    <button id="bulk-delete-reports" type="button" class="app-table-bulk-danger reports-bulk-delete" title="Eliminar seleccionados">
                        <i class="fas fa-trash" aria-hidden="true"></i><span>Eliminar</span>
                    </button>
                </div>
                <span id="reports-selection-status" class="sr-only" role="status" aria-live="polite" aria-atomic="true"></span>
            </div>
            @endif

            <div id="reports-table-error" class="reports-inline-error hidden" role="alert">
                <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                <span>No se pudieron actualizar los reportes. Los datos visibles pueden estar desactualizados.</span>
                <button type="button" data-retry-reports>Reintentar</button>
            </div>

            <div class="reports-table-progress" aria-hidden="true"></div>
            <span class="sr-only" role="status" aria-live="polite" aria-atomic="true" id="reports-table-status"></span>

            <section class="reports-card-grid {{ $publications->isEmpty() ? 'is-empty' : '' }}" aria-label="Reportes">
                    @forelse($publications as $pub)
                        @php
                            // Determinar tipo de reporte y sus datos específicos
                            $tipoDisplay = '';
                            $claseModal = '';
                            $dataAttributes = [];
                            $activityInfo = ''; // Para mostrar debajo del título
                            $editRoute = '#'; // Ruta de edición
                            
                            if ($pub->publication_type === 'seguridad_vial') {
                                $tipoDisplay = 'Seguridad Vial';
                                $claseModal = 'ver-detalle-seguridad';
                                $editRoute = route('reportes.seguridad-vial.edit', $pub) . '?redirect_tipo=' . (request('tipo') ?? 'todos');
                                $reporte = $pub->roadSafetyReports->first();
                                if ($reporte) {
                                    // Mostrar el Distrito en lugar de Actividad
                                    $activityInfo = 'Distrito: ' . ($reporte->district?->display_name ?? 'No especificado');
                                    $dataAttributes = [
                                        'data-lugar' => $reporte->location ?? '',
                                        'data-promotor' => $reporte->promoter ?? '',
                                        'data-participantes' => $reporte->participants ?? '',
                                        'data-actividad' => $reporte->activityType->name ?? '',
                                        'data-municipio' => $reporte->municipality->name ?? '',
                                        'data-distrito' => $reporte->district?->display_name ?? '',
                                    ];
                                }
                            } elseif ($pub->publication_type === 'observatorio') {
                                $tipoDisplay = 'Observatorio de lesiones';
                                $claseModal = 'ver-detalle-observatorio';
                                $editRoute = route('reportes.observatorio.edit', $pub) . '?redirect_tipo=' . (request('tipo') ?? 'todos');
                                $reporte = $pub->injuryObservatoryReports->first();
                                if ($reporte) {
                                    // Mostrar el Distrito para Observatorio
                                    $activityInfo = 'Distrito: ' . ($reporte->district?->display_name ?? 'No especificado');
                                    $dataAttributes = [
                                        'data-municipio' => $reporte->municipality->name ?? '',
                                        'data-distrito' => $reporte->district?->display_name ?? '',
                                    ];
                                }
                            } elseif ($pub->publication_type === 'alcoholimetria') {
                                $tipoDisplay = 'Alcoholimetría';
                                $claseModal = 'ver-detalle-alcohol';
                                $editRoute = route('reportes.alcoholimetria.edit', $pub) . '?redirect_tipo=' . (request('tipo') ?? 'todos');
                                $reporte = $pub->breathalyzerReports->first();
                                if ($reporte) {
                                    // Mostrar el Distrito para Alcoholimetría
                                    $activityInfo = 'Distrito: ' . ($reporte->district?->display_name ?? 'No especificado');
                                    $dataAttributes = [
                                        'data-puntos-revision' => $reporte->checkpoints ?? '',
                                        'data-conductores-no-aptos' => $reporte->drivers_not_fit ?? '',
                                        'data-pruebas-realizadas' => $reporte->tests_performed ?? '',
                                        'data-mujeres-no-aptas' => $reporte->women ?? '',
                                        'data-hombres-no-aptos' => $reporte->men ?? '',
                                        'data-automoviles-no-aptos' => $reporte->cars_trucks ?? '',
                                        'data-motocicletas-no-aptas' => $reporte->motorcycles ?? '',
                                        'data-transporte-colectivo-no-apto' => $reporte->public_transport_collective ?? '',
                                        'data-transporte-individual-no-apto' => $reporte->public_transport_individual ?? '',
                                        'data-transporte-carga-no-apto' => $reporte->cargo_transport ?? '',
                                        'data-emergencia-no-apto' => $reporte->emergency_vehicles ?? '',
                                        'data-municipio' => $reporte->municipality->name ?? '',
                                        'data-distrito' => $reporte->district?->display_name ?? '',
                                    ];
                                }
                            } elseif ($pub->publication_type === 'grupos-vulnerables') {
                                $tipoDisplay = 'Grupos Vulnerables';
                                $claseModal = 'ver-detalle-grupos-vulnerables';
                                $editRoute = route('reportes.grupos-vulnerables.edit', $pub) . '?redirect_tipo=' . (request('tipo') ?? 'todos');
                                $reporte = $pub->gruposVulnerablesReport;
                                if ($reporte) {
                                    $activityInfo = 'Distrito: ' . ($reporte->district?->display_name ?? 'No especificado');
                                    $dataAttributes = [
                                        'data-lugar' => $reporte->location ?? '',
                                        'data-promotor' => $reporte->promoter ?? '',
                                        'data-participantes' => $reporte->participants ?? '',
                                        'data-actividad' => $reporte->activityType->name ?? '',
                                        'data-municipio' => $reporte->municipality->name ?? '',
                                        'data-distrito' => $reporte->district?->display_name ?? '',
                                    ];
                                } else {
                                    $activityInfo = '';
                                    $dataAttributes = [];
                                }
                            }
                            
                            // Archivos JSON - incluir ID y nombre original
                            $archivosArray = $pub->files->map(function($file) {
                                return [
                                    'id' => $file->id,
                                    'name' => $file->original_name,
                                    'size' => $file->file_size,
                                    'public_url' => '/storage/' . ltrim($file->file_path, '/'),
                                ];
                            })->toArray();
                            $archivosJson = json_encode($archivosArray);
                        @endphp

                        @php
                            $user = $pub->user ?? null;
                            $uGiven = $user->name ?? '';
                            $uFirst = $user->first_last_name ?? '';
                            $uSecond = $user->second_last_name ?? '';
                            $uFull = trim(implode(' ', array_filter([$uGiven, $uFirst, $uSecond])));
                            $uShort = trim($uGiven . ($uFirst ? ' ' . $uFirst : '')) ?: 'Usuario';
                        @endphp

                        @php
                            // Determine if there are any unread comments for current user
                            // Only count comments from OTHER users that current user hasn't read
                            $comentarios = $pub->comentarios_json ?? [];
                            $hasUnread = false;
                            $unreadCommentsCount = 0;
                            $currentUserId = auth()->id();
                            
                            // Convert to array if it's a Collection
                            if ($comentarios instanceof \Illuminate\Support\Collection) {
                                $comentarios = $comentarios->toArray();
                            }
                            
                            // DEBUG: Log para publicación #10
                            if ($pub->id == 10) {
                                \Log::info("Publication #10 debug for user #{$currentUserId}:", [
                                    'total_comments' => count($comentarios),
                                    'comments_detail' => array_map(function($c) use ($currentUserId) {
                                        return [
                                            'id' => $c['id'] ?? 'N/A',
                                            'author_id' => $c['user']['id'] ?? 'N/A',
                                            'seen_by_current' => $c['seen_by_current_user'] ?? false,
                                            'is_own' => ($c['user']['id'] ?? null) == $currentUserId
                                        ];
                                    }, $comentarios)
                                ]);
                            }
                            
                            if (!empty($comentarios) && is_array($comentarios)) {
                                foreach ($comentarios as $cc) {
                                    // Skip comments written by current user (they don't count as "unread")
                                    $commentAuthorId = $cc['user']['id'] ?? null;
                                    if ($commentAuthorId == $currentUserId) {
                                        continue;
                                    }
                                    // Check if this comment from another user is unread
                                    if (!($cc['seen_by_current_user'] ?? false)) {
                                        $hasUnread = true;
                                        $unreadCommentsCount++;
                                    }
                                }
                            }
                            
                            // DEBUG: Log result
                            if ($pub->id == 10) {
                                \Log::info("Publication #10 hasUnread result for user #{$currentUserId}: " . ($hasUnread ? 'TRUE' : 'FALSE'));
                            }

                            $wasUpdated = $pub->created_at && $pub->updated_at && $pub->updated_at->gt($pub->created_at->copy()->addMinute());
                    $updatedDisplay = $wasUpdated
                        ? str_replace('.', '', $pub->updated_at->locale('es')->translatedFormat('d M')) . ', ' . $pub->updated_at->format('H:i')
                        : '';
                    $updatedFull = $wasUpdated ? $pub->updated_at->format('d/m/Y H:i') : '';
                    $publicationDateDisplay = str_replace('.', '', $pub->publication_date->locale('es')->translatedFormat('d M Y'));
                    $publicationDateFull = $pub->publication_date->format('d/m/Y');
                        @endphp

                        <x-publicacion-card
                            data-publication-id="{{ $pub->id }}"
                            :tipo="$tipoDisplay"
                            :titulo="$pub->topic"
                            :folio="$pub->folio"
                            :fecha="$publicationDateDisplay"
                            :fecha_full="$publicationDateFull"
                            :actualizado="$updatedDisplay"
                            :actualizado_full="$updatedFull"
                            :usuario="$uShort"
                            :usuario_full="$uFull"
                            :descripcion="$activityInfo"
                            :archivos="$archivosArray"
                            :archivosCount="$pub->files->count()"
                            :has-comments="count($pub->comentarios_json ?? []) > 0"
                            :comments-count="count($pub->comentarios_json ?? [])"
                            :has-unread="$hasUnread"
                            :unread-comments-count="$unreadCommentsCount"
                            :status="$pub->status"
                            :approvedBy="optional($pub->approver)->full_name"
                            :rejectedBy="optional($pub->rejector)->full_name"
                            :rejectionReason="$pub->rejection_reason"
                            data-publication-tipo="{{ $pub->publication_type }}"
                            class="publication-card-wrapper">

                            <div class="reports-row-actions">
                                <button class="hidden {{ $claseModal }}" 
                                        title="Ver detalles"
                                        tabindex="-1"
                                        aria-hidden="true"
                                        data-tipo="{{ $pub->publication_type }}"
                                        data-titulo="{{ $pub->topic }}"
                                        data-folio="{{ $pub->folio }}"
                                        data-fecha="{{ $publicationDateDisplay }}"
                                        data-fecha-actividad="{{ $pub->activity_date->locale('es')->isoFormat('dddd, D [de] MMMM [de] YYYY') }}"
                                        data-actualizado="{{ $updatedDisplay }}"
                                        data-usuario="{{ $uFull ?: ($pub->user->name ?? 'Usuario') }}"
                                        data-position="{{ $pub->user->position->name ?? '' }}"
                                        data-descripcion="{{ $pub->description ?? '' }}"
                                        data-archivos='{{ $archivosJson }}'
                                        data-comentarios='@json($pub->comentarios_json)'
                                        data-publication-id="{{ $pub->id }}"
                                        data-is-owner="{{ auth()->id() === $pub->user_id ? 'true' : 'false' }}"
                                        data-status="{{ $pub->status }}"
                                        data-approved-by="{{ optional($pub->approver)->full_name }}"
                                        data-rejected-by="{{ optional($pub->rejector)->full_name }}"
                                        data-rejection-reason="{{ $pub->rejection_reason }}"
                                        @foreach($dataAttributes as $key => $value)
                                            {{ $key }}="{{ $value }}"
                                        @endforeach>
                                </button>
                                @php
                                    $canEdit = $pub->canBeEditedBy(auth()->id());
                                    $isApproved = $pub->status === 'aprobado';
                                    // Autor puede eliminar solo si NO está aprobado (sin importar su rol).
                                    // Si está aprobado, solo Admin puede eliminar.
                                    $canDelete = $isApproved
                                                 ? auth()->user()->isAdmin()
                                                 : ((auth()->id() === $pub->user_id) || auth()->user()->isAdmin());
                                @endphp
                                <button type="button" class="reports-row-menu-button" aria-label="Acciones para {{ $pub->topic }}" aria-haspopup="menu" aria-expanded="false">
                                    <i class="fas fa-ellipsis-v" aria-hidden="true"></i>
                                </button>
                                <div class="reports-row-menu hidden" role="menu">
                                    <button type="button" class="reports-row-menu-item report-menu-detail" role="menuitem">
                                        <i class="fas fa-eye" aria-hidden="true"></i><span>Ver detalles</span>
                                    </button>
                                    @if($canEdit)
                                        <a href="{{ $editRoute }}" class="reports-row-menu-item" role="menuitem">
                                            <i class="fas fa-edit" aria-hidden="true"></i><span>Editar</span>
                                        </a>
                                    @endif
                                    @if($canDelete)
                                        <button type="button"
                                                class="reports-row-menu-item reports-row-menu-item--danger eliminar-reporte"
                                                role="menuitem"
                                                data-publication-id="{{ $pub->id }}"
                                                data-publication-title="{{ $pub->topic }}"
                                                data-delete-url="{{ route('reportes.destroy', $pub) }}"
                                                data-redirect-tipo="{{ request('tipo', 'todos') }}">
                                            <i class="fas fa-trash" aria-hidden="true"></i><span>Eliminar</span>
                                        </button>
                                    @endif
                                </div>
                            </div>

                        </x-publicacion-card>
                    @empty
                        <div class="users-table-state reports-table-state {{ $hasActiveCriteria ? 'users-table-state--no-results reports-table-state--no-results' : 'users-table-state--empty reports-table-state--empty' }}" role="status">
                            <i class="fas {{ $hasActiveCriteria ? 'fa-search' : 'fa-file-alt' }}" aria-hidden="true"></i>
                            @if($hasActiveCriteria)
                                <strong>No encontramos resultados</strong>
                                <span>Prueba con otra búsqueda o elimina los filtros aplicados.</span>
                                <a class="users-table-state-action reports-table-state-action" href="{{ route('reportes.index') }}">Limpiar búsqueda y filtros</a>
                            @else
                                <strong>No hay reportes registrados</strong>
                                <span>Los reportes aparecerán aquí cuando se registre el primero.</span>
                            @endif
                        </div>
                    @endforelse
            </section>

            <x-ui.data-table.footer
                class="reports-table-footer"
                info-id="reports-table-info"
                pagination-id="dt-pagination"
                :from="$publications->firstItem()"
                :to="$publications->lastItem()"
                :filtered-total="$publications->total()"
                :overall-total="$totalPublications"
            >
                    @if($publications->total() > 0)
                    {{ $publications->onEachSide(2)->links('vendor.pagination.data-table') }}
                    @else
                    <div role="navigation" aria-label="Navegación de paginación" class="fb-pagination">
                        <span class="fb-page-btn fb-page-first fb-page-disabled" aria-disabled="true">Anterior</span>
                        <span class="fb-page-btn fb-page-last fb-page-disabled" aria-disabled="true">Siguiente</span>
                    </div>
                    @endif
            </x-ui.data-table.footer>
        </x-ui.data-table.panel>
    </main>

    <!-- INCLUIR EL COMPONENTE DEL MODAL DE ALCOHOLIMETRÍA -->
<!-- AL FINAL DEL ARCHIVO hola.blade.php, DESPUÉS de incluir los modales -->

    <!-- INCLUIR TODOS LOS COMPONENTES DE MODALES -->
@include('components.report-reject-dialog')

  <!-- INCLUIR TODOS LOS COMPONENTES DE MODALES -->
@include('components.modal-alcoholimetria')
@include('components.modal-seguridad-vial') 
@include('components.modal-observatorio')
@include('components.modal-grupos-vulnerables')

<!-- Previsualizacion de archivos -->
<div id="archivo-preview-overlay" class="hidden" role="dialog" aria-modal="true" aria-hidden="true" aria-label="Vista previa de archivo">
    <header id="archivo-preview-header">
        <div class="archivo-preview-identity">
            <button type="button" id="archivo-preview-close" class="archivo-preview-tool" aria-label="Cerrar vista previa" title="Cerrar vista previa">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
            <div class="archivo-preview-copy">
                <p id="archivo-preview-file-name">Archivo</p>
                <p id="archivo-preview-file-type">Previsualización</p>
            </div>
        </div>
        <div class="archivo-preview-actions">
            <a id="archivo-preview-open" class="archivo-preview-tool" target="_blank" rel="noopener" aria-label="Abrir archivo en otra pestaña" title="Abrir en otra pestaña">
                <i class="fas fa-external-link-alt" aria-hidden="true"></i>
            </a>
            <a id="archivo-preview-download" class="archivo-preview-tool" aria-label="Descargar archivo" title="Descargar archivo">
                <i class="fas fa-download" aria-hidden="true"></i>
            </a>
        </div>
    </header>

    <button type="button" id="archivo-preview-prev" class="hidden" aria-label="Ver archivo anterior" title="Archivo anterior">
        <i class="fas fa-chevron-left" aria-hidden="true"></i>
    </button>

    <button type="button" id="archivo-preview-next" class="hidden" aria-label="Ver archivo siguiente" title="Archivo siguiente">
        <i class="fas fa-chevron-right" aria-hidden="true"></i>
    </button>

    <div id="archivo-preview-content">
        <div class="archivo-preview-empty">
            <i class="fas fa-file-alt" aria-hidden="true"></i>
            <p>Selecciona un archivo para previsualizar.</p>
        </div>
    </div>
    <div id="archivo-spreadsheet-deck" aria-hidden="true"></div>
</div>

<!-- Navegación de Reportes (Flechas) -->
<div id="report-nav-container" class="report-nav-layer hidden fixed inset-0 pointer-events-none">
    <!-- Flecha izquierda (posicionada a la izquierda) -->
    <button id="report-nav-prev"
            type="button"
            aria-label="Reporte anterior"
            class="pointer-events-auto absolute left-4 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-[#404041] text-white hover:bg-[#2a2a2a] transition-all duration-200 flex items-center justify-center shadow-lg hidden hover:shadow-xl cursor-pointer"
            title="Reporte anterior (Flecha izquierda)">
        <i class="fas fa-chevron-left text-xl pointer-events-none"></i>
    </button>
    
    <!-- Flecha derecha (posicionada a la derecha) -->
    <button id="report-nav-next"
            type="button"
            aria-label="Siguiente reporte"
            class="pointer-events-auto absolute right-4 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-[#404041] text-white hover:bg-[#2a2a2a] transition-all duration-200 flex items-center justify-center shadow-lg hidden hover:shadow-xl cursor-pointer"
            title="Siguiente reporte (Flecha derecha)">
        <i class="fas fa-chevron-right text-xl pointer-events-none"></i>
    </button>
</div>

    <!-- JAVASCRIPT SIMPLIFICADO Y FUNCIONAL -->
    <script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('=== INICIANDO SISTEMA DE MODALES ===');
    const CURRENT_USER_ID = {{ auth()->id() ?? 'null' }};
    
    // ===== SISTEMA DE NAVEGACIÓN DE REPORTES =====
    let allReportButtons = [];
    let currentReportIndex = -1;
    let currentPublicationId = null; // Agregar variable para rastrear el ID actual
    let currentModalType = null;
    window.isNavigating = false; // Flag para detectar si estamos navegando
    const reportesIndexPath = new URL('{{ route("reportes.index") }}', window.location.origin).pathname;
    let reportesPanelAbortController = null;
    const reportesPanelCache = new Map();
    let reportsMenuTrigger = null;
    let reportsFilterDraftSnapshot = null;
    let reportsPageSizeController = null;
    let reportsPageSizeReadyListenerBound = false;
    let reportPageOverflowBeforeLock = null;

    function hasOpenReportLayer() {
        const reportDetailOpen = document.querySelector('.report-modal-overlay:not(.hidden)');
        const rejectModal = document.getElementById('reject-modal');
        const filePreview = document.getElementById('archivo-preview-overlay');

        return Boolean(
            reportDetailOpen
            || (rejectModal && !rejectModal.classList.contains('hidden'))
            || (filePreview && !filePreview.classList.contains('hidden'))
        );
    }

    function syncReportPageScroll() {
        const body = document.body;
        if (!body) return;

        if (hasOpenReportLayer()) {
            if (body.dataset.reportScrollLocked !== 'true') {
                reportPageOverflowBeforeLock = body.style.overflow;
                body.dataset.reportScrollLocked = 'true';
            }
            body.style.overflow = 'hidden';
            return;
        }

        if (body.dataset.reportScrollLocked === 'true') {
            if (reportPageOverflowBeforeLock) {
                body.style.overflow = reportPageOverflowBeforeLock;
            } else {
                body.style.removeProperty('overflow');
            }
            delete body.dataset.reportScrollLocked;
            reportPageOverflowBeforeLock = null;
        }
    }

    function formatTerritorialLabel(value) {
        const rawValue = String(value ?? '').replace(/^Distrito:\s*/iu, '').trim();
        if (!rawValue) return '';

        const titleCase = (text) => text
            .toLocaleLowerCase('es-MX')
            .replace(/(^|[\s'’-])(\p{L})/gu, (_, separator, letter) => (
                separator + letter.toLocaleUpperCase('es-MX')
            ));
        const parts = rawValue.split(/\s*(?:-|·)\s*/u);

        if (parts.length > 1) {
            const districtKey = parts.shift().trim().toLocaleUpperCase('es-MX');
            const districtName = titleCase(parts.join(' - ').trim());
            return districtName ? `${districtKey} · ${districtName}` : districtKey;
        }

        return titleCase(rawValue);
    }

    function getReportesPanel() {
        return document.getElementById('reportes-publicaciones-panel');
    }

    function isReportesIndexUrl(url) {
        try {
            const parsed = new URL(url, window.location.origin);
            return parsed.origin === window.location.origin && parsed.pathname === reportesIndexPath;
        } catch (error) {
            return false;
        }
    }

    function buildReportesUrlFromForm(form) {
        const url = new URL(form.action || window.location.href, window.location.origin);
        const params = new URLSearchParams();
        new FormData(form).forEach((value, key) => {
            if (key === 'page') return;
            const stringValue = String(value ?? '').trim();
            if (stringValue !== '') {
                params.append(key, stringValue);
            }
        });
        url.search = params.toString();
        return url.toString();
    }

    function setReportesPanelLoading(isLoading, kind = 'refresh') {
        const panel = getReportesPanel();
        if (!panel) return;
        panel.setAttribute('aria-busy', isLoading ? 'true' : 'false');
        panel.classList.toggle('is-searching', isLoading && kind === 'search');
        panel.querySelector('.users-filter-search')?.classList.toggle('is-searching', isLoading && kind === 'search');
        const status = panel.querySelector('#reports-table-status');
        if (status) status.textContent = isLoading ? (kind === 'search' ? 'Buscando reportes' : 'Actualizando reportes') : '';
        if (isLoading) panel.querySelector('#reports-table-error')?.classList.add('hidden');
    }

    function restoreReportSearchFocus() {
        const search = document.getElementById('search');
        window.AppDataTable?.focusSearch(search);
    }

    function replaceReportesPanelFromHtml(html, url, options = {}) {
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');
        const nextPanel = doc.getElementById('reportes-publicaciones-panel');
        const currentPanel = getReportesPanel();

        if (!nextPanel || !currentPanel) {
            window.location.href = url;
            return false;
        }

        currentPanel.replaceWith(nextPanel);
        if (options.push !== false && window.location.href !== url) {
            history.pushState({ reportesAjax: true }, '', url);
        }
        initializeReportesDynamicArea({ scroll: options.scroll === true });
        return true;
    }

    function loadReportesPanel(url, options = {}) {
        if (!isReportesIndexUrl(url)) {
            window.location.href = url;
            return Promise.resolve(false);
        }

        const targetUrl = new URL(url, window.location.origin).toString();
        if (reportesPanelAbortController) {
            reportesPanelAbortController.abort();
            reportesPanelAbortController = null;
        }

        if (reportesPanelCache.has(targetUrl) && options.cache !== false) {
            const replaced = replaceReportesPanelFromHtml(reportesPanelCache.get(targetUrl), targetUrl, options);
            setReportesPanelLoading(false);
            return Promise.resolve(replaced);
        }

        const requestController = new AbortController();
        reportesPanelAbortController = requestController;
        setReportesPanelLoading(true, options.search ? 'search' : 'refresh');

        return fetch(targetUrl, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html'
            },
            signal: requestController.signal
        })
        .then(response => {
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            return response.text().then(html => ({ html, finalUrl: response.url || targetUrl }));
        })
        .then(({ html, finalUrl }) => {
            if (reportesPanelAbortController !== requestController) return false;
            reportesPanelCache.set(finalUrl, html);
            reportesPanelCache.set(targetUrl, html);
            return replaceReportesPanelFromHtml(html, finalUrl, options);
        })
        .catch(error => {
            if (error.name === 'AbortError' || reportesPanelAbortController !== requestController) return false;
            console.error('Error cargando reportes sin recargar:', error);
            getReportesPanel()?.querySelector('#reports-table-error')?.classList.remove('hidden');
            return false;
        })
        .finally(() => {
            if (reportesPanelAbortController !== requestController) return;
            setReportesPanelLoading(false);
            reportesPanelAbortController = null;
        });
    }

    function prefetchReportesPanel(url) {
        if (!isReportesIndexUrl(url)) return;
        const targetUrl = new URL(url, window.location.origin).toString();
        if (reportesPanelCache.has(targetUrl)) return;

        fetch(targetUrl, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html'
            }
        })
        .then(response => {
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            return response.text().then(html => ({ html, finalUrl: response.url || targetUrl }));
        })
        .then(({ html, finalUrl }) => {
            reportesPanelCache.set(targetUrl, html);
            reportesPanelCache.set(finalUrl, html);
        })
        .catch(() => {});
    }

    function buildTabPrefetchUrl(tabButton) {
        const panel = getReportesPanel();
        const form = panel?.querySelector('form[action*="publicaciones"]');
        if (!form) return null;

        const clone = form.cloneNode(true);
        const tipoInput = clone.querySelector('#filter-tipo-input');
        if (tipoInput) tipoInput.value = tabButton.getAttribute('data-tipo') || 'todos';
        const search = clone.querySelector('#search');
        if (search) search.value = '';
        const status = clone.querySelector('select[name="status"]');
        if (status) status.value = '';
        const district = clone.querySelector('select[name="district_id"]');
        if (district) district.value = '';
        const dateFilter = clone.querySelector('select[name="date_filter"]');
        if (dateFilter) dateFilter.value = '';
        const orderBy = clone.querySelector('select[name="order_by"]');
        if (orderBy) orderBy.value = 'updated_at:desc';

        return buildReportesUrlFromForm(clone);
    }

    function scheduleReportesPrefetch() {
        const run = () => {
            const panel = getReportesPanel();
            if (!panel) return;

            panel.querySelectorAll('.tab-filter').forEach(tabButton => {
                const url = buildTabPrefetchUrl(tabButton);
                if (url) prefetchReportesPanel(url);
            });

            panel.querySelectorAll('a[href]').forEach(link => {
                if (isReportesIndexUrl(link.href)) {
                    prefetchReportesPanel(link.href);
                }
            });
        };

        if ('requestIdleCallback' in window) {
            window.requestIdleCallback(run, { timeout: 1200 });
        } else {
            window.setTimeout(run, 300);
        }
    }

    function refreshReportesPanel(options = {}) {
        reportesPanelCache.clear();
        return loadReportesPanel(window.location.href, {
            push: false,
            scroll: false,
            cache: false,
            ...options
        });
    }

    function updateActiveTabFromUrl(url = window.location.href) {
        const tabButtons = document.querySelectorAll('.tab-filter');
        const currentTipo = new URL(url, window.location.origin).searchParams.get('tipo') || 'todos';
        const activeButton = Array.from(tabButtons).find(btn => btn.getAttribute('data-tipo') === currentTipo) || tabButtons[0];
        if (activeButton) {
            updateActiveTab(activeButton);
        }
    }

    function initializeReportesDynamicArea(options = {}) {
        const currentPanel = getReportesPanel();
        if (currentPanel) {
            reportesPanelCache.set(new URL(window.location.href, window.location.origin).toString(), currentPanel.outerHTML);
        }
        updateActiveTabFromUrl();
        collectAllReportButtons();
        bindReportModalOpeners();
        bindArchivoPreviewControls();
        if (typeof window.initializeReportesTomSelect === 'function') {
            window.initializeReportesTomSelect();
        }
        initializeReportsPageSize();
        syncReportsFilterPanel();
        updateReportsCompactPagination();
        if (typeof toggleBulkToolbar === 'function') {
            toggleBulkToolbar();
        }
        if (options.scroll) {
            getReportesPanel()?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        scheduleReportesPrefetch();
    }

    document.addEventListener('submit', function(e) {
        const form = e.target.closest('form[action*="publicaciones"]');
        if (!form || !getReportesPanel()?.contains(form)) return;

        e.preventDefault();
        const submittedFromSearch = document.activeElement?.id === 'search';
        loadReportesPanel(buildReportesUrlFromForm(form), {
            push: true,
            scroll: false,
            search: submittedFromSearch
        }).then(replaced => {
            if (submittedFromSearch && replaced) restoreReportSearchFocus();
        });
    });

    function closeReportsFilter({ reset = false } = {}) {
        const panel = document.getElementById('reports-filter-panel');
        const toggle = document.getElementById('reports-filter-toggle');
        const form = document.getElementById('reports-filter-form');
        if (!panel || !toggle) return;
        if (reset && reportsFilterDraftSnapshot) {
            window.AppFilterPanel?.restore(reportsFilterDraftSnapshot);
            syncReportsFilterPanel();
        }
        reportsFilterDraftSnapshot = null;
        panel.classList.add('is-collapsed');
        toggle.setAttribute('aria-expanded', 'false');
    }

    function initializeReportsPageSize() {
        reportsPageSizeController?.destroy();
        reportsPageSizeController = null;

        const select = document.getElementById('per-page-reports');
        const button = document.getElementById('per-page-reports-button');
        const label = document.getElementById('per-page-reports-label');
        const menu = document.getElementById('per-page-reports-menu');

        reportsPageSizeController = window.AppDataTable?.initPageSize({
            select,
            button,
            label,
            menu,
            initialValue: select?.value,
            onOpen: () => closeReportsFilter({ reset: true }),
            onChange: () => select?.dispatchEvent(new Event('change', { bubbles: true })),
        }) || null;

        if (!reportsPageSizeController && !reportsPageSizeReadyListenerBound) {
            reportsPageSizeReadyListenerBound = true;
            window.addEventListener('app:data-table-ready', () => {
                reportsPageSizeReadyListenerBound = false;
                initializeReportsPageSize();
            }, { once: true });
        }

        return reportsPageSizeController;
    }

    function updateReportsCompactPagination() {
        const pagination = document.querySelector('#dt-pagination .fb-pagination');
        if (!pagination) return;

        const pageNumbers = Array.from(pagination.querySelectorAll('.fb-page-num:not(.fb-page-ellipsis)'));
        const current = Number(pagination.querySelector('.fb-page-active')?.textContent) || 1;
        const total = Math.max(...pageNumbers.map(item => Number(item.textContent) || 0), 0);
        const keep = new Set();

        if (total <= 5) {
            pageNumbers.forEach(item => keep.add(Number(item.textContent)));
        } else if (current <= 3) {
            [1, 2, 3, total].forEach(page => keep.add(page));
        } else if (current >= total - 2) {
            [1, total - 2, total - 1, total].forEach(page => keep.add(page));
        } else {
            [1, current, total].forEach(page => keep.add(page));
        }

        pageNumbers.forEach(item => {
            item.classList.toggle('fb-page-mobile-hidden', !keep.has(Number(item.textContent)));
        });

        const seenGaps = new Set();
        Array.from(pagination.querySelectorAll('.fb-page-ellipsis')).forEach(ellipsis => {
            const previous = pageNumbers
                .filter(item => item.compareDocumentPosition(ellipsis) & Node.DOCUMENT_POSITION_FOLLOWING)
                .filter(item => keep.has(Number(item.textContent)))
                .at(-1);
            const next = pageNumbers
                .filter(item => ellipsis.compareDocumentPosition(item) & Node.DOCUMENT_POSITION_FOLLOWING)
                .find(item => keep.has(Number(item.textContent)));
            const gapKey = `${previous?.textContent || ''}-${next?.textContent || ''}`;
            const show = previous && next
                && Number(next.textContent) - Number(previous.textContent) > 1
                && !seenGaps.has(gapKey);
            ellipsis.classList.toggle('fb-page-mobile-hidden', !show);
            if (show) seenGaps.add(gapKey);
        });
    }

    window.syncReportsFilterPanel = function() {
        const form = document.getElementById('reports-filter-form');
        if (!form) return;
        form.querySelectorAll('[data-reports-filter-target]').forEach(option => {
            const control = form.elements.namedItem(option.dataset.reportsFilterTarget);
            const active = control && String(control.value) === String(option.dataset.reportsFilterValue || '');
            option.classList.toggle('is-active', active);
            option.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    };

    function closeReportsRowMenus({ restoreFocus = false } = {}) {
        document.querySelectorAll('.reports-row-menu:not(.hidden)').forEach(menu => {
            menu.classList.add('hidden');
            menu.classList.remove('opens-upward');
            menu.style.removeProperty('top');
            menu.style.removeProperty('left');
        });
        document.querySelectorAll('.reports-row-menu-button[aria-expanded="true"]').forEach(button => button.setAttribute('aria-expanded', 'false'));
        if (restoreFocus && reportsMenuTrigger) reportsMenuTrigger.focus();
        reportsMenuTrigger = null;
    }

    function openReportsRowMenu(button) {
        const menu = button.closest('.reports-row-actions')?.querySelector('.reports-row-menu');
        if (!menu) return;
        closeReportsRowMenus();
        reportsMenuTrigger = button;
        menu.classList.remove('hidden');
        button.setAttribute('aria-expanded', 'true');
        const buttonRect = button.getBoundingClientRect();
        const menuRect = menu.getBoundingClientRect();
        const openAbove = window.innerHeight - buttonRect.bottom < menuRect.height + 12 && buttonRect.top > menuRect.height + 12;
        menu.classList.toggle('opens-upward', openAbove);
        menu.style.top = `${openAbove ? buttonRect.top - menuRect.height - 6 : buttonRect.bottom + 6}px`;
        menu.style.left = `${Math.max(8, Math.min(window.innerWidth - menuRect.width - 8, buttonRect.right - menuRect.width))}px`;
        menu.querySelector('[role="menuitem"]')?.focus();
    }

    function closeReportsRowMenuOnViewportChange() {
        if (document.querySelector('.reports-row-menu:not(.hidden)')) {
            closeReportsRowMenus();
        }
    }

    document.addEventListener('scroll', closeReportsRowMenuOnViewportChange, { capture: true, passive: true });
    window.addEventListener('resize', closeReportsRowMenuOnViewportChange, { passive: true });
    window.addEventListener('orientationchange', closeReportsRowMenuOnViewportChange, { passive: true });
    window.addEventListener('resize', updateReportsCompactPagination, { passive: true });

    document.addEventListener('change', function(e) {
        const pageSize = e.target.closest('#per-page-reports');
        if (!pageSize || !getReportesPanel()?.contains(pageSize)) return;
        const form = pageSize.closest('form');
        if (form) loadReportesPanel(buildReportesUrlFromForm(form), { push: true, scroll: false, cache: false });
    });

    document.addEventListener('input', function(e) {
        const search = e.target.closest('#search');
        if (!search || !getReportesPanel()?.contains(search)) return;

        const clearButton = search.closest('.users-filter-search')?.querySelector('#clear-reports-search');
        clearButton?.classList.toggle('hidden', search.value.trim().length === 0);
    });

    document.addEventListener('click', function(e) {
        const filterChipLabel = e.target.closest('[data-open-filter-section]');
        if (filterChipLabel && getReportesPanel()?.contains(filterChipLabel)) {
            e.preventDefault();
            const filterPanel = document.getElementById('reports-filter-panel');
            const filterToggle = document.getElementById('reports-filter-toggle');
            window.AppFilterPanel?.openSection({
                panel: filterPanel,
                sectionKey: filterChipLabel.dataset.openFilterSection,
                focusName: filterChipLabel.dataset.focusFilter,
                form: document.getElementById('reports-filter-form'),
                openPanel: () => {
                    if (filterPanel?.classList.contains('is-collapsed')) {
                        reportsFilterDraftSnapshot = window.AppFilterPanel?.capture(document.getElementById('reports-filter-form')) || null;
                        reportsPageSizeController?.close();
                    }
                    filterPanel?.classList.remove('is-collapsed');
                    filterToggle?.setAttribute('aria-expanded', 'true');
                },
            });
            return;
        }

        const filterChipRemove = e.target.closest('[data-clear-report-filter-url]');
        if (filterChipRemove && getReportesPanel()?.contains(filterChipRemove)) {
            e.preventDefault();
            loadReportesPanel(filterChipRemove.dataset.clearReportFilterUrl, {
                push: true,
                scroll: false,
                cache: false,
            });
            return;
        }

        const searchClear = e.target.closest('#clear-reports-search');
        if (searchClear && getReportesPanel()?.contains(searchClear)) {
            e.preventDefault();
            const search = searchClear.closest('.users-filter-search')?.querySelector('#search');
            const form = search?.closest('form');
            if (!search || !form) return;
            search.value = '';
            searchClear.classList.add('hidden');
            loadReportesPanel(buildReportesUrlFromForm(form), {
                push: true,
                scroll: false,
                search: true,
                cache: false
            }).then(replaced => {
                if (replaced) restoreReportSearchFocus();
            });
            return;
        }

        const filterSectionToggle = e.target.closest('[data-reports-filter-section-toggle]');
        if (filterSectionToggle && getReportesPanel()?.contains(filterSectionToggle)) {
            const section = filterSectionToggle.closest('[data-reports-filter-section]');
            const willOpen = !section?.classList.contains('is-open');
            if (typeof window.setFilterSectionExpanded === 'function') {
                window.setFilterSectionExpanded(section, willOpen);
            } else {
                section?.classList.toggle('is-open', willOpen);
            }
            const icon = filterSectionToggle.querySelector('i');
            icon?.classList.toggle('fa-chevron-down', willOpen);
            icon?.classList.toggle('fa-chevron-right', !willOpen);
            return;
        }

        const filterOption = e.target.closest('[data-reports-filter-target]');
        if (filterOption && getReportesPanel()?.contains(filterOption)) {
            const form = filterOption.closest('form');
            const control = form?.elements.namedItem(filterOption.dataset.reportsFilterTarget);
            if (control) control.value = filterOption.dataset.reportsFilterValue || '';
            syncReportsFilterPanel();
            return;
        }

        const filterToggle = e.target.closest('#reports-filter-toggle');
        if (filterToggle && getReportesPanel()?.contains(filterToggle)) {
            const filterPanel = document.getElementById('reports-filter-panel');
            const willOpen = filterPanel?.classList.contains('is-collapsed');
            if (willOpen) {
                reportsFilterDraftSnapshot = window.AppFilterPanel?.capture(document.getElementById('reports-filter-form')) || null;
                reportsPageSizeController?.close();
            }
            filterPanel?.classList.toggle('is-collapsed', !willOpen);
            filterToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            if (willOpen) {
                syncReportsFilterPanel();
                filterPanel?.querySelector('button, select, input, a')?.focus();
            }
            return;
        }

        const filterCancel = e.target.closest('#reports-filter-cancel');
        if (filterCancel && getReportesPanel()?.contains(filterCancel)) {
            closeReportsFilter({ reset: true });
            document.getElementById('reports-filter-toggle')?.focus();
            return;
        }

        const rowMenuButton = e.target.closest('.reports-row-menu-button');
        if (rowMenuButton && getReportesPanel()?.contains(rowMenuButton)) {
            e.preventDefault();
            if (rowMenuButton.getAttribute('aria-expanded') === 'true') closeReportsRowMenus({ restoreFocus: true });
            else openReportsRowMenu(rowMenuButton);
            return;
        }

        const reportDetail = e.target.closest('.report-menu-detail');
        if (reportDetail && getReportesPanel()?.contains(reportDetail)) {
            const row = reportDetail.closest('.publication-card');
            closeReportsRowMenus();
            row?.querySelector('button[title="Ver detalles"]')?.click();
            return;
        }

        const retry = e.target.closest('[data-retry-reports]');
        if (retry && getReportesPanel()?.contains(retry)) {
            e.preventDefault();
            loadReportesPanel(window.location.href, { push: false, scroll: false, cache: false });
            return;
        }

        const tabButton = e.target.closest('.tab-filter');
        if (tabButton && getReportesPanel()?.contains(tabButton)) {
            updateActiveTab(tabButton);
            const url = buildTabPrefetchUrl(tabButton);
            if (url) loadReportesPanel(url, { push: true, scroll: false });
            return;
        }

        const link = e.target.closest('a[href]');
        if (!link || !getReportesPanel()?.contains(link)) return;
        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || link.target || link.hasAttribute('download')) return;
        if (!isReportesIndexUrl(link.href)) return;

        e.preventDefault();
        loadReportesPanel(link.href, { push: true, scroll: true });
    });

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.users-filter-popover-wrap, .ts-dropdown, [data-open-filter-section], [data-clear-report-filter-url]')) closeReportsFilter({ reset: true });
        if (!e.target.closest('.reports-row-actions, .reports-row-menu')) closeReportsRowMenus();
    });

    document.addEventListener('keydown', function(e) {
        const openRowMenu = document.querySelector('.reports-row-menu:not(.hidden)');
        if (openRowMenu && ['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(e.key)) {
            const items = Array.from(openRowMenu.querySelectorAll('[role="menuitem"]'));
            if (!items.length) return;
            e.preventDefault();
            const current = items.indexOf(document.activeElement);
            const next = e.key === 'Home'
                ? 0
                : e.key === 'End'
                    ? items.length - 1
                    : e.key === 'ArrowDown'
                        ? (current + 1 + items.length) % items.length
                        : (current - 1 + items.length) % items.length;
            items[next].focus();
            return;
        }

        if (e.key !== 'Escape') return;
        if (document.querySelector('#reports-filter-panel:not(.is-collapsed)')) {
            closeReportsFilter({ reset: true });
            document.getElementById('reports-filter-toggle')?.focus();
        } else if (openRowMenu) {
            closeReportsRowMenus({ restoreFocus: true });
        }
    });

    document.addEventListener('mouseover', function(e) {
        const tabButton = e.target.closest('.tab-filter');
        if (tabButton && getReportesPanel()?.contains(tabButton)) {
            const url = buildTabPrefetchUrl(tabButton);
            if (url) prefetchReportesPanel(url);
            return;
        }

        const link = e.target.closest('a[href]');
        if (link && getReportesPanel()?.contains(link) && isReportesIndexUrl(link.href)) {
            prefetchReportesPanel(link.href);
        }
    });

    window.addEventListener('popstate', function() {
        if (isReportesIndexUrl(window.location.href)) {
            loadReportesPanel(window.location.href, { push: false, scroll: false });
        }
    });
    
    function collectAllReportButtons() {
        // Recolectar todos los botones de reporte en orden
        allReportButtons = [];
        
        // Recorrer el contenedor de publicaciones y recolectar todos los botones de "Ver detalles"
        document.querySelectorAll('.publication-card-wrapper').forEach((card, idx) => {
            const eyeBtn = card.querySelector('button[title="Ver detalles"]');
            if (eyeBtn) {
                allReportButtons.push(eyeBtn);
                console.log(`📌 Botón ${idx}: ID=${eyeBtn.dataset.publicationId}, Tipo=${eyeBtn.dataset.tipo}`);
            }
        });
        
        console.log(`✅ Recolectados ${allReportButtons.length} reportes`);
    }
    
    function updateNavigationArrows() {
        const prevBtn = document.getElementById('report-nav-prev');
        const nextBtn = document.getElementById('report-nav-next');
        const navContainer = document.getElementById('report-nav-container');
        
        if (!prevBtn || !nextBtn || !navContainer) return;
        
        // Mostrar/ocultar el contenedor solo si hay un modal abierto
        const openModal = document.querySelector('.report-modal-overlay:not(.hidden)');
        
        if (!openModal || allReportButtons.length <= 1) {
            navContainer.classList.add('hidden');
            return;
        }
        
        navContainer.classList.remove('hidden');
        
        console.log(`📍 Estado de navegación: currentReportIndex=${currentReportIndex}, total=${allReportButtons.length}, currentPublicationId=${currentPublicationId}`);
        
        // Mostrar/ocultar flecha anterior
        if (currentReportIndex > 0) {
            prevBtn.classList.remove('hidden');
            console.log(`✅ Flecha anterior visible (index > 0: ${currentReportIndex} > 0)`);
        } else {
            prevBtn.classList.add('hidden');
            console.log(`❌ Flecha anterior oculta (index = 0: ${currentReportIndex})`);
        }
        
        // Mostrar/ocultar flecha siguiente
        if (currentReportIndex < allReportButtons.length - 1) {
            nextBtn.classList.remove('hidden');
            console.log(`✅ Flecha siguiente visible (index < max: ${currentReportIndex} < ${allReportButtons.length - 1})`);
        } else {
            nextBtn.classList.add('hidden');
            console.log('❌ Flecha siguiente oculta');
        }
    }
    
    function navigateToReport(index) {
        if (index < 0 || index >= allReportButtons.length) {
            console.warn(`❌ Índice inválido: ${index}`);
            return;
        }
        
        console.log(`🔄 Navegando de #${currentReportIndex + 1} a #${index + 1}`);
        
        // Actualizar índice
        currentReportIndex = index;
        const btn = allReportButtons[index];
        
        if (btn) {
            console.log(`👆 Simulando click en reporte #${index + 1}`);

            // showModalBase closes the previous detail only after the next
            // report has been prepared. Keeping that operation atomic avoids
            // leaving the page scroll locked if rendering the next report fails.
            const navigatingBetweenReports = Boolean(document.querySelector('.report-modal-overlay:not(.hidden)'));
            window.isNavigating = navigatingBetweenReports;

            try {
                btn.click();
            } finally {
                window.isNavigating = false;
            }

            updateNavigationArrows();
        }
    }
    
    window.navigateToPrevReport = function() {
        console.log('🔙 Navegar al anterior - función llamada');
        navigateToReport(currentReportIndex - 1);
    };
    
    window.navigateToNextReport = function() {
        console.log('🔜 Navegar al siguiente - función llamada');
        navigateToReport(currentReportIndex + 1);
    };
    
    // Usar delegación de eventos a nivel de documento para las flechas
    document.addEventListener('click', function(e) {
        // Verificar si el click es en alguna de las flechas
        const prevBtn = e.target.closest('#report-nav-prev');
        const nextBtn = e.target.closest('#report-nav-next');
        
        if (prevBtn) {
            console.log('✅ Click en flecha anterior - evento capturado');
            e.preventDefault();
            e.stopPropagation();
            window.navigateToPrevReport();
            return false;
        }
        
        if (nextBtn) {
            console.log('✅ Click en flecha siguiente - evento capturado');
            e.preventDefault();
            e.stopPropagation();
            window.navigateToNextReport();
            return false;
        }
    }, true); // Captura = true para ejecutarse primero
    
    // Teclado: flechas izquierda/derecha
    document.addEventListener('keydown', function(e) {
        const filePreviewOpen = document.getElementById('archivo-preview-overlay') && !document.getElementById('archivo-preview-overlay').classList.contains('hidden');
        if (filePreviewOpen) return;

        const openModal = document.querySelector('.report-modal-overlay:not(.hidden)');
        if (!openModal) return;
        
        if (e.key === 'ArrowLeft') {
            e.preventDefault();
            navigateToPrevReport();
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            navigateToNextReport();
        }
    });
    
    // Llamar inicialmente para recolectar botones
    collectAllReportButtons();
    
    // Función simple para mostrar modal - GLOBAL (original)
    function updateReportHeaderTitleSpacing(modal) {
        const header = modal?.querySelector('.report-header');
        const title = header?.querySelector('.modal-titulo');
        if (!header || !title) return;

        const lineHeight = Number.parseFloat(window.getComputedStyle(title).lineHeight);
        const titleHeight = title.getBoundingClientRect().height;
        const isMultiline = Number.isFinite(lineHeight) && titleHeight > lineHeight * 1.5;

        header.classList.toggle('has-multiline-title', isMultiline);
    }

    window.showModalBase = function(modalId, skipAnimation = false) {
        const modal = document.getElementById(modalId);
        if (!modal?.classList.contains('report-modal-overlay')) return false;

        if (modal._closeTimer) {
            clearTimeout(modal._closeTimer);
            modal._closeTimer = null;
        }

        // A report detail is a single-layer flow: never leave another detail underneath.
        document.querySelectorAll('.report-modal-overlay:not(.hidden)').forEach((openModal) => {
            if (openModal === modal) return;

            if (openModal._closeTimer) {
                clearTimeout(openModal._closeTimer);
                openModal._closeTimer = null;
            }

            openModal.classList.add('hidden');
            openModal.setAttribute('aria-hidden', 'true');
        });

        modal._previouslyFocusedElement = document.activeElement;
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        syncReportPageScroll();

        const content = modal.querySelector('.publication-detail-modal');
        const revealContent = () => {
            if (!content || modal.classList.contains('hidden')) return;
            content.style.transform = 'translateY(0) scale(1)';
            content.style.opacity = '1';
        };

        if (skipAnimation) revealContent();
        else window.setTimeout(revealContent, 50);

        requestAnimationFrame(() => {
            updateReportHeaderTitleSpacing(modal);
            modal.querySelector('.modal-cerrar')?.focus({ preventScroll: true });
        });

        return true;
    }

    let reportHeaderResizeFrame = null;
    window.addEventListener('resize', () => {
        if (reportHeaderResizeFrame) cancelAnimationFrame(reportHeaderResizeFrame);

        reportHeaderResizeFrame = requestAnimationFrame(() => {
            document.querySelectorAll('.report-modal-overlay:not(.hidden)').forEach((modal) => {
                updateReportHeaderTitleSpacing(modal);
            });
            reportHeaderResizeFrame = null;
        });
    });
    
    // Envoltura de showModal que incluye actualización de navegación
    window.showModal = function(modalId) {
        // Recolectar botones cuando se abre un modal
        collectAllReportButtons();
        
        // Re-establecer el índice correcto basado en el currentPublicationId
        if (currentPublicationId) {
            currentReportIndex = allReportButtons.findIndex(btn => btn.dataset.publicationId === currentPublicationId);
            console.log(`🔄 Índice actualizado: #${currentReportIndex + 1} de ${allReportButtons.length}`);
        }
        
        // Si estamos navegando, no hacer animación
        const skipAnimation = window.isNavigating || false;
        
        // Llamar a la función base
        const result = showModalBase(modalId, skipAnimation);
        
        // Actualizar flechas
        updateNavigationArrows();
        
        return result;
    }
    
    // Función para cerrar modal - GLOBAL
    window.closeModal = function(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal?.classList.contains('report-modal-overlay') || modal.classList.contains('hidden')) return;
        if (modal._closeTimer) return;

        const content = modal.querySelector('.publication-detail-modal');
        if (content) {
            content.style.transform = 'translateY(12px) scale(0.985)';
            content.style.opacity = '0';
        }

        const closeDelay = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 170;
        modal._closeTimer = window.setTimeout(() => {
            modal.classList.add('hidden');
            modal.setAttribute('aria-hidden', 'true');
            modal._closeTimer = null;

            document.getElementById('report-nav-container')?.classList.add('hidden');

            syncReportPageScroll();

            if (modal._previouslyFocusedElement?.isConnected) {
                modal._previouslyFocusedElement.focus({ preventScroll: true });
            }
        }, closeDelay);
    }
    
    // Configurar eventos de cierre para todos los modales
    document.querySelectorAll('.report-modal-overlay').forEach(modal => {
        const closeBtn = modal.querySelector('.modal-cerrar');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                closeModal(modal.id);
            });
        }
        
        // Cerrar al hacer click fuera del contenido
        modal.addEventListener('click', (e) => {
            // No cerrar si el click es en el contenedor de navegación
            const navContainer = document.getElementById('report-nav-container');
            if (navContainer && (navContainer === e.target || navContainer.contains(e.target))) {
                console.log('❌ Click ignorado - pertenece al contenedor de navegación');
                e.stopPropagation();
                return false;
            }
            
            // Solo cerrar si el click es directamente en el modal (el fondo)
            if (e.target === modal) {
                console.log('✅ Cerrando modal - click en el fondo');
                closeModal(modal.id);
            }
        });
        
        // Cerrar con ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeModal(modal.id);
            } else if (e.key === 'Tab' && !modal.classList.contains('hidden')) {
                const focusable = Array.from(modal.querySelectorAll(
                    'button:not([disabled]):not([hidden]), a[href], textarea:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])'
                )).filter((element) => element.offsetParent !== null);

                if (!focusable.length) return;
                const first = focusable[0];
                const last = focusable[focusable.length - 1];

                if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            }
        });
    });
    
    // Cerrar modal de rechazo con ESC
    document.addEventListener('keydown', (e) => {
        const rejectModal = document.getElementById('reject-modal');
        if (!rejectModal || rejectModal.classList.contains('hidden')) return;
        if (e.key === 'Escape') {
            e.preventDefault();
            closeRejectModal();
        } else if (e.key === 'Tab') {
            const focusable = Array.from(rejectModal.querySelectorAll('button:not([disabled]), textarea:not([disabled])'));
            if (focusable.length) {
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            }
        }
    });

    document.addEventListener('click', (e) => {
        const rejectModal = document.getElementById('reject-modal');
        if (e.target.closest('[data-reject-dialog-overlay]') && !rejectModal.classList.contains('hidden')) closeRejectModal();
    });
    
    // === CONFIGURAR BOTONES DE APERTURA ===
    function bindReportModalOpeners() {
    
    // Alcoholimetría
    document.querySelectorAll('.ver-detalle-alcohol:not([data-report-modal-bound])').forEach(btn => {
        btn.dataset.reportModalBound = 'true';
        btn.addEventListener('click', function() {
            console.log('🎯 Click en botón Alcoholimetría');
            
            // Recolectar botones si no están recolectados
            if (allReportButtons.length === 0) {
                collectAllReportButtons();
            }
            
            // Guardar el ID del reporte actual
            currentPublicationId = this.dataset.publicationId;
            console.log(`🔍 Buscando publicationId: ${currentPublicationId}`);
            
            // Establecer el índice basado en data-publication-id (más robusto)
            currentReportIndex = allReportButtons.findIndex(btn => btn.dataset.publicationId === currentPublicationId);
            console.log(`📍 Encontrado en índice: ${currentReportIndex}, mostrado como #${currentReportIndex + 1} de ${allReportButtons.length}`);
            
            const modal = document.getElementById('modalAlcoholimetria');
            if (modal) {
                // Datos básicos
                fillBasicData(modal, this.dataset);
                
                // Datos específicos de alcoholimetría
                // Use kebab-case for class names and convert to camelCase to access dataset properties
                const specificFields = [
                    'puntos-revision', 'conductores-no-aptos', 'pruebas-realizadas',
                    'mujeres-no-aptas', 'hombres-no-aptos', 'automoviles-no-aptos',
                    'motocicletas-no-aptas', 'transporte-colectivo-no-apto',
                    'transporte-individual-no-apto', 'transporte-carga-no-apto', 'emergencia-no-apto'
                ];

                function kebabToCamel(s) {
                    return s.replace(/-([a-z])/g, function(_, c) { return c.toUpperCase(); });
                }

                specificFields.forEach(kebab => {
                    const element = modal.querySelector(`.modal-${kebab}`);
                    const key = kebabToCamel(kebab);
                    if (element && this.dataset[key] !== undefined && this.dataset[key] !== '') {
                        element.textContent = this.dataset[key];
                    }
                });

                // Municipio y Distrito
                const geoFields = ['municipio', 'distrito'];
                geoFields.forEach(field => {
                    const element = modal.querySelector(`.modal-${field}`);
                    if (element && this.dataset[field]) {
                        element.textContent = field === 'distrito'
                            ? formatTerritorialLabel(this.dataset[field])
                            : this.dataset[field];
                    }
                });
                
                // Llenar archivos y comentarios
                fillFilesAndComments(modal, this.dataset);
            }
            
            showModal('modalAlcoholimetria');
        });
    });
    
    // Seguridad Vial
    document.querySelectorAll('.ver-detalle-seguridad:not([data-report-modal-bound])').forEach(btn => {
        btn.dataset.reportModalBound = 'true';
        btn.addEventListener('click', function() {
            console.log('🎯 Click en botón Seguridad Vial');
            
            // Recolectar botones si no están recolectados
            if (allReportButtons.length === 0) {
                collectAllReportButtons();
            }
            
            // Guardar el ID del reporte actual
            currentPublicationId = this.dataset.publicationId;
            console.log(`🔍 Buscando publicationId: ${currentPublicationId}`);
            
            // Establecer el índice basado en data-publication-id (más robusto)
            currentReportIndex = allReportButtons.findIndex(btn => btn.dataset.publicationId === currentPublicationId);
            console.log(`📍 Encontrado en índice: ${currentReportIndex}, mostrado como #${currentReportIndex + 1} de ${allReportButtons.length}`);
            
            const modal = document.getElementById('modalSeguridadVial');
            if (modal) {
                // Datos básicos
                fillBasicData(modal, this.dataset);
                
                // Datos específicos de seguridad vial
                const specificFields = ['lugar', 'promotor', 'participantes', 'actividad', 'municipio', 'distrito'];
                specificFields.forEach(field => {
                    const element = modal.querySelector(`.modal-${field}`);
                    if (element && this.dataset[field]) {
                        element.textContent = this.dataset[field];
                    }
                });
                
                // Llenar archivos y comentarios
                fillFilesAndComments(modal, this.dataset);
            }
            
            showModal('modalSeguridadVial');
        });
    });
    
    // Observatorio
    document.querySelectorAll('.ver-detalle-observatorio:not([data-report-modal-bound])').forEach(btn => {
        btn.dataset.reportModalBound = 'true';
        btn.addEventListener('click', function() {
            console.log('🎯 Click en botón Observatorio');
            
            // Recolectar botones si no están recolectados
            if (allReportButtons.length === 0) {
                collectAllReportButtons();
            }
            
            // Guardar el ID del reporte actual
            currentPublicationId = this.dataset.publicationId;
            console.log(`🔍 Buscando publicationId: ${currentPublicationId}`);
            
            // Establecer el índice basado en data-publication-id (más robusto)
            currentReportIndex = allReportButtons.findIndex(btn => btn.dataset.publicationId === currentPublicationId);
            console.log(`📍 Encontrado en índice: ${currentReportIndex}, mostrado como #${currentReportIndex + 1} de ${allReportButtons.length}`);
            
            const modal = document.getElementById('modalObservatorio');
            if (modal) {
                // Datos básicos
                fillBasicData(modal, this.dataset);
                
                // Datos específicos del observatorio
                const specificFields = [
                    'municipio', 'distrito', 'totalLesiones',
                    'lesionesGraves', 'lesionesModeradas', 'lesionesLeves'
                ];
                
                specificFields.forEach(field => {
                    const element = modal.querySelector(`.modal-${field}`);
                    if (element && this.dataset[field]) {
                        element.textContent = this.dataset[field];
                    }
                });
                
                // Llenar archivos y comentarios
                fillFilesAndComments(modal, this.dataset);
            }
            
            showModal('modalObservatorio');
        });
    });
    
    // Grupos Vulnerables
    document.querySelectorAll('.ver-detalle-grupos-vulnerables:not([data-report-modal-bound])').forEach(btn => {
        btn.dataset.reportModalBound = 'true';
        btn.addEventListener('click', function() {
            console.log('🎯 Click en botón Grupos Vulnerables');
            
            // Recolectar botones si no están recolectados
            if (allReportButtons.length === 0) {
                collectAllReportButtons();
            }
            
            // Guardar el ID del reporte actual
            currentPublicationId = this.dataset.publicationId;
            console.log(`🔍 Buscando publicationId: ${currentPublicationId}`);
            
            // Establecer el índice basado en data-publication-id (más robusto)
            currentReportIndex = allReportButtons.findIndex(btn => btn.dataset.publicationId === currentPublicationId);
            console.log(`📍 Encontrado en índice: ${currentReportIndex}, mostrado como #${currentReportIndex + 1} de ${allReportButtons.length}`);
            
            const modal = document.getElementById('modalGruposVulnerables');
            if (modal) {
                // Datos básicos (título, usuario, fecha, descripción, etc)
                fillBasicData(modal, this.dataset);
                
                // Datos específicos de Grupos Vulnerables (desde data attributes)
                const specificFields = ['lugar', 'promotor', 'participantes', 'actividad', 'municipio', 'distrito'];
                specificFields.forEach(field => {
                    const element = modal.querySelector(`.modal-${field}`);
                    if (element && this.dataset[field]) {
                        element.textContent = this.dataset[field];
                    }
                });
                
                // Llenar archivos y comentarios
                fillFilesAndComments(modal, this.dataset);
            }
            
            showModal('modalGruposVulnerables');
        });
    });
    
    }

    bindReportModalOpeners();

    // Función para llenar datos básicos
    function fillBasicData(modal, dataset) {
        // Datos básicos comunes
        const basicFields = {
            'modal-titulo': dataset.titulo,
            'modal-folio': dataset.folio,
            // Mostrar la fecha de la actividad directamente bajo el título (sin prefijo)
            'modal-fecha-actividad': dataset.fechaActividad || dataset.fecha,
            // La fecha de publicación se muestra en la zona superior derecha (reemplaza 'Subido por')
            'modal-fecha-publicacion': dataset.fecha,
            'modal-usuario': dataset.usuario
        };
        
        Object.entries(basicFields).forEach(([className, value]) => {
            modal.querySelectorAll(`.${className}`).forEach((element) => {
                if (!value) return;
                element.textContent = value;

                if (className === 'modal-titulo') {
                    element.setAttribute('title', value);
                }
            });
        });

        const folioMeta = modal.querySelector('.report-folio-meta');
        if (folioMeta) {
            const hasFolio = Boolean(String(dataset.folio || '').trim());
            folioMeta.classList.toggle('hidden', !hasFolio);
            folioMeta.hidden = !hasFolio;
        }

        const rawUpdatedValue = String(dataset.actualizado ?? '').trim();
        const hiddenUpdatedValues = new Set([
            '', '-', '—', 'null', 'undefined',
            'sin modificaciones', 'sin modificación', 'sin actualizaciones'
        ]);
        const hasUpdatedValue = !hiddenUpdatedValues.has(rawUpdatedValue.toLocaleLowerCase('es-MX'));

        modal.querySelectorAll('.modal-updated-meta').forEach((element) => {
            element.classList.toggle('hidden', !hasUpdatedValue);
            element.hidden = !hasUpdatedValue;
            element.style.display = hasUpdatedValue ? '' : 'none';
            const valueElement = element.querySelector('.modal-actualizado');
            if (valueElement) {
                valueElement.textContent = hasUpdatedValue ? rawUpdatedValue : '';
            }
        });

        modal.querySelectorAll('.report-meta-grid').forEach((element) => {
            element.classList.toggle('has-update', hasUpdatedValue);
        });

        const descripcion = (dataset.descripcion || '').trim();
        const hasDescription = descripcion.length > 0 && descripcion !== 'Sin descripción adicional.';
        const descripcionSection = modal.querySelector('.descripcion-section');
        const descripcionSeparator = modal.querySelector('.descripcion-separator');

        if (descripcionSection) {
            descripcionSection.style.display = hasDescription ? 'block' : 'none';
        }

        if (descripcionSeparator) {
            descripcionSeparator.style.display = hasDescription ? 'block' : 'none';
        }

        if (hasDescription) {
            modal.querySelectorAll('.modal-descripcion').forEach((element) => {
                element.textContent = descripcion;
            });
        }

        // Nota: ya no mostramos el cargo del usuario en el modal (solo nombre)

        // Llenar informacion de estado del reporte
        const statusContainer = modal.querySelector('.modal-status-container');
        if (statusContainer) {
            const status = dataset.status || 'publicado';
            const usesEditorialDesign = usesEditorialReportDesign(modal);
            const approvedActorLabel = usesEditorialDesign ? 'Aprobado por' : 'Validado por';
            const rejectedActorLabel = usesEditorialDesign ? 'Rechazado por' : 'Revisado por';
            let statusHTML = '';
            
            if (status === 'aprobado') {
                const approvedBy = dataset.approvedBy || 'Administrador';
                statusHTML = `<div class="status-card status-approved"><span class="status-stamp">Aprobado</span><div><strong>Aprobado</strong><span>${approvedActorLabel} ${escapeHtml(approvedBy)}</span></div></div>`;
            } else if (status === 'rechazado') {
                const rejectedBy = dataset.rejectedBy || 'Administrador';
                const rejectionReason = dataset.rejectionReason || 'No se proporciono motivo';
                statusHTML = `<div class="status-card status-rejected"><span class="status-stamp">Rechazado</span><div><strong>Rechazado</strong><span>${rejectedActorLabel} ${escapeHtml(rejectedBy)}</span></div><div class="status-reason"><span class="status-reason-label">Motivo de rechazo</span><p class="status-reason-text">${escapeHtml(rejectionReason)}</p></div></div>`;
            } else {
                statusHTML = `<div class="status-card status-pending"><span class="status-stamp">Pendiente</span><div><strong>Pendiente de revisión</strong><span>Esperando validación</span></div></div>`;
            }
            
            statusContainer.innerHTML = statusHTML;
        }

        // Configurar botones de aprobación/rechazo
        const approvalContainer = modal.querySelector('.approval-buttons-container');
        const actionsFooter = modal.querySelector('.modal-actions-footer');
        const footerNote = modal.querySelector('.modal-footer-note');
        const userIsAdminOrCoord = {{ auth()->user()->isAdmin() || auth()->user()->isCoordinator() ? 'true' : 'false' }};
        const status = dataset.status || 'publicado';
        const publicationId = dataset.publicationId;
        const isOwner = dataset.isOwner === 'true';

        modal.classList.remove('has-actions-footer');
        if (actionsFooter) actionsFooter.style.display = 'none';
        if (footerNote) {
            if (status === 'aprobado') {
                footerNote.textContent = 'Aprobado';
            } else if (status === 'rechazado' && isOwner) {
                footerNote.textContent = 'Corrige los datos señalados antes de reenviar';
            } else if (status === 'rechazado') {
                footerNote.textContent = 'Rechazado';
            } else if (isOwner && !userIsAdminOrCoord) {
                footerNote.textContent = 'Enviado para revisión';
            } else {
                footerNote.textContent = 'Pendiente de revisión';
            }
        }

        if (approvalContainer) {
            // Limpiar contenido previo del contenedor
            approvalContainer.innerHTML = '';
            approvalContainer.style.display = 'none';
            
            // Si es rechazado y el usuario es el autor, mostrar botón de reenvío
            if (status === 'rechazado' && isOwner) {
                if (actionsFooter) {
                    actionsFooter.style.display = 'flex';
                }
                modal.classList.add('has-actions-footer');
                approvalContainer.style.display = 'flex';
                approvalContainer.innerHTML = `
                    <button type="button" onclick="resubmitReport(${publicationId})" class="reenviar-reporte">
                        Reenviar para revisión
                    </button>
                `;
            }
            // Si es pendiente o rechazado y el usuario es Admin/Coordinador, mostrar botones de aprobar/rechazar
            else if (userIsAdminOrCoord && status !== 'aprobado') {
                if (actionsFooter) {
                    actionsFooter.style.display = 'flex';
                }
                modal.classList.add('has-actions-footer');
                approvalContainer.style.display = 'flex';
                approvalContainer.innerHTML = `
                    <div class="approval-button-row">
                        <button type="button" class="rechazar-reporte">
                            Rechazar
                        </button>
                        <button type="button" class="aprobar-reporte">
                            Aprobar
                        </button>
                    </div>
                `;
                
                // Re-attach event handlers
                const newAprobarBtn = approvalContainer.querySelector('.aprobar-reporte');
                const newRechazarBtn = approvalContainer.querySelector('.rechazar-reporte');
                
                if (newAprobarBtn) {
                    newAprobarBtn.onclick = function() {
                        approveReport(publicationId);
                    };
                }
                
                if (newRechazarBtn) {
                    newRechazarBtn.onclick = function() {
                        const titulo = dataset.titulo || 'este reporte';
                        showRejectModal(publicationId, titulo, getReportTypeFromContext(modal));
                    };
                }
            } else {
                approvalContainer.style.display = 'none';
            }
        }
    }
    
    // Función para llenar archivos y comentarios
    function getReportModalFromContext(element) {
        const reportModal = element?.matches?.('.publication-detail-modal')
            ? element
            : element?.closest?.('.publication-detail-modal') || element?.querySelector?.('.publication-detail-modal');

        return reportModal || null;
    }

    function getReportTypeFromContext(element) {
        return getReportModalFromContext(element)?.dataset.reportType || '';
    }

    function usesEditorialReportDesign(element) {
        const reportModal = getReportModalFromContext(element);

        return reportModal?.dataset.reportLayout === 'editorial'
            || [
                'alcoholimetria',
                'observatorio de lesiones',
                'seguridad_vial',
                'grupos_vulnerables',
            ].includes(reportModal?.dataset.reportType);
    }

    function getCommentsCounterLabel(modal, count) {
        return usesEditorialReportDesign(modal)
            ? `Comentarios · ${count}`
            : `Comentarios (${count})`;
    }

    function fillFilesAndComments(modal, dataset) {
        // Archivos adjuntos
        const archivosContainer = modal.querySelector('.modal-archivos');
        const useSpreadsheetThumbnails = usesEditorialReportDesign(modal);
        if (archivosContainer && dataset.archivos) {
            try {
                const archivos = JSON.parse(dataset.archivos);
                archivosContainer.innerHTML = '';
                const filesCount = modal.querySelector('.modal-archivos-count');
                if (filesCount) filesCount.textContent = archivos.length;
                const btnDescargarTodos = modal.querySelector('.descargar-todos-archivos');
                if (btnDescargarTodos) btnDescargarTodos.hidden = archivos.length === 0;

                if (archivos.length === 0) {
                    archivosContainer.innerHTML = '<p class="report-empty-state">Sin archivos adjuntos</p>';
                }
                
                // Guardar lista de archivos en el modal para el botón "Descargar Todos"
                modal.dataset.archivosJson = dataset.archivos;

                const previewFiles = archivos.map((archivo) => {
                    const fileName = archivo.name || archivo;
                    const fileId = archivo.id || null;
                    const extension = fileName.split('.').pop().toLowerCase();

                    return {
                        id: fileId,
                        name: fileName,
                        extension,
                        size: Number(archivo.size || 0),
                        publicUrl: archivo.public_url || null,
                        canPreview: fileId && ['pdf', 'jpg', 'jpeg', 'png', 'xlsx', 'xls'].includes(extension),
                    };
                });
                
                previewFiles.forEach((archivo, index) => {
                    const fileName = archivo.name;
                    const fileId = archivo.id;
                    const extension = archivo.extension;
                    const { icono, color } = obtenerEstiloArchivo(extension);
                    const canPreview = archivo.canPreview;
                    const safeFileName = escapeHtml(fileName);
                    const fileSize = formatFileSize(archivo.size);
                    const thumbHtml = getAttachmentThumbHtml(archivo, icono, color, safeFileName, useSpreadsheetThumbnails);
                    const previewTitle = canPreview ? 'Previsualizar archivo' : 'Previsualizacion no disponible';
                    
                    archivosContainer.innerHTML += `
                        <div class="archivo-preview-card ${canPreview ? 'cursor-pointer' : ''}" data-file-id="${fileId}" data-file-name="${safeFileName}" data-extension="${extension}" data-file-index="${index}" title="${canPreview ? 'Abrir previsualizacion' : 'Previsualizacion no disponible'}">
                            <div class="archivo-thumb" data-thumbnail-index="${index}">
                                ${thumbHtml}
                            </div>
                            <div class="archivo-actions" aria-label="Acciones del archivo">
                                <button type="button" class="archivo-action archivo-view" title="${previewTitle}" aria-label="${previewTitle}" ${canPreview ? '' : 'disabled'}>
                                    <i class="fas fa-eye text-xs" aria-hidden="true"></i>
                                </button>
                                <button type="button" class="archivo-action descargar-archivo" title="Descargar" aria-label="Descargar" data-file-id="${fileId}">
                                    <i class="fas fa-download text-xs" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="archivo-meta">
                                <p class="archivo-nombre" title="${safeFileName}">
                                    ${safeFileName}
                                </p>
                                <p class="archivo-detalle">
                                    ${extension.toUpperCase()} - ${fileSize}
                                </p>
                            </div>
                        </div>
                    `;
                });
                
                // Configurar botón "Descargar Todos" si existe
                archivosContainer.dataset.previewFiles = JSON.stringify(previewFiles);
                schedulePreviewPreload(previewFiles, modal);

                archivosContainer.querySelectorAll('.archivo-preview-card').forEach((card) => {
                    let previewPreloaded = false;
                    const preloadFromCard = () => {
                        const detailOverlay = card.closest('.report-modal-overlay');
                        if (previewPreloaded || !card.isConnected || detailOverlay?.classList.contains('hidden')) return;
                        previewPreloaded = true;
                        const fileIndex = Number(card.dataset.fileIndex || 0);
                        preloadArchivoPreview(previewFiles[fileIndex]);
                    };

                    card.addEventListener('pointerdown', preloadFromCard, { once: true });
                    card.addEventListener('focusin', preloadFromCard, { once: true });
                });

                hydrateAttachmentThumbnails(archivosContainer, previewFiles);

                if (btnDescargarTodos) {
                    btnDescargarTodos.replaceWith(btnDescargarTodos.cloneNode(true));
                    const newBtn = modal.querySelector('.descargar-todos-archivos');
                    newBtn.addEventListener('click', function() {
                        window.location.href = `/reportes/${dataset.publicationId}/download-all`;
                    });
                }
            } catch (e) {
                console.error('Error parsing archivos:', e);
            }
        }
        
        // Comentarios
        const comentariosContainer = modal.querySelector('.modal-comentarios');
        const comentariosToggle = modal.querySelector('.comentarios-toggle');
        const comentariosContainerDiv = modal.querySelector('.comentarios-container');
        
        if (comentariosContainer && dataset.comentarios) {
            try {
                const comentarios = JSON.parse(dataset.comentarios);
                
                // Guardar comentarios originales en el modal para uso posterior
                modal.dataset.comentariosJson = dataset.comentarios;
                
                renderComments(comentariosContainer, comentarios);
                
                // Mostrar el botón de toggle y actualizar contador
                if (comentariosToggle) {
                    comentariosToggle.style.display = 'flex';
                    const contadorSpan = comentariosToggle.querySelector('.contador-comentarios');
                    const icono = comentariosToggle.querySelector('.icono-chevron');
                    const usesEditorialDesign = usesEditorialReportDesign(modal);
                    const shouldExpandComments = usesEditorialDesign || comentarios.length > 0;

                    if (contadorSpan) {
                        contadorSpan.textContent = getCommentsCounterLabel(modal, comentarios.length);
                    }

                    if (comentariosContainerDiv) {
                        comentariosContainerDiv.style.transition = 'none';
                        comentariosContainerDiv.classList.toggle('expanded', shouldExpandComments);
                        requestAnimationFrame(() => {
                            requestAnimationFrame(() => {
                                comentariosContainerDiv.style.removeProperty('transition');
                            });
                        });
                    }

                    if (icono) {
                        icono.style.transform = shouldExpandComments ? 'rotate(180deg)' : 'rotate(0deg)';
                    }
                    comentariosToggle.setAttribute('aria-expanded', shouldExpandComments ? 'true' : 'false');
                    
                    // Agregar evento de click al toggle
                    comentariosToggle.onclick = function(e) {
                        e.preventDefault();
                        const isExpanded = comentariosContainerDiv.classList.contains('expanded');
                        
                        if (isExpanded) {
                            comentariosContainerDiv.classList.remove('expanded');
                        } else {
                            comentariosContainerDiv.classList.add('expanded');
                        }
                        comentariosToggle.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
                        
                        // Rotar el icono
                        const icono = comentariosToggle.querySelector('.icono-chevron');
                        if (icono) {
                            icono.style.transform = isExpanded ? 'rotate(0deg)' : 'rotate(180deg)';
                        }
                    };
                }

                // Marcar como vistos los comentarios (si aplica) y actualizar la UI
                fetch(`/reportes/${dataset.publicationId}/comentarios/mark-seen`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success && Array.isArray(data.updated_ids) && data.updated_ids.length > 0) {
                        // Marcar en la estructura local y re-renderizar (per-user flag)
                        comentarios.forEach(c => {
                            if (data.updated_ids.includes(c.id)) c.seen_by_current_user = true;
                        });
                        
                        // Actualizar también el dataset
                        modal.dataset.comentariosJson = JSON.stringify(comentarios);
                        
                        renderComments(comentariosContainer, comentarios);

                        // Also hide the unread dot on the publication card for this user
                        try {
                            const card = document.querySelector(`.publication-card[data-publication-id="${dataset.publicationId}"]`);
                            if (card) {
                                const dot = card.querySelector('.absolute.-top-0\.5.-right-0\.5');
                                if (dot) dot.remove();
                            }
                        } catch (e) {
                            // ignore
                        }
                    }
                })
                .catch(err => console.error('Error marcando comentarios como vistos:', err));
            } catch (e) {
                console.error('Error parsing comentarios:', e);
            }
        }

        // Guardar el publication ID en el modal para envío de comentarios
        modal.dataset.publicationId = dataset.publicationId;

        // Mostrar/ocultar formulario de comentarios según permisos
        const comentarioForm = modal.querySelector('.comentario-form-container');
        const comentarioNoPermisos = modal.querySelector('.comentario-no-permisos');
        const isOwner = dataset.isOwner === 'true';
        const userRole = '{{ auth()->user()->role->name ?? "" }}';
        
        // Admin/Coordinador siempre pueden comentar, Operador solo en sus propias publicaciones
        if (comentarioForm && comentarioNoPermisos) {
            if (userRole === 'Administrador' || userRole === 'Coordinador' || (userRole === 'Operador' && isOwner)) {
                comentarioForm.style.display = 'block';
                comentarioNoPermisos.style.display = 'none';
            } else {
                comentarioForm.style.display = 'none';
                comentarioNoPermisos.style.display = 'block';
            }
        }
    }

    // Función para renderizar comentarios
    function renderComments(container, comentarios) {
        container.innerHTML = '';
        
        if (comentarios.length > 0) {
                comentarios.forEach(comentario => {
                    const userName = comentario.user?.name || 'Usuario';
                    const userDistrict = comentario.user?.district || 'Sin distrito';
                    const userPhotoUrl = comentario.user?.profile_photo_url || '{{ asset('images/default_pfp.svg.png') }}';
                    const usesEditorialDesign = usesEditorialReportDesign(container);
                    const userMeta = usesEditorialDesign ? formatTerritorialLabel(userDistrict) : userDistrict;
                    const participantType = comentario.participant?.type === 'author' ? 'author' : 'reviewer';
                    const participantLabel = comentario.participant?.label || (participantType === 'author' ? 'Autor' : 'Revisor');
                    const participantRole = comentario.participant?.role || '';
                    const participantAccessibleLabel = participantRole && participantType === 'reviewer'
                        ? `${participantLabel}, ${participantRole}`
                        : participantLabel;
                    const avatarHtml = `<img src="${escapeHtml(userPhotoUrl)}" alt="Foto de ${escapeHtml(userName)}" class="w-8 h-8 rounded-full object-cover border border-slate-200 shadow-sm flex-shrink-0">`;

                    // Prefer an ISO timestamp from the server and format it in the user's local timezone in the browser.
                    let dateStr = comentario.date || '';
                    let timeStr = comentario.time || '';
                    if (comentario.created_at_iso) {
                        try {
                            const dt = new Date(comentario.created_at_iso);
                            if (!isNaN(dt.getTime())) {
                                const d = String(dt.getDate()).padStart(2, '0');
                                const m = String(dt.getMonth() + 1).padStart(2, '0');
                                const y = dt.getFullYear();
                                const hh = String(dt.getHours()).padStart(2, '0');
                                const mm = String(dt.getMinutes()).padStart(2, '0');
                                dateStr = `${d}/${m}/${y}`;
                                timeStr = `${hh}:${mm}`;
                            }
                        } catch (e) {
                            // fallback to server-provided date/time
                        }
                    }

                    const tickHtml = (comentario.user && comentario.user.id == CURRENT_USER_ID)
                        ? (comentario.seen_by_current_user ? '<i class="fas fa-check-double text-blue-500" title="Visto"></i>' : '<i class="fas fa-check text-gray-400" title="Enviado"></i>')
                        : '';

                    const editorialReadStateHtml = (comentario.user && comentario.user.id == CURRENT_USER_ID)
                        ? (comentario.seen_by_current_user
                            ? '<span class="comment-read-state" aria-label="Visto"><i class="fas fa-check-double" aria-hidden="true"></i></span>'
                            : '<span class="comment-read-state" aria-label="Enviado"><i class="fas fa-check" aria-hidden="true"></i></span>')
                        : '';

                    if (usesEditorialDesign) {
                        container.insertAdjacentHTML('beforeend', `
                            <article class="comentario-item editorial-comment-item" data-comment-id="${comentario.id}" data-user-id="${comentario.user?.id}">
                                <img src="${escapeHtml(userPhotoUrl)}" alt="Foto de ${escapeHtml(userName)}" class="comment-avatar">
                                <div class="comment-body">
                                    <p class="comment-meta">
                                        <span class="comment-name">${escapeHtml(userName)}</span>
                                        <span class="comment-meta-separator" aria-hidden="true">·</span>
                                        <span class="comment-role comment-role--${participantType}" aria-label="${escapeHtml(participantAccessibleLabel)}" title="${escapeHtml(participantAccessibleLabel)}">${escapeHtml(participantLabel)}</span>
                                        <span class="comment-meta-separator" aria-hidden="true">·</span>
                                        <span class="comment-context">${escapeHtml(userMeta)}</span>
                                    </p>
                                    <p class="comment-text">${escapeHtml(comentario.comment || '')}</p>
                                    <p class="comment-time">
                                        <time>${escapeHtml(dateStr)}, ${escapeHtml(timeStr)}</time>
                                        ${editorialReadStateHtml}
                                    </p>
                                </div>
                            </article>
                        `);
                        return;
                    }

                    container.innerHTML += `
                        <div class="comentario-item relative border rounded-xl px-3 py-2 transition-all duration-200" data-comment-id="${comentario.id}" data-user-id="${comentario.user?.id}">
                            <div class="flex gap-2.5">
                                ${avatarHtml}
                                <div class="flex-1 min-w-0">
                                    <div class="flex justify-between items-start gap-2">
                                        <div class="min-w-0 flex items-baseline gap-2 leading-tight">
                                            <span class="font-semibold text-[#404041] font-lora text-sm truncate">
                                                ${escapeHtml(userName)}
                                            </span>
                                            <span class="text-xs text-gray-500 font-lora truncate">
                                                ${escapeHtml(userMeta)}
                                            </span>
                                        </div>
                                        <div class="text-[11px] text-gray-500 font-lora whitespace-nowrap text-right pt-0.5">
                                            ${escapeHtml(dateStr)} · ${escapeHtml(timeStr)}
                                        </div>
                                    </div>
                                    <p class="m-0 mt-2.5 pr-6 text-gray-800 text-sm leading-snug break-words whitespace-pre-line font-lora min-w-0">${escapeHtml(comentario.comment || '')}</p>
                                </div>
                            </div>
                            <span class="absolute right-3 bottom-2 text-xs leading-none">${tickHtml}</span>
                        </div>
                    `;
            });
        } else {
            const usesEditorialDesign = usesEditorialReportDesign(container);
            container.innerHTML = usesEditorialDesign
                ? '<p class="report-comments-empty"><i class="far fa-comment-alt" aria-hidden="true"></i><span>Aún no hay comentarios en este expediente.</span></p>'
                : `
                    <div class="text-center py-8 text-gray-500 font-lora">
                        <i class="fas fa-comments text-3xl mb-3 text-gray-300"></i>
                        <p class="text-sm">No hay comentarios aún</p>
                    </div>
                `;
        }
    }

    const archivoPreviewState = {
        files: [],
        index: 0,
        renderToken: 0,
        previousFocus: null,
        backgroundDialog: null,
    };
    let pdfJsLoadingPromise = null;
    let archivoPreviewCloseTimer = null;
    let adjacentPreviewTimer = null;
    let adjacentPreviewIdleId = null;
    const archivoPreviewCache = {
        pdf: new Map(),
        pdfLoading: new Map(),
        pdfViews: new Map(),
        spreadsheetFrames: new Map(),
    };

    function openArchivoPreview(files, index) {
        const supportedFiles = files.filter((file) => file.canPreview);
        const selected = files[index];
        const selectedId = selected ? selected.id : null;
        const selectedIndex = supportedFiles.findIndex((file) => String(file.id) === String(selectedId));

        if (!selected || !selected.canPreview || selectedIndex < 0) {
            showToast('Este archivo no tiene previsualización disponible.', 'warning', 3000);
            return;
        }

        prunePreviewCacheForFiles(supportedFiles);
        archivoPreviewState.files = supportedFiles;
        archivoPreviewState.index = selectedIndex;
        cancelAdjacentPreviewPreload();
        const backgroundDialog = document.querySelector('.report-modal-overlay:not(.hidden)');
        archivoPreviewState.backgroundDialog = backgroundDialog ? {
            element: backgroundDialog,
            ariaHidden: backgroundDialog.getAttribute('aria-hidden'),
            wasInert: backgroundDialog.hasAttribute('inert'),
        } : null;
        if (backgroundDialog) {
            backgroundDialog.setAttribute('aria-hidden', 'true');
            backgroundDialog.setAttribute('inert', '');
        }
        renderArchivoPreviewOverlay();

        const overlay = document.getElementById('archivo-preview-overlay');
        if (overlay) {
            if (archivoPreviewCloseTimer) {
                clearTimeout(archivoPreviewCloseTimer);
                archivoPreviewCloseTimer = null;
            }

            overlay.classList.remove('archivo-preview-closing');
            overlay.classList.remove('hidden');
            overlay.style.display = 'block';
            overlay.setAttribute('aria-hidden', 'false');
            archivoPreviewState.previousFocus = document.activeElement;
            syncReportPageScroll();
            requestAnimationFrame(() => document.getElementById('archivo-preview-close')?.focus());
        }

        document.getElementById('report-nav-container')?.classList.add('hidden');
    }

    window.openArchivoPreviewFromCard = function(card, event) {
        if (event && event.target && event.target.closest('.descargar-archivo')) {
            return;
        }

        const container = card.closest('.modal-archivos');
        const fileIndex = Number(card.dataset.fileIndex || 0);

        try {
            const files = JSON.parse((container && container.dataset.previewFiles) ? container.dataset.previewFiles : '[]');
            openArchivoPreview(files, fileIndex);
        } catch (error) {
            console.error('Error abriendo previsualizacion:', error);
            showToast('No se pudo abrir la vista previa.', 'error', 4000, {
                description: 'Actualiza la página e inténtalo nuevamente.'
            });
        }
    };

    function closeArchivoPreview() {
        const overlay = document.getElementById('archivo-preview-overlay');
        const content = document.getElementById('archivo-preview-content');

        archivoPreviewState.renderToken++;
        cancelAdjacentPreviewPreload();

        if (!overlay || overlay.classList.contains('hidden')) return;
        if (overlay.classList.contains('archivo-preview-closing')) return;

        overlay.classList.add('archivo-preview-closing');

        archivoPreviewCloseTimer = setTimeout(() => {
            deactivateSpreadsheetPreviews();
            if (content) {
                preserveActiveFilePreview(content);
                content.innerHTML = '';
            }

            overlay.classList.add('hidden');
            overlay.style.display = 'none';
            overlay.setAttribute('aria-hidden', 'true');
            overlay.classList.remove('archivo-preview-closing');
            archivoPreviewCloseTimer = null;

            const backgroundDialog = archivoPreviewState.backgroundDialog;
            if (backgroundDialog?.element?.isConnected) {
                if (backgroundDialog.ariaHidden === null) backgroundDialog.element.removeAttribute('aria-hidden');
                else backgroundDialog.element.setAttribute('aria-hidden', backgroundDialog.ariaHidden);
                if (!backgroundDialog.wasInert) backgroundDialog.element.removeAttribute('inert');
            }
            archivoPreviewState.backgroundDialog = null;

            syncReportPageScroll();
            if (document.querySelector('.report-modal-overlay:not(.hidden)')) {
                updateNavigationArrows();
            }

            if (archivoPreviewState.previousFocus instanceof HTMLElement && document.contains(archivoPreviewState.previousFocus)) {
                archivoPreviewState.previousFocus.focus();
            }
            archivoPreviewState.previousFocus = null;
        }, window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 280);
    }

    function navigateArchivoPreview(direction) {
        if (!archivoPreviewState.files.length) return;

        cancelAdjacentPreviewPreload();
        archivoPreviewState.index = (archivoPreviewState.index + direction + archivoPreviewState.files.length) % archivoPreviewState.files.length;
        renderArchivoPreviewOverlay();
    }

    function getPreviewUrl(file) {
        return `/reportes/file/${file.id}/preview`;
    }

    function getPdfUrl(file) {
        return file.publicUrl || getPreviewUrl(file);
    }

    function getFileCacheKey(file) {
        return `${file.extension}:${file.id}:${file.name}`;
    }

    function disposePdfPreviewCacheEntry(key, cacheEntry) {
        if (!cacheEntry) return;

        if (cacheEntry.renderPromise) {
            cacheEntry.evictWhenIdle = true;
            cacheEntry.compactWhenIdle = true;
            return;
        }

        cacheEntry.root?.remove();
        archivoPreviewCache.pdfViews.delete(key);
        const pdf = archivoPreviewCache.pdf.get(key);
        archivoPreviewCache.pdf.delete(key);
        if (pdf?.destroy) {
            Promise.resolve(pdf.destroy()).catch(() => {});
        }
    }

    function prunePreviewCacheForFiles(files) {
        const allowedKeys = new Set(files.map((file) => getFileCacheKey(file)));

        archivoPreviewCache.pdfViews.forEach((cacheEntry, key) => {
            if (allowedKeys.has(key)) {
                cacheEntry.evictWhenIdle = false;
                return;
            }
            disposePdfPreviewCacheEntry(key, cacheEntry);
        });

        archivoPreviewCache.pdf.forEach((pdf, key) => {
            if (allowedKeys.has(key) || archivoPreviewCache.pdfViews.has(key)) return;
            archivoPreviewCache.pdf.delete(key);
            if (pdf?.destroy) Promise.resolve(pdf.destroy()).catch(() => {});
        });

        archivoPreviewCache.spreadsheetFrames.forEach((entry, key) => {
            if (allowedKeys.has(key)) return;
            entry.root.remove();
            archivoPreviewCache.spreadsheetFrames.delete(key);
        });
    }

    function getAttachmentThumbHtml(file, icono, color, safeFileName, useSpreadsheetThumbnail = false) {
        if (file.canPreview && ['jpg', 'jpeg', 'png'].includes(file.extension)) {
            return `<img src="${getPreviewUrl(file)}" alt="Vista previa de ${safeFileName}" loading="lazy">`;
        }

        if (file.canPreview && file.extension === 'pdf') {
            return `
                <div class="archivo-thumb-fallback archivo-pdf-thumb" data-pdf-thumb="true">
                    <i class="${icono} text-red-600"></i>
                </div>
            `;
        }

        if (['xlsx', 'xls'].includes(file.extension)) {
            if (useSpreadsheetThumbnail && file.canPreview) {
                return `
                    <div class="archivo-sheet-thumb" aria-hidden="true">
                        <div class="archivo-sheet-placeholder">
                            <i class="fas fa-file-excel"></i>
                            <span>${escapeHtml(file.extension.toUpperCase())}</span>
                        </div>
                        <iframe
                            class="archivo-sheet-thumb-frame"
                            src="${getPreviewUrl(file)}?embed=1&thumbnail=1"
                            title="Miniatura de ${safeFileName}"
                            loading="lazy"
                            tabindex="-1"
                        ></iframe>
                    </div>
                `;
            }

            const cells = Array.from({ length: 25 }, () => '<span></span>').join('');
            return `
                <div class="archivo-sheet-thumb" aria-hidden="true">
                    <div class="archivo-sheet-bar"></div>
                    <div class="archivo-sheet-grid">${cells}</div>
                </div>
            `;
        }

        return `
            <div class="archivo-thumb-fallback ${color}">
                <i class="${icono} text-white"></i>
            </div>
        `;
    }

    function hydrateAttachmentThumbnails(container, files) {
        if (!container || !Array.isArray(files)) return;

        container.querySelectorAll('[data-thumbnail-index]').forEach((thumb) => {
            const index = Number(thumb.dataset.thumbnailIndex || 0);
            const file = files[index];

            if (!file || !file.canPreview) return;

            if (file.extension === 'pdf') {
                // Keep the lightweight file-type thumbnail. Rendering a PDF
                // page here competes with modal scrolling on large files; the
                // real preview is prepared only after user intent.
                return;
            }

            if (['xlsx', 'xls'].includes(file.extension)) {
                const sheetThumb = thumb.querySelector('.archivo-sheet-thumb');
                const frame = sheetThumb?.querySelector('.archivo-sheet-thumb-frame');
                if (!sheetThumb || !frame) return;

                const revealThumbnail = () => {
                    try {
                        const previewBody = frame.contentDocument?.body;
                        const hasTable = frame.contentDocument?.querySelector('.grid-wrap table');
                        if (!previewBody || !hasTable || previewBody.classList.contains('is-thumbnail-empty')) return;

                        sheetThumb.classList.toggle('is-sparse', previewBody.classList.contains('is-thumbnail-sparse'));
                        sheetThumb.classList.toggle('is-wide-short', previewBody.classList.contains('is-thumbnail-wide-short'));
                        sheetThumb.classList.add('is-loaded');
                    } catch (error) {
                        // Keep the file-type fallback if the preview cannot be inspected.
                    }
                };
                frame.addEventListener('load', revealThumbnail, { once: true });

                if (frame.contentDocument?.readyState === 'complete') revealThumbnail();
            }
        });
    }

    function preRenderPdfToCache(file) {
        if (!file) return Promise.resolve(null);
        const key = getFileCacheKey(file);
        if (archivoPreviewCache.pdf.has(key)) {
            return Promise.resolve(archivoPreviewCache.pdf.get(key));
        }
        if (archivoPreviewCache.pdfLoading.has(key)) {
            return archivoPreviewCache.pdfLoading.get(key);
        }

        const task = ensurePdfJsLoaded()
            .then((pdfjsLib) => pdfjsLib.getDocument({
                url: encodeURI(getPdfUrl(file)),
                withCredentials: true,
            }).promise)
            .then((pdf) => {
                archivoPreviewCache.pdf.set(key, pdf);
                return pdf;
            })
            .finally(() => archivoPreviewCache.pdfLoading.delete(key));
        archivoPreviewCache.pdfLoading.set(key, task);
        return task;
    }

    function getPreviewCacheHost() {
        let host = document.getElementById('archivo-preview-cache-host');
        if (!host) {
            host = document.createElement('div');
            host.id = 'archivo-preview-cache-host';
            host.setAttribute('aria-hidden', 'true');
            host.style.cssText = 'position:fixed;left:-10000px;top:-10000px;width:1px;height:1px;overflow:hidden;opacity:0;pointer-events:none;';
            document.body.appendChild(host);
        }
        return host;
    }

    function schedulePreviewPreload(files, modal) {
        const images = files.filter((file) => (
            file.canPreview && ['jpg', 'jpeg', 'png'].includes(file.extension)
        ));
        if (!images.length || !modal) return;

        const preloadImages = () => {
            if (modal.classList.contains('hidden')) return;
            images.slice(0, 2).forEach((file) => preloadArchivoPreview(file));
        };

        if ('requestIdleCallback' in window) {
            window.requestIdleCallback(preloadImages);
        } else {
            window.setTimeout(preloadImages, 800);
        }
    }

    function preloadArchivoPreview(file) {
        if (!file || !file.canPreview) return;

        if (['jpg', 'jpeg', 'png'].includes(file.extension)) {
            const image = new Image();
            image.src = getPreviewUrl(file);
            return;
        }

        if (file.extension === 'pdf') {
            warmPdfView(file);
            return;
        }

        if (['xlsx', 'xls'].includes(file.extension)) {
            ensureSpreadsheetFrame(file, true);
        }
    }

    function cancelAdjacentPreviewPreload() {
        if (adjacentPreviewTimer) {
            window.clearTimeout(adjacentPreviewTimer);
            adjacentPreviewTimer = null;
        }

        if (adjacentPreviewIdleId !== null && 'cancelIdleCallback' in window) {
            window.cancelIdleCallback(adjacentPreviewIdleId);
        }
        adjacentPreviewIdleId = null;
    }

    function getAdjacentPreviewFile(direction) {
        const files = archivoPreviewState.files;
        if (files.length < 2) return null;

        const targetIndex = (archivoPreviewState.index + direction + files.length) % files.length;
        return files[targetIndex] || null;
    }

    function preloadAdjacentArchivoPreview(direction) {
        const file = getAdjacentPreviewFile(direction);
        if (file) preloadArchivoPreview(file);
    }

    function isArchivoPreviewOpen() {
        const overlay = document.getElementById('archivo-preview-overlay');
        return Boolean(
            overlay
            && !overlay.classList.contains('hidden')
            && !overlay.classList.contains('archivo-preview-closing')
        );
    }

    function scheduleAdjacentPreviewPreload(currentFile, direction = 1) {
        if (!currentFile || archivoPreviewState.files.length < 2) return;

        cancelAdjacentPreviewPreload();
        const currentKey = getFileCacheKey(currentFile);
        const run = () => {
            adjacentPreviewIdleId = null;
            const activeFile = archivoPreviewState.files[archivoPreviewState.index];
            if (!isArchivoPreviewOpen() || !activeFile || getFileCacheKey(activeFile) !== currentKey) return;
            preloadAdjacentArchivoPreview(direction);
        };

        adjacentPreviewTimer = window.setTimeout(() => {
            adjacentPreviewTimer = null;
            if ('requestIdleCallback' in window) {
                adjacentPreviewIdleId = window.requestIdleCallback(run);
            } else {
                adjacentPreviewTimer = window.setTimeout(run, 300);
            }
        }, 250);
    }

    function renderArchivoPreviewOverlay() {
        const file = archivoPreviewState.files[archivoPreviewState.index];
        if (!file) return;

        const content = document.getElementById('archivo-preview-content');
        const fileNameEl = document.getElementById('archivo-preview-file-name');
        const fileTypeEl = document.getElementById('archivo-preview-file-type');
        const openLink = document.getElementById('archivo-preview-open');
        const downloadLink = document.getElementById('archivo-preview-download');
        const prevButton = document.getElementById('archivo-preview-prev');
        const nextButton = document.getElementById('archivo-preview-next');

        if (!content) return;
        const renderToken = ++archivoPreviewState.renderToken;
        deactivateSpreadsheetPreviews();
        preserveActiveFilePreview(content);

        const extension = file.extension;
        const previewUrl = getPreviewUrl(file);
        const displayUrl = extension === 'pdf' && file.publicUrl ? file.publicUrl : previewUrl;
        const downloadUrl = `/reportes/file/${file.id}/download`;
        if (fileNameEl) fileNameEl.textContent = file.name;
        if (fileTypeEl) fileTypeEl.textContent = `${extension.toUpperCase()} · ${archivoPreviewState.index + 1} de ${archivoPreviewState.files.length}`;
        if (openLink) openLink.href = displayUrl;
        if (downloadLink) downloadLink.href = downloadUrl;

        const hasMultiple = archivoPreviewState.files.length > 1;
        if (prevButton) prevButton.classList.toggle('hidden', !hasMultiple);
        if (nextButton) nextButton.classList.toggle('hidden', !hasMultiple);

        const loadingHtml = `
            <div class="archivo-preview-loader hidden absolute inset-0 z-10 flex items-center justify-center bg-white">
                <div class="archivo-preview-spinner" aria-hidden="true"></div>
            </div>
        `;

        if (['jpg', 'jpeg', 'png'].includes(extension)) {
            content.className = 'archivo-preview-content--image';
            content.innerHTML = `
                <img src="${previewUrl}" alt="${escapeHtml(file.name)}" class="archivo-preview-surface max-w-full max-h-full object-contain shadow-2xl bg-white">
            `;
            const image = content.querySelector('img');
            if (image?.complete) {
                scheduleAdjacentPreviewPreload(file);
            } else {
                image?.addEventListener('load', () => scheduleAdjacentPreviewPreload(file), { once: true });
            }
            return;
        }

        if (extension === 'pdf') {
            const pdfUrl = getPdfUrl(file);
            renderPdfPreview(file, pdfUrl, loadingHtml, renderToken);
            return;
        }

        if (['xlsx', 'xls'].includes(extension)) {
            content.className = 'archivo-preview-content--spreadsheet';
            content.replaceChildren();
            renderSpreadsheetPreview(file, content, renderToken);
            return;
        }

        content.className = 'archivo-preview-content--unsupported';
            content.innerHTML = `
                <div class="archivo-preview-surface text-center text-white/70">
                    <i class="fas fa-file-alt text-4xl mb-3"></i>
                    <p>Este tipo de archivo no tiene previsualizacion disponible.</p>
                </div>
        `;
    }

    function ensurePdfJsLoaded() {
        if (window.pdfjsLib) {
            return Promise.resolve(window.pdfjsLib);
        }

        if (!pdfJsLoadingPromise) {
            pdfJsLoadingPromise = new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
                script.onload = () => {
                    if (!window.pdfjsLib) {
                        reject(new Error('PDF.js no esta disponible'));
                        return;
                    }

                    window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
                    resolve(window.pdfjsLib);
                };
                script.onerror = () => reject(new Error('No se pudo cargar PDF.js'));
                document.head.appendChild(script);
            });
        }

        return pdfJsLoadingPromise;
    }

    function showPreviewLoaderIfStillLoading(container, renderToken, delay = 220) {
        window.setTimeout(() => {
            if (renderToken !== archivoPreviewState.renderToken) return;

            const loader = container.querySelector('.archivo-preview-loader');
            if (loader) {
                loader.classList.remove('hidden');
            }
        }, delay);
    }

    function ensureSpreadsheetFrame(file, preloadOnly = false) {
        const key = getFileCacheKey(file);
        let entry = archivoPreviewCache.spreadsheetFrames.get(key);

        if (!entry) {
            const root = document.createElement('div');
            root.className = 'archivo-spreadsheet-cache-entry';
            root.dataset.previewCacheKey = key;
            root.setAttribute('aria-hidden', 'true');
            root.innerHTML = `
                <div class="archivo-preview-surface relative w-full max-w-[86vw] h-[calc(100dvh-6rem)] bg-white shadow-2xl">
                    <div class="archivo-preview-loader absolute inset-0 z-10 flex items-center justify-center bg-white">
                        <div class="archivo-preview-spinner" aria-hidden="true"></div>
                    </div>
                </div>
            `;
            const iframe = document.createElement('iframe');
            iframe.src = `${getPreviewUrl(file)}?embed=1`;
            iframe.title = file.name;
            iframe.dataset.previewCacheKey = key;
            iframe.className = 'w-full h-full border-0 bg-white opacity-0 transition-opacity duration-200';

            entry = { root, iframe, loaded: false };
            iframe.addEventListener('load', () => {
                entry.loaded = true;
                iframe.classList.remove('opacity-0');
                const loader = root.querySelector('.archivo-preview-loader');
                if (loader) loader.remove();

                const activeFile = archivoPreviewState.files[archivoPreviewState.index];
                if (
                    root.classList.contains('is-active')
                    && activeFile
                    && getFileCacheKey(activeFile) === key
                ) {
                    scheduleAdjacentPreviewPreload(file);
                }
            });

            archivoPreviewCache.spreadsheetFrames.set(key, entry);
            root.querySelector('.archivo-preview-surface')?.appendChild(iframe);
            document.getElementById('archivo-spreadsheet-deck')?.appendChild(root);
        }

        return entry;
    }

    function renderSpreadsheetPreview(file, content, renderToken) {
        const entry = ensureSpreadsheetFrame(file);
        if (renderToken !== archivoPreviewState.renderToken) return;

        entry.root.classList.add('is-active');
        entry.root.setAttribute('aria-hidden', 'false');
        document.getElementById('archivo-spreadsheet-deck')?.setAttribute('aria-hidden', 'false');

        if (entry.loaded) {
            const loader = entry.root.querySelector('.archivo-preview-loader');
            if (loader) loader.remove();
            scheduleAdjacentPreviewPreload(file);
        }
    }

    function deactivateSpreadsheetPreviews() {
        const deck = document.getElementById('archivo-spreadsheet-deck');
        if (!deck) return;

        deck.setAttribute('aria-hidden', 'true');
        deck.querySelectorAll('.archivo-spreadsheet-cache-entry.is-active').forEach((entry) => {
            entry.classList.remove('is-active');
            entry.setAttribute('aria-hidden', 'true');
        });
    }

    function preserveActiveFilePreview(content) {
        if (!content) return;

        const pdfView = content.querySelector('[data-pdf-preview-cache-key]');
        if (pdfView) {
            const cacheEntry = archivoPreviewCache.pdfViews.get(pdfView.dataset.pdfPreviewCacheKey);
            getPreviewCacheHost().appendChild(pdfView);
            compactInactivePdfView(cacheEntry);
        }
    }

    function compactInactivePdfView(cacheEntry) {
        if (!cacheEntry || isPdfViewActive(cacheEntry.root)) return;

        if (cacheEntry.renderPromise) {
            cacheEntry.compactWhenIdle = true;
            return;
        }

        const renderedPages = Array.from(cacheEntry.pagesContainer?.children || []);
        renderedPages.slice(1).forEach((page) => page.remove());
        cacheEntry.renderedPages = Math.min(cacheEntry.renderedPages, 1);
        cacheEntry.complete = Boolean(cacheEntry.pdf && cacheEntry.pdf.numPages <= 1);
        cacheEntry.compactWhenIdle = false;
    }

    function isPdfViewActive(root) {
        const overlay = document.getElementById('archivo-preview-overlay');
        return Boolean(
            root?.closest('#archivo-preview-content')
            && overlay
            && !overlay.classList.contains('hidden')
            && !overlay.classList.contains('archivo-preview-closing')
        );
    }

    function continuePdfViewRendering(file, sourceUrl, cacheEntry) {
        if (cacheEntry.complete || cacheEntry.renderPromise) return;

        cacheEntry.renderPromise = (async () => {
            const pdf = cacheEntry.pdf || await preRenderPdfToCache(file);
            if (!pdf || !cacheEntry.pagesContainer) throw new Error('No se pudo preparar el PDF');
            cacheEntry.pdf = pdf;

            if (!cacheEntry.scale) {
                const firstPage = await pdf.getPage(1);
                const baseViewport = firstPage.getViewport({ scale: 1 });
                const previewWidth = cacheEntry.root.clientWidth || Math.min(window.innerWidth - 96, 960);
                const availableWidth = Math.max(320, Math.min(previewWidth - 16, 930));
                cacheEntry.scale = Math.max(0.8, Math.min(1.65, availableWidth / baseViewport.width));
                cacheEntry.outputScale = Math.min(window.devicePixelRatio || 1, 2);
                cacheEntry.firstPage = firstPage;
            }

            for (let pageNumber = cacheEntry.renderedPages + 1; pageNumber <= pdf.numPages; pageNumber++) {
                // Always prepare the first page. Remaining pages pause when the
                // user closes the viewer or moves to another file, and resume
                // from this point the next time the PDF is shown.
                if (pageNumber > 1 && !isPdfViewActive(cacheEntry.root)) break;

                const page = pageNumber === 1 && cacheEntry.firstPage
                    ? cacheEntry.firstPage
                    : await pdf.getPage(pageNumber);
                const viewport = page.getViewport({ scale: cacheEntry.scale });
                const canvas = document.createElement('canvas');
                const context = canvas.getContext('2d');
                const pageWrap = document.createElement('div');

                canvas.width = Math.floor(viewport.width * cacheEntry.outputScale);
                canvas.height = Math.floor(viewport.height * cacheEntry.outputScale);
                canvas.style.width = `${Math.floor(viewport.width)}px`;
                canvas.style.height = `${Math.floor(viewport.height)}px`;
                canvas.className = 'block bg-white shadow-2xl';

                pageWrap.className = 'archivo-preview-surface bg-white';
                pageWrap.appendChild(canvas);

                await page.render({
                    canvasContext: context,
                    viewport,
                    transform: cacheEntry.outputScale !== 1
                        ? [cacheEntry.outputScale, 0, 0, cacheEntry.outputScale, 0, 0]
                        : null,
                }).promise;

                cacheEntry.pagesContainer.appendChild(pageWrap);
                cacheEntry.renderedPages = pageNumber;

                if (pageNumber === 1) {
                    cacheEntry.firstPageReady = true;
                    cacheEntry.root.querySelector('.archivo-preview-loader')?.remove();
                    if (isPdfViewActive(cacheEntry.root)) {
                        scheduleAdjacentPreviewPreload(file);
                    }
                }
            }

            cacheEntry.complete = cacheEntry.renderedPages >= pdf.numPages;
        })().catch((error) => {
            console.warn('No se pudo mostrar el PDF:', error);
            if (cacheEntry.renderedPages > 0) return;

            cacheEntry.root.innerHTML = `
                <div class="text-center text-white/80 font-lora max-w-md">
                    <i class="fas fa-file-pdf text-5xl mb-4"></i>
                    <p class="mb-4">No se pudo cargar la previsualizacion del PDF en el visor interno.</p>
                    <a href="${sourceUrl}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-white text-[#2f2f2f] font-semibold">
                        <i class="fas fa-up-right-from-square"></i>
                        Abrir en otra pestana
                    </a>
                </div>
            `;
        }).finally(() => {
            cacheEntry.renderPromise = null;
            if (cacheEntry.evictWhenIdle) {
                if (isPdfViewActive(cacheEntry.root)) {
                    cacheEntry.evictWhenIdle = false;
                } else {
                    disposePdfPreviewCacheEntry(getFileCacheKey(file), cacheEntry);
                    return;
                }
            }
            if (cacheEntry.compactWhenIdle) {
                if (isPdfViewActive(cacheEntry.root)) {
                    cacheEntry.compactWhenIdle = false;
                } else {
                    compactInactivePdfView(cacheEntry);
                }
            }
        });
    }

    function createPdfCacheEntry(file, loadingHtml) {
        const cacheKey = getFileCacheKey(file);
        const frame = document.createElement('div');
        frame.className = 'archivo-preview-pdf-frame relative w-full max-w-5xl min-h-[calc(100vh-9rem)]';
        frame.dataset.pdfPreviewCacheKey = cacheKey;
        frame.innerHTML = `
            ${loadingHtml}
            <div class="archivo-preview-pdf-pages flex flex-col items-center gap-5" aria-label="Previsualizacion PDF: ${escapeHtml(file.name)}"></div>
        `;

        const cacheEntry = {
            root: frame,
            complete: false,
            firstPageReady: false,
            renderPromise: null,
            renderedPages: 0,
            pagesContainer: frame.querySelector('.archivo-preview-pdf-pages'),
            pdf: null,
            scale: null,
            outputScale: 1,
            firstPage: null,
            compactWhenIdle: false,
            evictWhenIdle: false,
        };
        archivoPreviewCache.pdfViews.set(cacheKey, cacheEntry);
        return cacheEntry;
    }

    function warmPdfView(file) {
        const cacheKey = getFileCacheKey(file);
        if (archivoPreviewCache.pdfViews.has(cacheKey)) return;

        const loadingHtml = `
            <div class="archivo-preview-loader hidden absolute inset-0 z-10 flex items-center justify-center bg-white">
                <div class="archivo-preview-spinner" aria-hidden="true"></div>
            </div>
        `;
        const cacheEntry = createPdfCacheEntry(file, loadingHtml);
        getPreviewCacheHost().appendChild(cacheEntry.root);
        continuePdfViewRendering(file, encodeURI(getPdfUrl(file)), cacheEntry);
    }

    function renderPdfPreview(file, pdfUrl, loadingHtml, renderToken) {
        const content = document.getElementById('archivo-preview-content');
        if (!content) return;

        const sourceUrl = encodeURI(pdfUrl);
        const cacheKey = getFileCacheKey(file);
        const cachedView = archivoPreviewCache.pdfViews.get(cacheKey);

        content.className = 'archivo-preview-content--pdf';
        if (cachedView) {
            content.replaceChildren(cachedView.root);
            if (!cachedView.firstPageReady) {
                cachedView.root.querySelector('.archivo-preview-loader')?.classList.remove('hidden');
            } else {
                scheduleAdjacentPreviewPreload(file);
            }
            continuePdfViewRendering(file, sourceUrl, cachedView);
            return;
        }

        const cacheEntry = createPdfCacheEntry(file, loadingHtml);
        content.replaceChildren(cacheEntry.root);
        showPreviewLoaderIfStillLoading(content, renderToken);
        continuePdfViewRendering(file, sourceUrl, cacheEntry);
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function bindArchivoPreviewControls() {
        const overlay = document.getElementById('archivo-preview-overlay');
        if (!overlay || overlay.dataset.previewControlsBound === 'true') return;

        overlay.dataset.previewControlsBound = 'true';
        overlay.querySelector('#archivo-preview-close')?.addEventListener('click', closeArchivoPreview);

        const bindNavigationIntent = (button, direction) => {
            if (!button) return;

            let intentTimer = null;
            const clearIntent = () => {
                if (!intentTimer) return;
                window.clearTimeout(intentTimer);
                intentTimer = null;
            };
            const preloadTarget = () => {
                clearIntent();
                preloadAdjacentArchivoPreview(direction);
            };

            button.addEventListener('pointerenter', () => {
                clearIntent();
                intentTimer = window.setTimeout(preloadTarget, 120);
            });
            button.addEventListener('pointerleave', clearIntent);
            button.addEventListener('focus', preloadTarget);
            button.addEventListener('pointerdown', preloadTarget);
            button.addEventListener('click', () => navigateArchivoPreview(direction));
        };

        bindNavigationIntent(overlay.querySelector('#archivo-preview-prev'), -1);
        bindNavigationIntent(overlay.querySelector('#archivo-preview-next'), 1);

        overlay.addEventListener('click', function(e) {
            const isControlClick = e.target.closest(
                '#archivo-preview-header, #archivo-preview-prev, #archivo-preview-next, #archivo-preview-close, #archivo-preview-open, #archivo-preview-download'
            );
            const isFileSurfaceClick = e.target.closest('.archivo-preview-surface');
            const isPreviewContentClick = e.target.closest('#archivo-preview-content, #archivo-spreadsheet-deck');

            if (!isControlClick && !isFileSurfaceClick && (e.target === this || isPreviewContentClick)) {
                closeArchivoPreview();
            }
        });
    }

    bindArchivoPreviewControls();

    document.addEventListener('keydown', function(e) {
        const overlay = document.getElementById('archivo-preview-overlay');
        const isPreviewOpen = overlay && !overlay.classList.contains('hidden');

        if (!isPreviewOpen) return;

        if (e.key === 'Escape') {
            e.preventDefault();
            e.stopImmediatePropagation();
            closeArchivoPreview();
        } else if (e.key === 'ArrowLeft') {
            e.preventDefault();
            e.stopImmediatePropagation();
            navigateArchivoPreview(-1);
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            e.stopImmediatePropagation();
            navigateArchivoPreview(1);
        } else if (e.key === 'Tab') {
            const focusable = Array.from(overlay.querySelectorAll(
                'button:not([disabled]):not([hidden]), a[href], [tabindex]:not([tabindex="-1"])'
            )).filter((element) => element.offsetParent !== null);

            if (!focusable.length) return;
            e.stopImmediatePropagation();
            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (!overlay.contains(document.activeElement)) {
                e.preventDefault();
                first.focus();
            } else if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
    }, true);

    window.addEventListener('message', function(event) {
        if (event.origin !== window.location.origin) return;
        if (event.data && event.data.type === 'close-file-preview') {
            closeArchivoPreview();
        }
    });
    
    // Funciones auxiliares
    function obtenerEstiloArchivo(extension) {
        const estilos = {
            'pdf': { icono: 'fas fa-file-pdf', color: 'bg-red-500' },
            'xlsx': { icono: 'fas fa-file-excel', color: 'bg-green-500' },
            'jpg': { icono: 'fas fa-file-image', color: 'bg-purple-500' },
            'jpeg': { icono: 'fas fa-file-image', color: 'bg-purple-500' },
            'png': { icono: 'fas fa-file-image', color: 'bg-purple-500' },
            'doc': { icono: 'fas fa-file-word', color: 'bg-blue-500' },
            'docx': { icono: 'fas fa-file-word', color: 'bg-blue-500' },
            'zip': { icono: 'fas fa-file-archive', color: 'bg-yellow-500' },
            'default': { icono: 'fas fa-file', color: 'bg-gray-500' }
        };
        
        return estilos[extension] || estilos.default;
    }
    
    function formatFileSize(bytes) {
        const size = Number(bytes || 0);
        if (!Number.isFinite(size) || size <= 0) return 'Tamaño no disponible';
        if (size < 1024 * 1024) return `${Math.max(1, Math.round(size / 1024))} KB`;
        return `${(size / 1024 / 1024).toFixed(1)} MB`;
    }
    
    console.log('=== SISTEMA DE MODALES INICIALIZADO ===');
    
    // Función utilitaria para abrir un modal de publicación y navegar al comentario
    window.openPublicationFromNotification = function(publicationId, commentId) {
        const focusComment = () => {
            if (!commentId) return;

            let tries = 0;
            const iv = setInterval(() => {
                tries += 1;
                const modal = document.querySelector('.report-modal-overlay:not(.hidden)');
                const commentEl = modal?.querySelector(`[data-comment-id="${commentId}"]`);

                if (commentEl) {
                    commentEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    commentEl.style.transition = 'box-shadow 0.3s ease';
                    commentEl.style.boxShadow = '0 0 0 3px rgba(75, 85, 99, 0.22)';
                    setTimeout(() => { commentEl.style.boxShadow = 'none'; }, 3500);
                    clearInterval(iv);
                    return;
                }

                if (tries > 30) clearInterval(iv);
            }, 200);
        };

        try {
            const btn = document.querySelector(`button[data-publication-id="${publicationId}"]`);
            if (btn) {
                // Click the existing button to fill and show the modal
                btn.click();
                focusComment();
                return;
            }
        } catch (e) {
            console.error('openPublicationFromNotification error:', e);
        }

        // Fallback: cargar la pagina de publicaciones sin refrescar todo el layout.
        const fallbackUrl = '/reportes/publicaciones?publication=' + publicationId + (commentId ? ('&comment=' + commentId) : '');
        if (isReportesIndexUrl(fallbackUrl)) {
            loadReportesPanel(fallbackUrl, { push: true, scroll: false }).then((loaded) => {
                if (!loaded) return;

                const refreshedBtn = document.querySelector(`button[data-publication-id="${publicationId}"]`);
                if (refreshedBtn) {
                    refreshedBtn.click();
                    focusComment();
                }
            });
            return;
        }

        window.location.href = fallbackUrl;
    }
    
    // === SISTEMA DE FILTRADO POR PESTAÑAS (SERVER-SIDE) ===
    
    // Función para actualizar estilos de pestañas activas
    function updateActiveTab(activeButton) {
        const tabButtons = document.querySelectorAll('.tab-filter');
        tabButtons.forEach(btn => {
            const isActive = btn === activeButton;
            btn.classList.toggle('is-active', isActive);
            btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });
    }
    
    initializeReportesDynamicArea();
    
    console.log('=== SISTEMA DE FILTRADO SERVER-SIDE INICIALIZADO ===');

    // === SISTEMA DE COMENTARIOS ===
    document.addEventListener('click', function(e) {
        // Enviar comentario
        if (e.target.closest('.enviar-comentario')) {
            e.preventDefault();
            console.log('🔔 Click en enviar comentario');
            
            const button = e.target.closest('.enviar-comentario');
            const modal = button.closest('.report-modal-overlay');
            
            if (!modal) {
                console.error('❌ No se encontró el modal');
                return;
            }
            
            const textarea = modal.querySelector('.nuevo-comentario');
            const publicationId = modal.dataset.publicationId;
            const comment = textarea.value.trim();

            console.log('📝 Datos:', { publicationId, comment: comment.substring(0, 50) });

            if (!comment) {
                showToast('Escribe un comentario antes de enviarlo.', 'warning', 2800);
                return;
            }
            
            if (!publicationId) {
                showToast('No se encontró el reporte seleccionado.', 'error', 4000, {
                    description: 'Actualiza la página e inténtalo nuevamente.'
                });
                return;
            }

            const idleButtonMarkup = button.innerHTML;

            // Deshabilitar botón mientras se envía
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin text-sm"></i>';

            fetch(`/reportes/${publicationId}/comentarios`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ comment })
            })
            .then(response => {
                console.log('📡 Respuesta recibida:', response.status, response.statusText);
                // Si no es OK, leer el body como texto para más detalles y lanzar error
                if (!response.ok) {
                    return response.text().then(text => {
                        const short = text.length > 100 ? text.substring(0, 100) + '...' : text;
                        throw new Error(`HTTP ${response.status}: ${short}`);
                    });
                }

                // Intentar parsear JSON, pero si el content-type no es JSON, leer como texto y fallar con mensaje claro
                const contentType = response.headers.get('content-type') || '';
                if (contentType.indexOf('application/json') === -1) {
                    return response.text().then(text => {
                        try {
                            return JSON.parse(text);
                        } catch (e) {
                            throw new Error('Respuesta inválida del servidor: ' + (text || response.statusText));
                        }
                    });
                }

                return response.json();
            })
            .then(data => {
                console.log('✅ Datos recibidos:', data);
                
                if (data.success) {
                    // Limpiar textarea
                    textarea.value = '';
                    textarea.style.height = 'auto';
                    if (usesEditorialReportDesign(modal)) {
                        textarea.style.overflowY = 'hidden';
                    }
                    // Obtener el contenedor de comentarios
                    const comentariosContainer = modal.querySelector('.modal-comentarios');
                    const comentariosToggle = modal.querySelector('.comentarios-toggle');
                    const comentariosContainerDiv = modal.querySelector('.comentarios-container');
                    
                    // Obtener los comentarios actuales almacenados en el modal
                    // (los almacenamos cuando se abre el modal en fillFilesAndComments)
                    let comentariosActuales = [];
                    try {
                        const comentariosData = modal.dataset.comentariosJson;
                        if (comentariosData) {
                            comentariosActuales = JSON.parse(comentariosData);
                        }
                    } catch (e) {
                        console.warn('No se pudieron cargar comentarios previos del dataset, continuando...');
                        comentariosActuales = [];
                    }

                    // Agregar el nuevo comentario al final (nueva entrada = más reciente)
                    comentariosActuales.push(data.comment);
                    
                    // Actualizar el dataset con los nuevos comentarios
                    modal.dataset.comentariosJson = JSON.stringify(comentariosActuales);

                    // Re-renderizar todos los comentarios
                    renderComments(comentariosContainer, comentariosActuales);
                    
                    // Actualizar el contador de comentarios y expandir si estaba contraído
                    if (comentariosToggle) {
                        const contadorSpan = comentariosToggle.querySelector('.contador-comentarios');
                        if (contadorSpan) {
                            contadorSpan.textContent = getCommentsCounterLabel(modal, comentariosActuales.length);
                        }
                        
                        // Expandir la sección si estaba contraída
                        if (comentariosContainerDiv && !comentariosContainerDiv.classList.contains('expanded')) {
                            comentariosContainerDiv.classList.add('expanded');
                            const icono = comentariosToggle.querySelector('.icono-chevron');
                            if (icono) {
                                icono.style.transform = 'rotate(180deg)';
                            }
                        }
                    }
                    
                    // Remove unread dot for this publication (author has read their own comment)
                    try {
                        const card = document.querySelector(`.publication-card[data-publication-id="${publicationId}"]`);
                        if (card) {
                            const dot = card.querySelector('.absolute.-top-0\\.5.-right-0\\.5');
                            if (dot) dot.remove();
                        }
                    } catch (e) {
                        // ignore
                    }
                    
                    console.log('Comentario agregado correctamente.');
                    showToast('Comentario enviado.', 'success', 2600);
                } else {
                    showToast(data.message || 'No se pudo enviar el comentario.', 'error', 3200);
                }
            })
            .catch(error => {
                console.error('❌ Error enviando comentario:', error);
                // Mostrar mensaje más informativo al usuario cuando sea posible
                showToast('No se pudo enviar el comentario. Intenta nuevamente.', 'error', 3600);
            })
            .finally(() => {
                button.innerHTML = idleButtonMarkup;
                button.disabled = !textarea.value.trim();
            });
        }

        // Nota: la opción de eliminar comentarios está deshabilitada en la interfaz por ahora.
    });

    // Auto-resize textarea y habilitar/deshabilitar botón
    document.querySelectorAll('.nuevo-comentario').forEach(textarea => {
        textarea.addEventListener('input', function() {
            const modal = this.closest('.publication-detail-modal');
            const maxHeight = usesEditorialReportDesign(modal) ? 96 : 120;
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, maxHeight) + 'px';
            if (usesEditorialReportDesign(modal)) {
                this.style.overflowY = this.scrollHeight > maxHeight ? 'auto' : 'hidden';
            }
            
            const button = this.closest('.report-comment-form')?.querySelector('.enviar-comentario');
            if (button) button.disabled = !this.value.trim();
        });
    });

    // === SISTEMA DE DESCARGA DE ARCHIVOS ===
    document.addEventListener('click', function(e) {
        // Abrir previsualizacion al hacer click en la tarjeta del archivo
        if (e.target.closest('.archivo-preview-card') && !e.target.closest('.archivo-action') && !e.target.closest('.descargar-archivo')) {
            e.preventDefault();
            e.stopPropagation();
            const card = e.target.closest('.archivo-preview-card');
            window.openArchivoPreviewFromCard(card, e);
            return;
        }

        // Abrir previsualizacion desde el boton flotante
        if (e.target.closest('.archivo-view')) {
            e.preventDefault();
            e.stopPropagation();
            const card = e.target.closest('.archivo-preview-card');
            if (card && !e.target.closest('.archivo-view').disabled) {
                window.openArchivoPreviewFromCard(card, e);
            }
            return;
        }

        // Descargar archivo individual
        if (e.target.closest('.descargar-archivo')) {
            e.preventDefault();
            e.stopPropagation();
            const button = e.target.closest('.descargar-archivo');
            const fileId = button.dataset.fileId;
            
            if (fileId && fileId !== 'null') {
                window.location.href = `/reportes/file/${fileId}/download`;
            } else {
                showToast('No se encontró el archivo seleccionado.', 'error', 4000, {
                    description: 'Actualiza la página e inténtalo nuevamente.'
                });
            }
        }
    });

    console.log('=== SISTEMA DE COMENTARIOS Y DESCARGAS INICIALIZADO ===');

    // === SISTEMA DE APROBACIÓN/RECHAZO DE REPORTES ===
    window.approveReport = async function(publicationId) {
        const confirmed = await window.confirmDialog({
            title: 'Aprobar reporte',
            question: '¿Deseas aprobar este reporte?',
            description: 'El reporte quedará marcado como aprobado y será visible con ese estado.',
            confirmText: 'Aprobar',
            cancelText: 'Cancelar',
            variant: 'success'
        });
        if (!confirmed) return;
        
        // Buscar el modal abierto para extraer datos del reporte
        const modal = document.querySelector('.report-modal-overlay:not(.hidden)');
        if (!modal) return;

        // Obtener elemento del dataset
        const dataElement = modal.querySelector('[data-status]');
        const dataset = dataElement ? dataElement.dataset : {};

        fetch(`/reportes/${publicationId}/aprobar`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Mostrar toast de éxito
                showToast('Reporte aprobado.', 'success', 3000);
                refreshReportesPanel();
                
                // Actualizar estado en el modal sin recargar
                if (dataElement) {
                    dataElement.dataset.status = 'aprobado';
                    dataElement.dataset.approvedBy = data.approved_by || '';
                    dataElement.dataset.approvedAt = data.approved_at || '';
                }

                // Cerrar modal después de 1s para que se vea el toast
                setTimeout(() => {
                    if (modal && !modal.classList.contains('hidden')) {
                        closeModal(modal.id);
                    }
                }, 1000);
            } else {
                showToast(data.message || 'No se pudo aprobar el reporte.', 'error', 3000);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('No se pudo aprobar el reporte.', 'error', 3000);
        });
    };

    // Variable para guardar el modal anterior
    let previousModalId = null;

    function updateRejectReasonState() {
        const reasonField = document.getElementById('rejection-reason');
        const count = document.getElementById('rejection-reason-count');
        const error = document.getElementById('rejection-reason-error');
        if (!reasonField) return;

        const length = reasonField.value.length;
        if (count) count.textContent = `${length}/500`;
        if (length > 0) {
            reasonField.setAttribute('aria-invalid', 'false');
            error?.classList.add('hidden');
        }
    }

    function setRejectSubmitting(isSubmitting) {
        const rejectModal = document.getElementById('reject-modal');
        const submitButton = document.getElementById('reject-modal-submit');
        const cancelButton = document.getElementById('reject-modal-cancel');
        const closeButton = document.getElementById('reject-modal-close');

        rejectModal?.querySelector('.reports-reject-card')?.setAttribute('aria-busy', String(isSubmitting));
        [submitButton, cancelButton, closeButton].forEach((button) => {
            if (button) button.disabled = isSubmitting;
        });
        if (submitButton) submitButton.textContent = isSubmitting ? 'Rechazando…' : 'Rechazar';
    }

    document.getElementById('rejection-reason')?.addEventListener('input', updateRejectReasonState);

    window.showRejectModal = function(publicationId, publicationTitle, reportType = '') {
        // Guardar cuál modal de detalles estaba abierto
        let sourceReportType = reportType;
        document.querySelectorAll('.report-modal-overlay').forEach(modal => {
            if (!modal.classList.contains('hidden')) {
                previousModalId = modal.id;
                sourceReportType ||= modal.dataset.reportType || '';
                closeModal(modal.id);
            }
        });

        if (!sourceReportType) {
            const sourceCard = Array.from(document.querySelectorAll('.publication-card[data-publication-id]'))
                .find(card => String(card.dataset.publicationId) === String(publicationId));
            sourceReportType = sourceCard?.dataset.publicationTipo || '';
        }
        
        // Pequeño delay para que se cierre el modal anterior antes de abrir el de rechazo
        setTimeout(() => {
            document.getElementById('reject-modal-publication-id').value = publicationId;
            document.getElementById('reject-modal-title').textContent = publicationTitle;
            const defaultTitle = document.getElementById('reject-modal-title-default');
            if (defaultTitle) defaultTitle.textContent = publicationTitle;
            const rejectModal = document.getElementById('reject-modal');
            const reasonField = document.getElementById('rejection-reason');
            rejectModal.dataset.reportType = sourceReportType;
            rejectModal.classList.remove('hidden', 'is-closing');
            rejectModal.setAttribute('aria-hidden', 'false');
            if (reasonField) reasonField.value = '';
            setRejectSubmitting(false);
            updateRejectReasonState();
            // Desactivar scroll de la página
            syncReportPageScroll();
            requestAnimationFrame(() => {
                rejectModal.classList.add('is-open');
                reasonField?.focus();
            });
        }, 350);
    };

    window.closeRejectModal = async function(returnToPrevious = true) {
        const rejectModal = document.getElementById('reject-modal');
        if (!rejectModal || rejectModal.classList.contains('is-closing')) return;
        const rejectCard = document.querySelector('#reject-modal .reports-reject-card');
        if (returnToPrevious && rejectCard?.getAttribute('aria-busy') === 'true') return;

        const reasonField = document.getElementById('rejection-reason');
        if (returnToPrevious && reasonField?.value.trim()) {
            const confirmed = await window.confirmDeleteDialog({
                title: 'Descartar motivo',
                subject: 'el motivo escrito',
                description: 'El texto no se guardará y regresará al detalle del reporte.',
                confirmText: 'Descartar'
            });
            if (!confirmed) {
                reasonField.focus();
                return;
            }
        }
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        rejectModal.classList.remove('is-open');
        rejectModal.classList.add('is-closing');
        await new Promise(resolve => window.setTimeout(resolve, reducedMotion ? 0 : 130));
        rejectModal.classList.add('hidden');
        rejectModal.classList.remove('is-closing');
        rejectModal.setAttribute('aria-hidden', 'true');
        if (reasonField) reasonField.value = '';
        setRejectSubmitting(false);
        updateRejectReasonState();
        
        // Si se cancela, regresar al modal anterior
        if (returnToPrevious && previousModalId) {
            // showModal habilitará el overflow hidden nuevamente
            showModal(previousModalId);
            previousModalId = null;
        } else {
            previousModalId = null;
            syncReportPageScroll();
        }
    };

    window.submitRejection = function() {
        const publicationId = document.getElementById('reject-modal-publication-id').value;
        const reasonField = document.getElementById('rejection-reason');
        const reason = reasonField.value.trim();
        
        if (!reason) {
            reasonField.setAttribute('aria-invalid', 'true');
            document.getElementById('rejection-reason-error')?.classList.remove('hidden');
            reasonField.focus();
            return;
        }

        setRejectSubmitting(true);
        
        fetch(`/reportes/${publicationId}/rechazar`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ rejection_reason: reason })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Mostrar toast de éxito
                showToast('Reporte rechazado.', 'success', 3000);
                refreshReportesPanel();
                
                // Actualizar estado en el modal sin recargar
                const modal = document.querySelector('.report-modal-overlay:not(.hidden)');
                if (modal) {
                    const dataElement = modal.querySelector('[data-status]');
                    if (dataElement) {
                        dataElement.dataset.status = 'rechazado';
                        dataElement.dataset.rejectedBy = data.rejected_by || '';
                        dataElement.dataset.rejectedAt = data.rejected_at || '';
                    }
                }

                // Cerrar modal de rechazo
                closeRejectModal(false);
                
                // Cerrar modal anterior después de 1s
                setTimeout(() => {
                    const mainModal = document.querySelector('.report-modal-overlay:not(.hidden)');
                    if (mainModal) {
                        closeModal(mainModal.id);
                    }
                }, 1000);
            } else {
                setRejectSubmitting(false);
                showToast(data.message || 'No se pudo rechazar el reporte.', 'error', 3000);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            setRejectSubmitting(false);
            showToast('No se pudo rechazar el reporte.', 'error', 3000);
        });
    };

    window.resubmitReport = async function(publicationId) {
        const confirmed = await window.confirmDialog({
            title: 'Reenviar reporte',
            question: '¿Deseas reenviar este reporte?',
            description: 'El reporte volverá a quedar pendiente de revisión.',
            confirmText: 'Reenviar',
            cancelText: 'Cancelar',
            variant: 'warning'
        });
        if (!confirmed) return;
        
        // Buscar el modal abierto
        const modal = document.querySelector('.report-modal-overlay:not(.hidden)');
        if (!modal) return;

        const dataElement = modal.querySelector('[data-status]');
        const dataset = dataElement ? dataElement.dataset : {};

        fetch(`/reportes/${publicationId}/reenviar`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Mostrar toast de éxito
                showToast('Reporte reenviado para revisión.', 'success', 3000);
                refreshReportesPanel();
                
                // Actualizar estado en el modal
                if (dataElement) {
                    dataElement.dataset.status = 'pendiente';
                    dataElement.dataset.rejectedBy = '';
                    dataElement.dataset.rejectedAt = '';
                }

                // Cerrar modal después de 1s
                setTimeout(() => {
                    if (modal && !modal.classList.contains('hidden')) {
                        closeModal(modal.id);
                    }
                }, 1000);
            } else {
                showToast(data.message || 'No se pudo reenviar el reporte.', 'error', 3000);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('No se pudo reenviar el reporte.', 'error', 3000);
        });
    };

    // === SISTEMA DE ELIMINACION ===
    document.addEventListener('click', async function(e) {
        if (e.target.closest('.eliminar-reporte')) {
            e.preventDefault();
            const button = e.target.closest('.eliminar-reporte');
            const deleteUrl = button.dataset.deleteUrl;
            const redirectTipo = button.dataset.redirectTipo;

            const confirmed = await window.confirmDeleteDialog({
                title: 'Eliminar reporte',
                subject: 'este reporte',
                description: 'El reporte y sus archivos dejarán de estar disponibles de forma permanente.'
            });
            if (!confirmed) {
                return;
            }

            const body = new URLSearchParams();
            body.set('_method', 'DELETE');
            body.set('redirect_tipo', redirectTipo || new URLSearchParams(window.location.search).get('tipo') || 'todos');

            fetch(deleteUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html'
                },
                body: body.toString()
            })
            .then(response => response.text().then(html => ({ response, html })))
            .then(({ response, html }) => {
                const replaced = replaceReportesPanelFromHtml(html, response.url || window.location.href, {
                    push: false,
                    scroll: false
                });
                if (replaced) {
                    showToast('Reporte eliminado.', 'success', 3000);
                }
            })
            .catch(error => {
                console.error('Error eliminando reporte:', error);
                showToast('No se pudo eliminar el reporte.', 'error', 3000);
            });
        }
    });

    // === Abrir modal desde área de archivos o icono de comentarios ===
    document.addEventListener('click', function(e) {
        // Si se hace click en el bloque de archivos, abrir el modal de detalles
        const archivosEl = e.target.closest('.archivos-open');
        if (archivosEl) {
            e.preventDefault();
            const card = archivosEl.closest('.publication-card');
            if (card) {
                const eyeBtn = card.querySelector('button[title="Ver detalles"]');
                if (eyeBtn) eyeBtn.click();
            }
            return;
        }

        // Si se hace click en el icono de comentarios, abrir modal y llevar a la sección de comentarios
        const commentsBtn = e.target.closest('.open-comments');
        if (commentsBtn) {
            e.preventDefault();
            const card = commentsBtn.closest('.publication-card');
            if (card) {
                const eyeBtn = card.querySelector('button[title="Ver detalles"]');
                if (eyeBtn) {
                    eyeBtn.click();
                    // Después de abrir el modal, desplazar/focar la sección de comentarios
                    setTimeout(() => {
                        const visibleModal = document.querySelector('.report-modal-overlay:not(.hidden)');
                        if (visibleModal) {
                            const comentariosContainer = visibleModal.querySelector('.modal-comentarios');
                            const textarea = visibleModal.querySelector('.nuevo-comentario');
                            if (comentariosContainer) comentariosContainer.scrollTop = comentariosContainer.scrollHeight;
                            if (textarea) {
                                textarea.focus();
                                textarea.style.height = 'auto';
                                textarea.style.height = Math.min(textarea.scrollHeight, 120) + 'px';
                            }
                        }
                    }, 450);
                }
            }
            return;
        }
    });

    // ========== MANEJO DE CHECKBOXES Y ELIMINACIÓN MASIVA DE REPORTES ==========
    // Función para actualizar la barra de herramientas y el contador
    function toggleBulkToolbar({ announce = false } = {}) {
        const panel = getReportesPanel();
        const toolbar = document.getElementById('bulk-toolbar');
        const counter = document.getElementById('selected-count');
        const selectAll = document.getElementById('select-all-reports');
        const actions = document.getElementById('reports-bulk-actions');
        const announcer = document.getElementById('reports-selection-status');
        const checkboxes = Array.from(panel?.querySelectorAll('.publication-check-btn') || []);
        const checked = checkboxes.filter(checkbox => checkbox.checked);
        if (!panel || !toolbar || !counter || !selectAll || !actions) return;
        
        // Actualizar todas las tarjetas
        panel.querySelectorAll('.publication-card-wrapper').forEach(card => {
            card.classList.remove('selected-card');
        });

        const selectedCount = checked.length;
        const visibleCount = checkboxes.length;
        const hasSelection = selectedCount > 0;
        const allSelected = visibleCount > 0 && selectedCount === visibleCount;

        selectAll.checked = allSelected;
        selectAll.indeterminate = hasSelection && !allSelected;
        selectAll.setAttribute('aria-label', allSelected
            ? 'Quitar selección de todos los reportes visibles'
            : 'Seleccionar todos los reportes visibles');
        toolbar.classList.toggle('hidden', !hasSelection);

        if (hasSelection) {
            counter.textContent = `${selectedCount} seleccionado${selectedCount === 1 ? '' : 's'}`;
            // Resaltar SOLO las tarjetas seleccionadas
            checked.forEach(checkbox => {
                const card = checkbox.closest('.publication-card-wrapper');
                if (card) {
                    card.classList.add('selected-card');
                }
            });
        } else {
            counter.textContent = '';
        }

        if (announce && announcer) {
            announcer.textContent = hasSelection
                ? `${selectedCount} reporte${selectedCount === 1 ? '' : 's'} seleccionado${selectedCount === 1 ? '' : 's'} en esta página.`
                : 'No hay reportes seleccionados.';
        }
    }
    document.addEventListener('change', function(e) {
        const selectAll = e.target.closest('#select-all-reports');
        if (selectAll && getReportesPanel()?.contains(selectAll)) {
            getReportesPanel().querySelectorAll('.publication-check-btn').forEach(checkbox => {
                checkbox.checked = selectAll.checked;
            });
            toggleBulkToolbar({ announce: true });
            return;
        }

        if (e.target.closest('.publication-check-btn') && getReportesPanel()?.contains(e.target)) {
            toggleBulkToolbar({ announce: true });
        }
    });

    document.addEventListener('click', async function(e) {
        const clearButton = e.target.closest('#clear-selection');
        if (clearButton && getReportesPanel()?.contains(clearButton)) {
            e.preventDefault();
            document.querySelectorAll('.publication-check-btn:checked').forEach(checkbox => {
                checkbox.checked = false;
            });
            toggleBulkToolbar({ announce: true });
            return;
        }

        const bulkDeleteButton = e.target.closest('#bulk-delete-reports');
        if (bulkDeleteButton && getReportesPanel()?.contains(bulkDeleteButton)) {
            e.preventDefault();
            const checked = document.querySelectorAll('.publication-check-btn:checked');
            if (checked.length === 0) {
                showToast('Selecciona al menos un reporte.', 'warning', 2800);
                return;
            }

            const ids = Array.from(checked).map(checkbox => checkbox.dataset.publicationId);
            const confirmed = await window.confirmDeleteDialog({
                title: 'Eliminar reportes',
                subject: `${ids.length} reporte${ids.length === 1 ? '' : 's'}`,
                description: 'Los reportes seleccionados dejarán de estar disponibles de forma permanente.'
            });
            if (!confirmed) {
                return;
            }

            fetch('{{ route("reportes.massDelete") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ ids: ids })
            })
            .then(response => response.json())
            .then(data => {
                if (data.ok) {
                    const deletedReports = Number(data.deleted || 0);
                    const skippedReports = Number(data.skipped || 0);
                    const deletionMessage = deletedReports === 1
                        ? 'Se eliminó 1 reporte.'
                        : `Se eliminaron ${deletedReports} reportes.`;

                    if (skippedReports > 0) {
                        showToast(deletionMessage, 'warning', 5000, {
                            description: skippedReports === 1
                                ? '1 reporte no se eliminó porque no tienes permiso.'
                                : `${skippedReports} reportes no se eliminaron porque no tienes permiso.`
                        });
                    } else {
                        showToast(deletionMessage, 'success', 3500);
                    }
                    refreshReportesPanel();
                } else {
                    showToast(data.error || 'No se pudieron eliminar los reportes.', 'error', 3500);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('No se pudieron eliminar los reportes.', 'error', 3500);
            });
            return;
        }

        const bulkDownloadButton = e.target.closest('#bulk-download-files');
        if (bulkDownloadButton && getReportesPanel()?.contains(bulkDownloadButton)) {
            e.preventDefault();
            const checked = document.querySelectorAll('.publication-check-btn:checked');
            if (checked.length === 0) {
                showToast('Selecciona al menos un reporte.', 'warning', 2800);
                return;
            }

            const ids = Array.from(checked).map(checkbox => checkbox.dataset.publicationId);
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("reportes.massDownloadFiles") }}';

            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = document.querySelector('meta[name="csrf-token"]').content;
            form.appendChild(csrfInput);

            const idsInput = document.createElement('input');
            idsInput.type = 'hidden';
            idsInput.name = 'publication_ids';
            idsInput.value = JSON.stringify(ids);
            form.appendChild(idsInput);

            document.body.appendChild(form);
            form.submit();
            form.remove();
        }
    });

    // === ABRIR REPORTE DESDE PARÁMETROS DE URL (desde notificaciones) ===
    const urlParams = new URLSearchParams(window.location.search);
    const publicationIdFromUrl = urlParams.get('publication');
    const commentIdFromUrl = urlParams.get('comment');
    
    if (publicationIdFromUrl) {
        console.log('📌 Parámetros de URL detectados:', { publication: publicationIdFromUrl, comment: commentIdFromUrl });
        
        // Esperar a que los botones estén recolectados
        setTimeout(() => {
            const btn = document.querySelector(`button[data-publication-id="${publicationIdFromUrl}"]`);
            if (btn) {
                console.log('✅ Botón de reporte encontrado, abriendo...');
                btn.click();
                
                // Si hay un comentario específico, scroll a él
                if (commentIdFromUrl) {
                    let tries = 0;
                    const iv = setInterval(() => {
                        tries += 1;
                        const modal = document.querySelector('.report-modal-overlay:not(.hidden)');
                        if (modal) {
                            const commentEl = modal.querySelector(`[data-comment-id="${commentIdFromUrl}"]`);
                            if (commentEl) {
                                console.log('✅ Comentario encontrado, scroll...');
                                commentEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                commentEl.style.transition = 'box-shadow 0.3s ease';
                                commentEl.style.boxShadow = '0 0 0 3px rgba(59,130,246,0.25)';
                                setTimeout(() => { commentEl.style.boxShadow = 'none'; }, 3500);
                                clearInterval(iv);
                            }
                        }
                        if (tries > 30) {
                            console.warn('❌ Comentario no encontrado después de varios intentos');
                            clearInterval(iv);
                        }
                    }, 200);
                }
            } else {
                console.warn('❌ Botón de reporte no encontrado:', publicationIdFromUrl);
            }
        }, 500);
    }
});
</script>


<script>
    window.initializeReportesTomSelect = function() {
        const panel = document.getElementById('reports-filter-panel');
        if (!panel || typeof window.AppFilterSelect?.initAll !== 'function') return;

        window.AppFilterSelect.initAll(panel, (select) => ({
            onChange: select.name === 'district_id' && typeof syncReportsFilterPanel === 'function'
                ? syncReportsFilterPanel
                : undefined,
        }));
    };

    document.addEventListener('DOMContentLoaded', window.initializeReportesTomSelect);
    window.addEventListener('app-filter-select:ready', window.initializeReportesTomSelect);
</script>
@endsection
