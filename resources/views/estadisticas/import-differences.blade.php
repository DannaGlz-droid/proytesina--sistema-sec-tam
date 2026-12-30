@extends('layouts.principal')
@section('title', 'Revisión de diferencias')
@section('content')
    @php
        $usePreviousPresentation = request()->query('vista') === 'anterior';
        $differenceViewQuery = array_filter([
            'estado' => request()->query('estado') === 'resueltas' ? 'resueltas' : null,
        ]);
    @endphp
    @include('components.header-admin')
    @include('components.nav-estadisticas')

    <main class="users-management-page statistics-failed-imports-page statistics-import-differences-page is-compact-review {{ $usePreviousPresentation ? 'is-previous-review' : 'is-current-review' }} px-4 sm:px-6 lg:px-10 pt-5 lg:pt-7 pb-8 lg:pb-10">
        <div id="differences-announcer" class="sr-only" role="status" aria-live="polite" aria-atomic="true"></div>

        <x-ui.page-header
            class="users-management-header statistics-import-differences-header"
            title="Diferencias de importación"
            description="Compare el registro actual con el archivo importado y elija cuál conservar."
        >
            <x-slot:subtitle>
                Compare el registro actual con el archivo
        <strong class="import-difference-file-name-inline">{{ $importFileName }}</strong>
                y elija cuál conservar.@if($isPreview ?? false) · Vista previa; los cambios no se guardan.@endif
            </x-slot:subtitle>
            <x-slot:actions>
                <div class="import-difference-view-switch" role="group" aria-label="Presentación de las diferencias">
                    <a
                        href="{{ route('statistic.import-differences-view', array_merge(['importId' => $importId], $differenceViewQuery)) }}"
                        class="ui-button ui-button--secondary {{ $usePreviousPresentation ? '' : 'is-active' }}"
                        aria-current="{{ $usePreviousPresentation ? 'false' : 'page' }}"
                    >Vista actual</a>
                    <a
                        href="{{ route('statistic.import-differences-view', array_merge(['importId' => $importId, 'vista' => 'anterior'], $differenceViewQuery)) }}"
                        class="ui-button ui-button--secondary {{ $usePreviousPresentation ? 'is-active' : '' }}"
                        aria-current="{{ $usePreviousPresentation ? 'page' : 'false' }}"
                    >Vista anterior</a>
                </div>
                <a href="{{ route('statistic.import-history-view') }}" class="users-page-create-btn" data-history-back="true" data-history-back-scope="imports">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i>Volver al historial
                </a>
            </x-slot:actions>
        </x-ui.page-header>

        <x-ui.data-table.panel class="users-table-card failed-imports-card import-differences-card" label="Diferencias detectadas en la importación">
            <div class="import-differences-panel-navigation">
                <nav class="import-differences-tabs" aria-label="Estado de las diferencias">
                    <button type="button" class="import-differences-tab is-active" data-difference-status="pending" aria-pressed="true">
                        Pendientes <span id="difference-count-pending" hidden></span>
                    </button>
                    <button type="button" class="import-differences-tab" data-difference-status="resolved" aria-pressed="false">
                        Resueltas <span id="difference-count-resolved" hidden></span>
                    </button>
                </nav>

                <x-ui.data-table.toolbar class="failed-imports-controls import-differences-controls">
                    <x-ui.data-table.search
                        id="search-import-differences"
                        clear-id="clear-import-differences-search"
                        placeholder="Buscar por folio o nombre…"
                        label="Buscar por folio o nombre"
                    />

                    <x-ui.data-table.page-size
                        id="per-page-import-differences"
                        button-id="per-page-import-differences-button"
                        label-id="per-page-import-differences-label"
                        menu-id="per-page-import-differences-menu"
                        :options="[4, 6, 10]"
                        :selected="6"
                    />

                </x-ui.data-table.toolbar>
            </div>

            <section
                id="import-difference-bulk-tab-action"
                class="import-difference-bulk-action-row {{ $usePreviousPresentation ? 'is-legacy-row' : 'is-tab-integrated' }}"
                aria-label="Acciones masivas para las diferencias de la importación"
                hidden
            ></section>

            <section id="differences-loading" class="import-differences-state" role="status">
                <div class="import-difference-skeleton-bulk import-difference-bulk-action-row" aria-hidden="true">
                    <div class="import-difference-bulk-action-row-inner">
                        <div class="import-difference-bulk-decision-zone">
                            <span class="import-difference-bulk-choice-label">Resolver todas:</span>
                            <div class="import-difference-bulk-choices">
                                <button type="button" class="ui-button ui-button--secondary import-difference-bulk-choice" disabled tabindex="-1">
                                    <i class="far fa-rectangle-list"></i>
                                    <span class="import-difference-bulk-label-wide">Conservar actual</span>
                                    <span class="import-difference-bulk-label-short">Actual</span>
                                </button>
                                <button type="button" class="ui-button ui-button--secondary import-difference-bulk-choice" disabled tabindex="-1">
                                    <i class="far fa-file-lines"></i>
                                    <span class="import-difference-bulk-label-wide">Usar archivo</span>
                                    <span class="import-difference-bulk-label-short">Archivo</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="import-differences-loading-grid" aria-hidden="true">
                    <div class="import-differences-list-skeleton">
                        @for ($row = 0; $row < 10; $row++)
                            <article class="import-difference-row-skeleton {{ $row === 0 ? 'is-active' : '' }}" data-difference-loading-row>
                                <div class="import-difference-row-skeleton-trigger">
                                    <span class="import-difference-skeleton-bar import-difference-skeleton-person-icon"></span>
                                    <span class="import-difference-skeleton-person">
                                        <span class="import-difference-skeleton-bar import-difference-skeleton-name"></span>
                                        <span class="import-difference-skeleton-bar import-difference-skeleton-folio"></span>
                                    </span>
                                    <span class="import-difference-skeleton-bar import-difference-skeleton-summary"></span>
                                    <span class="import-difference-skeleton-bar import-difference-skeleton-chevron"></span>
                                </div>

                                @if ($row === 0)
                                    <div class="import-difference-row-skeleton-detail">
                                        <div class="import-difference-skeleton-column-head">
                                            <span class="import-difference-skeleton-bar"></span>
                                            <span class="import-difference-skeleton-bar"></span>
                                            <span></span>
                                            <span class="import-difference-skeleton-bar"></span>
                                        </div>
                                        <div class="import-difference-skeleton-fields">
                                            @for ($field = 0; $field < 3; $field++)
                                                <div class="import-difference-skeleton-field-row">
                                                    <span class="import-difference-skeleton-bar import-difference-skeleton-field-label"></span>
                                                    <span class="import-difference-skeleton-value"><span class="import-difference-skeleton-bar"></span></span>
                                                    <span class="import-difference-skeleton-bar import-difference-skeleton-arrow"></span>
                                                    <span class="import-difference-skeleton-value"><span class="import-difference-skeleton-bar"></span></span>
                                                </div>
                                            @endfor
                                        </div>
                                        <div class="import-difference-skeleton-actions">
                                            <span></span>
                                            <span class="import-difference-skeleton-bar"></span>
                                            <span></span>
                                            <span class="import-difference-skeleton-bar"></span>
                                        </div>
                                    </div>
                                @endif
                            </article>
                        @endfor
                    </div>
                </div>
                <span class="sr-only">Cargando diferencias</span>
            </section>

            <section id="differences-list" class="import-differences-list hidden"></section>

            <x-ui.data-table.footer
                class="users-table-footer failed-imports-footer import-differences-footer"
                info-id="dt-info"
                pagination-id="dt-pagination"
                initial-text="Preparando diferencias"
            />
        </x-ui.data-table.panel>

        <script>
            (() => {
                const importId = @json($importId);
                const viewVariant = @json(($usePreviousPresentation ? 'previous-' : 'current-') . (($isPreview ?? false) ? 'preview' : 'live'));
                const storageScope = document.documentElement.dataset.authStorageScope || 'guest';
                const snapshotKey = `sistema-sec-tam.import-differences-view-snapshot.v1.${storageScope}.${importId}.${viewVariant}`;
                const snapshotTtl = 30 * 60 * 1000;

                window.importDifferencesViewSnapshotKey = snapshotKey;

                window.invalidateImportDifferencesViewSnapshot = () => {
                    try { sessionStorage.removeItem(snapshotKey); } catch (error) {}
                };

                window.removeImportDifferencesViewSnapshot = () => {
                    if (window.importDifferencesViewSnapshotFallback) {
                        window.clearTimeout(window.importDifferencesViewSnapshotFallback);
                    }

                    document.getElementById('import-differences-view-restore-snapshot')?.remove();
                    const card = document.querySelector('.import-differences-card');
                    card?.classList.remove('is-restoring-snapshot');
                    card?.style.removeProperty('height');
                    card?.style.removeProperty('overflow');
                };

                window.saveImportDifferencesViewSnapshot = () => {
                    const card = document.querySelector('.import-differences-card');
                    if (!card
                        || card.classList.contains('is-restoring-snapshot')
                        || card.querySelector('#differences-loading:not(.hidden)')
                        || card.querySelector('.import-differences-load-error')
                        || card.querySelector('[aria-busy="true"]')
                        || card.querySelector('[data-confirm-bulk-decisions], .has-prepared-decision')) return;

                    const clone = card.cloneNode(true);
                    clone.classList.remove('is-restoring-snapshot');
                    clone.style.removeProperty('height');
                    clone.style.removeProperty('overflow');
                    clone.querySelectorAll('.users-table-restore-snapshot').forEach(element => element.remove());

                    clone.querySelectorAll('input, textarea, select').forEach(control => {
                        if (control instanceof HTMLInputElement) {
                            control.setAttribute('value', control.value);
                            if (control.checked) control.setAttribute('checked', 'checked');
                            else control.removeAttribute('checked');
                        } else if (control instanceof HTMLTextAreaElement) {
                            control.textContent = control.value;
                        } else if (control instanceof HTMLSelectElement) {
                            Array.from(control.options).forEach(option => {
                                if (option.selected) option.setAttribute('selected', 'selected');
                                else option.removeAttribute('selected');
                            });
                        }
                    });

                    try {
                        sessionStorage.setItem(snapshotKey, JSON.stringify({
                            path: window.location.pathname,
                            savedAt: Date.now(),
                            height: Math.ceil(card.getBoundingClientRect().height),
                            html: clone.outerHTML,
                            state: window.getImportDifferencesViewState?.() || null,
                        }));
                    } catch (error) {}
                };

                try {
                    const navigation = window.performance?.getEntriesByType?.('navigation')?.[0];
                    if (navigation?.type === 'reload') return;
                    if (new URLSearchParams(window.location.search).has('estado')) return;

                    const snapshot = JSON.parse(sessionStorage.getItem(snapshotKey) || 'null');
                    const validSnapshot = snapshot
                        && snapshot.path === window.location.pathname
                        && Number.isFinite(snapshot.savedAt)
                        && Date.now() - snapshot.savedAt <= snapshotTtl
                        && typeof snapshot.html === 'string';
                    if (!validSnapshot) return;

                    window.importDifferencesRestoredViewState = snapshot.state || null;

                    const card = document.querySelector('.import-differences-card');
                    if (!card) return;

                    const template = document.createElement('template');
                    template.innerHTML = snapshot.html.trim();
                    const restoredCard = template.content.firstElementChild;
                    if (!restoredCard?.classList.contains('import-differences-card')) return;

                    restoredCard.removeAttribute('aria-busy');
                    restoredCard.querySelectorAll('[aria-busy="true"]').forEach(element => {
                        element.removeAttribute('aria-busy');
                    });

                    const overlay = document.createElement('div');
                    overlay.id = 'import-differences-view-restore-snapshot';
                    overlay.className = 'users-table-restore-snapshot';
                    overlay.setAttribute('aria-hidden', 'true');
                    overlay.appendChild(restoredCard);

                    card.classList.add('is-restoring-snapshot');
                    card.style.height = `${Math.max(Number(snapshot.height) || 1, 1)}px`;
                    card.style.overflow = 'hidden';
                    card.appendChild(overlay);

                    window.importDifferencesViewSnapshotFallback = window.setTimeout(() => {
                        window.removeImportDifferencesViewSnapshot?.();
                    }, 8000);
                } catch (error) {
                    window.invalidateImportDifferencesViewSnapshot?.();
                }
            })();
        </script>
    </main>
@endsection

@push('scripts')
<script>
(() => {
    const importId = @json($importId);
    const expectedDifferenceCount = @json($expectedDifferenceCount);
    const isPreview = @json($isPreview ?? false);
    const usePreviousPresentation = @json($usePreviousPresentation);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const list = document.getElementById('differences-list');
    const loading = document.getElementById('differences-loading');
    const info = document.getElementById('dt-info');
    const pagination = document.getElementById('dt-pagination');
    const searchInput = document.getElementById('search-import-differences');
    const clearSearch = document.getElementById('clear-import-differences-search');
    const perPageSelect = document.getElementById('per-page-import-differences');
    const perPageButton = document.getElementById('per-page-import-differences-button');
    const perPageLabel = document.getElementById('per-page-import-differences-label');
    const perPageMenu = document.getElementById('per-page-import-differences-menu');
    const differencesTabs = document.querySelector('.import-differences-tabs');
    const bulkTabAction = document.getElementById('import-difference-bulk-tab-action');
    const restoredViewState = new URLSearchParams(window.location.search).has('estado')
        ? null
        : (window.importDifferencesRestoredViewState || null);
    const requestedStatus = new URLSearchParams(window.location.search).get('estado') === 'resueltas' ? 'resolved' : null;
    const restoredStatus = requestedStatus || (['pending', 'resolved'].includes(restoredViewState?.status)
        ? restoredViewState.status
        : 'pending');
    const restoredPage = Math.max(1, Number(restoredViewState?.page) || 1);
    const restoredPerPage = [4, 6, 10].includes(Number(restoredViewState?.perPage))
        ? String(restoredViewState.perPage)
        : null;
    if (searchInput && typeof restoredViewState?.search === 'string') {
        searchInput.value = restoredViewState.search;
    }
    if (perPageSelect && restoredPerPage) perPageSelect.value = restoredPerPage;

    let currentStatus = restoredStatus;
    let currentPage = restoredPage;
    let searchController = null;
    let activeRequest = null;
    let shouldScrollToReview = false;
    let visibleRecords = [];
    let selectedDifferenceId = restoredViewState?.selectedDifferenceId || null;
    let pendingDifferenceCount = 0;
    let resolvedDifferenceCount = 0;
    let bulkDefaultDecision = null;
    let bulkDecisionOverrides = new Map();
    let bulkSaving = false;
    let pageSizeController = null;
    let undoCountdownTimer = null;
    let statusViewTransitioning = false;

    document.querySelectorAll('[data-difference-status]').forEach(tab => {
        const active = tab.dataset.differenceStatus === currentStatus;
        tab.classList.toggle('is-active', active);
        tab.setAttribute('aria-pressed', active ? 'true' : 'false');
    });

    window.getImportDifferencesViewState = () => ({
        status: currentStatus,
        page: currentPage,
        perPage: Number(perPageSelect?.value) || 6,
        search: searchInput?.value.trim() || '',
        selectedDifferenceId,
    });

    const escapeHtml = value => String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

    const announce = message => {
        const node = document.getElementById('differences-announcer');
        if (node) node.textContent = message;
    };

    const toast = (message, type = 'success', duration = 3500, options = {}) => {
        if (typeof window.showToast === 'function') window.showToast(message, type, duration, options);
    };

    const syncStatusTabs = status => {
        document.querySelectorAll('[data-difference-status]').forEach(tab => {
            const active = tab.dataset.differenceStatus === status;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    };

    async function switchDifferenceStatus(nextStatus) {
        if (!['pending', 'resolved'].includes(nextStatus) || nextStatus === currentStatus || statusViewTransitioning) return;

        statusViewTransitioning = true;
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        currentStatus = nextStatus;
        currentPage = 1;
        selectedDifferenceId = null;
        bulkDefaultDecision = null;
        bulkDecisionOverrides.clear();
        bulkSaving = false;

        try {
            await load({ showLoading: false, preserveContextualAction: true });
        } finally {
            syncStatusTabs(nextStatus);
            if (!reduceMotion) {
                list.classList.add('is-status-switching-in');
                window.setTimeout(() => {
                    list.classList.remove('is-status-switching-in');
                }, 170);
            }
            statusViewTransitioning = false;
        }
    }

    const optimizedStatusLabel = status => {
        if (!usePreviousPresentation) return 'Resuelta';

        return ({
            applied: 'Se usó el archivo importado',
            kept: 'Se conservó el registro actual',
            mixed: 'Valores combinados',
        }[status] || 'Resuelta');
    };

    const preparedDecisionFor = differenceId =>
        bulkDecisionOverrides.get(String(differenceId)) || bulkDefaultDecision || null;

    const bulkDecisionCounts = () => {
        let applied = bulkDefaultDecision === 'apply' ? pendingDifferenceCount : 0;
        let kept = bulkDefaultDecision === 'keep' ? pendingDifferenceCount : 0;

        bulkDecisionOverrides.forEach(decision => {
            if (decision === bulkDefaultDecision) return;
            if (bulkDefaultDecision === 'apply') {
                applied--;
                kept++;
            } else {
                kept--;
                applied++;
            }
        });

        return { applied: Math.max(0, applied), kept: Math.max(0, kept) };
    };

    const bulkResultMessage = result => {
        const applied = Number(result?.applied) || 0;
        const kept = Number(result?.kept) || 0;

        if (applied > 0 && kept > 0) {
            return `${applied} con el archivo importado · ${kept} conservando el registro actual`;
        }

        if (applied > 0) {
            return `${applied} ${applied === 1 ? 'decisión aplicada' : 'decisiones aplicadas'} con el archivo importado`;
        }

        return `${kept} ${kept === 1 ? 'decisión aplicada' : 'decisiones aplicadas'} conservando el registro actual`;
    };

    const comparisonFields = item => {
        const sourceFields = [...(item.changed_fields || [])];
        if (!usePreviousPresentation) return sourceFields;

        const codeIndex = sourceFields.findIndex(field => field.field === 'cie_cause_code');
        const descriptionIndex = sourceFields.findIndex(field => field.field === 'cie_cause_description');
        if (codeIndex < 0 || descriptionIndex < 0) return sourceFields;

        const code = sourceFields[codeIndex];
        const description = sourceFields[descriptionIndex];
        const combined = {
            ...code,
            label: 'Código y descripción CIE',
            previous_secondary: description.previous,
            proposed_secondary: description.proposed,
            decision: code.decision || description.decision,
        };
        const insertAt = Math.min(codeIndex, descriptionIndex);
        const remainingFields = sourceFields
            .filter((_, index) => index !== codeIndex && index !== descriptionIndex);
        remainingFields.splice(insertAt, 0, combined);

        return remainingFields;
    };

    const clarifyComparisonSummary = summary => String(summary || '')
        .replace(/^1 campo(?= ·|$)/, '1 campo distinto')
        .replace(/^(\d+) campos(?= ·|$)/, '$1 campos distintos');

    const resolvedDate = value => {
        if (!value) return '';
        const date = new Date(value);
        const isCurrentYear = date.getFullYear() === new Date().getFullYear();
        const day = new Intl.DateTimeFormat('es-MX', {
            day: 'numeric',
            month: 'short',
            ...(isCurrentYear ? {} : { year: 'numeric' }),
        }).format(date);
        const time = new Intl.DateTimeFormat('es-MX', {
            hour: 'numeric',
            minute: '2-digit',
        }).format(date);

        return `${day}, ${time}`;
    };

    function reopenDecisionButton(differenceId) {
        return `
            <button type="button" class="ui-button ui-button--secondary import-difference-undo-button import-difference-reopen-button" data-reopen-difference="${differenceId}">
                <i class="fas fa-pen-to-square" aria-hidden="true"></i>
                <span>Cambiar decisión</span>
            </button>`;
    }

    function resolutionAction(item) {
        const canUndo = usePreviousPresentation
            && item.can_undo
            && item.undo_expires_at
            && new Date(item.undo_expires_at).getTime() > Date.now();

        if (canUndo) {
            return `
                <button type="button" class="ui-button ui-button--secondary import-difference-undo-button" data-undo-difference="${item.id}" data-undo-expires-at="${escapeHtml(item.undo_expires_at)}">
                    <i class="fas fa-rotate-left" aria-hidden="true"></i>
                    <span data-undo-label>Deshacer</span>
                </button>`;
        }

        return item.can_reopen ? reopenDecisionButton(item.id) : '';
    }

    function updateUndoCountdowns() {
        if (!usePreviousPresentation) return;

        const buttons = [...list.querySelectorAll('[data-undo-difference]')];
        let hasActiveCountdown = false;

        buttons.forEach(button => {
            const expiresAt = new Date(button.dataset.undoExpiresAt).getTime();
            const remainingSeconds = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
            if (!Number.isFinite(expiresAt) || remainingSeconds <= 0) {
                button.outerHTML = reopenDecisionButton(button.dataset.undoDifference);
                return;
            }

            hasActiveCountdown = true;
            const minutes = Math.floor(remainingSeconds / 60);
            const seconds = String(remainingSeconds % 60).padStart(2, '0');
            const label = button.querySelector('[data-undo-label]');
            if (label) label.textContent = `Deshacer (${minutes}:${seconds})`;
            button.setAttribute('aria-label', `Deshacer decisión. Tiempo restante: ${minutes} minutos y ${seconds} segundos.`);
        });

        if (!hasActiveCountdown && undoCountdownTimer) {
            clearInterval(undoCountdownTimer);
            undoCountdownTimer = null;
        }
    }

    function startUndoCountdowns() {
        if (undoCountdownTimer) clearInterval(undoCountdownTimer);
        undoCountdownTimer = null;
        if (!usePreviousPresentation) return;

        updateUndoCountdowns();
        if (list.querySelector('[data-undo-difference]')) {
            undoCountdownTimer = setInterval(updateUndoCountdowns, 1000);
        }
    }

    function renderOptimizedAccordionDetail(item) {
        const isResolved = item.status !== 'pending';
        const preparedDecision = isResolved ? null : preparedDecisionFor(item.id);
        const interactionDisabled = bulkSaving;
        const disabledTitle = 'Se est&aacute;n confirmando las decisiones';
        const disabled = interactionDisabled ? `disabled title="${disabledTitle}"` : '';
        const meta = [item.resolved_by || '', resolvedDate(item.resolved_at)].filter(Boolean).join(' · ');
        const fields = comparisonFields(item).map((field, fieldIndex) => {
            const decision = field.decision || (item.status === 'applied' ? 'apply' : (item.status === 'kept' ? 'keep' : ''));
            const currentSelected = isResolved && decision === 'keep';
            const importedSelected = isResolved && decision === 'apply';
            const currentPrepared = preparedDecision === 'keep';
            const importedPrepared = preparedDecision === 'apply';
            const currentMuted = importedSelected || importedPrepared;
            const importedMuted = currentSelected || currentPrepared;
            return `
                <div class="import-difference-field-row">
                    <div class="import-difference-field-label">${escapeHtml(field.label)}</div>
                    <div class="import-difference-plain-value import-difference-plain-value--current ${currentSelected ? 'is-selected' : ''} ${currentPrepared ? 'is-prepared' : ''} ${currentMuted ? 'is-muted' : ''}">
                        <span>Registro actual</span>
                        <div class="import-difference-value-content">
                            <div class="import-difference-value-copy">
                                <strong>${escapeHtml(field.previous)}</strong>
                                ${field.previous_secondary ? `<small>${escapeHtml(field.previous_secondary)}</small>` : ''}
                            </div>
                            ${(usePreviousPresentation && (currentSelected || currentPrepared)) || (!usePreviousPresentation && fieldIndex === 0 && (currentSelected || currentPrepared)) ? '<i class="far fa-circle-check import-difference-selected-indicator" aria-hidden="true"></i>' : ''}
                        </div>
                    </div>
                    <span class="import-difference-row-arrow" aria-hidden="true">&rarr;</span>
                    <div class="import-difference-plain-value import-difference-plain-value--imported ${importedSelected ? 'is-selected' : ''} ${importedPrepared ? 'is-prepared' : ''} ${importedMuted ? 'is-muted' : ''}">
                        <span>Archivo importado</span>
                        <div class="import-difference-value-content">
                            <div class="import-difference-value-copy">
                                <strong>${escapeHtml(field.proposed)}</strong>
                                ${field.proposed_secondary ? `<small>${escapeHtml(field.proposed_secondary)}</small>` : ''}
                            </div>
                            ${(usePreviousPresentation && (importedSelected || importedPrepared)) || (!usePreviousPresentation && fieldIndex === 0 && (importedSelected || importedPrepared)) ? '<i class="far fa-circle-check import-difference-selected-indicator" aria-hidden="true"></i>' : ''}
                        </div>
                    </div>
                </div>`;
        }).join('');

        return `
            <section class="import-difference-comparison-section" aria-label="Campos con diferencias">
                <div class="import-difference-card-column-head" aria-hidden="true">
                    <span class="import-difference-column-title"><i class="far fa-rectangle-list"></i> Campo</span>
                    <span>Registro actual</span>
                    <span></span>
                    <span>Archivo importado</span>
                </div>
                <div class="import-difference-comparison-body">${fields}</div>
            </section>
            ${isResolved ? `
                <footer class="import-difference-resolution-footer">
                    <div class="import-difference-resolution-summary">
                        <span class="import-difference-resolution-status">
                            <i class="fas fa-circle-check" aria-hidden="true"></i>
                            ${escapeHtml(optimizedStatusLabel(item.status))}
                        </span>
                        ${meta ? `<span class="import-difference-resolution-meta">${escapeHtml(meta)}</span>` : ''}
                    </div>
                    ${resolutionAction(item)}
                </footer>` : `
                <footer class="import-difference-compact-actions">
                    <span aria-hidden="true"></span>
                    <button type="button" class="ui-button ui-button--secondary ${preparedDecision === 'keep' ? 'is-prepared' : ''}" data-difference-decision="keep" aria-pressed="${preparedDecision === 'keep' ? 'true' : 'false'}" ${disabled}>
                        ${preparedDecision === 'keep' ? '<i class="far fa-circle-check" aria-hidden="true"></i>' : ''}
                        Conservar actual
                    </button>
                    <span aria-hidden="true"></span>
                    <button type="button" class="ui-button ui-button--secondary ${preparedDecision === 'apply' ? 'is-prepared' : ''}" data-difference-decision="apply" aria-pressed="${preparedDecision === 'apply' ? 'true' : 'false'}" ${disabled}>
                        ${preparedDecision === 'apply' ? '<i class="far fa-circle-check" aria-hidden="true"></i>' : ''}
                        Usar archivo
                    </button>
                </footer>`}`;
    }

    function renderBulkTabAction() {
        if (!bulkTabAction) return;

        const currentCount = currentStatus === 'pending' ? pendingDifferenceCount : resolvedDifferenceCount;
        const visible = currentCount > 0 && visibleRecords.length > 0;

        bulkTabAction.hidden = !visible;
        if (!visible) {
            bulkTabAction.innerHTML = '';
            return;
        }

        if (currentStatus === 'resolved') {
            bulkTabAction.innerHTML = `
                <div class="import-difference-bulk-action-row-inner">
                    <div class="import-difference-bulk-decision-zone">
                        <span class="import-difference-bulk-choice-label">Reabrir revisi&oacute;n:</span>
                        <button
                            type="button"
                            class="ui-button ui-button--secondary import-difference-bulk-reopen"
                            data-reopen-bulk-differences
                            aria-label="${resolvedDifferenceCount === 1
                                ? 'Devolver la diferencia resuelta a pendientes'
                                : `Devolver las ${resolvedDifferenceCount} diferencias resueltas a pendientes`}"
                            ${bulkSaving ? 'disabled' : ''}
                        >
                            <i class="fas ${bulkSaving ? 'fa-spinner fa-spin' : 'fa-rotate-left'}" aria-hidden="true"></i>
                            <span>${bulkSaving
                                ? 'Devolviendo&hellip;'
                                : resolvedDifferenceCount === 1
                                    ? 'Devolver a pendientes'
                                    : 'Devolver todas a pendientes'}</span>
                        </button>
                    </div>
                </div>`;
            return;
        }

        const prepared = Boolean(bulkDefaultDecision);

        const counts = prepared ? bulkDecisionCounts() : null;
        const preparedSummary = !prepared
            ? ''
            : counts.applied === pendingDifferenceCount
                ? 'todas con archivo importado'
                : counts.kept === pendingDifferenceCount
                    ? 'todas conservando el registro actual'
                    : `${counts.applied} con archivo &middot; ${counts.kept} con registro actual`;
        const bulkContext = '';

        const completionMarkup = prepared ? `<div class="import-difference-bulk-completion-zone">
            ${usePreviousPresentation ? `<span class="import-difference-bulk-summary" role="status">
                <strong>${pendingDifferenceCount} ${usePreviousPresentation ? 'preparadas' : 'decisiones preparadas'}</strong>
                <span aria-hidden="true">&middot;</span>
                <span>${preparedSummary}</span>
            </span>` : `<span class="import-difference-bulk-summary" role="status">
                <strong>${pendingDifferenceCount} decisiones</strong>
                <span aria-hidden="true">&middot;</span>
                <span>${preparedSummary}</span>
            </span>`}
            <button
                type="button"
                class="ui-button ui-button--secondary import-difference-bulk-cancel"
                data-cancel-bulk-decisions
                title="${usePreviousPresentation ? 'Descartar las decisiones preparadas' : 'Restablecer las decisiones preparadas'}"
                aria-label="${usePreviousPresentation ? `Descartar las ${pendingDifferenceCount} decisiones preparadas` : `Restablecer las ${pendingDifferenceCount} diferencias sin guardar cambios`}"
                ${bulkSaving ? 'disabled' : ''}
            >
                <i class="fas ${usePreviousPresentation ? 'fa-xmark' : 'fa-rotate-left'}" aria-hidden="true"></i>
                <span>${usePreviousPresentation ? 'Descartar' : 'Restablecer'}</span>
            </button>
            <button
                type="button"
                class="ui-button ui-button--primary"
                data-confirm-bulk-decisions
                title="Archivo: ${counts.applied} &middot; Actual: ${counts.kept}"
                aria-label="Confirmar ${pendingDifferenceCount} decisiones: ${counts.applied} con archivo y ${counts.kept} con el registro actual"
                ${bulkSaving ? 'disabled' : ''}
            >
                ${bulkSaving
                    ? '<i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Guardando&hellip;'
                    : 'Confirmar'}
            </button>
        </div>` : '';

        bulkTabAction.innerHTML = `
            <div class="import-difference-bulk-action-row-inner">
                <div class="import-difference-bulk-decision-zone">
                    ${bulkContext}
                    <span class="import-difference-bulk-choice-label">Resolver todas:</span>
                    <div class="import-difference-bulk-choices" role="group" aria-label="Preparar una decisi&oacute;n para las ${pendingDifferenceCount} diferencias pendientes">
                        <button
                            type="button"
                            class="ui-button ui-button--secondary import-difference-bulk-choice ${bulkDefaultDecision === 'keep' ? 'is-prepared' : ''}"
                            data-start-bulk-decisions="keep"
                            aria-pressed="${bulkDefaultDecision === 'keep' ? 'true' : 'false'}"
                            aria-label="Conservar el registro actual en las ${pendingDifferenceCount} diferencias pendientes de la importación; podrá cambiar excepciones antes de confirmar"
                            title="${isPreview ? 'Simulaci&oacute;n local: no se guardar&aacute;n cambios' : 'Podrá cambiar las excepciones antes de confirmar'}"
                            ${bulkSaving ? 'disabled' : ''}
                        >
                            <i class="far ${bulkDefaultDecision === 'keep' ? 'fa-circle-check' : 'fa-rectangle-list'}" aria-hidden="true"></i>
                            <span class="import-difference-bulk-label-wide">Conservar actual</span>
                            <span class="import-difference-bulk-label-short">Actual</span>
                        </button>
                        <button
                            type="button"
                            class="ui-button ui-button--secondary import-difference-bulk-choice ${bulkDefaultDecision === 'apply' ? 'is-prepared' : ''}"
                            data-start-bulk-decisions="apply"
                            aria-pressed="${bulkDefaultDecision === 'apply' ? 'true' : 'false'}"
                            aria-label="Usar el archivo importado en las ${pendingDifferenceCount} diferencias pendientes de la importación; podrá cambiar excepciones antes de confirmar"
                            title="${isPreview ? 'Simulaci&oacute;n local: no se guardar&aacute;n cambios' : 'Podrá cambiar las excepciones antes de confirmar'}"
                            ${bulkSaving ? 'disabled' : ''}
                        >
                            <i class="far ${bulkDefaultDecision === 'apply' ? 'fa-circle-check' : 'fa-file-lines'}" aria-hidden="true"></i>
                            <span class="import-difference-bulk-label-wide">Usar archivo</span>
                            <span class="import-difference-bulk-label-short">Archivo</span>
                        </button>
                    </div>
                </div>
                ${completionMarkup}
            </div>`;
    }

    function renderOptimizedAccordion(records) {
        const allCollapsed = selectedDifferenceId === '';
        const selected = allCollapsed
            ? null
            : (records.find(item => String(item.id) === String(selectedDifferenceId)) || records[0]);
        if (selected) selectedDifferenceId = selected.id;

        const items = records.map(item => {
            const fieldCount = item.field_count ?? item.changed_fields?.length ?? 0;
            const fieldSummary = `${fieldCount} ${fieldCount === 1 ? 'campo' : 'campos'}`;
            const comparisonSummary = clarifyComparisonSummary(item.comparison_summary || fieldSummary);
            const preparedDecision = item.status === 'pending' ? preparedDecisionFor(item.id) : null;
            const isBulkException = Boolean(
                bulkDefaultDecision
                && preparedDecision
                && preparedDecision !== bulkDefaultDecision
            );
            const active = selected !== null && String(item.id) === String(selected.id);
            const detailId = `optimized-difference-detail-${item.id}`;

            return `
                <article class="import-difference-accordion-record ${active ? 'is-active' : ''} ${item.status !== 'pending' ? 'import-difference-card--resolved' : 'is-pending'} ${isBulkException ? 'has-prepared-decision' : ''}" data-difference-id="${item.id}">
                    <button
                        type="button"
                        class="import-difference-accordion-trigger"
                        data-select-difference="${item.id}"
                        aria-expanded="${active ? 'true' : 'false'}"
                        aria-controls="${detailId}"
                    >
                        <span class="import-difference-status-icon" aria-hidden="true">
                            <i class="far fa-user"></i>
                        </span>
                        <span class="import-difference-accordion-person">
                            <strong>${escapeHtml(item.person_name)}</strong>
                            <small>Folio ${escapeHtml(item.gov_folio || 'Sin folio')}</small>
                        </span>
                        <span class="import-difference-accordion-summary">
                            <span class="import-difference-accordion-summary-line">${escapeHtml(comparisonSummary)}</span>
                            ${item.status !== 'pending' ? `<small><i class="fas fa-circle-check" aria-hidden="true"></i>${escapeHtml(optimizedStatusLabel(item.status))}</small>` : ''}
                            ${preparedDecision ? `
                                <small class="is-prepared import-difference-accordion-decision ${isBulkException ? 'is-exception' : ''}">
                                    <i class="far fa-circle-check" aria-hidden="true"></i>
                                    <span>${isBulkException ? 'Excepci&oacute;n &middot; ' : ''}${preparedDecision === 'apply' ? 'Usar archivo' : 'Conservar actual'}</span>
                                </small>` : ''}
                        </span>
                        <i class="fas fa-chevron-down import-difference-accordion-chevron" aria-hidden="true"></i>
                    </button>
                    <div
                        id="${detailId}"
                        class="import-difference-accordion-detail"
                        aria-hidden="${active ? 'false' : 'true'}"
                        ${active ? '' : 'inert'}
                    >
                        <div class="import-difference-accordion-detail-inner">${renderOptimizedAccordionDetail(item)}</div>
                    </div>
                </article>`;
        }).join('');

        return `<div class="import-difference-accordion" aria-label="${currentStatus === 'pending' ? 'Registros pendientes' : 'Registros resueltos'}">${items}</div>`;
    }

    const renderDifferenceRecords = records => renderOptimizedAccordion(records);

    function rerenderOptimizedList(focusSelector = null) {
        list.innerHTML = renderDifferenceRecords(visibleRecords);
        renderBulkTabAction();
        startUndoCountdowns();
        if (focusSelector) {
            requestAnimationFrame(() => document.querySelector(focusSelector)?.focus({ preventScroll: true }));
        }
    }

    function renderEmpty(counts = {}) {
        const searchTerm = searchInput?.value.trim() || '';
        const hasSearch = searchTerm !== '';
        const total = Number(counts.total) || 0;
        const pending = Number(counts.pending) || 0;
        const resolved = Number(counts.resolved) || 0;
        const legacy = !hasSearch && total === 0 && expectedDifferenceCount > 0;

        let kind = 'empty';
        let icon = 'fa-table-list';
        let title = 'No hay diferencias para revisar';
        let message = 'Esta importación no contiene cambios que requieran una decisión.';
        let action = '';

        if (hasSearch) {
            kind = 'no-results';
            icon = 'fa-magnifying-glass';
            title = 'No encontramos resultados';
            message = 'Prueba con otra búsqueda.';
            action = '<button class="users-table-state-action" type="button" data-clear-differences-empty-search>Limpiar búsqueda</button>';
        } else if (legacy) {
            icon = 'fa-clock-rotate-left';
            title = 'No hay detalle disponible';
            message = 'Esta carga se procesó antes de habilitar la comparación.';
        } else if (currentStatus === 'pending' && resolved > 0) {
            icon = 'fa-check';
            title = 'No quedan diferencias pendientes';
            message = 'Todas las diferencias ya fueron atendidas.';
            action = '<button class="users-table-state-action" type="button" data-show-resolved-differences>Ver resueltas</button>';
        } else if (currentStatus === 'resolved') {
            icon = 'fa-clock-rotate-left';
            title = 'Todavía no hay diferencias resueltas';
            message = 'Las decisiones tomadas aparecerán aquí.';
            if (pending > 0) {
                action = '<button class="users-table-state-action" type="button" data-show-pending-differences>Ver pendientes</button>';
            }
        }

        list.innerHTML = `<div class="users-table-state users-table-state--${kind} import-differences-empty" role="status">
            <i class="fas ${icon}" aria-hidden="true"></i>
            <strong>${title}</strong>
            <span>${message}</span>
            ${action}
        </div>`;
    }

    function renderPagination(meta) {
        pagination.innerHTML = '';
        const total = Number(meta?.total) || 0;
        if (!meta) return;

        const activePage = Number(meta.current_page) || 1;
        const totalPages = total > 0 ? (Number(meta.last_page) || 0) : 0;
        const navigation = document.createElement('div');
        navigation.className = 'fb-pagination';
        navigation.setAttribute('role', 'navigation');
        navigation.setAttribute('aria-label', 'Paginación de diferencias');

        const appendControl = (label, page, className, options = {}) => {
            const control = document.createElement(options.active || options.disabled || options.ellipsis ? 'span' : 'button');
            control.className = `fb-page-btn ${className}${options.active ? ' fb-page-active' : ''}${options.disabled ? ' fb-page-disabled' : ''}${options.ellipsis ? ' fb-page-ellipsis' : ''}`;
            control.textContent = label;

            if (options.active) control.setAttribute('aria-current', 'page');
            if (!options.active && !options.disabled && !options.ellipsis) {
                control.type = 'button';
                control.addEventListener('click', () => {
                    currentPage = page;
                    shouldScrollToReview = true;
                    load({ showLoading: false });
                });
            }

            navigation.append(control);
        };

        appendControl('Anterior', activePage - 1, 'fb-page-first', { disabled: activePage === 1 || totalPages === 0 });

        const appendPage = page => appendControl(String(page), page, 'fb-page-num', { active: page === activePage });
        const appendEllipsis = () => appendControl('...', null, 'fb-page-num', { ellipsis: true });
        const compactMobilePagination = window.matchMedia('(max-width: 639px)').matches;

        if (compactMobilePagination && totalPages > 5) {
            if (activePage <= 3) {
                for (let page = 1; page <= 3; page++) appendPage(page);
                appendEllipsis();
                appendPage(totalPages);
            } else if (activePage >= totalPages - 2) {
                appendPage(1);
                appendEllipsis();
                for (let page = totalPages - 2; page <= totalPages; page++) appendPage(page);
            } else {
                appendPage(1);
                appendEllipsis();
                appendPage(activePage);
                appendEllipsis();
                appendPage(totalPages);
            }
        } else if (totalPages <= 5) {
            for (let page = 1; page <= totalPages; page++) appendPage(page);
        } else if (activePage <= 3) {
            for (let page = 1; page <= 5; page++) appendPage(page);
            appendEllipsis();
            appendPage(totalPages);
        } else if (activePage >= totalPages - 2) {
            appendPage(1);
            appendEllipsis();
            for (let page = totalPages - 4; page <= totalPages; page++) appendPage(page);
        } else {
            appendPage(1);
            appendEllipsis();
            for (let page = activePage - 1; page <= activePage + 1; page++) appendPage(page);
            appendEllipsis();
            appendPage(totalPages);
        }

        appendControl('Siguiente', activePage + 1, 'fb-page-last', { disabled: activePage === totalPages || totalPages === 0 });
        pagination.append(navigation);
    }

    const syncLoadingRows = () => {
        const requestedRows = Number.parseInt(perPageSelect?.value || '10', 10);
        loading?.querySelectorAll('[data-difference-loading-row]').forEach((row, index) => {
            row.hidden = index >= requestedRows;
        });
    };

    async function load({ showLoading = true, preserveContextualAction = false } = {}) {
        activeRequest?.abort();
        const request = new AbortController();
        let settled = false;
        activeRequest = request;
        syncLoadingRows();
        list.setAttribute('aria-busy', 'true');
        if (showLoading) {
            loading.classList.remove('hidden');
            list.classList.add('hidden');
        }
        if (bulkTabAction && !preserveContextualAction) bulkTabAction.hidden = true;
        const params = new URLSearchParams({
            page: currentPage,
            per_page: perPageSelect?.value || 4,
            status: currentStatus,
            search: searchInput?.value.trim() || '',
        });

        try {
            const response = await fetch(`/api/estadisticas/importaciones/${importId}/diferencias?${params}`, { signal: request.signal });
            const payload = await response.json();
            if (!response.ok || !payload.ok) throw new Error(payload.message || 'No se pudieron cargar las diferencias.');
            const page = payload.data;
            if (page.total > 0 && currentPage > page.last_page) {
                currentPage = page.last_page;
                setTimeout(load, 0);
                return;
            }
            const records = page.data || [];
            visibleRecords = records;
            pendingDifferenceCount = Number(payload.counts.pending || 0);
            resolvedDifferenceCount = Number(payload.counts.resolved || 0);
            if (pendingDifferenceCount === 0) {
                bulkDefaultDecision = null;
                bulkDecisionOverrides.clear();
            }
            list.innerHTML = renderDifferenceRecords(records);
            renderBulkTabAction();
            startUndoCountdowns();
            if (!records.length) renderEmpty(payload.counts);
            const pendingCount = document.getElementById('difference-count-pending');
            const resolvedCount = document.getElementById('difference-count-resolved');
            pendingCount.textContent = payload.counts.pending;
            resolvedCount.textContent = payload.counts.resolved;
            pendingCount.hidden = false;
            resolvedCount.hidden = false;
            const first = page.total ? page.from : 0;
            const last = page.total ? page.to : 0;
            const statusTotal = currentStatus === 'pending'
                ? Number(payload.counts.pending || 0)
                : Number(payload.counts.resolved || 0);
            const hasSearch = Boolean(searchInput?.value.trim());
            const unfilteredTotal = hasSearch && page.total !== statusTotal
                ? ` <span class="users-table-info-context text-sm text-gray-500">(de ${statusTotal} totales)</span>`
                : '';
            info.classList.remove('is-loading');
            const footer = info.closest('.import-differences-footer');
            footer?.classList.remove('hidden');
            info.innerHTML = `<span class="users-table-info-main">Mostrando <span class="font-semibold text-gray-900">${first}-${last}</span> de <span class="font-semibold text-gray-900">${page.total}</span>${unfilteredTotal}</span>`;
            renderPagination(page);
            announce(`${records.length} diferencias mostradas.`);
            if (shouldScrollToReview) {
                shouldScrollToReview = false;
                requestAnimationFrame(() => document.querySelector('.import-differences-tabs')?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
            }
            settled = true;
        } catch (error) {
            if (error.name === 'AbortError') return;
            list.innerHTML = `<div class="users-table-state import-differences-load-error"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i><strong>No se pudieron cargar las diferencias</strong><span>${escapeHtml(error.message)}</span><button type="button" class="ui-button ui-button--secondary" data-retry-differences>Reintentar</button></div>`;
            info.classList.remove('is-loading');
            info.textContent = 'Carga interrumpida';
            info.closest('.import-differences-footer')?.classList.add('hidden');
            pagination.replaceChildren();
            settled = true;
        } finally {
            if (activeRequest !== request) return;
            loading.classList.add('hidden');
            list.classList.remove('hidden');
            list.removeAttribute('aria-busy');
            if (settled) window.removeImportDifferencesViewSnapshot?.();
        }
    }

    async function undoDifference(differenceId, trigger = null) {
        if (isPreview) {
            if (trigger) trigger.disabled = false;
            toast('Vista previa: la acción se simuló sin guardar cambios.', 'success');
            announce('Simulación terminada. No se guardaron cambios.');
            return;
        }

        try {
            const response = await fetch(`/api/estadisticas/diferencias/${differenceId}/deshacer`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            });
            const payload = await response.json();
            if (!response.ok || !payload.ok) throw new Error(payload.message || 'No se pudo deshacer la decisión.');
            window.invalidateImportDifferencesViewSnapshot?.();
            currentStatus = 'pending';
            currentPage = 1;
            document.querySelectorAll('[data-difference-status]').forEach(tab => {
                const active = tab.dataset.differenceStatus === 'pending';
                tab.classList.toggle('is-active', active);
                tab.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            await load();
            toast(payload.message);
            announce(payload.message);
        } catch (error) {
            if (trigger) trigger.disabled = false;
            toast(error.message, 'error');
        }
    }

    async function reopenDifference(differenceId, trigger = null) {
        const confirmed = typeof window.confirmDialog === 'function'
            ? await window.confirmDialog({
                title: 'Cambiar decisión',
                question: '¿Desea volver esta diferencia a pendientes?',
                description: 'Se restaurarán los valores anteriores aplicados por esta resolución. Después podrá elegir nuevamente qué conservar. La acción quedará registrada.',
                confirmText: 'Volver a pendientes',
                cancelText: 'Cancelar',
                variant: 'warning',
            })
            : window.confirm('¿Desea volver esta diferencia a pendientes para elegir nuevamente?');

        if (!confirmed) {
            if (trigger) trigger.disabled = false;
            return;
        }

        if (isPreview) {
            if (trigger) trigger.disabled = false;
            toast('Vista previa: la reapertura se simuló sin guardar cambios.', 'success');
            announce('Simulación terminada. No se guardaron cambios.');
            return;
        }

        try {
            const response = await fetch(`/api/estadisticas/diferencias/${differenceId}/reabrir`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            });
            const payload = await response.json();
            if (!response.ok || !payload.ok) throw new Error(payload.message || 'No se pudo cambiar la decisión.');
            window.invalidateImportDifferencesViewSnapshot?.();
            currentStatus = 'pending';
            currentPage = 1;
            document.querySelectorAll('[data-difference-status]').forEach(tab => {
                const active = tab.dataset.differenceStatus === 'pending';
                tab.classList.toggle('is-active', active);
                tab.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            await load();
            toast(payload.message, 'success');
            announce(payload.message);
        } catch (error) {
            if (trigger) trigger.disabled = false;
            toast(error.message, 'error');
            announce(`No se cambió la decisión. ${error.message}`);
        }
    }

    async function reopenBulkDifferences(trigger = null) {
        if (bulkSaving || resolvedDifferenceCount < 1) return;

        const count = resolvedDifferenceCount;
        const confirmed = typeof window.confirmDialog === 'function'
            ? await window.confirmDialog({
                title: count === 1
                    ? 'Devolver diferencia a pendientes'
                    : 'Devolver decisiones a pendientes',
                question: count === 1
                    ? '¿Desea devolver esta diferencia a pendientes?'
                    : `¿Desea devolver las ${count} diferencias resueltas a pendientes?`,
                description: count === 1
                    ? 'Se restaurarán los valores anteriores de esta diferencia y podrá decidir nuevamente. Si el registro cambió después, no se realizará la devolución.'
                    : `Se restaurarán los valores anteriores de estas ${count} diferencias y podrá decidir nuevamente. Si alguno de los registros involucrados cambió después, no se realizará la devolución.`,
                confirmText: count === 1 ? 'Devolver a pendientes' : `Devolver las ${count}`,
                cancelText: 'Cancelar',
                variant: 'warning',
            })
            : window.confirm(`¿Desea devolver ${count === 1 ? 'esta diferencia' : `las ${count} diferencias`} a pendientes?`);

        if (!confirmed) return;

        if (isPreview) {
            toast('Vista previa: la devolución masiva se simuló sin guardar cambios.', 'success');
            announce('Simulación terminada. No se guardaron cambios.');
            return;
        }

        bulkSaving = true;
        renderBulkTabAction();
        try {
            const response = await fetch(`/api/estadisticas/importaciones/${importId}/diferencias/reabrir-lote`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            });
            const payload = await response.json();
            if (!response.ok || !payload.ok) throw new Error(payload.message || 'No se pudieron devolver las diferencias a pendientes.');

            window.invalidateImportDifferencesViewSnapshot?.();
            bulkSaving = false;
            currentStatus = 'pending';
            currentPage = 1;
            selectedDifferenceId = null;
            document.querySelectorAll('[data-difference-status]').forEach(tab => {
                const active = tab.dataset.differenceStatus === 'pending';
                tab.classList.toggle('is-active', active);
                tab.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            await load();
            toast(payload.message, 'success');
            announce(payload.message);
        } catch (error) {
            bulkSaving = false;
            renderBulkTabAction();
            if (trigger) trigger.disabled = false;
            toast(error.message, 'error');
            announce(`No se devolvieron las diferencias. ${error.message}`);
        }
    }

    async function resolveDifference(card, decision) {
        if (isPreview) {
            const differenceId = String(card.dataset.differenceId);
            if (decision === bulkDefaultDecision) bulkDecisionOverrides.delete(differenceId);
            else bulkDecisionOverrides.set(differenceId, decision);

            rerenderOptimizedList(`[data-difference-id="${differenceId}"] [data-difference-decision="${decision}"]`);

            announce(`${decision === 'apply' ? 'Usar archivo' : 'Conservar actual'} seleccionado en la simulación. No se guardaron cambios.`);
            return;
        }

        const buttons = card.querySelectorAll('button');
        buttons.forEach(button => button.disabled = true);
        try {
            const response = await fetch(`/api/estadisticas/diferencias/${card.dataset.differenceId}/resolver`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ decision }),
            });
            const payload = await response.json();
            if (!response.ok || !payload.ok) throw new Error(payload.message || 'No se pudo guardar la decisión.');
            window.invalidateImportDifferencesViewSnapshot?.();
            const differenceId = card.dataset.differenceId;
            announce(payload.message);
            await load();
            toast(payload.message, 'success', 7000, {
                action: {
                    label: 'Deshacer',
                    onClick: () => undoDifference(differenceId),
                },
            });
        } catch (error) {
            buttons.forEach(button => button.disabled = false);
            toast(error.message, 'error');
        }
    }

    async function confirmBulkDecisions() {
        if (!bulkDefaultDecision || bulkSaving) return;

        if (isPreview) {
            const counts = bulkDecisionCounts();
            const message = `Vista previa: se simuló la confirmación de ${pendingDifferenceCount} decisiones (${counts.applied} con archivo y ${counts.kept} con el registro actual). No se guardaron cambios.`;
            toast(message, 'success', 5000);
            announce(message);
            return;
        }

        bulkSaving = true;
        rerenderOptimizedList('[data-confirm-bulk-decisions]');
        const exceptions = Array.from(bulkDecisionOverrides.entries())
            .filter(([, decision]) => decision !== bulkDefaultDecision)
            .map(([id, decision]) => ({ id: Number(id), decision }));

        try {
            const response = await fetch(`/api/estadisticas/importaciones/${importId}/diferencias/resolver-lote`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ default_decision: bulkDefaultDecision, exceptions }),
            });
            const payload = await response.json();
            if (!response.ok || !payload.ok) throw new Error(payload.message || 'No se pudieron guardar las decisiones.');
            window.invalidateImportDifferencesViewSnapshot?.();

            bulkDefaultDecision = null;
            bulkDecisionOverrides.clear();
            bulkSaving = false;
            selectedDifferenceId = null;
            currentPage = 1;
            await load();
            const message = bulkResultMessage(payload.data);
            toast(message);
            announce(message);
        } catch (error) {
            bulkSaving = false;
            rerenderOptimizedList('[data-confirm-bulk-decisions]');
            toast(error.message, 'error');
            announce(`No se guardaron las decisiones. ${error.message}`);
        }
    }

    list.addEventListener('click', event => {
        const retry = event.target.closest('[data-retry-differences]');
        if (retry) return load();

        const clearEmptySearch = event.target.closest('[data-clear-differences-empty-search]');
        if (clearEmptySearch) {
            if (searchController) {
                void searchController.search('', { focus: true });
            } else {
                searchInput.value = '';
                clearSearch?.classList.add('hidden');
                currentPage = 1;
                searchInput.focus({ preventScroll: true });
                load();
            }
            return;
        }

        const showResolved = event.target.closest('[data-show-resolved-differences]');
        if (showResolved) {
            switchDifferenceStatus('resolved');
            return;
        }

        const showPending = event.target.closest('[data-show-pending-differences]');
        if (showPending) {
            switchDifferenceStatus('pending');
            return;
        }

        const recordSelector = event.target.closest('[data-select-difference]');
        if (recordSelector) {
            const selectedId = recordSelector.dataset.selectDifference;
            const collapseSelected = recordSelector.getAttribute('aria-expanded') === 'true';
            selectedDifferenceId = collapseSelected ? '' : selectedId;
            list.querySelectorAll('.import-difference-accordion-record').forEach(record => {
                const active = !collapseSelected && String(record.dataset.differenceId) === String(selectedId);
                const trigger = record.querySelector('[data-select-difference]');
                const detail = record.querySelector('.import-difference-accordion-detail');

                record.classList.toggle('is-active', active);
                trigger?.setAttribute('aria-expanded', active ? 'true' : 'false');
                detail?.setAttribute('aria-hidden', active ? 'false' : 'true');
                detail?.toggleAttribute('inert', !active);
            });
            recordSelector.focus({ preventScroll: true });
            announce(collapseSelected ? 'Detalles cerrados.' : 'Detalles del registro abiertos.');
            return;
        }

        const undoButton = event.target.closest('[data-undo-difference]');
        if (undoButton) {
            undoButton.disabled = true;
            return undoDifference(undoButton.dataset.undoDifference, undoButton);
        }

        const reopenButton = event.target.closest('[data-reopen-difference]');
        if (reopenButton) {
            reopenButton.disabled = true;
            return reopenDifference(reopenButton.dataset.reopenDifference, reopenButton);
        }

        const decisionButton = event.target.closest('[data-difference-decision]');
        if (!decisionButton) return;
        if (bulkDefaultDecision && currentStatus === 'pending') {
            const card = decisionButton.closest('[data-difference-id]');
            const id = String(card.dataset.differenceId);
            const decision = decisionButton.dataset.differenceDecision;
            if (decision === bulkDefaultDecision) bulkDecisionOverrides.delete(id);
            else bulkDecisionOverrides.set(id, decision);
            rerenderOptimizedList(`[data-difference-id="${id}"] [data-difference-decision="${decision}"]`);
            announce(`${decision === 'apply' ? 'Usar archivo' : 'Conservar actual'} preparado para este registro.`);
            return;
        }
        resolveDifference(decisionButton.closest('[data-difference-id]'), decisionButton.dataset.differenceDecision);
    });

    const handleBulkAction = event => {
        if (event.target.closest('[data-cancel-bulk-decisions]')) {
            bulkDefaultDecision = null;
            bulkDecisionOverrides.clear();
            rerenderOptimizedList('[data-start-bulk-decisions]');
            announce('Se restablecieron las decisiones preparadas. No se guardaron cambios.');
            return;
        }

        const reopenBulk = event.target.closest('[data-reopen-bulk-differences]');
        if (reopenBulk) {
            reopenBulkDifferences(reopenBulk);
            return;
        }

        if (event.target.closest('[data-confirm-bulk-decisions]')) {
            confirmBulkDecisions();
            return;
        }

        const startBulk = event.target.closest('[data-start-bulk-decisions]');
        if (!startBulk) return;

        bulkDefaultDecision = startBulk.dataset.startBulkDecisions;
        bulkDecisionOverrides.clear();
        rerenderOptimizedList(`[data-start-bulk-decisions="${bulkDefaultDecision}"]`);
        const decisionLabel = bulkDefaultDecision === 'apply' ? 'el archivo importado' : 'el registro actual';
        announce(`Se seleccionó ${decisionLabel} para las ${pendingDifferenceCount} diferencias pendientes. Puede cambiar las excepciones antes de confirmar.`);
    };

    bulkTabAction?.addEventListener('click', handleBulkAction);

    document.querySelectorAll('[data-difference-status]').forEach(button => button.addEventListener('click', () => {
        switchDifferenceStatus(button.dataset.differenceStatus);
    }));

    perPageSelect?.addEventListener('change', () => { currentPage = 1; load(); });

    const initializeSearch = () => {
        if (searchController) return searchController;

        searchController = window.AppDataTable?.initSearch({
            input: searchInput,
            clearButton: clearSearch,
            initialValue: searchInput?.value || '',
            onSearch: () => {
                currentPage = 1;
                return load();
            },
        }) || null;

        return searchController;
    };

    if (!initializeSearch()) {
        window.addEventListener('app:data-table-ready', initializeSearch, { once: true });
    }

    const initializePageSize = () => {
        if (pageSizeController) return pageSizeController;

        pageSizeController = window.AppDataTable?.initPageSize({
            select: perPageSelect,
            button: perPageButton,
            label: perPageLabel,
            menu: perPageMenu,
            initialValue: perPageSelect?.value,
            onChange: () => perPageSelect?.dispatchEvent(new Event('change', { bubbles: true })),
        }) || null;

        return pageSizeController;
    };

    if (!initializePageSize()) {
        window.addEventListener('app:data-table-ready', initializePageSize, { once: true });
    }

    load();
})();
</script>
@endpush
