import { initializeNumericInputs, numericValue, setNumericValue } from './numeric-inputs';
import { initializeReceipt } from './receipt';
import {
    createIcons, ArrowUpRight, CalendarDays, ChartColumn, Check, ChevronRight, CircleCheck, CircleHelp,
    ClipboardList, Eye, EyeOff, Fingerprint, HardHat, House, Layers, LayoutDashboard, LockKeyhole, LogOut,
    Mail, Menu, Moon, NotebookPen, Package, Pencil, Plus, Settings, ShieldCheck, Sun, Trash2, TrendingUp,
    UserRoundPlus, UsersRound, Wallet, X,
} from 'lucide';

const icons = {
    ArrowUpRight, CalendarDays, ChartColumn, Check, ChevronRight, CircleCheck, CircleHelp, ClipboardList,
    Eye, EyeOff, Fingerprint, HardHat, House, Layers, LayoutDashboard, LockKeyhole, LogOut, Mail, Menu, Moon,
    NotebookPen, Package, Pencil, Plus, Settings, ShieldCheck, Sun, Trash2, TrendingUp, UserRoundPlus,
    UsersRound, Wallet, X,
};
const refreshIcons = () => createIcons({ icons });
refreshIcons();
initializeNumericInputs();
initializeReceipt();

const progressPercentage = document.getElementById('progress-percentage');
const progressValue = document.getElementById('progress-value');
if (progressPercentage && progressValue) {
    const projectValue = Number(progressValue.dataset.projectValue);
    const paidValue = Number(progressValue.dataset.paidCents) / 100;
    const rupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
    const updateProgressValue = () => {
        const percentage = numericValue(progressPercentage);
        progressValue.querySelector('strong').textContent = percentage === '' ? '—' : `Rp ${rupiah.format(Math.max(0, projectValue * Number(percentage) / 100 - paidValue))}`;
    };
    progressPercentage.addEventListener('input', updateProgressValue);
    updateProgressValue();
}

for (const [dialogId, buttonId] of [
    ['kasbon-request-modal', 'open-kasbon-request'],
    ['kasbon-entry-modal', 'open-kasbon-entry'],
    ['payment-entry', 'open-payment-entry'],
    ['progress-entry-modal', 'open-progress-entry'],
]) {
    const dialog = document.getElementById(dialogId);
    if (!dialog) continue;
    document.getElementById(buttonId)?.addEventListener('click', () => dialog.showModal());
    if (dialog.hasAttribute('data-reopen')) dialog.showModal();
}

document.querySelectorAll('[data-kasbon-delete]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!window.confirm('Hapus transaksi kasbon ini beserta lampirannya?')) event.preventDefault();
    });
});

document.querySelectorAll('[data-progress-photo-dialog]').forEach(button => {
    button.addEventListener('click', () => {
        document.getElementById(button.dataset.progressPhotoDialog)?.showModal();
    });
});

function setLoading(button, loading, label = 'Menyimpan...') {
    if (!button) return;
    button.disabled = loading;
    button.classList.toggle('is-loading', loading);
    button.setAttribute('aria-busy', String(loading));
    const spinner = button.querySelector('.spinner');
    if (spinner) spinner.hidden = !loading;
    const text = button.querySelector('[data-button-label]');
    if (text) {
        if (loading) text.dataset.original = text.textContent;
        text.textContent = loading ? label : (text.dataset.original ?? text.textContent);
    }
}

document.querySelectorAll('[data-loading-form]').forEach(form => {
    form.addEventListener('submit', event => {
        if (form.hasAttribute('data-confirm-logout')) {
            event.preventDefault();
            form.closest('[popover]')?.hidePopover();
            showLogoutConfirmation(form);
            return;
        }
        setLoading(form.querySelector('[type=submit]'), true, 'Memproses...');
    });
});
let logoutPromptOpen = false;
async function showLogoutConfirmation(form) {
    if (logoutPromptOpen) return;
    logoutPromptOpen = true;
    try {
        const { default: Swal } = await import('sweetalert2');
        const result = await Swal.fire({
            title: 'Keluar dari aplikasi?',
            text: 'Anda dapat masuk kembali kapan saja.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, keluar',
            cancelButtonText: 'Batal',
            reverseButtons: true,
            focusCancel: true,
            customClass: { popup: 'logout-dialog', confirmButton: 'logout-confirm', cancelButton: 'logout-cancel' },
            confirmButtonColor: '#176457',
            cancelButtonColor: '#24558a',
        });
        if (result.isConfirmed) {
            setLoading(form.querySelector('[type=submit]'), true, 'Memproses...');
            HTMLFormElement.prototype.submit.call(form);
        }
    } finally { logoutPromptOpen = false; }
}

const themeToggle = document.getElementById('theme-toggle');
const mandorTheme = document.querySelector('[data-mandor-theme]');
function updateThemeButton() {
    if (!themeToggle) return;
    const dark = document.documentElement.dataset.theme === 'dark';
    const label = dark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap';
    themeToggle.setAttribute('aria-label', label);
    themeToggle.setAttribute('title', label);
    themeToggle.setAttribute('aria-pressed', String(dark));
    themeToggle.innerHTML = `<i data-lucide="${dark ? 'sun' : 'moon'}" aria-hidden="true"></i>`;
    if (mandorTheme) {
        mandorTheme.innerHTML = `<i data-lucide="${dark ? 'sun' : 'moon'}" aria-hidden="true"></i><span>${label}</span>`;
        mandorTheme.setAttribute('aria-pressed', String(dark));
    }
    refreshIcons();
}
updateThemeButton();
function toggleTheme() {
    const theme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = theme;
    try { localStorage.setItem('dealaska-theme', theme); } catch {}
    updateThemeButton();
}
themeToggle?.addEventListener('click', toggleTheme);
mandorTheme?.addEventListener('click', toggleTheme);

window.addEventListener('pageshow', () => {
    document.querySelectorAll('[data-loading-form] [type=submit]').forEach(button => setLoading(button, false));
});

document.querySelectorAll('[data-password-toggle]').forEach(button => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        button.setAttribute('aria-pressed', String(visible));
        button.innerHTML = `<i data-lucide="${visible ? 'eye-off' : 'eye'}" aria-hidden="true"></i>`;
        refreshIcons();
    });
});

const sidebar = document.getElementById('sidebar');
const menuToggle = document.querySelector('.menu-toggle');
const backdrop = document.querySelector('.sidebar-backdrop');
const mobileNavigation = window.matchMedia('(max-width: 800px)');
function setMenu(open) {
    if (!sidebar) return;
    document.body.classList.toggle('sidebar-open', open);
    document.body.style.overflow = open ? 'hidden' : '';
    backdrop.hidden = !open;
    menuToggle.setAttribute('aria-expanded', String(open));
    sidebar.inert = mobileNavigation.matches && !open;
    document.querySelector('.app-main').inert = open;
    if (open) sidebar.querySelector('.sidebar-close').focus();
    else if (mobileNavigation.matches) menuToggle.focus();
}
if (sidebar) {
    sidebar.inert = mobileNavigation.matches;
    document.querySelectorAll('[data-menu-toggle]').forEach(button => button.addEventListener('click', () => setMenu(!document.body.classList.contains('sidebar-open'))));
    document.addEventListener('keydown', event => {
        if (!document.body.classList.contains('sidebar-open')) return;
        if (event.key === 'Escape') setMenu(false);
        if (event.key === 'Tab') {
            const focusable = [...sidebar.querySelectorAll('a, button')];
            const first = focusable[0];
            const last = focusable.at(-1);
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
    });
    mobileNavigation.addEventListener('change', () => setMenu(false));
}

const tableElement = document.getElementById('users-table');
if (tableElement) initializeUsers();

async function initializeUsers() {
    const [{ default: DataTable }, { default: Swal }] = await Promise.all([
        import('datatables.net-dt'),
        import('sweetalert2'),
    ]);
    const baseUrl = tableElement.dataset.baseUrl;
    const isTukang = tableElement.dataset.entity === 'tukang';
    const isPekerjaan = tableElement.dataset.entity === 'jenis-pekerjaan';
    const entityLabel = isPekerjaan ? 'jenis pekerjaan' : (isTukang ? 'tukang' : 'pengguna');
    const modal = document.getElementById('user-modal');
    const form = document.getElementById('user-form');
    const saveButton = document.getElementById('save-user');
    const generalError = document.getElementById('form-error');
    const tableError = document.getElementById('table-error');
    let editingId = null;
    let saving = false;
    let loadingUser = false;
    const dailyWageField = isTukang ? document.getElementById('daily-wage-field') : null;
    const dailyWageInput = isTukang ? form.elements.gaji_per_hari : null;
    const updateDailyWageVisibility = () => {
        if (!dailyWageField) return;
        const visible = form.elements.jenis.value === 'harian';
        dailyWageField.hidden = !visible;
        dailyWageInput.required = visible;
        if (!visible) dailyWageInput.value = '0';
    };

    const escapeHtml = value => {
        const element = document.createElement('span');
        element.textContent = String(value ?? '');
        return element.innerHTML;
    };
    const request = async (url, options = {}) => {
        const response = await fetch(url, {
            credentials: 'same-origin',
            ...options,
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                ...options.headers,
            },
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            let message = 'Permintaan gagal diproses. Silakan coba lagi.';
            if (response.status === 401 || response.status === 419) message = 'Sesi Anda telah berakhir. Muat ulang halaman lalu masuk kembali.';
            else if (response.status === 403) message = 'Anda tidak memiliki akses untuk tindakan ini.';
            else if (response.status < 500) message = data.message || message;
            throw { message, errors: data.errors, status: response.status };
        }
        return data;
    };
    const toast = message => Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: message, showConfirmButton: false, timer: 3500, timerProgressBar: true });

    DataTable.ext.errMode = 'none';
    const table = new DataTable(tableElement, {
        serverSide: true,
        processing: true,
        autoWidth: false,
        searchDelay: 350,
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        order: [[isPekerjaan ? 1 : (isTukang ? 6 : 4), isPekerjaan ? 'asc' : 'desc']],
        ajax: async (data, callback) => {
            const params = new URLSearchParams();
            const append = (key, value) => {
                if (value !== null && typeof value === 'object') Object.entries(value).forEach(([child, item]) => append(`${key}[${child}]`, item));
                else params.append(key, value ?? '');
            };
            Object.entries(data).forEach(([key, value]) => append(key, value));
            try {
                const result = await request(`${tableElement.dataset.source}?${params}`);
                tableError.hidden = true;
                callback(result);
            } catch {
                tableError.hidden = false;
                callback({ draw: data.draw, recordsTotal: 0, recordsFiltered: 0, data: [] });
            }
        },
        columns: isPekerjaan ? [
            { data: 'number', orderable: false, searchable: false, className: 'col-number', width: '32px' },
            { data: 'name', render: DataTable.render.text() },
            { data: 'jenis', render: (data, type) => {
                const label = data === 'unit' ? 'Unit rumah' : 'Non unit (Fasum)';
                return type === 'display' ? `<span class="role-badge job-type-${data === 'unit' ? 'unit' : 'non-unit'}">${label}</span>` : label;
            } },
            { data: 'satuan', defaultContent: '—', render: DataTable.render.text() },
            { data: 'nilai_borongan', className: 'currency-cell', render: (data, type) => type === 'display' ? new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(Number(data)) : data },
            { data: 'keterangan', defaultContent: '', className: 'address-cell', render: DataTable.render.text() },
            { data: null, orderable: false, searchable: false, className: 'col-actions', render: () => '<div class="row-actions"><button type="button" class="row-action" data-action="edit" aria-label="Edit jenis pekerjaan"><i data-lucide="pencil"></i></button><button type="button" class="row-action delete" data-action="delete" aria-label="Hapus jenis pekerjaan"><i data-lucide="trash-2"></i></button></div>' },
        ] : isTukang ? [
            { data: 'number', orderable: false, searchable: false, className: 'col-number', width: '32px' },
            { data: 'name', render: DataTable.render.text() },
            { data: 'phone', defaultContent: '', render: DataTable.render.text() },
            { data: 'no_rek_dana', defaultContent: '', render: DataTable.render.text() },
            { data: 'address', defaultContent: '', className: 'address-cell', render: DataTable.render.text() },
            { data: 'jenis', render: (data, type) => {
                const isBorongan = data === 'borongan';
                const label = isBorongan ? 'Borongan' : 'Harian';
                return type === 'display' ? `<span class="role-badge job-type-${isBorongan ? 'non-unit' : 'unit'}">${label}</span>` : label;
            } },
            { data: 'status', render: (data, type) => type === 'display' ? `<span class="role-badge ${data === 'aktif' ? '' : 'inactive'}">${data === 'aktif' ? 'Aktif' : 'Non aktif'}</span>` : data },
            { data: null, orderable: false, searchable: false, className: 'col-actions', render: () => '<div class="row-actions"><button type="button" class="row-action" data-action="edit" aria-label="Edit tukang"><i data-lucide="pencil"></i></button><button type="button" class="row-action delete" data-action="delete" aria-label="Hapus tukang"><i data-lucide="trash-2"></i></button></div>' },
        ] : [
            { data: 'number', orderable: false, searchable: false, className: 'col-number', width: '32px' },
            { data: 'name', render: (data, type, row) => type === 'display' ? `<span class="user-name">${escapeHtml(data)}${row.is_self ? '<span class="self-tag">Anda</span>' : ''}</span>` : data },
            { data: 'email', className: 'email-cell', render: DataTable.render.text() },
            { data: 'role', render: (data, type) => type === 'display' ? `<span class="role-badge ${data === 'admin' ? 'admin' : ''}">${data === 'admin' ? 'Administrator' : (data === 'mandor' ? 'Mandor' : 'Pengguna')}</span>` : data },
            { data: 'joined', className: 'col-joined', render: DataTable.render.text() },
            { data: null, orderable: false, searchable: false, className: 'col-actions', render: (_data, type, row) => type === 'display' ? `<div class="row-actions"><button type="button" class="row-action" data-action="edit" aria-label="Edit pengguna" title="Edit pengguna"><i data-lucide="pencil" aria-hidden="true"></i></button>${row.is_self ? '' : '<button type="button" class="row-action delete" data-action="delete" aria-label="Hapus pengguna" title="Hapus pengguna"><i data-lucide="trash-2" aria-hidden="true"></i></button>'}</div>` : '' },
        ],
        language: {
            search: 'Cari', searchPlaceholder: isPekerjaan ? 'Cari nama pekerjaan...' : (isTukang ? 'Cari nama, no telp, no rek / Dana...' : 'Cari nama atau email...'),
            lengthMenu: `_MENU_ ${entityLabel} per halaman`,
            info: `Menampilkan _START_ - _END_ dari _TOTAL_ ${entityLabel}`, infoEmpty: `Belum ada ${entityLabel}`,
            infoFiltered: `(disaring dari _MAX_ ${entityLabel})`, emptyTable: `Belum ada ${entityLabel}.`,
            zeroRecords: 'Data tidak ditemukan.', processing: 'Memuat data...',
            paginate: { first: '«', previous: '‹', next: '›', last: '»' },
            aria: { paginate: { first: 'Halaman pertama', previous: 'Halaman sebelumnya', next: 'Halaman berikutnya', last: 'Halaman terakhir' } },
        },
        drawCallback: refreshIcons,
    });
    document.getElementById('retry-table').addEventListener('click', () => table.ajax.reload());

    function clearErrors() {
        generalError.hidden = true;
        generalError.textContent = '';
        form.querySelectorAll('[data-error]').forEach(element => { element.textContent = ''; });
        form.querySelectorAll('[aria-invalid]').forEach(element => element.removeAttribute('aria-invalid'));
    }
    function showForm(user = null, isSelf = false) {
        editingId = user?.id ?? null;
        form.reset();
        clearErrors();
        document.getElementById('modal-title').textContent = user ? 'Edit pengguna' : 'Tambah pengguna';
        document.getElementById('modal-description').textContent = user ? 'Perbarui informasi dan akses pengguna.' : 'Berikan akses ruang kerja kepada anggota tim Anda.';
        form.elements.name.value = user?.name ?? '';
        if (isPekerjaan) {
            form.elements.jenis.value = user?.jenis ?? 'non_unit';
            form.elements.satuan.value = user ? (user.satuan ?? '') : 'Unit';
            setNumericValue(form.elements.nilai_borongan, user?.nilai_borongan ?? '0');
            form.elements.keterangan.value = user?.keterangan ?? '';
        } else if (isTukang) {
            for (const field of ['phone', 'no_rek_dana', 'address', 'status']) form.elements[field].value = user?.[field] ?? (field === 'status' ? 'aktif' : '');
            form.elements.jenis.value = user?.jenis ?? 'harian';
            setNumericValue(form.elements.gaji_per_hari, user?.gaji_per_hari ?? '0');
            updateDailyWageVisibility();
        } else {
        form.elements.email.value = user?.email ?? '';
        form.elements.username.value = user?.username ?? '';
        form.elements.role.value = user?.role ?? 'user';
        form.elements.role.disabled = isSelf;
        form.elements.password.required = !user;
        document.getElementById('edit-password-hint').hidden = !user;
        document.querySelector('[data-password-required]').hidden = !!user;
        }
        saveButton.querySelector('[data-button-label]').textContent = user ? 'Simpan perubahan' : 'Simpan pengguna';
        if (isTukang || isPekerjaan) {
            document.getElementById('modal-title').textContent = `${user ? 'Edit' : 'Tambah'} ${entityLabel}`;
            document.getElementById('modal-description').textContent = '';
            saveButton.querySelector('[data-button-label]').textContent = user ? 'Simpan perubahan' : `Simpan ${entityLabel}`;
        }
        modal.showModal();
        document.body.style.overflow = 'hidden';
        form.elements.name.focus();
    }
    function closeModal() {
        if (saving) return;
        modal.close();
    }
    modal.addEventListener('close', () => {
        document.body.style.overflow = '';
        form.reset();
    });
    modal.addEventListener('cancel', event => { if (saving) event.preventDefault(); });
    modal.addEventListener('click', event => {
        const bounds = modal.getBoundingClientRect();
        if (event.target === modal && (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom)) closeModal();
    });
    document.querySelectorAll('[data-close-modal]').forEach(button => button.addEventListener('click', closeModal));
    document.getElementById('add-user').addEventListener('click', () => showForm());
    if (isTukang) form.elements.jenis.addEventListener('change', updateDailyWageVisibility);

    tableElement.addEventListener('click', async event => {
        const button = event.target.closest('[data-action]');
        if (!button || loadingUser) return;
        const user = table.row(button.closest('tr')).data();
        if (button.dataset.action === 'edit') {
            loadingUser = true;
            button.disabled = true;
            try { showForm(await request(`${baseUrl}/${user.id}`), user.is_self); }
            catch (error) { await Swal.fire({ icon: 'error', title: 'Gagal membuka data', text: error.message || 'Periksa koneksi Anda, lalu coba lagi.', confirmButtonColor: '#176457' }); }
            finally { loadingUser = false; button.disabled = false; }
        } else {
            const result = await Swal.fire({
                icon: 'warning', title: `Hapus ${entityLabel}?`, text: `Data ${user.name} akan dihapus. Tindakan ini tidak dapat dibatalkan.`,
                showCancelButton: true, confirmButtonText: `Ya, hapus ${entityLabel}`, cancelButtonText: 'Batal',
                confirmButtonColor: '#a12e40', cancelButtonColor: '#24558a', reverseButtons: true, focusCancel: true,
                showLoaderOnConfirm: true, allowOutsideClick: () => !Swal.isLoading(), allowEscapeKey: () => !Swal.isLoading(),
                preConfirm: async () => {
                    try { return await request(`${baseUrl}/${user.id}`, { method: 'DELETE' }); }
                    catch (error) { Swal.showValidationMessage(escapeHtml(error.message || 'Periksa koneksi Anda, lalu coba lagi.')); return false; }
                },
            });
            if (result.isConfirmed) { table.ajax.reload(null, false); toast(result.value.message); }
        }
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (saving) return;
        clearErrors();
        const payload = Object.fromEntries(new FormData(form));
        if (!isTukang && !isPekerjaan) payload.role = form.elements.role.value;
        const disabledFields = [...form.querySelectorAll('input, select, textarea')].map(field => [field, field.disabled]);
        disabledFields.forEach(([field]) => { field.disabled = true; });
        saving = true;
        modal.classList.add('modal-busy');
        setLoading(saveButton, true);
        let success = null;
        try {
            success = await request(editingId ? `${baseUrl}/${editingId}` : baseUrl, {
                method: editingId ? 'PUT' : 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload),
            });
        } catch (error) {
            if (error.errors) {
                for (const [field, messages] of Object.entries(error.errors)) {
                    const errorElement = form.querySelector(`[data-error="${field}"]`);
                    if (errorElement) errorElement.textContent = messages[0];
                    form.elements[field]?.setAttribute('aria-invalid', 'true');
                }
            } else {
                generalError.textContent = error.message || 'Koneksi terputus. Periksa jaringan Anda, lalu coba lagi.';
                generalError.hidden = false;
            }
        } finally {
            saving = false;
            modal.classList.remove('modal-busy');
            setLoading(saveButton, false);
            disabledFields.forEach(([field, disabled]) => { field.disabled = disabled; });
        }
        if (success) {
            closeModal();
            table.ajax.reload(null, !editingId);
            toast(success.message);
        } else {
            const firstError = form.querySelector('[aria-invalid=true]');
            if (firstError) firstError.focus();
            else generalError.focus();
        }
    });
}

if (document.getElementById('property-table')) import('./property-tables').then(module => module.initializePropertyTable());

if (document.getElementById('proyek-page')) import('./projects').then(module => module.initializeProjects());
if (document.querySelector('[data-dashboard-detail]')) import('./dashboard').then(module => module.initializeDashboard());
if (document.getElementById('tukang-payroll')) import('./payroll').then(module => module.initializePayroll());

const progressPhotos = document.getElementById('progress-photos');
if (progressPhotos) {
    const uploadForm = document.getElementById('progress-entry-form');
    const uploadStatus = document.getElementById('progress-photo-status');
    const paths = document.getElementById('progress-photo-paths');
    const submit = uploadForm.querySelector('[type=submit]');
    let uploading = false;
    progressPhotos.addEventListener('change', async () => {
        const files = [...progressPhotos.files];
        progressPhotos.value = '';
        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!files.length || uploading) return;
        if (files.length + paths.childElementCount > 10) {
            uploadStatus.textContent = 'Maksimal 10 foto per laporan.';
            return;
        }
        uploading = progressPhotos.disabled = submit.disabled = true;
        uploadStatus.textContent = 'Mengunggah foto…';
        const failed = [];
        for (const file of files) {
            const body = new FormData();
            body.append('photo', file);
            try {
                if ((file.type && !allowedTypes.includes(file.type)) || file.size > 5 * 1024 * 1024) {
                    throw new Error('Gunakan JPG, PNG atau WebP, maksimal 5 MB.');
                }
                const response = await fetch(uploadForm.dataset.photoUpload, { method: 'POST', body, headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' } });
                const result = await response.json().catch(() => ({}));
                if (!response.ok || !result.path) throw new Error('Unggahan gagal. Pilih ulang foto untuk mencoba lagi.');
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'photo_paths[]';
                input.value = result.path;
                paths.append(input);
                const picture = document.createElement('img');
                const url = URL.createObjectURL(file);
                picture.addEventListener('load', () => URL.revokeObjectURL(url), { once: true });
                picture.src = url;
                picture.alt = file.name;
                document.getElementById('progress-photo-preview').append(picture);
            } catch (error) {
                failed.push(`${file.name}: ${error.message}`);
            }
        }
        uploading = progressPhotos.disabled = submit.disabled = false;
        uploadStatus.textContent = [`${paths.childElementCount} foto berhasil diunggah.`, ...failed].join(' ');
    });
    uploadForm.addEventListener('submit', event => {
        if (!uploading) return;
        event.preventDefault();
        event.stopImmediatePropagation();
    }, { capture: true });
}
