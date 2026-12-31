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

test('receipt modal previews downloads prints and prepares WhatsApp sharing', async ({ page }, testInfo) => {
    await login(page);
    const headers = { 'X-CSRF-TOKEN': await page.locator('meta[name="csrf-token"]').getAttribute('content'), Accept: 'application/json' };
    const name = 'Kwitansi Browser ' + Date.now();
    let jobId, workerId, projectId, paymentId;
    try {
        let response = await page.request.post('/jenis-pekerjaan', { headers, data: { name, jenis: 'non_unit', nilai_borongan: 200000 } });
        expect(response.status()).toBe(201);
        jobId = (await (await page.request.get('/jenis-pekerjaan/data?search[value]=' + encodeURIComponent(name))).json()).data[0].id;
        response = await page.request.post('/tukang', { headers, data: { name, jenis: 'borongan', phone: '0812-3456 7890' } });
        expect(response.status()).toBe(201);
        workerId = (await (await page.request.get('/tukang/data?search[value]=' + encodeURIComponent(name))).json()).data[0].id;
        response = await page.request.post('/proyek', { headers, data: { tgl_mulai: '2026-12-21', jenis_pekerjaan_id: jobId, tukang_id: workerId, nilai_proyek: 200000 } });
        expect(response.status()).toBe(201);
        projectId = (await response.json()).id;
        response = await page.request.post('/pembayaran-proyek', { headers, data: { proyek_id: projectId, tanggal: '2026-12-26', jenis: 'pembayaran', jumlah: 75000, keterangan: 'Kwitansi browser pilihan' } });
        expect(response.status()).toBe(201);
        paymentId = (await response.json()).id;
        await page.goto(`/proyek/${projectId}/detail?week=2027-01-02`);
        await page.locator(`[data-payment-id="${paymentId}"] [data-receipt-preview]`).click();
        const modal = page.locator('#receipt-modal');
        await expect(modal).toBeVisible();
        await expect(page.frameLocator('#receipt-frame').locator('.receipt-sheet')).toContainText('Rp 75.000,00');
        await expect(page.locator('#receipt-print')).toBeEnabled();
        await expect(page.locator('#receipt-share')).toBeEnabled();
        await assertFitsScreen(page);
        await page.screenshot({ path: testInfo.outputPath('receipt-modal.png'), fullPage: true });

        const downloadPromise = page.waitForEvent('download');
        await page.locator('#receipt-pdf').click();
        expect((await downloadPromise).suggestedFilename()).toBe(`kwitansi-${paymentId}.pdf`);
        await page.evaluate(() => {
            document.getElementById('receipt-frame').contentWindow.print = () => { window.receiptPrintCalled = true; };
            window.open = url => { window.receiptWhatsAppUrl = url; return null; };
        });
        await page.route(`**/proyek/${projectId}/pembayaran/${paymentId}/cetak`, route => route.fulfill({ status: 204 }));
        const printRequest = page.waitForRequest(request => request.url().endsWith(`/proyek/${projectId}/pembayaran/${paymentId}/cetak`) && request.method() === 'POST');
        await expect(page.locator('#receipt-print')).toHaveText('Print');
        await page.locator('#receipt-print').click();
        expect((await printRequest).postData()).toContain('week=2027-01-02');
        expect(await page.evaluate(() => window.receiptPrintCalled)).toBeUndefined();
        const shareRequest = page.waitForRequest(request => request.url().endsWith(`/proyek/${projectId}/pembayaran/${paymentId}/bagikan`) && request.method() === 'POST');
        await page.locator('#receipt-share').click();
        expect((await shareRequest).postDataJSON().week).toBe('2027-01-02');
        await expect(page.locator('#receipt-whatsapp')).toBeVisible();
        const shareUrl = new URL(await page.locator('#receipt-whatsapp').getAttribute('href'));
        expect(shareUrl.hostname).toBe('wa.me');
        expect(shareUrl.pathname).toBe('/6281234567890');
        expect(shareUrl.searchParams.get('text')).toContain(`KWT-${paymentId}`);
        const message = shareUrl.searchParams.get('text');
        expect(message).toContain('Lampiran kwitansi:');
        expect(message).toContain('Rekap pembayaran:');
        expect(message.match(/https?:\/\/[^\s]+/g)).toHaveLength(2);
        await expect(page.locator('#receipt-status')).toContainText('Dua PDF siap');
        await page.evaluate(() => {
            document.getElementById('receipt-modal').dataset.phone = '';
            window.receiptWhatsAppUrl = null;
        });
        const blockedShareRequests = [];
        page.on('request', request => {
            if (request.url().endsWith(`/proyek/${projectId}/pembayaran/${paymentId}/bagikan`)) blockedShareRequests.push(request);
        });
        let phoneAlert = '';
        page.once('dialog', async dialog => {
            phoneAlert = dialog.message();
            await dialog.accept();
        });
        await page.locator('#receipt-share').click();
        expect(phoneAlert).toContain('Nomor telepon tukang belum diisi');
        expect(blockedShareRequests).toHaveLength(0);
        await expect(page.locator('#receipt-whatsapp')).not.toBeVisible();
        await expect(page.locator('#receipt-status')).toContainText('Nomor telepon tukang belum diisi');
        expect(await page.evaluate(() => window.receiptWhatsAppUrl)).toBeNull();
        await modal.getByRole('button', { name: 'Tutup kwitansi' }).click();
        await expect(modal).not.toBeVisible();
    } finally {
        if (paymentId) await page.request.delete(`/pembayaran-proyek/${paymentId}`, { headers });
        if (projectId) await page.request.delete(`/proyek/${projectId}`, { headers });
        if (workerId) await page.request.delete(`/tukang/${workerId}`, { headers });
        if (jobId) await page.request.delete(`/jenis-pekerjaan/${jobId}`, { headers });
    }
});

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
    await page.locator('#user-no-rek-dana').fill('DANA 081234567890');
    await page.locator('#user-address').fill('Jalan Melati 10');
    await page.locator('#save-user').click();
    await expect(page.locator('#user-modal')).not.toBeVisible();
    await expect(page.locator('.swal2-toast')).toContainText('berhasil ditambahkan');
    await page.locator('.dt-search input').fill(name);
    const row = page.locator('#users-table tbody tr').filter({ hasText: name });
    await expect(row).toHaveCount(1);
    await expect(row).toContainText('DANA 081234567890');
    expect(await row.locator('td').nth(1).evaluate(el => parseFloat(getComputedStyle(el).fontSize))).toBeGreaterThanOrEqual(15);
    await row.getByRole('button', { name: 'Edit tukang' }).click();
    await expect(page.locator('#user-phone')).toHaveValue('081234567890');
    await expect(page.locator('#user-no-rek-dana')).toHaveValue('DANA 081234567890');
    await page.locator('#user-no-rek-dana').fill('BCA 1234567890');
    await page.locator('#user-status').selectOption('non_aktif');
    await page.locator('#save-user').click();
    await expect(page.locator('#user-modal')).not.toBeVisible();
    await expect(row).toContainText('Non aktif');
    await expect(row).toContainText('BCA 1234567890');
    await page.getByRole('button', { name: 'Aktifkan mode gelap' }).click();
    await assertFitsScreen(page);
    await page.screenshot({ path: testInfo.outputPath('tukang-dark.png'), fullPage: true });
    await row.getByRole('button', { name: 'Hapus tukang' }).click();
    await page.getByRole('button', { name: 'Ya, hapus tukang' }).click();
    await expect(row).toHaveCount(0);
});

test('project proposal filters carry over to the inline PDF', async ({ page }) => {
    await login(page);
    await page.goto('/dashboard/proyek?rencana=1&tukang=Uji');
    const link = page.getByRole('link', { name: 'Cetak PDF' });
    await expect(link).toHaveAttribute('target', '_blank');
    const url = new URL(await link.getAttribute('href'));
    expect(url.searchParams.get('rencana')).toBe('1');
    expect(url.searchParams.get('tukang')).toBe('Uji');
    const response = await page.request.get(url.href);
    expect(response.headers()['content-type']).toContain('application/pdf');
    expect(response.headers()['content-disposition']).toContain('inline');
    expect((await response.body()).subarray(0, 5).toString()).toBe('%PDF-');
});

test('weekly payroll recap opens as a PDF', async ({ page }) => {
    await login(page);
    await page.goto('/gaji-tukang');
    const recap = page.getByRole('link', { name: 'Cetak rekap' });
    await expect(recap).toHaveAttribute('target', '_blank');
    const response = await page.request.get(await recap.getAttribute('href'));
    expect(response.status()).toBe(200);
    expect(response.headers()['content-type']).toContain('application/pdf');
    expect((await response.body()).subarray(0, 5).toString()).toBe('%PDF-');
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
    await page.locator('#user-jenis').selectOption({ label: 'Unit rumah' });
    await page.locator('#user-satuan').selectOption('M2');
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
    await expect(page.locator('#user-satuan')).toHaveValue('M2');
    await page.locator('#user-jenis').selectOption({ label: 'Non unit (Fasum)' });
    await page.locator('#user-satuan').selectOption('M');
    await page.locator('#user-nilai').fill('200000');
    await page.locator('#user-keterangan').fill('');
    await page.locator('#save-user').click();
    await expect(page.locator('#user-modal')).not.toBeVisible();
    await expect(row).toContainText('200.000');
    await expect(row.getByRole('cell', { name: 'M', exact: true })).toBeVisible();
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
        await expect(page.locator('#project-code')).toHaveValue('PRJ-20261223-…');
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
        const projectCode = `PRJ-20261223-${String(projectId).padStart(5, '0')}`;
        await expect(card.locator('.project-code')).toHaveText(projectCode);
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
        await projectSearch.fill(projectCode);
        await expect(card).toBeVisible();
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
        await expect(page.locator('#project-code')).toHaveValue(projectCode);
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
        await expect(page.locator('#progress-value strong')).toHaveText('Rp 0');
        await page.locator('#progress-percentage').fill('25');
        await expect(page.locator('#progress-value strong')).toHaveText('Rp 50.000');
        await page.locator('#progress-percentage').fill('100');
        await expect(page.locator('#progress-value strong')).toHaveText('Rp 200.000');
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
