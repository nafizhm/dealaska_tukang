import { setNumericValue } from './numeric-inputs';

export async function initializeProjects() {
    const { default: Swal } = await import('sweetalert2');
    const root = document.getElementById('proyek-page');
    const base = root.dataset.base;
    const progressBase = root.dataset.progressBase;
    const archived = root.dataset.archive === '1';
    const modal = document.getElementById('project-modal');
    const form = document.getElementById('project-form');
    const save = document.getElementById('save-project');
    const errorBox = document.getElementById('project-form-error');
    const listError = document.getElementById('project-list-error');
    const searchInput = document.getElementById('project-search');
    const jobFilter = document.getElementById('project-job-filter');

    function filterProjects() {
        if (!searchInput) return;
        const query = searchInput.value.trim().toLocaleLowerCase('id');
        const selectedJob = jobFilter.value;
        const cards = [...document.querySelectorAll('#project-list [data-project-id]')];
        let visible = 0;
        cards.forEach(card => {
            card.hidden = (selectedJob !== '' && card.dataset.projectJob !== selectedJob)
                || !card.dataset.projectSearch.toLocaleLowerCase('id').includes(query);
            if (!card.hidden) visible++;
        });
        document.getElementById('project-filter-count').textContent = `Menampilkan ${visible} dari ${cards.length} proyek`;
        document.getElementById('project-search-empty').hidden = !cards.length || visible > 0;
    }

    searchInput?.addEventListener('input', filterProjects);
    jobFilter?.addEventListener('change', filterProjects);
    filterProjects();
    const unitFields = document.getElementById('project-unit-fields');
    const locationInput = form.elements.lokasi_id;
    const lotInput = form.elements.kavling_id;
    const lots = JSON.parse(document.getElementById('project-lots-data').textContent);

    function updateLots(selectedId = '') {
        const available = lots.filter(lot => String(lot.id_lokasi) === locationInput.value);
        const placeholder = !locationInput.value ? 'Pilih lokasi terlebih dahulu' : (available.length ? 'Pilih kavling' : 'Belum ada kavling di lokasi ini');
        lotInput.replaceChildren(new Option(placeholder, ''));
        available.forEach(lot => lotInput.add(new Option(lot.kode_kavling || [lot.blok, lot.no].filter(Boolean).join(' / ') || `Kavling ${lot.id}`, String(lot.id))));
        lotInput.value = String(selectedId ?? '');
        lotInput.disabled = unitFields.hidden || !locationInput.value;
    }

    function updateUnitFields(selectedLot = '') {
        const isUnit = form.elements.jenis_pekerjaan_id.selectedOptions[0]?.dataset.jenis === 'unit';
        unitFields.hidden = !isUnit;
        locationInput.disabled = !isUnit;
        locationInput.required = isUnit;
        lotInput.required = isUnit;
        if (!isUnit) locationInput.value = '';
        updateLots(isUnit ? selectedLot : '');
    }

    locationInput.addEventListener('change', () => updateLots());
    let editingId = null;
    let busy = false;
    let archiveTable;
    const request = async (url, options = {}) => {
        const response = await fetch(url, { ...options, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, ...options.headers } });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw { errors: data.errors, message: response.status === 401 || response.status === 419 ? 'Sesi berakhir. Muat ulang halaman dan masuk kembali.' : (response.status >= 500 ? 'Permintaan gagal. Silakan coba lagi.' : data.message) };
        return data;
    };
    const alertError = error => Swal.fire({ icon: 'error', title: 'Gagal memproses', text: error.message || 'Periksa koneksi Anda.', confirmButtonColor: '#176457' });
    const notify = message => Swal.fire({ toast: true, icon: 'success', position: 'top-end', title: message, showConfirmButton: false, timer: 3000 });
    async function refresh() {
        if (archiveTable) { archiveTable.ajax.reload(null, false); return; }
        try {
            const response = await fetch(base, { headers: { Accept: 'text/html' } });
            if (!response.ok) throw new Error();
            const parsed = new DOMParser().parseFromString(await response.text(), 'text/html');
            const list = parsed.getElementById('project-list');
            if (!list) throw new Error();
            document.getElementById('project-list').replaceChildren(...list.childNodes);
            filterProjects();
            listError.hidden = true;
        } catch { listError.hidden = false; }
    }
    document.getElementById('reload-projects').addEventListener('click', refresh);
    if (archived) {
        const { default: DataTable } = await import('datatables.net-dt');
        const element = document.getElementById('project-archive');
        DataTable.ext.errMode = 'none';
        archiveTable = new DataTable(element, {
            serverSide: true, processing: true, autoWidth: false, order: [[2, 'desc']], searchDelay: 350,
            pageLength: 10, lengthMenu: [10, 25, 50, 100],
            ajax: async (data, callback) => {
                const params = new URLSearchParams();
                const append = (key, value) => {
                    if (value !== null && typeof value === 'object') Object.entries(value).forEach(([child, item]) => append(`${key}[${child}]`, item));
                    else params.append(key, value ?? '');
                };
                Object.entries(data).forEach(([key, value]) => append(key, value));
                try { const result = await request(`${element.dataset.source}?${params}`); listError.hidden = true; callback(result); }
                catch { listError.hidden = false; callback({ draw: data.draw, recordsTotal: 0, recordsFiltered: 0, data: [] }); }
            },
            columns: [
                { data: 'number', className: 'col-number', width: '32px', orderable: false },
                { data: 'kode_proyek', render: DataTable.render.text() },
                { data: 'tgl_mulai', render: DataTable.render.text() },
                { data: 'pekerjaan', render: DataTable.render.text(), orderable: false },
                { data: 'tukang', render: DataTable.render.text(), orderable: false },
                { data: 'nilai_proyek', className: 'currency-cell', render: value => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(value)) },
                { data: 'pembayaran_persen', render: value => `${Number(value)}%` },
                { data: 'pengerjaan_persen', render: value => `${Number(value)}%` },
                { data: null, orderable: false, className: 'col-actions', render: (_value, _type, row) => `<div class="row-actions"><a class="btn btn-secondary" href="${base}/${Number(row.id)}/detail">Detail / Pembayaran</a><a class="btn btn-secondary" href="${progressBase}/${Number(row.id)}">Progres & riwayat</a><button type="button" class="btn btn-edit" data-project-edit="${Number(row.id)}">Edit</button><button type="button" class="btn btn-danger" data-project-delete="${Number(row.id)}">Hapus</button></div>` },
            ],
            language: { search: 'Cari', searchPlaceholder: 'Cari kode, pekerjaan atau tukang...', lengthMenu: '_MENU_ proyek per halaman', info: 'Menampilkan _START_ - _END_ dari _TOTAL_ proyek', infoEmpty: 'Belum ada arsip', infoFiltered: '(dari _MAX_ proyek)', emptyTable: 'Belum ada proyek di arsip.', zeroRecords: 'Proyek tidak ditemukan.', processing: 'Memuat data...', paginate: { first: '«', previous: '‹', next: '›', last: '»' } },
        });
    }
    function showForm(project = null) {
        form.reset();
        clearErrors();
        editingId = project?.id ?? null;
        document.getElementById('project-code').value = project?.kode_proyek ?? '';
        updateProjectCode();
        document.getElementById('project-modal-title').textContent = project ? 'Edit proyek' : 'Tambah proyek';
        const paymentFields = document.getElementById('project-payment-fields');
        paymentFields.hidden = !project;
        paymentFields.open = false;
        if (project) {
            form.elements.tgl_mulai.value = project.tgl_mulai;
            form.elements.jenis_pekerjaan_id.value = project.jenis_pekerjaan_id;
            form.elements.tukang_id.value = project.tukang_id;
            form.elements.tukang_lain.value = project.tukang_lain ?? '';
            setNumericValue(form.elements.nilai_proyek, project.nilai_proyek);
            setNumericValue(form.elements.pembayaran_persen, project.pembayaran_persen);
        }
        locationInput.value = project?.lokasi_id ?? '';
        updateUnitFields(project?.kavling_id);
        modal.showModal();
        document.body.style.overflow = 'hidden';
        form.elements.tgl_mulai.focus();
    }
    document.getElementById('add-project')?.addEventListener('click', () => showForm());
    form.elements.tgl_mulai.addEventListener('input', updateProjectCode);
    function updateProjectCode() {
        if (editingId) return;
        const date = form.elements.tgl_mulai.value;
        document.getElementById('project-code').value = /^\d{4}-\d{2}-\d{2}$/.test(date) ? `PRJ-${date.replaceAll('-', '')}-…` : '';
    }
    form.elements.jenis_pekerjaan_id.addEventListener('change', event => {
        setNumericValue(form.elements.nilai_proyek, event.target.selectedOptions[0]?.dataset.value ?? '');
        locationInput.value = '';
        updateUnitFields();
    });
    document.querySelectorAll('[data-project-close]').forEach(button => button.addEventListener('click', () => { if (!busy) modal.close(); }));
    modal.addEventListener('cancel', event => { if (busy) event.preventDefault(); });
    modal.addEventListener('close', () => { document.body.style.overflow = ''; });
    function clearErrors() {
        errorBox.hidden = true;
        form.querySelectorAll('[data-project-error]').forEach(element => { element.textContent = ''; });
        form.querySelectorAll('[aria-invalid]').forEach(element => element.removeAttribute('aria-invalid'));
    }
    root.addEventListener('click', async event => {
        const button = event.target.closest('[data-project-edit], [data-project-delete]');
        if (!button || button.disabled) return;
        button.disabled = true;
        try {
            if (button.dataset.projectEdit) showForm(await request(`${base}/${button.dataset.projectEdit}`));
            else {
                const result = await Swal.fire({ icon: 'warning', title: 'Hapus proyek?', text: 'Data proyek akan dihapus permanen.', showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal', reverseButtons: true, focusCancel: true, showLoaderOnConfirm: true, confirmButtonColor: '#a12e40', cancelButtonColor: '#24558a', allowOutsideClick: () => !Swal.isLoading(), allowEscapeKey: () => !Swal.isLoading(), preConfirm: async () => {
                    try { return await request(`${base}/${button.dataset.projectDelete}`, { method: 'DELETE' }); }
                    catch (failure) { Swal.showValidationMessage('Proyek gagal dihapus. Silakan coba lagi.'); return false; }
                } });
                if (result.isConfirmed) { await refresh(); notify(result.value.message); }
            }
        } catch (failure) { alertError(failure); }
        finally { button.disabled = false; }
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy) return;
        clearErrors();
        const data = Object.fromEntries(new FormData(form));
        if (!editingId) delete data.pembayaran_persen;
        busy = true;
        save.disabled = true;
        save.querySelector('.spinner').hidden = false;
        save.setAttribute('aria-busy', 'true');
        const fields = [...form.querySelectorAll('input, select')].map(field => [field, field.disabled]);
        fields.forEach(([field]) => { field.disabled = true; });
        let result;
        try { result = await request(editingId ? `${base}/${editingId}` : base, { method: editingId ? 'PUT' : 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) }); }
        catch (failure) {
            if (failure.errors) {
                for (const [name, errors] of Object.entries(failure.errors)) {
                    const element = form.querySelector(`[data-project-error="${name}"]`);
                    if (element) element.textContent = errors[0];
                    form.elements[name]?.setAttribute('aria-invalid', 'true');
                }
                if (failure.errors.pembayaran_persen) document.getElementById('project-payment-fields').open = true;
            } else { errorBox.hidden = false; errorBox.textContent = failure.message || 'Periksa koneksi Anda.'; }
        } finally {
            busy = false;
            save.disabled = false;
            save.querySelector('.spinner').hidden = true;
            save.setAttribute('aria-busy', 'false');
            fields.forEach(([field, disabled]) => { field.disabled = disabled; });
        }
        if (result) { modal.close(); await refresh(); notify(result.message); }
        else (form.querySelector('[aria-invalid=true]') || errorBox).focus();
    });
}
