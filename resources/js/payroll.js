import { numericValue } from './numeric-inputs';

const validDay = /^(?:M|R|I|S|A|L|PL|0\.5|(?:[01][0-9]|2[0-3]):[0-5][0-9])?$/;
const rupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
const daysFormat = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });

function normalizeDay(value) {
    const day = value.trim().toUpperCase();
    if (day === '½') return '0.5';
    if (day === 'H') return 'M';
    const time = day.match(/^(\d{1,2})[:.](\d{2})$/);
    return time ? time[1].padStart(2, '0') + ':' + time[2] : day;
}

function attendanceCount(day) {
    if (!validDay.test(day)) return 0;
    if (day === '0.5') return 0.5;
    return day === 'M' || day === 'R' || day.includes(':') ? 1 : 0;
}

export function initializePayroll() {
    const page = document.getElementById('tukang-payroll');
    const form = document.getElementById('payroll-form');
    if (!form) return;

    const status = document.getElementById('payroll-status');
    const saveButton = document.getElementById('payroll-save');
    const grandTotal = document.getElementById('payroll-grand-total');
    const fillButtons = [...form.querySelectorAll('[data-payroll-fill]')];
    const workers = [...form.querySelectorAll('[data-payroll-worker]')].map(row => ({
        row,
        days: [...row.querySelectorAll('.payroll-attendance')].sort((first, second) => Number(first.dataset.day) - Number(second.dataset.day)),
        bonus: row.querySelector('[data-payroll-bonus]'),
        attendance: row.querySelector('[data-payroll-days]'),
        total: row.querySelector('[data-payroll-total]'),
    }));
    let dirty = false;

    document.getElementById('payroll-print').addEventListener('click', event => {
        if (!dirty) return;
        event.preventDefault();
        status.textContent = 'Simpan perubahan absensi sebelum membuka PDF rekap.';
    });

    function updateTotals() {
        let total = 0;
        for (const worker of workers) {
            const attendance = worker.days.reduce((sum, input) => {
                const day = normalizeDay(input.value);
                input.setAttribute('aria-invalid', String(!validDay.test(day)));
                input.classList.toggle('is-present', attendanceCount(day) > 0);
                return sum + attendanceCount(day);
            }, 0);
            const wage = attendance * Number(worker.row.dataset.rate) + Number(numericValue(worker.bonus));
            worker.attendance.textContent = daysFormat.format(attendance);
            worker.total.textContent = 'Rp ' + rupiah.format(wage);
            total += wage;
        }
        grandTotal.textContent = 'Rp ' + rupiah.format(total);
        for (const button of fillButtons) {
            const allPresent = workers.every(worker => normalizeDay(worker.days[button.dataset.payrollFill].value) === 'M');
            button.textContent = allPresent ? 'Kosongkan' : 'Semua M';
            button.setAttribute('aria-pressed', String(allPresent));
        }
    }

    function markUnsaved() {
        dirty = true;
        status.textContent = 'Ada perubahan yang belum disimpan.';
        updateTotals();
    }

    form.addEventListener('input', markUnsaved);
    form.addEventListener('focusout', event => {
        if (!event.target.matches('.payroll-attendance')) return;
        event.target.value = normalizeDay(event.target.value);
    });
    for (const button of fillButtons) {
        button.addEventListener('click', () => {
            const value = button.getAttribute('aria-pressed') === 'true' ? '' : 'M';
            workers.forEach(worker => { worker.days[button.dataset.payrollFill].value = value; });
            markUnsaved();
        });
    }
    window.addEventListener('beforeunload', event => {
        if (!dirty) return;
        event.preventDefault();
        event.returnValue = '';
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        const invalidDay = form.querySelector('.payroll-attendance[aria-invalid=true]');
        if (invalidDay) {
            status.textContent = 'Periksa kode atau jam absensi yang ditandai.';
            invalidDay.focus();
            return;
        }

        const payload = {
            mulai: page.dataset.start,
            versi: Number(page.dataset.version),
            rows: workers.map(worker => ({
                id: Number(worker.row.dataset.payrollWorker),
                hari: worker.days.map(input => normalizeDay(input.value)),
                tambahan_gaji: Number(numericValue(worker.bonus)),
            })),
        };
        saveButton.disabled = true;
        form.inert = true;
        status.textContent = 'Menyimpan rekap pekan…';

        try {
            const response = await fetch(page.dataset.saveUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify(payload),
            });
            const result = await response.json();
            if (!response.ok) throw new Error(Object.values(result.errors ?? {}).flat()[0] || result.message || 'Rekap gagal disimpan.');
            dirty = false;
            location.reload();
        } catch (error) {
            status.textContent = error.message || 'Rekap gagal disimpan.';
            form.inert = false;
            saveButton.disabled = false;
        }
    });
    updateTotals();
}
