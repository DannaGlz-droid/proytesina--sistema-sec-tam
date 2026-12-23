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
    await expect(page.getByText('Resolver todas:')).toBeVisible();

    await expect(page.getByText('Francisco Guzman Castro')).toBeVisible();
    await expect(page.locator('[data-difference-status="pending"]')).toHaveAttribute('aria-pressed', 'false');
    await expect(page.locator('[data-difference-status="resolved"]')).toHaveAttribute('aria-pressed', 'true');
    await expect(page.getByText('Reabrir revisión:')).toBeVisible();
    await expect(page.locator('html')).toHaveAttribute('data-differences-transition-observed', 'true');
});
