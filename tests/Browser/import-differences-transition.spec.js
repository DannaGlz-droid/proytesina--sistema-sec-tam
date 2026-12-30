import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import { applicationEnvironment } from '../../playwright.config.js';

const importId = 99001;

const pendingRecord = {
    id: 99101,
    gov_folio: '250229219',
    person_name: 'Adrian Cornejo Martinez',
    status: 'pending',
    field_count: 3,
    comparison_summary: '3 campos · Causa/CIE',
    changed_fields: [
        { field: 'cie_cause_code', label: 'Código CIE', previous: 'X599', proposed: 'W100', decision_group: 'cause_cie' },
        { field: 'cie_cause_description', label: 'Descripción CIE', previous: 'EXPOSICIÓN A FACTORES NO ESPECIFICADOS', proposed: 'CAÍDA EN O DESDE ESCALERA', decision_group: 'cause_cie' },
        { field: 'death_cause_id', label: 'Causa de defunción', previous: 'OTROS ACCIDENTES', proposed: 'CAÍDAS ACCIDENTALES', decision_group: 'cause_cie' },
    ],
};

const resolvedRecord = {
    ...pendingRecord,
    id: 99102,
    gov_folio: '250228280',
    person_name: 'Francisco Guzman Castro',
    status: 'applied',
    resolved_by: 'Carlos Enrique Rodríguez Nava',
    resolved_at: '2026-12-21T21:14:00-06:00',
    can_reopen: true,
    changed_fields: pendingRecord.changed_fields.map(field => ({ ...field, decision: 'apply' })),
};

function payload(record, status) {
    return {
        ok: true,
        data: {
            current_page: 1,
            data: [record],
            from: 1,
            last_page: 1,
            per_page: 6,
            to: 1,
            total: 1,
        },
        counts: { pending: 5, applied: 1, kept: 0, mixed: 0, resolved: 1, total: 6 },
        requested_status: status,
    };
}

test.use({ reducedMotion: 'no-preference' });

test.beforeAll(() => {
    const command = [
        '$userId = App\\Models\\User::query()->value("id");',
        `DB::table("imports")->updateOrInsert(["id" => ${importId}], [`,
        '"user_id" => $userId, "original_name" => "animacion.xlsx", "status" => "completed",',
        '"rows_total" => 6, "rows_imported" => 0, "rows_failed" => 0,',
        '"rows_skipped_duplicates" => 0, "rows_changed_existing" => 6,',
        '"created_at" => now(), "updated_at" => now()]);',
    ].join(' ');

    const bootstrap = [
        'require "vendor/autoload.php";',
        '$app = require "bootstrap/app.php";',
        '$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();',
        command,
    ].join(' ');

    execFileSync('php', ['-r', bootstrap], {
        cwd: process.cwd(),
        env: applicationEnvironment,
        stdio: 'pipe',
    });
});

test('abre directamente las diferencias resueltas desde Historial', async ({ page }) => {
    await page.route(`**/api/estadisticas/importaciones/${importId}/diferencias?*`, async route => {
        const status = new URL(route.request().url()).searchParams.get('status') || 'pending';
        await route.fulfill({
            status: 200,
            contentType: 'application/json',
            body: JSON.stringify(status === 'resolved'
                ? payload(resolvedRecord, status)
                : payload(pendingRecord, status)),
        });
    });

    await page.goto(`/estadisticas/importaciones/${importId}/diferencias?estado=resueltas`);
    await expect(page.locator('[data-difference-status="resolved"]')).toHaveAttribute('aria-pressed', 'true');
    await expect(page.getByText('Francisco Guzman Castro')).toBeVisible();
    await expect(page.getByText('Volver al historial')).toBeVisible();
});

test('la pestaña Atendidos de Registros fallidos cabe en móvil', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(`/estadisticas/importaciones/${importId}/registros-fallidos?estado=atendidos`);

    await expect(page.getByRole('heading', { name: 'Registros fallidos de la importación' })).toBeVisible();
    await expect(page.locator('.failed-imports-status-tabs a[aria-current="page"]')).toContainText('Atendidos');
    await expect(page.getByText('No hay registros de este tipo')).toBeVisible();
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    expect(overflow).toBeLessThanOrEqual(1);
});

test('el skeleton sigue el ancho y la estructura de los acordeones', async ({ page }) => {
    let releaseResponse;
    const responseReady = new Promise(resolve => { releaseResponse = resolve; });

    await page.route(`**/api/estadisticas/importaciones/${importId}/diferencias?*`, async route => {
        await responseReady;
        await route.fulfill({
            status: 200,
            contentType: 'application/json',
            body: JSON.stringify(payload(pendingRecord, 'pending')),
        });
    });

    try {
        await page.goto(`/estadisticas/importaciones/${importId}/diferencias`);
        const loading = page.locator('#differences-loading');
        await expect(loading).toBeVisible();
        await expect(loading.locator('.import-difference-row-skeleton:not([hidden])')).toHaveCount(6);
        await expect(loading.locator('.import-difference-skeleton-field-row')).toHaveCount(3);

        const bulkBoxes = await loading.locator('.import-difference-skeleton-bulk .import-difference-bulk-choice-label, .import-difference-skeleton-bulk .import-difference-bulk-choice').evaluateAll(items =>
            items.map(item => ({
                x: item.getBoundingClientRect().x,
                width: item.getBoundingClientRect().width,
            })));
        expect(bulkBoxes).toHaveLength(3);

        const skeleton = await page.locator('.import-differences-list-skeleton').boundingBox();
        const skeletonRecord = await page.locator('.import-difference-row-skeleton').first().boundingBox();
        const skeletonHeader = await page.locator('.import-difference-row-skeleton-trigger').first().boundingBox();
        const skeletonSecondRecord = await page.locator('.import-difference-row-skeleton').nth(1).boundingBox();
        const tabsWhileLoading = await page.locator('.import-differences-tab').evaluateAll(items => items.map(item => ({ x: item.getBoundingClientRect().x, width: item.getBoundingClientRect().width })));
        const skeletonActions = await loading.locator('.import-difference-skeleton-actions .import-difference-skeleton-bar').evaluateAll(items =>
            items.map(item => item.getBoundingClientRect().x));
        expect(skeleton).not.toBeNull();
        expect(skeletonRecord).not.toBeNull();
        expect(skeletonHeader).not.toBeNull();
        expect(skeletonActions).toHaveLength(2);

        releaseResponse();
        await expect(page.locator('.import-difference-accordion-record')).toBeVisible();
        const accordion = await page.locator('.import-difference-accordion').boundingBox();
        const record = await page.locator('.import-difference-accordion-record').first().boundingBox();
        const header = await page.locator('.import-difference-accordion-trigger').first().boundingBox();
        const tabsAfterLoading = await page.locator('.import-differences-tab').evaluateAll(items => items.map(item => ({ x: item.getBoundingClientRect().x, width: item.getBoundingClientRect().width })));
        const realActions = await page.locator('.import-difference-accordion-record').first().locator('.import-difference-compact-actions .ui-button').evaluateAll(items =>
            items.map(item => item.getBoundingClientRect().x));
        const realBulkBoxes = await page.locator('#import-difference-bulk-tab-action .import-difference-bulk-choice-label, #import-difference-bulk-tab-action [data-start-bulk-decisions]').evaluateAll(items =>
            items.map(item => ({
                x: item.getBoundingClientRect().x,
                width: item.getBoundingClientRect().width,
            })));

        expect(realBulkBoxes).toHaveLength(3);
        bulkBoxes.forEach((box, index) => {
            const comparison = `Pieza ${index}: skeleton ${JSON.stringify(box)}, real ${JSON.stringify(realBulkBoxes[index])}`;
            expect(Math.abs(box.x - realBulkBoxes[index].x), comparison).toBeLessThanOrEqual(4);
            expect(Math.abs(box.width - realBulkBoxes[index].width), comparison).toBeLessThanOrEqual(4);
        });
        expect(Math.abs(skeleton.x - accordion.x)).toBeLessThanOrEqual(1);
        expect(Math.abs(skeleton.width - accordion.width)).toBeLessThanOrEqual(1);
        expect(Math.abs(skeletonRecord.y - record.y)).toBeLessThanOrEqual(3);
        expect(Math.abs(skeletonRecord.width - record.width)).toBeLessThanOrEqual(1);
        expect(Math.abs(skeletonHeader.height - header.height)).toBeLessThanOrEqual(2);
        expect(Math.abs(skeletonRecord.height - record.height)).toBeLessThanOrEqual(5);
        expect(skeletonSecondRecord.y - skeletonRecord.y - skeletonRecord.height).toBeLessThanOrEqual(10);
        tabsWhileLoading.forEach((tab, index) => {
            expect(Math.abs(tab.x - tabsAfterLoading[index].x)).toBeLessThanOrEqual(1);
            expect(Math.abs(tab.width - tabsAfterLoading[index].width)).toBeLessThanOrEqual(1);
        });
        expect(realActions).toHaveLength(2);
        skeletonActions.forEach((x, index) => {
            expect(Math.abs(x - realActions[index])).toBeLessThanOrEqual(4);
        });
    } finally {
        releaseResponse();
    }
});

test('mantiene sincronizados la pestaña y su contenido durante la transición', async ({ page }) => {
    let delayResolved = false;

    await page.route(`**/api/estadisticas/importaciones/${importId}/diferencias?*`, async route => {
        const url = new URL(route.request().url());
        const status = url.searchParams.get('status') || 'pending';
        if (status === 'resolved' && delayResolved) await new Promise(resolve => setTimeout(resolve, 300));
        await route.fulfill({
            status: 200,
            contentType: 'application/json',
            body: JSON.stringify(status === 'resolved'
                ? payload(resolvedRecord, status)
                : payload(pendingRecord, status)),
        });
    });

    await page.goto(`/estadisticas/importaciones/${importId}/diferencias`);
    await expect(page.getByText('Adrian Cornejo Martinez')).toBeVisible();

    await page.locator('[data-start-bulk-decisions="keep"]').click();
    await page.locator('[data-select-difference="99101"]').click();
    const preparedDecision = page.locator('.import-difference-accordion-decision');
    await expect(preparedDecision).toBeVisible();
    await expect(preparedDecision).toContainText('Conservar actual');
    await expect(preparedDecision.locator('.fa-circle-check')).toHaveCount(1);

    await page.evaluate(() => {
        document.getElementById('differences-list')?.addEventListener('animationstart', event => {
            if (event.animationName === 'import-differences-status-enter') {
                document.documentElement.dataset.differencesTransitionObserved = 'true';
            }
        });
    });

    delayResolved = true;
    await page.locator('[data-difference-status="resolved"]').click();
    await page.waitForTimeout(80);

    await expect(page.locator('[data-difference-status="pending"]')).toHaveAttribute('aria-pressed', 'true');
    await expect(page.locator('[data-difference-status="resolved"]')).toHaveAttribute('aria-pressed', 'false');
    await expect(page.getByText('Adrian Cornejo Martinez')).toBeVisible();
    await expect(page.locator('#import-difference-bulk-tab-action').getByText('Resolver todas:')).toBeVisible();

    await expect(page.getByText('Francisco Guzman Castro')).toBeVisible();
    await expect(page.locator('[data-difference-status="pending"]')).toHaveAttribute('aria-pressed', 'false');
    await expect(page.locator('[data-difference-status="resolved"]')).toHaveAttribute('aria-pressed', 'true');
    await expect(page.getByText('Reabrir revisión:')).toBeVisible();
    await expect(page.locator('html')).toHaveAttribute('data-differences-transition-observed', 'true');
});

test('conserva la paginación del sistema cuando no hay diferencias', async ({ page }) => {
    await page.route(`**/api/estadisticas/importaciones/${importId}/diferencias?*`, async route => {
        await route.fulfill({
            status: 200,
            contentType: 'application/json',
            body: JSON.stringify({
                ok: true,
                data: {
                    current_page: 1,
                    data: [],
                    from: null,
                    last_page: 1,
                    per_page: 6,
                    to: null,
                    total: 0,
                },
                counts: { pending: 0, applied: 6, kept: 0, mixed: 0, resolved: 6, total: 6 },
                requested_status: 'pending',
            }),
        });
    });

    await page.goto(`/estadisticas/importaciones/${importId}/diferencias`);

    const searchInput = page.locator('#search-import-differences');
    const searchControl = searchInput.locator('..');
    const pageSizeButton = page.locator('#per-page-import-differences-button');

    await searchInput.focus();
    await expect(searchControl).toHaveCSS('border-color', 'rgb(71, 85, 105)');
    await expect(searchInput).toHaveCSS('outline-style', 'none');

    const controlHeights = await page.evaluate(() => ({
        search: document.getElementById('search-import-differences')?.parentElement?.getBoundingClientRect().height || 0,
        pageSize: document.getElementById('per-page-import-differences-button')?.getBoundingClientRect().height || 0,
    }));
    expect(Math.abs(controlHeights.search - controlHeights.pageSize)).toBeLessThanOrEqual(1);

    await pageSizeButton.hover();
    await expect(pageSizeButton).toHaveCSS('background-color', 'rgb(238, 242, 247)');

    await expect(page.getByText('No quedan diferencias pendientes')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Ver resueltas' })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Volver al historial' })).toHaveCount(1);
    await expect(page.locator('#differences-list')).not.toHaveAttribute('aria-live');
    await expect(page.locator('.import-differences-footer')).toBeVisible();
    await expect(page.locator('#dt-info')).toContainText('Mostrando 0-0 de 0');
    await expect(page.locator('#dt-pagination')).toContainText('AnteriorSiguiente');
    await expect(page.locator('#dt-pagination .fb-page-disabled')).toHaveCount(2);
});

test('ofrece volver a pendientes cuando todavía no hay diferencias resueltas', async ({ page }) => {
    await page.route(`**/api/estadisticas/importaciones/${importId}/diferencias?*`, async route => {
        const status = new URL(route.request().url()).searchParams.get('status') || 'pending';

        if (status === 'resolved') {
            await route.fulfill({
                status: 200,
                contentType: 'application/json',
                body: JSON.stringify({
                    ok: true,
                    data: {
                        current_page: 1,
                        data: [],
                        from: null,
                        last_page: 1,
                        per_page: 6,
                        to: null,
                        total: 0,
                    },
                    counts: { pending: 6, applied: 0, kept: 0, mixed: 0, resolved: 0, total: 6 },
                    requested_status: 'resolved',
                }),
            });
            return;
        }

        await route.fulfill({
            status: 200,
            contentType: 'application/json',
            body: JSON.stringify({
                ...payload(pendingRecord, 'pending'),
                counts: { pending: 6, applied: 0, kept: 0, mixed: 0, resolved: 0, total: 6 },
            }),
        });
    });

    await page.goto(`/estadisticas/importaciones/${importId}/diferencias`);
    await page.locator('[data-difference-status="resolved"]').click();

    await expect(page.getByText('Todavía no hay diferencias resueltas')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Ver pendientes' })).toBeVisible();

    await page.getByRole('button', { name: 'Ver pendientes' }).click();

    await expect(page.getByText('Adrian Cornejo Martinez')).toBeVisible();
    await expect(page.locator('[data-difference-status="pending"]')).toHaveAttribute('aria-pressed', 'true');
});

test('oculta la paginación cuando la carga de diferencias falla', async ({ page }) => {
    await page.route(`**/api/estadisticas/importaciones/${importId}/diferencias?*`, async route => {
        await route.fulfill({
            status: 500,
            contentType: 'application/json',
            body: JSON.stringify({ ok: false, message: 'No fue posible consultar la información.' }),
        });
    });

    await page.goto(`/estadisticas/importaciones/${importId}/diferencias`);

    await expect(page.getByText('No se pudieron cargar las diferencias')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Reintentar' })).toBeVisible();
    await expect(page.locator('.import-differences-footer')).toBeHidden();
});
