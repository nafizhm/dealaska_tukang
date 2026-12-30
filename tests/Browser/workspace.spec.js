import { test, expect } from '@playwright/test';
import { readFileSync } from 'node:fs';

const env = readFileSync('.env', 'utf8');
const email = env.match(/^ADMIN_USERNAME=(.+)$/m)[1].trim();
const password = env.match(/^ADMIN_PASSWORD=(.+)$/m)[1].trim();

async function login(page) {
    await page.goto('/');
    await expect(page).toHaveURL(/\/login$/);
    await page.locator('#username').fill(email);
    await page.locator('#password').fill(password);
    await page.getByRole('button', { name: 'Masuk sekarang' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
}

async function assertFitsScreen(page) {
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
}

test('login, mobile navigation, dashboard and logout', async ({ page }, testInfo) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto('/');
    await expect(page.getByRole('heading', { name: 'Masuk ke ruang kerja.' })).toBeVisible();
    await assertFitsScreen(page);
    await page.locator('#password').fill('example');
    await page.getByRole('button', { name: 'Tampilkan kata sandi' }).click();
    await expect(page.locator('#password')).toHaveAttribute('type', 'text');
    await page.screenshot({ path: testInfo.outputPath('login.png'), fullPage: true });
    await login(page);
    await expect(page.getByRole('heading', { name: 'Statistik proyek' })).toBeVisible();
    await page.getByRole('button', { name: 'Aktifkan mode gelap' }).click();
    await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark');
    await page.reload();
    await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark');
    await page.getByRole('button', { name: 'Aktifkan mode terang' }).click();
    await expect(page.locator('html')).toHaveAttribute('data-theme', 'light');
    await assertFitsScreen(page);
    if (page.viewportSize().width <= 800) {
        await page.getByRole('button', { name: 'Buka navigasi' }).click();
        await expect(page.locator('#sidebar')).toBeInViewport();
    }
    await page.getByRole('link', { name: 'Pengguna', exact: true }).click();
    await expect(page.locator('#users-table tbody')).toContainText('Administrator');
    await assertFitsScreen(page);
    const numberWidth = await page.locator('#users-table tbody td').first().evaluate(element => element.getBoundingClientRect().width);
    expect(numberWidth).toBeLessThanOrEqual(43);
    await page.screenshot({ path: testInfo.outputPath('users.png'), fullPage: true });
    await page.getByRole('button', { name: 'Keluar', exact: true }).click();
    await page.getByRole('button', { name: 'Batal', exact: true }).click();
    await expect(page).toHaveURL(/pengaturan\/pengguna$/);
    await page.getByRole('button', { name: 'Keluar', exact: true }).click();
    await page.getByRole('button', { name: 'Ya, keluar', exact: true }).click();
    await expect(page).toHaveURL(/\/login$/);
    await expect(page.getByRole('status')).toContainText('berhasil keluar');
    expect(errors).toEqual([]);
});

test('dashboard project summary opens filtered details and saves a weekly plan', async ({ page }) => {
    await login(page);
    const headers = { 'X-CSRF-TOKEN': await page.locator('meta[name=csrf-token]').getAttribute('content'), Accept: 'application/json' };
    const name = 'Dashboard Proyek ' + Date.now();
    let projectId, workerId, jobId;
    try {
        let response = await page.request.post('/jenis-pekerjaan', { headers, data: { name, jenis: 'non_unit', nilai_borongan: 200000 } });
        expect(response.status()).toBe(201);
        response = await page.request.get('/jenis-pekerjaan/data?search[value]=' + encodeURIComponent(name));
        jobId = (await response.json()).data[0].id;
        response = await page.request.post('/tukang', { headers, data: { name, jenis: 'borongan' } });
        expect(response.status()).toBe(201);
        response = await page.request.get('/tukang/data?search[value]=' + encodeURIComponent(name));
        workerId = (await response.json()).data[0].id;
        response = await page.request.post('/proyek', { headers, data: { tgl_mulai: '2026-12-21', jenis_pekerjaan_id: jobId, tukang_id: workerId, nilai_proyek: 200000 } });
        expect(response.status()).toBe(201);
        projectId = (await response.json()).id;

        await page.goto('/dashboard');
        await expect(page.locator('#dashboard-projects')).toHaveCount(0);
        await page.locator('.dashboard-stats:not(.dashboard-week) .dashboard-stat-link').click();
        await expect(page).toHaveURL(/\/dashboard\/proyek$/);
        await page.locator('#dashboard-job-filter').selectOption(String(jobId));
        await page.locator('#dashboard-worker-filter').fill(name);
        await page.getByRole('button', { name: 'Terapkan filter' }).click();
        const row = page.locator('#dashboard-projects tbody tr').filter({ hasText: name });
        await expect(row).toHaveCount(1);
        await expect(page.locator('#dashboard-projects')).toContainText('1 proyek ditampilkan');
        await expect(page.locator('#dashboard-projects tfoot')).toContainText('Jumlah 1 proyek');
        await expect(page.locator('#dashboard-projects tfoot')).toContainText('Rp 200.000');
        await row.getByRole('button', { name: 'Detail' }).click();
        const dialog = page.locator(`#dashboard-project-detail-${projectId}`);
        await expect(dialog).toBeVisible();
        await expect(dialog).toContainText('Borongan awal');
        await dialog.getByRole('button', { name: 'Tutup rincian proyek' }).click();
        await row.locator('input[name="jumlah"]').fill('123000');
        await row.locator('form[action*="gajian"] button').click();
        await expect(page.getByRole('status')).toContainText('Rencana gajian pekan ini tersimpan');
        await expect(page.locator('#dashboard-projects tbody tr').filter({ hasText: name }).locator('input[name="jumlah"]')).toHaveValue('123.000');
        await expect(page.locator('#dashboard-projects tfoot')).toContainText('Rp 123.000');
        await page.reload();
        await expect(page.locator('#dashboard-projects tbody tr').filter({ hasText: name }).locator('input[name="jumlah"]')).toHaveValue('123.000');
        await page.getByRole('link', { name: 'Kembali ke dashboard' }).click();
        await expect(page.locator('.dashboard-week .dashboard-stat-link')).toContainText('Rencana gajian diajukan');
        await page.locator('.dashboard-week .dashboard-stat-link').click();
        await expect(page).toHaveURL(/\/dashboard\/proyek\?rencana=1$/);
        await page.locator('#dashboard-worker-filter').fill(name);
        await page.getByRole('button', { name: 'Terapkan filter' }).click();
        const proposalRow = page.locator('#dashboard-projects tbody tr').filter({ hasText: name });
        await expect(proposalRow.locator('input[name="jumlah_disetujui"]')).toHaveValue('123.000');
        await proposalRow.locator('input[name="jumlah_disetujui"]').fill('100000');
        await proposalRow.locator('form[action*="persetujuan"] button').click();
        await expect(page.getByRole('status')).toContainText('Nilai gajian yang disetujui tersimpan');
        await expect(page.locator('#dashboard-projects tbody tr').filter({ hasText: name }).locator('input[name="jumlah_disetujui"]')).toHaveValue('100.000');
        await expect(page.locator('#dashboard-projects tfoot')).toContainText('Rp 100.000');
        await page.reload();
        await expect(page.locator('#dashboard-projects tbody tr').filter({ hasText: name }).locator('input[name="jumlah_disetujui"]')).toHaveValue('100.000');
        await assertFitsScreen(page);
    } finally {
        if (projectId) await page.request.delete(`/proyek/${projectId}`, { headers });
        if (workerId) await page.request.delete(`/tukang/${workerId}`, { headers });
        if (jobId) await page.request.delete(`/jenis-pekerjaan/${jobId}`, { headers });
    }
});

test('user modal validates, saves with spinner, edits, searches and deletes', async ({ page }, testInfo) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await login(page);
    await page.goto('/pengaturan/pengguna');
    await expect(page.locator('#users-table tbody')).toContainText('Administrator');
    const uniqueEmail = `browser-${testInfo.project.name}-${Date.now()}@example.com`;
    let createdId;
    try {
        await page.getByRole('button', { name: 'Tambah pengguna' }).click();
        await page.locator('#save-user').click();
        await expect(page.locator('#error-name')).not.toBeEmpty();
        await page.locator('#user-name').fill('Pengguna Pengujian');
        await page.locator('#user-email').fill(uniqueEmail);
        await page.locator('#user-username').fill('test_' + Date.now());
        await page.locator('#user-password').fill('Browser123!');
        await page.locator('#user-password-confirmation').fill('Browser123!');
        await page.screenshot({ path: testInfo.outputPath('modal.png'), fullPage: true });
        await page.route('**/pengaturan/pengguna', async route => {
            if (route.request().method() === 'POST') await new Promise(resolve => setTimeout(resolve, 400));
            await route.continue();
        });
        await page.locator('#save-user').click();
        await expect(page.locator('#save-user .spinner')).toBeVisible();
        await expect(page.locator('#save-user')).toBeDisabled();
        await expect(page.locator('#user-modal')).not.toBeVisible();
        await expect(page.locator('.swal2-toast')).toContainText('berhasil ditambahkan');
        await page.unroute('**/pengaturan/pengguna');
        const response = await page.request.get('/pengaturan/pengguna/data?search[value]=' + encodeURIComponent(uniqueEmail));
        createdId = (await response.json()).data[0].id;
        const search = page.locator('.dt-search input');
        await search.fill(uniqueEmail);
        const row = page.locator('#users-table tbody tr').filter({ hasText: uniqueEmail });
        await expect(row).toHaveCount(1);
        await expect(row).toContainText('Pengguna Pengujian');
        await row.getByRole('button', { name: 'Edit pengguna' }).click();
        await expect(page.locator('#user-password')).toHaveValue('');
        await page.locator('#user-name').fill('Nama Diperbarui');
        await page.locator('#save-user').click();
        await expect(page.locator('#user-modal')).not.toBeVisible();
        await expect(row).toContainText('Nama Diperbarui');
        await row.getByRole('button', { name: 'Hapus pengguna' }).click();
        await page.getByRole('button', { name: 'Ya, hapus pengguna' }).click();
        await expect(page.locator('.swal2-toast')).toContainText('berhasil dihapus');
        await expect(row).toHaveCount(0);
        createdId = null;
        await assertFitsScreen(page);
        expect(errors).toEqual([]);
    } finally {
        if (createdId) {
            const token = await page.locator('meta[name=csrf-token]').getAttribute('content');
            await page.request.delete(`/pengaturan/pengguna/${createdId}`, { headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' } });
        }
    }
});

test('tukang CRUD, larger text and dark theme', async ({ page }, testInfo) => {
    await login(page);
    await page.goto('/tukang');
    const name = 'Tukang Test ' + Date.now();
    await page.getByRole('button', { name: 'Tambah tukang' }).click();
    await page.locator('#user-name').fill(name);
    await page.locator('#user-phone').fill('081234567890');
    await page.locator('#user-address').fill('Jalan Melati 10');
    await page.locator('#save-user').click();
    await expect(page.locator('#user-modal')).not.toBeVisible();
    await expect(page.locator('.swal2-toast')).toContainText('berhasil ditambahkan');
    await page.locator('.dt-search input').fill(name);
    const row = page.locator('#users-table tbody tr').filter({ hasText: name });
    await expect(row).toHaveCount(1);
    expect(await row.locator('td').nth(1).evaluate(el => parseFloat(getComputedStyle(el).fontSize))).toBeGreaterThanOrEqual(15);
    await row.getByRole('button', { name: 'Edit tukang' }).click();
    await expect(page.locator('#user-phone')).toHaveValue('081234567890');
    await page.locator('#user-status').selectOption('non_aktif');
    await page.locator('#save-user').click();
    await expect(page.locator('#user-modal')).not.toBeVisible();
    await expect(row).toContainText('Non aktif');
    await page.getByRole('button', { name: 'Aktifkan mode gelap' }).click();
    await assertFitsScreen(page);
    await page.screenshot({ path: testInfo.outputPath('tukang-dark.png'), fullPage: true });
    await row.getByRole('button', { name: 'Hapus tukang' }).click();
    await page.getByRole('button', { name: 'Ya, hapus tukang' }).click();
    await expect(row).toHaveCount(0);
});

test('jenis pekerjaan CRUD and tukang with name only', async ({ page }) => {
    await login(page);
    await page.goto('/tukang');
    const tukangName = 'Nama Saja ' + Date.now();
    await page.getByRole('button', { name: 'Tambah tukang' }).click();
    await page.locator('#user-name').fill(tukangName);
    await page.locator('#save-user').click();
    await expect(page.locator('#user-modal')).not.toBeVisible();
    await page.locator('.dt-search input').fill(tukangName);
    let row = page.locator('#users-table tbody tr').filter({ hasText: tukangName });
    await expect(row).toContainText('Aktif');
    await row.getByRole('button', { name: 'Hapus tukang' }).click();
    await page.getByRole('button', { name: 'Ya, hapus tukang' }).click();
    await expect(row).toHaveCount(0);
    await page.goto('/jenis-pekerjaan');
    const name = 'Pasang Keramik ' + Date.now();
    await page.getByRole('button', { name: 'Tambah jenis pekerjaan' }).click();
    await page.locator('#user-name').fill(name);
    await page.locator('#user-jenis').selectOption('unit');
    await page.locator('#user-nilai').fill('150000,25');
    await expect(page.locator('#user-nilai')).toHaveValue('150.000,25');
    await page.locator('#user-nilai').press('End');
    await page.locator('#user-nilai').pressSequentially('e+-abc');
    await expect(page.locator('#user-nilai')).toHaveValue('150.000,25');
    await page.locator('#user-keterangan').fill('Per meter persegi');
    await page.locator('#save-user').click();
    await expect(page.locator('#user-modal')).not.toBeVisible();
    await expect(page.locator('.swal2-toast')).toContainText('berhasil ditambahkan');
    await page.locator('.dt-search input').fill(name);
    row = page.locator('#users-table tbody tr').filter({ hasText: name });
    await expect(row).toContainText('150.000,25');
    await row.getByRole('button', { name: 'Edit jenis pekerjaan' }).click();
    await expect(page.locator('#user-nilai')).toHaveValue('150.000,25');
    await expect(page.locator('#user-jenis')).toHaveValue('unit');
    await page.locator('#user-jenis').selectOption('non_unit');
    await page.locator('#user-nilai').fill('200000');
    await page.locator('#user-keterangan').fill('');
    await page.locator('#save-user').click();
    await expect(page.locator('#user-modal')).not.toBeVisible();
    await expect(row).toContainText('200.000');
    await assertFitsScreen(page);
    await row.getByRole('button', { name: 'Hapus jenis pekerjaan' }).click();
    await page.getByRole('button', { name: 'Ya, hapus jenis pekerjaan' }).click();
    await expect(row).toHaveCount(0);
});

test('imported lokasi and kavling lists, filter and details', async ({ page }, testInfo) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await login(page);
    await page.goto('/lokasi');
    await expect(page.locator('.dt-info')).toContainText('3 data');
    await expect(page.locator('#property-table tbody tr')).toHaveCount(3);
    await page.locator('#property-table tbody tr').first().getByRole('button', { name: 'Detail' }).click();
    await expect(page.locator('#property-modal')).toBeVisible();
    await expect(page.locator('#property-details')).toContainText('Nama lokasi');
    await page.getByRole('button', { name: 'Tutup detail' }).click();
    await page.goto('/kavling');
    await expect(page.locator('.dt-info')).toContainText('233 data');
    const select = page.locator('#location-filter');
    await select.selectOption({ index: 1 });
    await expect(page.locator('#property-table tbody tr').first()).not.toContainText('Memuat');
    await page.locator('#property-table tbody tr').first().getByRole('button', { name: 'Detail' }).click();
    await expect(page.locator('#property-details')).toContainText('Kode kavling');
    await expect(page.locator('#property-details')).toContainText('Lokasi');
    await page.getByRole('button', { name: 'Tutup detail' }).click();
    await assertFitsScreen(page);
    await page.screenshot({ path: testInfo.outputPath('kavling.png'), fullPage: true });
    expect(errors).toEqual([]);
});

test('project cards, editable automatic value, archive and CRUD', async ({ page }, testInfo) => {
    await login(page);
    const headers = { 'X-CSRF-TOKEN': await page.locator('meta[name=csrf-token]').getAttribute('content'), Accept: 'application/json' };
    const name = 'Proyek Test ' + Date.now();
    let projectId, workerId, jobId, unitJobId;
    try {
        let response = await page.request.post('/jenis-pekerjaan', { headers, data: { name, jenis: 'non_unit', nilai_borongan: '150000.25' } });
        expect(response.status()).toBe(201);
        response = await page.request.get('/jenis-pekerjaan/data?search[value]=' + encodeURIComponent(name));
        jobId = (await response.json()).data[0].id;
        response = await page.request.post('/tukang', { headers, data: { name } });
        expect(response.status()).toBe(201);
        response = await page.request.get('/tukang/data?search[value]=' + encodeURIComponent(name));
        workerId = (await response.json()).data[0].id;
        response = await page.request.post('/jenis-pekerjaan', { headers, data: { name: name + ' Unit', jenis: 'unit', nilai_borongan: '150000.25' } });
        expect(response.status()).toBe(201);
        response = await page.request.get('/jenis-pekerjaan/data?search[value]=' + encodeURIComponent(name + ' Unit'));
        unitJobId = (await response.json()).data[0].id;
        await page.goto('/proyek');
        await expect(page.locator('#sidebar nav a.nav-link').filter({ hasText: 'Progres pembangunan' })).toHaveCount(0);
        await expect(page.locator('#sidebar nav a.nav-link').filter({ hasText: 'Proyek' })).toHaveCount(1);
        await expect(page.locator('#project-archive')).toHaveCount(0);
        await page.getByRole('button', { name: 'Tambah proyek' }).click();
        await page.locator('#project-date').fill('2026-12-23');
        await page.locator('#project-job').selectOption(String(jobId));
        await expect(page.locator('#project-value')).toHaveValue('150.000,25');
        await expect(page.locator('#project-unit-fields')).not.toBeVisible();
        await page.locator('#project-job').selectOption(String(unitJobId));
        await expect(page.locator('#project-unit-fields')).toBeVisible();
        await page.locator('#save-project').click();
        await expect(page.locator('#project-error-lokasi_id')).not.toBeEmpty();
        await expect(page.locator('#project-error-kavling_id')).not.toBeEmpty();
        const lots = await page.locator('#project-lots-data').evaluate(element => JSON.parse(element.textContent));
        const lot = lots[0];
        const otherLot = lots.find(item => item.id_lokasi !== lot.id_lokasi);
        await page.locator('#project-location').selectOption(String(lot.id_lokasi));
        await page.locator('#project-lot').selectOption(String(lot.id));
        if (otherLot) {
            await page.locator('#project-location').selectOption(String(otherLot.id_lokasi));
            await expect(page.locator('#project-lot')).toHaveValue('');
            await expect(page.locator(`#project-lot option[value="${lot.id}"]`)).toHaveCount(0);
        }
        await page.locator('#project-job').selectOption(String(jobId));
        await expect(page.locator('#project-unit-fields')).not.toBeVisible();
        await expect(page.locator('#project-location')).toHaveValue('');
        await page.locator('#project-job').selectOption(String(unitJobId));
        await page.locator('#project-location').selectOption(String(lot.id_lokasi));
        await page.locator('#project-lot').selectOption(String(lot.id));

        await page.locator('#project-value').fill('200000');
        await page.locator('#project-worker').selectOption(String(workerId));
        const created = page.waitForResponse(response => response.url().endsWith('/proyek') && response.request().method() === 'POST');
        await page.locator('#save-project').click();
        projectId = (await (await created).json()).id;
        await expect(page.locator('#project-modal')).not.toBeVisible();
        let card = page.locator(`[data-project-id="${projectId}"]`);
        await expect(card.locator('.project-value')).toHaveText('Rp 200.000');
        const actionLayout = await card.locator('.project-actions > *').evaluateAll(elements => elements.map(element => ({ top: Math.round(element.getBoundingClientRect().top), color: getComputedStyle(element).backgroundColor })));
        expect(new Set(actionLayout.map(action => action.top)).size).toBe(1);
        expect(new Set(actionLayout.map(action => action.color)).size).toBe(4);
        const projectJobFilter = page.locator('#project-job-filter');
        await projectJobFilter.selectOption(String(jobId));
        await expect(card).toBeHidden();
        await projectJobFilter.selectOption(String(unitJobId));
        await expect(card).toBeVisible();
        const projectSearch = page.locator('#project-search');
        await projectSearch.fill('  ' + name.toUpperCase() + '  ');
        await expect(card).toBeVisible();
        await projectSearch.fill('Tidak ada proyek ' + Date.now());
        await expect(card).toBeHidden();
        await expect(page.locator('#project-search-empty')).toBeVisible();
        await projectSearch.fill(name);
        await expect(card).toBeVisible();
        await expect(page.locator('#project-search-empty')).toBeHidden();
        await assertFitsScreen(page);
        await page.screenshot({ path: testInfo.outputPath('proyek.png'), fullPage: true });
        await card.getByRole('button', { name: 'Edit', exact: true }).click();
        await expect(page.locator('#project-value')).toHaveValue('200.000,00');
        await expect(page.locator('#project-date')).toHaveValue('2026-12-23');
        await expect(page.locator('#project-location')).toHaveValue(String(lot.id_lokasi));
        await expect(page.locator('#project-lot')).toHaveValue(String(lot.id));
        await page.locator('#project-payment-fields summary').click();
        await page.locator('#project-payment').fill('100');
        await page.locator('#save-project').click();
        await expect(page.locator('#project-modal')).not.toBeVisible();
        await expect(card).toBeVisible();
        await card.getByRole('link', { name: new RegExp(`Progres dan riwayat proyek ${name}`) }).click();
        await expect(page).toHaveURL(new RegExp(`/progres/${projectId}$`));
        await expect(page.locator('#sidebar nav a.nav-link.active')).toContainText('Proyek');
        await page.locator('#progress-percentage').fill('100');
        await page.getByRole('button', { name: 'Simpan progres' }).click();
        await expect(page.locator('.inline-alert.success').filter({ hasText: 'Progres pembangunan berhasil disimpan' })).toBeVisible();
        await page.getByRole('link', { name: 'Kembali ke proyek' }).click();
        await expect(page.locator('#project-archive')).toBeVisible();
        await page.locator('.dt-search input').fill(name);
        const row = page.locator('#project-archive tbody tr').filter({ hasText: name });
        await expect(row).toContainText('100%');
        await row.getByRole('button', { name: 'Edit', exact: true }).click();
        await page.locator('#project-payment-fields summary').click();
        await page.locator('#project-payment').fill('50');
        await page.locator('#save-project').click();
        await expect(page.locator('#project-modal')).not.toBeVisible();
        await expect(row).toHaveCount(0);
        await page.getByRole('link', { name: 'Proyek aktif' }).click();
        card = page.locator(`[data-project-id="${projectId}"]`);
        await expect(card).toBeVisible();
        await card.getByRole('button', { name: 'Hapus', exact: true }).click();
        await page.getByRole('button', { name: 'Ya, hapus', exact: true }).click();
        await expect(card).toHaveCount(0);
        projectId = null;
    } finally {
        if (projectId) await page.request.delete(`/proyek/${projectId}`, { headers });
        if (workerId) await page.request.delete(`/tukang/${workerId}`, { headers });
        if (unitJobId) await page.request.delete(`/jenis-pekerjaan/${unitJobId}`, { headers });
        if (jobId) await page.request.delete(`/jenis-pekerjaan/${jobId}`, { headers });
    }
});


test('mandor account is directed to the mobile application', async ({ page }) => {
    await page.goto('/login');
    await page.locator('#username').fill('mandor');
    await page.locator('#password').fill('123');
    await page.getByRole('button', { name: 'Masuk sekarang' }).click();
    await expect(page).toHaveURL(/\/login$/);
    await expect(page.getByText('Gunakan aplikasi Dealaska Mobile untuk akun mandor.')).toBeVisible();
    expect((await page.request.get('/mandor')).status()).toBe(404);
});
