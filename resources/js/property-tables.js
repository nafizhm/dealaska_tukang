export async function initializePropertyTable() {
    const { default: DataTable } = await import('datatables.net-dt');
    const element = document.getElementById('property-table');
    const lokasi = element.dataset.kind === 'lokasi';
    const modal = document.getElementById('property-modal');
    const error = document.getElementById('property-error');
    const text = DataTable.render.text();
    const number = value => value === null ? '-' : new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(value));
    const currency = value => value === null ? '-' : new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(value));
    const columns = [{ data: 'number', className: 'col-number', width: '32px', orderable: false }];
    if (lokasi) columns.push(
        { data: 'nama_kavling', render: text }, { data: 'nama_singkat', render: text },
        { data: 'alamat', className: 'address-cell', render: text }, { data: 'kavlings_count', render: number },
    );
    else columns.push(
        { data: 'kode_kavling', defaultContent: '-', render: text }, { data: 'lokasi_nama', render: text },
        { data: 'luas_tanah', render: number }, { data: 'luas_bangunan', render: number },
        { data: 'hrg_jual', className: 'currency-cell', render: currency }, { data: 'status', defaultContent: '-', render: text },
    );
    columns.push({ data: null, orderable: false, className: 'col-actions', render: () => '<button class="btn btn-secondary property-detail" type="button">Detail</button>' });
    DataTable.ext.errMode = 'none';
    const table = new DataTable(element, {
        serverSide: true, processing: true, autoWidth: false, order: [[1, 'asc']], searchDelay: 350,
        pageLength: 10, lengthMenu: [10, 25, 50, 100], columns,
        ajax: async (data, callback) => {
            const params = new URLSearchParams();
            const append = (key, value) => {
                if (value !== null && typeof value === 'object') Object.entries(value).forEach(([child, item]) => append(`${key}[${child}]`, item));
                else params.append(key, value ?? '');
            };
            Object.entries(data).forEach(([key, value]) => append(key, value));
            params.set('lokasi', document.getElementById('location-filter')?.value || '');
            try {
                const response = await fetch(`${element.dataset.source}?${params}`, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('Data gagal dimuat.');
                const result = await response.json();
                error.hidden = true;
                callback(result);
            } catch {
                error.hidden = false;
                callback({ draw: data.draw, recordsTotal: 0, recordsFiltered: 0, data: [] });
            }
        },
        language: {
            search: 'Cari', searchPlaceholder: lokasi ? 'Cari lokasi...' : 'Cari kode atau lokasi...',
            lengthMenu: '_MENU_ data per halaman', info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
            infoEmpty: 'Belum ada data', infoFiltered: '(dari _MAX_ data)', emptyTable: 'Belum ada data.',
            zeroRecords: 'Data tidak ditemukan.', processing: 'Memuat data...',
            paginate: { first: '«', previous: '‹', next: '›', last: '»' },
        },
    });
    document.getElementById('location-filter')?.addEventListener('change', () => table.ajax.reload());
    document.getElementById('property-retry').addEventListener('click', () => table.ajax.reload());
    document.getElementById('close-property').addEventListener('click', () => modal.close());
    modal.addEventListener('close', () => { document.body.style.overflow = ''; });
    const labels = { id: 'ID', nama_kavling: 'Nama lokasi', nama_singkat: 'Nama singkat', id_lokasi: 'ID lokasi', id_projek: 'ID proyek', no: 'Nomor', hrg_meter: 'Harga per meter', hrg_jual: 'Harga jual', stt_tampil: 'Status tampil (kode)', status: 'Status (kode)', status_ready: 'Status ready (kode)', urutan: 'Urutan', is_cluster: 'Cluster (kode)', reset_nomor: 'Reset nomor (kode)', tgl_jatuh_tempo: 'Tanggal jatuh tempo', stt_cicilan: 'Status cicilan (kode)' };
    element.addEventListener('click', async event => {
        const button = event.target.closest('.property-detail');
        if (!button) return;
        button.disabled = true;
        const row = table.row(button.closest('tr')).data();
        const content = document.getElementById('property-details');
        content.replaceChildren();
        document.getElementById('property-title').textContent = lokasi ? row.nama_kavling : `Kavling ${row.kode_kavling || row.id}`;
        try {
            const response = await fetch(`${element.dataset.detail}/${row.id}`, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Detail gagal dimuat. Silakan coba lagi.');
            const data = await response.json();
            for (const [key, value] of Object.entries(data)) {
                const term = document.createElement('dt');
                term.textContent = labels[key] || key.replaceAll('_', ' ').replace(/^./, letter => letter.toUpperCase());
                const description = document.createElement('dd');
                description.textContent = value === null || value === '' ? '-' : (['hrg_meter', 'hrg_jual', 'biaya_surat', 'peningkatan_mutu'].includes(key) ? currency(value) : String(value));
                content.append(term, description);
            }
        } catch (failure) {
            const message = document.createElement('p');
            message.textContent = failure.message;
            content.append(message);
        } finally { button.disabled = false; }
        modal.showModal();
        document.body.style.overflow = 'hidden';
    });
}
