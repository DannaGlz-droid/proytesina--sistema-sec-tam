@extends('layouts.principal')
@section('title', 'Gestión de usuarios')
@section('content')

    @include('components.header-admin')
    @include('components.nav-usuario')

    <div class="users-management-page px-4 lg:pl-10 pt-5 lg:pt-7 pb-8 lg:pb-10">
        <x-ui.page-header
            class="users-management-header"
            title="Gestión de usuarios"
            description="Administre y gestione todos los usuarios del sistema con permisos y roles específicos."
        >
            <x-slot:actions>
                <a href="{{ route('user.create') }}"
                   class="users-page-create-btn"
                   title="Crear usuario"
                   data-users-table-return="{{ route('user.user-gestion') }}">
                    <i class="fas fa-plus text-xs" aria-hidden="true"></i>
                    Crear usuario
                </a>
            </x-slot:actions>
        </x-ui.page-header>

                <div class="space-y-4">
                    <div class="min-w-0">
                        <!-- Custom controls wrapper styled like the site -->
                        <x-ui.data-table.panel class="users-table-card" label="Listado de usuarios">
                            <!-- Toolbar: create button LEFT · search + per-page RIGHT (matching reference layout) -->
                            <x-ui.data-table.toolbar>
                                <x-filtros.usuarios :positions="$positions" :districts="$districts" :roles="$roles" />

                                <!-- Bulk selection bar (JS moves this after the toolbar) -->
                                <x-ui.data-table.bulk-actions id="bulk-selection-bar" count-id="bulk-selected-count">
                                    <button id="clear-selected-users" type="button" class="hidden text-xs font-semibold text-slate-600 hover:underline whitespace-nowrap" title="Quitar selección">
                                        Quitar selección
                                    </button>
                                    <button id="bulk-delete-users" type="button" class="app-table-bulk-danger hidden items-center gap-2" title="Eliminar seleccionados">
                                        <i class="fas fa-trash text-xs"></i>
                                        <span>Eliminar</span>
                                    </button>
                                </x-ui.data-table.bulk-actions>
                            </x-ui.data-table.toolbar>

                            <!-- Table wrapper -->
                            <x-ui.data-table.viewport>
                                <div class="users-table-refresh-progress" aria-hidden="true"></div>
                                <span id="users-table-refresh-status" class="sr-only" role="status" aria-live="polite" aria-atomic="true"></span>
                        <x-ui.data-table.table id="users-table">
                            <thead class="text-xs">
                                <tr>
                                    <th scope="col" class="px-4 py-2 whitespace-nowrap text-xs" data-orderable="false"></th>
                                    <th scope="col" class="dt-checkbox-cell px-3 py-2 whitespace-nowrap text-xs text-center">
                                        <label class="users-checkbox-hitbox" for="select-all-users">
                                            <input id="select-all-users" type="checkbox" autocomplete="off" aria-label="Seleccionar todos los usuarios visibles" />
                                        </label>
                                    </th>
                                    <th scope="col" class="px-3 py-2 whitespace-nowrap text-xs">ID</th>
                                    <th scope="col" class="px-3 py-2 whitespace-nowrap text-xs">Usuario</th>
                                    <th scope="col" class="px-3 py-2 whitespace-nowrap text-xs">Nombre(s)</th>
                                    <th scope="col" class="px-3 py-2 whitespace-nowrap text-xs">Apellido paterno</th>
                                    <th scope="col" class="px-3 py-2 whitespace-nowrap text-xs">Apellido materno</th>
                                    <th scope="col" class="px-3 py-2 whitespace-nowrap text-xs">Correo</th>
                                    <th scope="col" class="px-3 py-2 whitespace-nowrap text-xs">Teléfono</th>
                                    <th scope="col" class="px-3 py-2 whitespace-nowrap text-xs">Cargo</th>
                                    <th scope="col" class="px-3 py-2 whitespace-nowrap text-xs">Distrito</th>
                                    <th scope="col" class="px-3 py-3 whitespace-nowrap text-xs">Fecha alta</th>
                                    <th scope="col" class="px-3 py-2 whitespace-nowrap text-xs">Rol</th>
                                    <th scope="col" class="px-3 py-2 whitespace-nowrap text-xs">Estado</th>
                                    <th scope="col" class="px-3 py-2 whitespace-nowrap text-xs">Últ. sesión</th>
                                    <th scope="col" class="dt-actions-cell px-3 py-2 whitespace-nowrap text-xs text-center" data-orderable="false">
                                        <span class="sr-only">Acciones</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- DataTables will populate this via AJAX -->
                            </tbody>
                        </x-ui.data-table.table>
                            </x-ui.data-table.viewport>

                            <!-- Custom pagination styled like the site -->
                            <x-ui.data-table.footer
                                class="users-table-footer"
                                info-id="dt-info"
                                pagination-id="dt-pagination"
                                initial-text="Preparando tabla"
                            />
                        </x-ui.data-table.panel>
                        <script>
                            (function restoreUsersTableSnapshot() {
                                const snapshotKey = 'sistema-sec-tam.users-table-snapshot.v2.{{ auth()->id() }}';
                                const dataCacheKey = 'sistema-sec-tam.users-table-data.v1.{{ auth()->id() }}';
                                const restoreIntentKey = 'sistema-sec-tam.users-table-restore-intent.v1.{{ auth()->id() }}';

                                try {
                                    window.shouldRestoreUsersTableState = false;
                                    const restoreIntent = JSON.parse(sessionStorage.getItem(restoreIntentKey) || 'null');
                                    sessionStorage.removeItem(restoreIntentKey);

    @if(session('invalidate_users_table_cache'))
        sessionStorage.removeItem(snapshotKey);
        sessionStorage.removeItem(dataCacheKey);
        return;
    @endif

    @if(session('revalidate_users_table_cache'))
        sessionStorage.removeItem(dataCacheKey);
    @endif

                                    const currentTarget = `${window.location.pathname}${window.location.search}`;
                                    const restoreIntentTtl = 30 * 60 * 1000;
                                    const snapshotTtl = 30 * 60 * 1000;
                                    const validIntent = restoreIntent
                                        && Number.isFinite(restoreIntent.createdAt)
                                        && Date.now() - restoreIntent.createdAt <= restoreIntentTtl
                                        && restoreIntent.target === currentTarget;
                                    const snapshot = JSON.parse(sessionStorage.getItem(snapshotKey) || 'null');
                                    const card = document.querySelector('.users-table-card');
                                    const isValid = snapshot
                                        && Number.isFinite(snapshot.savedAt)
                                        && Date.now() - snapshot.savedAt <= snapshotTtl
                                        && (!snapshot.target || snapshot.target === currentTarget)
                                        && typeof snapshot.html === 'string'
                                        && snapshot.html.length > 0
                                        && card;
                                    const navigation = window.performance?.getEntriesByType?.('navigation')?.[0];
                                    const isHardReload = navigation?.type === 'reload';
                                    const shouldRestore = Boolean(isValid && !isHardReload);

                                    window.shouldRestoreUsersTableState = shouldRestore;
                                    window.usersTableRestoreReason = validIntent ? 'detail-return' : 'section-return';
                                    if (!shouldRestore) return;

                                    const template = document.createElement('template');
                                    template.innerHTML = snapshot.html;
                                    const snapshotTable = template.content.querySelector('#users-table');
                                    snapshotTable?.classList.add('users-table-snapshot-table');
                                    template.content.querySelectorAll('[id]').forEach((element) => {
                                        // La tabla conserva temporalmente su id para recibir exactamente
                                        // las mismas reglas de geometría que la tabla visible. El resto de
                                        // identificadores se elimina para no duplicar controles asociados.
                                        if (element !== snapshotTable) element.removeAttribute('id');
                                    });
                                    template.content.querySelectorAll('a, button, input, select, textarea').forEach((element) => {
                                        element.setAttribute('tabindex', '-1');
                                        element.setAttribute('aria-hidden', 'true');
                                    });

                                    const overlay = document.createElement('div');
                                    overlay.id = 'users-table-restore-snapshot';
                                    overlay.className = 'users-table-restore-snapshot';
                                    overlay.setAttribute('aria-hidden', 'true');
                                    overlay.appendChild(template.content);
                                    card.style.height = `${Math.max(Number(snapshot.height) || 1, 1)}px`;
                                    card.style.overflow = 'hidden';
                                    card.appendChild(overlay);
                                    window.usersTableSnapshotFallback = window.setTimeout(() => {
                                        overlay.remove();
                                        card.style.removeProperty('height');
                                        card.style.removeProperty('overflow');
                                    }, 8000);
                                } catch (error) {
                                    window.shouldRestoreUsersTableState = false;
                                    try { sessionStorage.removeItem(snapshotKey); } catch (storageError) {}
                                }
                            })();
                        </script>
                </div>
            </div>
        </div>
    </div>

    @include('components.user-password-dialog')

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const usersFilterToggle = document.getElementById('usersFilterToggle');
            const usersFilterPanel = document.getElementById('usersFilterPanel');
            const perPageSelect = document.getElementById('dt-per-page');
            const perPageButton = document.getElementById('dt-per-page-button');
            const perPageLabel = document.getElementById('dt-per-page-label');
            const perPageMenu = document.getElementById('dt-per-page-menu');
            let usersPageSizeController = null;
            let usersFilterDraftSnapshot = null;

            const initializeUsersPageSize = () => {
                if (usersPageSizeController) return usersPageSizeController;

                usersPageSizeController = window.AppDataTable?.initPageSize({
                    select: perPageSelect,
                    button: perPageButton,
                    label: perPageLabel,
                    menu: perPageMenu,
                    initialValue: perPageSelect?.value,
                    onOpen: () => setUsersFilterPanelOpen(false, { discardDraft: true }),
                    onChange: () => window.jQuery?.('#dt-per-page').trigger('change'),
                }) || null;

                return usersPageSizeController;
            };

            if (!initializeUsersPageSize()) {
                window.addEventListener('app:data-table-ready', initializeUsersPageSize, { once: true });
            }

            function captureUsersFilterState() {
                return window.AppFilterPanel?.capture(filtersForm) || null;
            }

            function restoreUsersFilterState(snapshot) {
                if (!snapshot) return;

                window.AppFilterPanel?.restore(snapshot);
                syncUsersFilterPanel();
                updateUsersFilterChips();
            }

            function setUsersFilterPanelOpen(open, { discardDraft = false } = {}) {
                if (!usersFilterPanel || !usersFilterToggle) return;

                if (open) {
                    usersFilterDraftSnapshot = captureUsersFilterState();
                } else if (discardDraft && usersFilterDraftSnapshot) {
                    restoreUsersFilterState(usersFilterDraftSnapshot);
                    usersFilterDraftSnapshot = null;
                }

                usersFilterPanel.classList.toggle('is-collapsed', !open);
                usersFilterToggle.setAttribute('aria-expanded', String(open));
            }

            usersFilterToggle?.addEventListener('click', function(event) {
                event.stopPropagation();
                const open = usersFilterPanel.classList.contains('is-collapsed');
                if (open) usersPageSizeController?.close();
                setUsersFilterPanelOpen(open, { discardDraft: !open });
            });

            document.getElementById('closeUsersFilters')?.addEventListener('click', function() {
                setUsersFilterPanelOpen(false, { discardDraft: true });
            });

            document.addEventListener('click', function(event) {
                if (!event.target.closest('.users-filter-popover-wrap')) {
                    setUsersFilterPanelOpen(false, { discardDraft: true });
                }
            });

            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape' && !usersFilterPanel?.classList.contains('is-collapsed')) {
                    setUsersFilterPanelOpen(false, { discardDraft: true });
                    usersFilterToggle?.focus();
                }
            });

            if (!window.jQuery || !$.fn.DataTable) {
                console.error('jQuery or DataTables not loaded');
                return;
            }

            const bulkSelectionBar = document.getElementById('bulk-selection-bar');
            const tableToolbar = bulkSelectionBar?.closest('.app-table-toolbar');

            if (bulkSelectionBar && tableToolbar) {
                tableToolbar.insertAdjacentElement('afterend', bulkSelectionBar);
            }

            function notifyUser(message, type = 'success', duration = 3000) {
                if (typeof window.showToast === 'function') {
                    window.showToast(message, type, duration);
                } else {
                    console[type === 'error' ? 'error' : 'log'](message);
                }
            }

            // We will read current filter form values on each AJAX request
            const filtersForm = document.getElementById('filtersForm');

            function getFilterControl(name) {
                return filtersForm ? filtersForm.querySelector(`[name="${name}"]`) : null;
            }

            function selectedText(control) {
                if (!control) return '';
                if (control.tagName === 'SELECT') {
                    return control.options[control.selectedIndex]?.text?.trim() || '';
                }
                return control.value || '';
            }

            function setFilterValue(name, value) {
                window.AppFilterPanel?.setValue(filtersForm, name, value);
            }

            function initUsersDistrictTomSelect() {
                const districtSelect = document.getElementById('distrito');
                if (!districtSelect || districtSelect.tomselect || !window.AppFilterSelect) return false;

                window.AppFilterSelect.init(districtSelect, {
                    onChange: function() {
                        updateUsersFilterChips();
                    }
                });

                return true;
            }

            function ensureUsersDistrictTomSelect() {
                if (initUsersDistrictTomSelect()) return;
                let attempts = 0;
                const checker = setInterval(function() {
                    attempts += 1;
                    if (initUsersDistrictTomSelect() || attempts > 20) {
                        clearInterval(checker);
                    }
                }, 100);
            }

            function syncUsersFilterPanel() {
                document.querySelectorAll('.users-filter-option[data-filter-target]').forEach(function(option) {
                    const control = getFilterControl(option.dataset.filterTarget);
                    const isActive = control && String(control.value) === String(option.dataset.filterValue || '');
                    option.classList.toggle('is-active', !!isActive);
                    option.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                });

                const dateRange = getFilterControl('date_range');
                const customSelector = document.getElementById('customRangeSelector');
                if (customSelector && dateRange) {
                    customSelector.classList.toggle('is-visible', dateRange.value === 'custom');
                }

                const dateFromProxy = document.querySelector('[data-filter-date-proxy="date_from"]');
                const dateToProxy = document.querySelector('[data-filter-date-proxy="date_to"]');
                const dateFrom = getFilterControl('date_from');
                const dateTo = getFilterControl('date_to');
                if (dateFromProxy && dateFrom) dateFromProxy.value = dateFrom.value || '';
                if (dateToProxy && dateTo) dateToProxy.value = dateTo.value || '';
            }

            function validateUsersDateRange(focus = true) {
                const dateRange = getFilterControl('date_range');
                const start = document.querySelector('[data-filter-date-proxy="date_from"]');
                const end = document.querySelector('[data-filter-date-proxy="date_to"]');
                const error = document.getElementById('users-filter-date-error');

                if (dateRange?.value !== 'custom') {
                    window.AppFilterDateRange?.clear({ start, end, error });
                    return { valid: true, message: '' };
                }

                return window.AppFilterDateRange?.validate({ start, end, error, focus })
                    || { valid: true, message: '' };
            }

            function updateUsersFilterChips() {
                if (!filtersForm) return;
                const chipsContainer = document.getElementById('usersFilterChips');
                const countBadge = document.getElementById('usersFilterCount');
                if (!chipsContainer || !countBadge) return;

                const chips = [];
                const activeStatus = getFilterControl('is_active');
                const lastSession = getFilterControl('last_session');
                const dateRange = getFilterControl('date_range');
                const position = getFilterControl('position_id');
                const district = getFilterControl('district_id');
                const role = getFilterControl('role_id');
                const dateFrom = getFilterControl('date_from');
                const dateTo = getFilterControl('date_to');

                if (activeStatus && activeStatus.value !== '') {
                    chips.push({ label: `Estado: ${selectedText(activeStatus)}`, fields: ['is_active'], section: 'status', focusTarget: 'is_active' });
                }
                if (lastSession && lastSession.value !== '') {
                    chips.push({ label: `Ult. sesión: ${selectedText(lastSession)}`, fields: ['last_session'], section: 'last-session', focusTarget: 'last_session' });
                }
                if (dateRange && dateRange.value && dateRange.value !== 'all') {
                    let label = `Fecha alta: ${selectedText(dateRange)}`;
                    if (dateRange.value === 'custom') {
                        const from = dateFrom?.value || 'inicio';
                        const to = dateTo?.value || 'hoy';
                        label = `Fecha alta: ${from} a ${to}`;
                    }
                    chips.push({ label, fields: ['date_range', 'date_from', 'date_to'], section: 'date', focusTarget: dateRange.value === 'custom' ? 'date_from' : 'date_range' });
                }
                if (position && position.value !== '') {
                    chips.push({ label: `Cargo: ${selectedText(position)}`, fields: ['position_id'], section: 'position', focusTarget: 'position_id' });
                }
                if (district && district.value !== '') {
                    chips.push({ label: `Distrito: ${selectedText(district)}`, fields: ['district_id'], section: 'district', focusTarget: 'district_id' });
                }
                if (role && role.value !== '') {
                    chips.push({ label: `Rol: ${selectedText(role)}`, fields: ['role_id'], section: 'role', focusTarget: 'role_id' });
                }

                chipsContainer.innerHTML = chips.map((chip) => `
                    <span class="users-filter-chip">
                        <button type="button" class="users-filter-chip-label" data-open-filter-section="${chip.section}" data-focus-filter="${chip.focusTarget}" aria-label="Editar ${escapeHtml(chip.label)}">${escapeHtml(chip.label)}</button>
                        <button type="button" class="users-filter-chip-remove" data-clear-filter="${chip.fields.join(',')}" aria-label="Quitar ${escapeHtml(chip.label)}">
                            <i class="fas fa-times" aria-hidden="true"></i>
                        </button>
                    </span>
                `).join('');

                countBadge.textContent = chips.length;
                countBadge.classList.toggle('hidden', chips.length === 0);
                syncUsersFilterPanel();
            }

            // Setup CSRF token for AJAX requests
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            function usersAjaxData(d) {
                const liveFilters = {};
                if (filtersForm) {
                    const arr = $(filtersForm).serializeArray();
                    arr.forEach(function(item) {
                        if (liveFilters.hasOwnProperty(item.name)) {
                            if (Array.isArray(liveFilters[item.name])) {
                                liveFilters[item.name].push(item.value);
                            } else {
                                liveFilters[item.name] = [liveFilters[item.name], item.value];
                            }
                        } else {
                            liveFilters[item.name] = item.value;
                        }
                    });
                }

                return $.extend({}, d, liveFilters);
            }

            $.fn.dataTable.Api.register('clearPipeline()', function() {
                return this.iterator('table', function(settings) {
                    settings.clearCache = true;
                });
            });

            const usersTableDataCacheKey = 'sistema-sec-tam.users-table-data.v1.{{ auth()->id() }}';
            const usersTableSnapshotKey = 'sistema-sec-tam.users-table-snapshot.v2.{{ auth()->id() }}';
            const usersTableDataCacheTtl = 5 * 60 * 1000;

    @if(session('invalidate_users_table_cache') || session('revalidate_users_table_cache'))
        try { sessionStorage.removeItem(usersTableDataCacheKey); } catch (e) {}
    @endif

            function readUsersTableDataCache() {
                try {
                    const cached = JSON.parse(sessionStorage.getItem(usersTableDataCacheKey) || 'null');
                    const isValid = cached
                        && Number.isFinite(cached.savedAt)
                        && Date.now() - cached.savedAt <= usersTableDataCacheTtl
                        && Number.isInteger(cached.cacheLower)
                        && Number.isInteger(cached.cacheUpper)
                        && cached.cacheLastRequest
                        && cached.cacheLastJson
                        && Array.isArray(cached.cacheLastJson.data);

                    if (isValid) return cached;
                    sessionStorage.removeItem(usersTableDataCacheKey);
                } catch (e) {
                    try { sessionStorage.removeItem(usersTableDataCacheKey); } catch (storageError) {}
                }

                return null;
            }

            function saveUsersTableDataCache(cacheLower, cacheUpper, cacheLastRequest, cacheLastJson) {
                try {
                    sessionStorage.setItem(usersTableDataCacheKey, JSON.stringify({
                        savedAt: Date.now(),
                        cacheLower,
                        cacheUpper,
                        cacheLastRequest,
                        cacheLastJson
                    }));
                } catch (e) {
                    // The in-memory pipeline still works if session storage is unavailable or full.
                }
            }

            function removeUsersTableRestoreSnapshot() {
                window.clearTimeout(window.usersTableSnapshotFallback);
                document.getElementById('users-table-restore-snapshot')?.remove();
                const card = document.querySelector('.users-table-card');
                card?.style.removeProperty('height');
                card?.style.removeProperty('overflow');
            }

            function saveUsersTableRenderSnapshot() {
                const card = document.querySelector('.users-table-card');
                if (!card || document.getElementById('users-table-restore-snapshot')) return;

                try {
                    const clone = card.cloneNode(true);
                    const sourceControls = card.querySelectorAll('input, select, textarea');
                    const clonedControls = clone.querySelectorAll('input, select, textarea');

                    sourceControls.forEach((source, index) => {
                        const target = clonedControls[index];
                        if (!target) return;

                        if (source.matches('input[type="checkbox"], input[type="radio"]')) {
                            target.toggleAttribute('checked', source.checked);
                            return;
                        }

                        if (source.tagName === 'SELECT') {
                            Array.from(target.options).forEach((option, optionIndex) => {
                                option.toggleAttribute('selected', source.options[optionIndex]?.selected === true);
                            });
                            return;
                        }

                        target.setAttribute('value', source.value);
                    });

                    sessionStorage.setItem(usersTableSnapshotKey, JSON.stringify({
                        target: `${window.location.pathname}${window.location.search}`,
                        savedAt: Date.now(),
                        height: card.offsetHeight,
                        html: clone.outerHTML
                    }));
                } catch (e) {
                    // The data cache still avoids network waiting if the visual snapshot cannot be stored.
                }
            }

            window.saveUsersTableRenderSnapshot = saveUsersTableRenderSnapshot;

            function usersPipeline(opts) {
                const conf = $.extend({
                    pages: 4,
                    url: '',
                    method: 'POST',
                    data: null
                }, opts);

                const persistedCache = window.shouldRestoreUsersTableState
                    ? readUsersTableDataCache()
                    : null;
                let cacheLower = persistedCache?.cacheLower ?? -1;
                let cacheUpper = persistedCache?.cacheUpper ?? null;
                let cacheLastRequest = persistedCache?.cacheLastRequest ?? null;
                let cacheLastJson = persistedCache?.cacheLastJson ?? null;
                let revalidatePersistedCache = Boolean(persistedCache);

                return function(request, drawCallback, settings) {
                    let ajax = false;
                    let requestStart = request.start;
                    const drawStart = request.start;
                    const requestLength = request.length;
                    const requestEnd = requestStart + requestLength;
                    const requestWithFilters = typeof conf.data === 'function'
                        ? conf.data($.extend(true, {}, request))
                        : $.extend(true, {}, request, conf.data || {});
                    const requestSignature = $.extend(true, {}, requestWithFilters);
                    delete requestSignature.draw;
                    delete requestSignature.start;
                    delete requestSignature.length;

                    if (settings.clearCache) {
                        ajax = true;
                        settings.clearCache = false;
                    } else if (
                        cacheLower < 0 ||
                        requestStart < cacheLower ||
                        requestEnd > cacheUpper
                    ) {
                        ajax = true;
                    } else if (
                        JSON.stringify(requestSignature) !== JSON.stringify(cacheLastRequest)
                    ) {
                        ajax = true;
                    }

                    cacheLastRequest = $.extend(true, {}, requestSignature);

                    if (ajax) {
                        revalidatePersistedCache = false;

                        if (requestStart < cacheLower) {
                            requestStart = requestStart - (requestLength * (conf.pages - 1));
                            if (requestStart < 0) requestStart = 0;
                        }

                        cacheLower = requestStart;
                        cacheUpper = requestStart + (requestLength * conf.pages);

                        const ajaxRequest = $.extend(true, {}, requestWithFilters, {
                            start: requestStart,
                            length: requestLength * conf.pages
                        });

                        return $.ajax({
                            type: conf.method,
                            url: conf.url,
                            data: ajaxRequest,
                            dataType: 'json',
                            success: function(json) {
                                cacheLastJson = $.extend(true, {}, json);
                                saveUsersTableDataCache(cacheLower, cacheUpper, cacheLastRequest, cacheLastJson);

                                if (cacheLower !== drawStart) {
                                    json.data.splice(0, drawStart - cacheLower);
                                }
                                if (requestLength >= -1) {
                                    json.data.splice(requestLength, json.data.length);
                                }

                                drawCallback(json);
                            },
                            error: function(xhr, error, thrown) {
                                console.error('DataTables AJAX error:', error, thrown);
                                removeUsersTableRestoreSnapshot();
                                renderUsersTableState('error');
                                usersTableCard.removeClass('is-refreshing');
                            }
                        });
                    }

                    const json = $.extend(true, {}, cacheLastJson);
                    json.draw = request.draw;
                    json.data.splice(0, requestStart - cacheLower);
                    json.data.splice(requestLength, json.data.length);
                    drawCallback(json);

                    if (revalidatePersistedCache) {
                        revalidatePersistedCache = false;
                        const backgroundLower = cacheLower;
                        const backgroundUpper = cacheUpper;
                        const backgroundSignature = $.extend(true, {}, cacheLastRequest);
                        const backgroundRequest = $.extend(true, {}, requestWithFilters, {
                            start: backgroundLower,
                            length: backgroundUpper - backgroundLower
                        });

                        $.ajax({
                            type: conf.method,
                            url: conf.url,
                            data: backgroundRequest,
                            dataType: 'json',
                            success: function(freshJson) {
                                if (cacheLower !== backgroundLower
                                    || cacheUpper !== backgroundUpper
                                    || JSON.stringify(cacheLastRequest) !== JSON.stringify(backgroundSignature)) {
                                    return;
                                }

                                cacheLastJson = $.extend(true, {}, freshJson);
                                saveUsersTableDataCache(backgroundLower, backgroundUpper, backgroundSignature, cacheLastJson);
                            }
                        });
                    }
                };
            }

            function escapeHtml(value) {
                return $('<div>').text(value == null || value === '' ? '—' : value).html();
            }

            function userDetailItem(label, value, isHtml = false) {
                const content = isHtml ? (value || '—') : escapeHtml(value);
                return `<div><dt>${escapeHtml(label)}</dt><dd>${content}</dd></div>`;
            }

            function userIdentityCell(row) {
                const isEmpty = value => !value || value === '—' || value === 'â€”';
                const fullName = [row.name, row.first_last_name, row.second_last_name]
                    .filter(value => !isEmpty(value))
                    .join(' ')
                    .trim() || row.username || 'Usuario';
                const email = row.email || '';
                const username = row.username ? (String(row.username).startsWith('@') ? row.username : `@${row.username}`) : '';
                const initials = fullName
                    .split(/\s+/)
                    .filter(Boolean)
                    .slice(0, 2)
                    .map(part => part.charAt(0))
                    .join('')
                    .toUpperCase() || 'U';
                const tones = ['tone-1', 'tone-2', 'tone-3', 'tone-4'];
                const tone = tones[Math.abs(Number(row.id || 0)) % tones.length];

                const tooltip = escapeHtml(fullName + (username ? ' ' + username : '') + (email ? ' — ' + email : ''));

                return `
                    <div class="users-identity" title="${tooltip}" aria-label="${tooltip}">
                        ${row.profile_photo_url
                            ? `<img class="users-avatar users-avatar-img" src="${escapeHtml(row.profile_photo_url)}" alt="Foto de ${escapeHtml(fullName)}" loading="lazy">`
                            : `<span class="users-avatar ${tone}">${escapeHtml(initials)}</span>`
                        }
        <span class="users-identity-copy">
            <span class="users-name-row">
                <span class="users-name">${escapeHtml(fullName)}</span>
                ${username ? `<span class="users-username-badge" title="${escapeHtml(username)}"><span class="users-username-text">${escapeHtml(username)}</span></span>` : ''}
            </span>
            <span class="users-meta users-email">${escapeHtml(email || 'Sin correo')}</span>
        </span>
    </div>
`;
            }

            function userTitleCell(row) {
                const title = row.position && row.position !== '—' && row.position !== 'â€”'
                    ? row.position
                    : 'Sin cargo asignado';
                const district = row.district && row.district !== '—' && row.district !== 'â€”'
                    ? row.district
                    : 'Sin distrito';

                return `
                    <div class="users-title-cell">
                        <span>${escapeHtml(title)}</span>
                        <small>${escapeHtml(district)}</small>
                    </div>
                `;
            }

            function formatUserDetails(row) {
                return '';
            }

            let usersSearchPending = false;
            let usersSearchIndicatorTimer = null;
            let usersTableHasRendered = false;
            let usersTableRefreshTimer = null;
            const usersTableCard = $('.users-table-card').first();
            const usersTableBody = document.querySelector('#users-table tbody');
            const usersTableRefreshStatus = document.getElementById('users-table-refresh-status');

            function scheduleUsersTableRefreshState() {
                if (!usersTableHasRendered) return;

                const isSearchRefresh = usersSearchPending;
                window.clearTimeout(usersTableRefreshTimer);
                usersTableCard.attr('aria-busy', 'true');
                usersTableBody?.setAttribute('inert', '');
                usersTableRefreshTimer = window.setTimeout(function() {
                    usersTableCard
                        .toggleClass('is-search-refresh', isSearchRefresh)
                        .addClass('is-refreshing');
                    if (usersTableRefreshStatus) {
                        usersTableRefreshStatus.textContent = isSearchRefresh
                            ? 'Buscando usuarios'
                            : 'Actualizando usuarios';
                    }
                }, 150);
            }

            function clearUsersTableRefreshState() {
                window.clearTimeout(usersTableRefreshTimer);
                usersTableRefreshTimer = null;
                usersTableCard.removeClass('is-refreshing is-search-refresh').attr('aria-busy', 'false');
                usersTableBody?.removeAttribute('inert');
                if (usersTableRefreshStatus) usersTableRefreshStatus.textContent = '';
            }

            $('#users-table').on('preXhr.dt', function() {
                scheduleUsersTableRefreshState();
            });
            $('#users-table').on('draw.dt error.dt', function() {
                clearUsersTableRefreshState();
            });

            const usersTableStorageScope = '{{ auth()->id() }}';
            const usersTablePrefsKey = `sistema-sec-tam.users-table-prefs.v1.${usersTableStorageScope}`;
            const usersTableContextKey = `sistema-sec-tam.users-table-context.v1.${usersTableStorageScope}`;

            function readUsersTablePrefs() {
                try {
                    return JSON.parse(localStorage.getItem(usersTablePrefsKey) || '{}');
                } catch (e) {
                    return {};
                }
            }

            function saveUsersTablePrefs(nextPrefs) {
                try {
                    const currentPrefs = readUsersTablePrefs();
                    localStorage.setItem(usersTablePrefsKey, JSON.stringify({
                        ...currentPrefs,
                        ...nextPrefs
                    }));
                } catch (e) {
                    // Ignore storage failures; table behavior still works for this session.
                }
            }

            function readUsersTableContext() {
                try {
                    return JSON.parse(sessionStorage.getItem(usersTableContextKey) || '{}');
                } catch (e) {
                    return {};
                }
            }

            function currentUsersFilters() {
                const values = {};
                if (!filtersForm) return values;

                $(filtersForm).serializeArray().forEach(function(item) {
                    values[item.name] = item.value;
                });

                return values;
            }

            function restoreUsersFilters(values) {
                if (!values || typeof values !== 'object') return;
                Object.entries(values).forEach(function([name, value]) {
                    setFilterValue(name, value);
                });
            }

            function saveUsersTableContext(api) {
                try {
                    const info = api.page.info();
                    sessionStorage.setItem(usersTableContextKey, JSON.stringify({
                        page: info.page,
                        pageLength: info.length,
                        search: api.search(),
                        order: api.order(),
                        filters: currentUsersFilters()
                    }));
                } catch (e) {
                    // Session storage is an enhancement; navigation still works without it.
                }
            }

            const usersNavigationEntry = window.performance?.getEntriesByType?.('navigation')?.[0];
            const shouldRestoreUsersTableContext = Boolean(window.shouldRestoreUsersTableState)
                || usersNavigationEntry?.type === 'reload';
            const usersTablePrefs = readUsersTablePrefs();
            const usersTableContext = shouldRestoreUsersTableContext
                ? readUsersTableContext()
                : {};

            if (!shouldRestoreUsersTableContext) {
                try { sessionStorage.removeItem(usersTableContextKey); } catch (e) {}
            }
            restoreUsersFilters(usersTableContext.filters);

            const initialPageLength = [10, 25, 50, 100].includes(Number(usersTableContext.pageLength))
                ? Number(usersTableContext.pageLength)
                : [10, 25, 50, 100].includes(Number(usersTablePrefs.pageLength))
                    ? Number(usersTablePrefs.pageLength)
                : 25;
            const savedOrder = Array.isArray(usersTableContext.order) && usersTableContext.order.length
                ? usersTableContext.order
                : usersTablePrefs.order;
            const initialOrder = Array.isArray(savedOrder)
                && savedOrder.length
                && Number.isInteger(Number(savedOrder[0]?.[0]))
                && ['asc', 'desc'].includes(String(savedOrder[0]?.[1]).toLowerCase())
                    ? [[Number(savedOrder[0][0]), String(savedOrder[0][1]).toLowerCase()]]
                    : [[11, 'desc']];
            const initialPage = Number.isInteger(Number(usersTableContext.page)) && Number(usersTableContext.page) >= 0
                ? Number(usersTableContext.page)
                : 0;
            const initialSearch = typeof usersTableContext.search === 'string'
                ? usersTableContext.search
                : '';

            $('#users-table').one('init.dt', function() {
                usersTableHasRendered = true;
            });

            // Initialize DataTables with server-side processing
            const table = $('#users-table').DataTable({
                serverSide: true,
                processing: false,
                scrollX: false,
                autoWidth: false,
                deferredRender: true,
                searching: true,  // Enable DataTables search
                lengthChange: false, // Disable DataTables length (use custom)
                dom: 't', // Only show table
                responsive: false,
                displayStart: initialPage * initialPageLength,
                search: { search: initialSearch },
                ajax: usersPipeline({
                    url: '{{ route('user.datatable') }}',
                    method: 'POST',
                    pages: 4,
                    data: usersAjaxData
                }),
                columns: [
                    { data: null, name: 'details', orderable: false, searchable: false, defaultContent: '<button type="button" class="dt-details-toggle" title="Ver detalles" aria-label="Ver detalles"><i class="fas fa-chevron-right"></i></button>' },
                    { data: 'id', name: 'id', orderable: false, searchable: false, render: function(data, type, row) {
                        if (row.is_current_user) {
                            return '<label class="users-checkbox-hitbox" title="Tu cuenta no se puede seleccionar"><input class="row-check-user" data-id="'+data+'" type="checkbox" autocomplete="off" disabled aria-label="Tu cuenta no se puede seleccionar" /></label>';
                        }
                        if (row.is_system_contact) {
                            return '<label class="users-checkbox-hitbox" title="El responsable principal no se puede seleccionar"><input class="row-check-user" data-id="'+data+'" type="checkbox" autocomplete="off" disabled aria-label="El responsable principal no se puede seleccionar" /></label>';
                        }
                        return '<label class="users-checkbox-hitbox"><input class="row-check-user" data-id="'+data+'" type="checkbox" autocomplete="off" aria-label="Seleccionar usuario" /></label>';
                    } },
                    { data: 'id', name: 'id' },
                    { data: 'username', name: 'username', render: function(data, type, row) {
                        if (type !== 'display') return data;
                        return userIdentityCell(row);
                    } },
                    { data: 'name', name: 'name' },
                    { data: 'first_last_name', name: 'first_last_name' },
                    { data: 'second_last_name', name: 'second_last_name' },
                    { data: 'email', name: 'email' },
                    { data: 'phone', name: 'phone', orderable: false },
                    { data: 'position', name: 'position_id', orderable: false, render: function(data, type, row) {
                        if (type !== 'display') return data;
                        return userTitleCell(row);
                    } },
                    { data: 'district', name: 'district_name' },
                    { data: 'registration_date', name: 'registration_date' },
                    { data: 'role', name: 'role_id', orderable: false },
                    { data: 'status', name: 'is_active', orderable: false },
                    { data: 'last_session', name: 'last_session', render: function(data) { return data || '—'; } },
                    { data: 'actions', name: 'actions', orderable: false, searchable: false }
                ],
                // Hide the ID column visually (we still include it in data for checkbox rendering)
                columnDefs: [
                    { targets: 0, visible: false, searchable: false, orderable: false },
                    { targets: 1, width: '2.4rem', className: 'dt-checkbox-cell text-center' },
                    { targets: 2, visible: false, searchable: false },
                    { targets: 3, width: '30%', className: 'dt-username-cell app-cell-wrap app-cell-strong' },
                    { targets: [4, 5, 6, 7, 10], visible: false },
                    { targets: 8, width: '9%', className: 'dt-phone-cell app-cell-nowrap' },
                    { targets: 9, width: '15%', className: 'dt-title-cell app-cell-wrap' },
                    { targets: 11, width: '9%', className: 'dt-date-cell app-cell-nowrap' },
                    { targets: 12, width: '9%', className: 'dt-role-cell app-cell-nowrap' },
                    { targets: 13, width: '8%', className: 'dt-status-cell app-cell-nowrap' },
                    { targets: 14, width: '9%', className: 'dt-last-session-cell app-cell-nowrap' },
                    { targets: 15, width: '2.75rem', className: 'dt-actions-cell text-center' }
                ],
                pageLength: initialPageLength,
                // Default: registration_date desc so newest users appear first.
                // registration_date is column index 11 (details + checkbox + hidden id included).
                order: initialOrder,
                language: {
                    emptyTable: 'No hay usuarios registrados',
                    loadingRecords: '<div class="users-table-skeleton" role="status" aria-label="Cargando usuarios"><span class="sr-only">Cargando usuarios</span><div></div><div></div><div></div><div></div><div></div></div>',
                    processing: 'Procesando...',
                    zeroRecords: 'No hay resultados para los criterios seleccionados'
                },
                drawCallback: function(settings) {
                    closeUserActionMenus();
                    updateEmptyState(this.api());
                    updateCustomInfo(this.api());
                    updateCustomPagination(this.api());
                    saveUsersTableContext(this.api());
                    window.requestAnimationFrame(() => {
                        removeUsersTableRestoreSnapshot();
                        saveUsersTableRenderSnapshot();
                    });
                    try {
                        clearVisibleUserSelection();
                    } catch (e) {
                        console.error('clearVisibleUserSelection error', e);
                    }
                }
            });

            const usersResponsiveHost =
                document.querySelector('.users-management-page .users-table-card') ||
                document.querySelector('.users-management-page .app-table-shell') ||
                document.querySelector('.users-management-page');

            function getUsersTableAvailableWidth() {
                const measuredWidth = usersResponsiveHost
                    ? usersResponsiveHost.getBoundingClientRect().width
                    : 0;

                return measuredWidth > 0
                    ? measuredWidth
                    : (window.innerWidth || document.documentElement.clientWidth);
            }

            function applyUsersResponsiveColumns() {
                // Mantener todas las columnas visibles en todo momento.
                table.column(8).visible(true, false);  // Teléfono
                table.column(14).visible(true, false); // Últ. sesión
                table.column(11).visible(true, false); // Fecha alta
                table.column(9).visible(true, false);  // Cargo
                table.columns.adjust();

                // Mantener la copia anterior cubriendo la tabla hasta el mismo
                // cuadro en que DataTables ya tenga su geometría definitiva.
                // Así el navegador nunca pinta el estado intermedio.
                if (!document.getElementById('users-table-restore-snapshot')) {
                    window.requestAnimationFrame(saveUsersTableRenderSnapshot);
                }
            }

            let usersResponsiveTimer = null;

            function scheduleUsersResponsiveColumns() {
                clearTimeout(usersResponsiveTimer);
                usersResponsiveTimer = setTimeout(applyUsersResponsiveColumns, 120);
            }

            applyUsersResponsiveColumns();

            if ('ResizeObserver' in window && usersResponsiveHost) {
                const usersTableResizeObserver = new ResizeObserver(scheduleUsersResponsiveColumns);
                usersTableResizeObserver.observe(usersResponsiveHost);
            }

            window.addEventListener('resize', scheduleUsersResponsiveColumns);

            // Ensure button state after init
            try { toggleBulkDeleteUsersButton(); } catch (e) {}

            // Custom search functionality
            const usersSearchWrap = $('.users-filter-search');
            const usersSearchInput = $('#dt-search-users');

            function beginUsersSearch() {
                usersSearchPending = true;
                window.clearTimeout(usersSearchIndicatorTimer);
                usersSearchInput.attr('aria-busy', 'true');
                usersSearchIndicatorTimer = window.setTimeout(function() {
                    if (usersSearchPending) usersSearchWrap.addClass('is-searching');
                }, 150);
            }

            function finishUsersSearch() {
                window.clearTimeout(usersSearchIndicatorTimer);
                usersSearchIndicatorTimer = null;
                usersSearchPending = false;
                usersSearchWrap.removeClass('is-searching');
                usersSearchInput.attr('aria-busy', 'false');
            }

            function syncUsersSearchClearButton() {
                const hasValue = String(usersSearchInput.val() || '').trim().length > 0;
                $('#dt-clear-btn').toggleClass('hidden', !hasValue);
            }

            $('#dt-search-users').val(initialSearch);
            usersSearchInput.attr('aria-busy', 'false');
            syncUsersSearchClearButton();

            usersSearchInput.on('input', syncUsersSearchClearButton);

            $('#dt-search-users').on('keyup', function(e) {
                const val = $(this).val();
                if (e.key === 'Enter') {
                    beginUsersSearch();
                    table.search(val).draw();
                }
            });

            $('#dt-clear-btn').on('click', function() {
                $('#dt-search-users').val('');
                syncUsersSearchClearButton();
                window.AppDataTable?.focusSearch(document.getElementById('dt-search-users'));
                beginUsersSearch();
                table.search('').draw();
            });

            $('#users-table').on('draw.dt xhr.dt error.dt', function() {
                if (!usersSearchPending) return;
                finishUsersSearch();
            });

            // Custom per-page change
            $('#dt-per-page').on('change', function() {
                const pageLength = parseInt(this.value);
                saveUsersTablePrefs({ pageLength: pageLength });
                table.clearPipeline().page.len(pageLength).draw();
            });

            table.on('order.dt', function() {
                saveUsersTablePrefs({ order: table.order() });
            });

            usersPageSizeController?.update(table.page.len());

            // Checkbox selection for users table
            $('#select-all-users').on('change', function() {
                const visibleChecks = $('#users-table tbody .row-check-user:not(:disabled)');
                const checkedCount = visibleChecks.filter(':checked').length;
                const shouldCheck = checkedCount !== visibleChecks.length;
                visibleChecks.prop('checked', shouldCheck);
                updateUserSelectionState();
            });

            var usersRowActionsController = null;

            function initializeUsersRowActions() {
                if (usersRowActionsController) return usersRowActionsController;

                usersRowActionsController = window.AppDataTable?.initRowActions({
                    table: document.getElementById('users-table'),
                }) || null;

                return usersRowActionsController;
            }

            if (!initializeUsersRowActions()) {
                window.addEventListener('app:data-table-ready', initializeUsersRowActions, { once: true });
            }

            function closeUserActionMenus() {
                usersRowActionsController?.close();
            }

            // Prevent row-expansion clicks when interacting with checkboxes or action buttons
            $('#users-table tbody').on('click', '.users-checkbox-hitbox, input.row-check-user, button:not(.dt-details-toggle), a', function(e) {
                e.stopPropagation();
            });

            $('#users-table tbody').on('click', 'button.dt-details-toggle', function(e) {
                e.preventDefault();
                e.stopPropagation();

                const tr = $(this).closest('tr');
                const row = table.row(tr);

                if (row.child.isShown()) {
                    row.child.hide();
                    tr.removeClass('dt-details-open');
                } else {
                    row.child(formatUserDetails(row.data()), 'child-row').show();
                    tr.addClass('dt-details-open');
                }
            });

            $('#users-table tbody').on('change', '.row-check-user', function() {
                updateUserSelectionState();
            });

            $('#clear-selected-users').on('click', function() {
                clearVisibleUserSelection();
            });

            function toggleBulkDeleteUsersButton() {
                updateUserSelectionState();
            }

            function updateUserSelectionState() {
                const visibleChecks = $('#users-table tbody .row-check-user:not(:disabled)');
                const checkedCount = visibleChecks.filter(':checked').length;
                const totalVisible = visibleChecks.length;
                const hasSelection = checkedCount > 0;
                const allSelected = totalVisible > 0 && checkedCount === totalVisible;
                const selectAll = $('#select-all-users');

                visibleChecks.each(function() {
                    const isSelected = this.checked;
                    $(this).closest('tr')
                        .toggleClass('is-selected', isSelected)
                        .attr('aria-selected', isSelected ? 'true' : 'false');
                });

                selectAll.prop('checked', allSelected);
                selectAll.prop('indeterminate', hasSelection && !allSelected);

                if (hasSelection) {
                    $('#bulk-selection-bar').removeClass('hidden').addClass('flex');
                    $('#bulk-delete-users').removeClass('hidden').addClass('flex');
                    $('#clear-selected-users').removeClass('hidden');
                    $('#bulk-selected-count')
                        .text(checkedCount + ' seleccionado' + (checkedCount === 1 ? '' : 's'));
                } else {
                    $('#bulk-selection-bar').addClass('hidden').removeClass('flex');
                    $('#bulk-delete-users').addClass('hidden').removeClass('flex');
                    $('#clear-selected-users').addClass('hidden');
                    $('#bulk-selected-count').text('');
                }
            }

            function clearVisibleUserSelection() {
                $('#users-table tbody .row-check-user').prop('checked', false);
                updateUserSelectionState();
            }

            // Browsers may restore checkbox values when this page returns from the
            // back-forward cache, while the JavaScript selection state starts empty.
            // Keep the table, highlighted rows and bulk action bar synchronized.
            window.addEventListener('pageshow', function() {
                window.requestAnimationFrame(clearVisibleUserSelection);
            });

            function updateEmptyState(api) {
                const info = api.page.info();
                if (info.recordsDisplay === 0) {
                    renderUsersTableState(info.recordsTotal === 0 ? 'empty' : 'no-results');
                }
            }

            function renderUsersTableState(kind) {
                const states = {
                    empty: {
                        icon: 'far fa-user',
                        title: 'Aún no hay usuarios',
                        message: 'Crea el primer usuario para comenzar a gestionar accesos y permisos.',
                        action: '<a class="users-table-state-action" href="{{ route('user.create') }}" data-users-table-return="{{ route('user.user-gestion') }}">Crear usuario</a>'
                    },
                    'no-results': {
                        icon: 'fas fa-search',
                        title: 'No encontramos resultados',
                        message: 'Prueba con otra búsqueda o elimina los filtros aplicados.',
                        action: '<button class="users-table-state-action" type="button" data-clear-users-state>Limpiar búsqueda y filtros</button>'
                    },
                    error: {
                        icon: 'fas fa-triangle-exclamation',
                        title: 'No pudimos cargar los usuarios',
                        message: 'Revisa tu conexión e inténtalo nuevamente.',
                        action: '<button class="users-table-state-action" type="button" data-retry-users-table>Reintentar</button>'
                    }
                };
                const state = states[kind] || states.error;
                $('#users-table tbody').html(`
                    <tr class="users-table-state-row users-table-state-row--${kind}">
                        <td colspan="16">
                            <div class="users-table-state users-table-state--${kind}" role="${kind === 'error' ? 'alert' : 'status'}">
                                <i class="${state.icon}" aria-hidden="true"></i>
                                <strong>${state.title}</strong>
                                <span>${state.message}</span>
                                ${state.action}
                            </div>
                        </td>
                    </tr>
                `);
                $('#dt-info').removeClass('is-loading').text(kind === 'error' ? 'Carga interrumpida' : '0 usuarios');
                $('#dt-pagination').empty();
            }

            $('#users-table tbody').on('click', '[data-retry-users-table]', function() {
                table.clearPipeline().ajax.reload();
            });

            $('#users-table tbody').on('click', '[data-clear-users-state]', function() {
                $('#dt-search-users').val('');
                syncUsersSearchClearButton();
                beginUsersSearch();
                table.search('');
                $('#clearUsersFilters').trigger('click');
            });

            $('#bulk-delete-users').on('click', async function() {
                const ids = [];
                $('#users-table tbody .row-check-user:checked').each(function() {
                    const id = $(this).data('id');
                    if (id) ids.push(id);
                });
                if (!ids.length) {
                    notifyUser('Selecciona al menos un usuario.', 'warning');
                    return;
                }

                const confirmed = await window.confirmDeleteDialog({
                    title: 'Eliminar usuarios',
                    subject: ids.length + ' usuario' + (ids.length === 1 ? '' : 's'),
                    description: 'Los usuarios seleccionados y su acceso al sistema se eliminarán de forma permanente.'
                });

                if (!confirmed) return;

                $.ajax({
                    url: '{{ route('user.massDelete') }}',
                    method: 'POST',
                    data: { ids: ids },
                    success: function(res) {
                        if (res && res.ok) {
                            const deletedUsers = Number(res.deleted || 0);
                            notifyUser(
                                deletedUsers === 1
                                    ? 'Se eliminó 1 usuario.'
                                    : `Se eliminaron ${deletedUsers} usuarios.`,
                                'success'
                            );
                            table.clearPipeline().ajax.reload(null, false);
                            clearVisibleUserSelection();
                        } else {
                            notifyUser('No se pudieron eliminar los usuarios. Intenta nuevamente.', 'error');
                            console.error(res);
                        }
                    },
                    error: function(xhr) {
                        console.error(xhr);
                        notifyUser(
                            xhr.responseJSON?.message || 'No se pudieron eliminar los usuarios. Intenta nuevamente.',
                            'error'
                        );
                    }
                });
            });

            $(document)
                .off('submit.usersDelete', '.js-delete-user-form')
                .on('submit.usersDelete', '.js-delete-user-form', async function(e) {
                e.preventDefault();
                e.stopPropagation();

                const form = this;
                if (form.dataset.deleteDialogOpen === 'true' || form.dataset.deletePending === 'true') return;

                form.dataset.deleteDialogOpen = 'true';
                closeUserActionMenus();

                const userName = form.dataset.userName || 'este usuario';
                let confirmed = false;

                try {
                    confirmed = await window.confirmDeleteDialog({
                        title: 'Eliminar usuario',
                        subject: userName,
                        messagePrefix: '¿Deseas eliminar a '
                    });
                } finally {
                    delete form.dataset.deleteDialogOpen;
                }

                if (!confirmed) return;

                const submitButton = form.querySelector('button[type="submit"]');
                const submitLabel = submitButton?.querySelector('span');
                const originalLabel = submitLabel?.textContent;

                form.dataset.deletePending = 'true';
                if (submitButton) {
                    submitButton.disabled = true;
                    submitButton.setAttribute('aria-busy', 'true');
                }
                if (submitLabel) submitLabel.textContent = 'Eliminando…';

                $.ajax({
                    url: form.action,
                    method: 'POST',
                    data: $(form).serialize(),
                    success: function(res) {
                        notifyUser((res && res.message) ? res.message : 'El usuario se eliminó correctamente.', 'success');
                        table.clearPipeline().ajax.reload(null, false);
                        clearVisibleUserSelection();
                    },
                    error: function(xhr) {
                        console.error(xhr);
                        notifyUser('No se pudo eliminar el usuario. Inténtalo nuevamente.', 'error');
                    },
                    complete: function() {
                        delete form.dataset.deletePending;
                        if (submitButton) {
                            submitButton.disabled = false;
                            submitButton.removeAttribute('aria-busy');
                        }
                        if (submitLabel && originalLabel) submitLabel.textContent = originalLabel;
                    }
                });
                });

            // Function to update custom info text
            function updateCustomInfo(api) {
                const info = api.page.info();
                const start = info.recordsDisplay === 0 ? 0 : info.start + 1;
                const end = info.end;
                const filteredTotal = info.recordsDisplay;
                const totalAll = info.recordsTotal;
                let text = `<span class="users-table-info-main">Mostrando <span class="font-semibold text-gray-900">${start}-${end}</span> de <span class="font-semibold text-gray-900">${filteredTotal}</span></span>`;
                if (filteredTotal !== totalAll) {
                    text += `<span class="users-table-info-context text-sm text-gray-400">(de ${totalAll} totales)</span>`;
                }
                $('#dt-info').removeClass('is-loading').html(text);
            }

            // Function to build custom pagination (Flowbite joined style)
            function updateCustomPagination(api) {
                const info = api.page.info();
                const current = info.page + 1;
                const pages = info.pages;

                function pageBtn(i) {
                    if (i === current) {
                        return `<span class="fb-page-btn fb-page-num fb-page-active" aria-current="page">${i}</span>`;
                    }
                    return `<a href="#" data-page="${i - 1}" class="fb-page-btn fb-page-num">${i}</a>`;
                }

                function ellipsis() {
                    return `<span class="fb-page-btn fb-page-num fb-page-ellipsis">...</span>`;
                }

                let html = '<div class="fb-pagination">';

                // Previous
                if (current === 1 || pages === 0) {
                    html += `<span class="fb-page-btn fb-page-first fb-page-disabled">Anterior</span>`;
                } else {
                    html += `<a href="#" data-page="${current - 2}" class="fb-page-btn fb-page-first">Anterior</a>`;
                }

                // Page numbers with ellipsis
                const compactMobilePagination = window.matchMedia('(max-width: 639px)').matches;

                if (compactMobilePagination && pages > 5) {
                    if (current <= 3) {
                        for (let i = 1; i <= 3; i++) html += pageBtn(i);
                        html += ellipsis();
                        html += pageBtn(pages);
                    } else if (current >= pages - 2) {
                        html += pageBtn(1);
                        html += ellipsis();
                        for (let i = pages - 2; i <= pages; i++) html += pageBtn(i);
                    } else {
                        html += pageBtn(1);
                        html += ellipsis();
                        html += pageBtn(current);
                        html += ellipsis();
                        html += pageBtn(pages);
                    }
                } else if (pages <= 5) {
                    for (let i = 1; i <= pages; i++) html += pageBtn(i);
                } else if (current <= 3) {
                    for (let i = 1; i <= 5; i++) html += pageBtn(i);
                    html += ellipsis();
                    html += pageBtn(pages);
                } else if (current >= pages - 2) {
                    html += pageBtn(1);
                    html += ellipsis();
                    for (let i = pages - 4; i <= pages; i++) html += pageBtn(i);
                } else {
                    html += pageBtn(1);
                    html += ellipsis();
                    for (let i = current - 1; i <= current + 1; i++) html += pageBtn(i);
                    html += ellipsis();
                    html += pageBtn(pages);
                }

                // Next
                if (current === pages || pages === 0) {
                    html += `<span class="fb-page-btn fb-page-last fb-page-disabled">Siguiente</span>`;
                } else {
                    html += `<a href="#" data-page="${current}" class="fb-page-btn fb-page-last">Siguiente</a>`;
                }

                html += '</div>';
                $('#dt-pagination').html(html);

                // Attach click handlers using targeted selection (no dt-page-link dependency)
                $('#dt-pagination').find('a.fb-page-btn').on('click', function(e) {
                    e.preventDefault();
                    table.page(parseInt($(this).data('page'))).draw('page');
                });
            }

            // When the filters form is submitted, prevent a full page reload and
            // reload the DataTable via AJAX so current filter values are sent.
            $('#filtersForm').on('submit', function(e) {
                e.preventDefault();
                const dateValidation = validateUsersDateRange();
                if (!dateValidation.valid) {
                    notifyUser(dateValidation.message, 'warning');
                    return;
                }
                try {
                    usersFilterDraftSnapshot = null;
                    table.clearPipeline().ajax.reload();
                    updateUsersFilterChips();
                    $('#usersFilterPanel').addClass('is-collapsed');
                    $('#usersFilterToggle').attr('aria-expanded', 'false');
                } catch (err) {
                    // if table isn't available, fallback to full submit
                    this.submit();
                }
            });

            $('#clearUsersFilters').on('click', function() {
                window.AppFilterPanel?.clear(filtersForm, [
                    'is_active',
                    'last_session',
                    'date_range',
                    'date_from',
                    'date_to',
                    'position_id',
                    'district_id',
                    'role_id',
                ], { date_range: 'all' });
                $('#customRangeSelector').removeClass('is-visible');
                validateUsersDateRange(false);
                syncUsersFilterPanel();
                updateUsersFilterChips();
                table.clearPipeline().ajax.reload();
                usersFilterDraftSnapshot = null;
                setUsersFilterPanelOpen(false);
            });

            $('#usersFilterChips').on('click', '[data-clear-filter]', function() {
                const fields = String($(this).data('clear-filter') || '').split(',');
                fields.forEach(function(field) {
                    if (field === 'date_range') {
                        setFilterValue(field, 'all');
                    } else {
                        setFilterValue(field, '');
                    }
                });
                $('#dateRange').trigger('change');
                syncUsersFilterPanel();
                updateUsersFilterChips();
                table.clearPipeline().ajax.reload();
            });

            $('#usersFilterChips').on('click', '[data-open-filter-section]', function(event) {
                event.stopPropagation();
                window.AppFilterPanel?.openSection({
                    panel: usersFilterPanel,
                    sectionKey: this.dataset.openFilterSection,
                    focusName: this.dataset.focusFilter,
                    form: filtersForm,
                    openPanel: () => setUsersFilterPanelOpen(true),
                });
            });

            $('#usersFilterPanel').on('click', '[data-filter-section-toggle]', function() {
                const section = $(this).closest('[data-filter-section]');
                const isOpen = section.hasClass('is-open');
                window.setFilterSectionExpanded?.(section.get(0), !isOpen);
                $(this).find('i')
                    .toggleClass('fa-chevron-down', !isOpen)
                    .toggleClass('fa-chevron-right', isOpen);
            });

            $('#usersFilterPanel').on('click', '.users-filter-option[data-filter-target]', function() {
                const target = this.dataset.filterTarget;
                const value = this.dataset.filterValue || '';
                setFilterValue(target, value);
                if (target === 'date_range') {
                    const customSelector = $('#customRangeSelector');
                    if (value === 'custom') {
                        customSelector.addClass('is-visible');
                    } else {
                        customSelector.removeClass('is-visible');
                        setFilterValue('date_from', '');
                        setFilterValue('date_to', '');
                        validateUsersDateRange(false);
                    }
                }
                syncUsersFilterPanel();
                updateUsersFilterChips();
            });

            $('#usersFilterPanel').on('change', '[data-filter-date-proxy]', function() {
                const target = this.dataset.filterDateProxy;
                setFilterValue(target, this.value || '');
                window.AppFilterDateRange?.clear({
                    start: document.querySelector('[data-filter-date-proxy="date_from"]'),
                    end: document.querySelector('[data-filter-date-proxy="date_to"]'),
                    error: document.getElementById('users-filter-date-error'),
                });
                syncUsersFilterPanel();
                updateUsersFilterChips();
            });

            // Handle date range selector visibility
            $('#dateRange').on('change', function() {
                const val = $(this).val();
                const customSelector = $('#customRangeSelector');
                if (val === 'custom') {
                    customSelector.addClass('is-visible');
                    $('#usersFilterPanel').removeClass('is-collapsed');
                    $('#usersFilterToggle').attr('aria-expanded', 'true');
                } else {
                    customSelector.removeClass('is-visible');
                    validateUsersDateRange(false);
                    table.clearPipeline().ajax.reload();
                }
                syncUsersFilterPanel();
                updateUsersFilterChips();
            });

            ensureUsersDistrictTomSelect();
            $('#filtersForm').on('change', 'select, input[type="date"]', updateUsersFilterChips);
            updateUsersFilterChips();
            syncUsersFilterPanel();
        });
    </script>
@endsection
