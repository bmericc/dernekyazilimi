const { test, expect } = require('@playwright/test');
const path = require('node:path');

test('tables use one DataTables version with Turkish controls and responsive details', async ({ page }) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.setViewportSize({ width: 1280, height: 800 });
    const rows = Array.from({ length: 30 }, (_, i) => `<tr><td>Üye ${String(i + 1).padStart(2, '0')}</td><td>uye${i + 1}@example.test</td><td>İstanbul</td><td>Açıklama ${i + 1}</td></tr>`).join('');
    await page.setContent(`<!doctype html><html lang="tr"><body>
        <div class="card"><table id="members" class="table" style="width:100%">
        <thead><tr><th>Ad</th><th>E-posta</th><th>Şehir</th><th>Açıklama</th></tr></thead><tbody>${rows}</tbody></table></div>
        <table id="server" data-no-datatable><thead><tr><th>Ad</th></tr></thead><tbody><tr><td>Sunucu</td></tr></tbody></table>
        <table id="empty"><thead><tr><th>Ad</th><th>E-posta</th></tr></thead><tbody><tr><td colspan="2">Kayıt yok</td></tr></tbody></table>
        <table id="chart"><tbody><tr><td>Grafik verisi</td></tr></tbody></table>
    </body></html>`);
    await page.addStyleTag({ path: path.resolve('public/css/app.css') });
    await page.addScriptTag({ path: path.resolve('public/js/app.js') });

    await expect.poll(() => page.evaluate(() => window.jQuery?.fn.dataTable?.version)).toMatch(/^3\./);
    await expect(page.locator('#members_wrapper')).toHaveClass(/dt-container/);
    await expect(page.locator('#members tbody tr')).toHaveCount(25);
    await expect(page.locator('#members_wrapper .dt-search')).toContainText('Ara');
    await expect(page.locator('#members_wrapper .dt-length select')).toHaveValue('25');
    await expect(page.locator('#members_wrapper .dt-length select')).toHaveCSS('display', 'inline-block');

    await page.locator('#members_wrapper .dt-search input').fill('Üye 30');
    await expect(page.locator('#members tbody tr')).toHaveCount(1);
    await expect(page.locator('#members tbody tr')).toContainText('Üye 30');
    await page.locator('#members_wrapper .dt-search input').fill('');
    await page.locator('#members thead th').first().click();
    await expect(page.locator('#members tbody tr').first()).toContainText('Üye 30');
    await page.locator('#members_wrapper .dt-length select').selectOption('10');
    await expect(page.locator('#members tbody tr')).toHaveCount(10);
    await page.locator('#members_wrapper .dt-paging .next').click();
    await expect(page.locator('#members tbody tr').first()).toContainText('Üye 20');

    for (const id of ['server', 'empty', 'chart']) {
        await expect(page.locator(`#${id}_wrapper`)).toHaveCount(0);
    }
    await page.setViewportSize({ width: 320, height: 800 });
    await expect(page.locator('#members')).toHaveClass(/collapsed/);
    await page.locator('#members tbody tr').first().locator('td.dtr-control').click();
    await expect(page.locator('#members tbody tr.child')).toBeVisible();
    await expect(page.locator('#members tbody tr.child')).toContainText('Açıklama 20');
    expect(errors).toEqual([]);
});
