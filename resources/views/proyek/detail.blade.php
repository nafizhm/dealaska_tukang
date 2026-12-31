@extends('layouts.app')
@section('title', 'Detail pembayaran proyek')
@section('content')
@php
    $rupiah = fn (int $cents): string => 'Rp '.number_format($cents / 100, 2, ',', '.');
    $paymentErrors = $errors->any() && (string) old('proyek_id') === (string) $project->id && in_array(old('jenis'), ['pembayaran', 'retensi'], true);
    $progressErrors = (string) old('from_project_detail') === '1';
@endphp
<div class="payment-detail">
<div class="page-heading">
    <h1>Detail proyek<span class="heading-dot">.</span></h1>
    <div class="project-toolbar">
        <a class="btn btn-secondary" href="{{ route((float) $project->pengerjaan_persen >= 100 && (float) $project->pembayaran_persen >= 100 ? 'proyek.archive' : 'proyek.index') }}">Daftar proyek</a>
        <button type="button" class="btn btn-secondary" id="open-progress-entry" aria-haspopup="dialog">Progres</button>
        <button type="button" class="btn btn-secondary" id="open-kasbon-request" aria-haspopup="dialog">Ajukan kasbon</button>
        @if($editing)
            <a class="btn btn-primary" href="{{ route('proyek.detail', [$project, 'week' => $weekEnd->toDateString(), 'tambah' => 1]) }}" aria-haspopup="dialog">Tambah pembayaran</a>
        @else
            <button type="button" class="btn btn-primary" id="open-payment-entry" aria-haspopup="dialog">Tambah pembayaran</button>
        @endif
    </div>
</div>
<section class="project-card payment-project-heading"><div><h2>{{ $project->jenisPekerjaan->name }}</h2><p class="project-worker">{{ $project->displayTukangName() }}</p><p>{{ $project->lokasi?->nama_kavling }} {{ $project->kavling?->kode_kavling }}</p></div><div class="payment-project-status"><p class="field-hint">Mulai {{ $project->tgl_mulai->format('d/m/Y') }}</p><strong>Pengerjaan {{ (float) $project->pengerjaan_persen }}%</strong></div></section>
@if(session('status'))<div class="inline-alert success" role="status">{{ session('status') }}</div>@endif
@if($errors->any() && ! $paymentErrors && ! $progressErrors)<div class="inline-alert error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="payment-summary-grid">
<div class="project-card"><span>Nilai borongan</span><strong>{{ $rupiah($summary['value']) }}</strong></div>
<div class="project-card"><span>Total uang diambil</span><strong id="payment-total">{{ $rupiah($summary['total']) }}</strong></div>
<div class="project-card"><span>Sisa proyek</span><strong id="payment-remaining">{{ $rupiah($summary['remaining']) }}</strong></div>
<div class="project-card payment-retention"><span>Retensi belum dicairkan</span><strong>{{ $rupiah($summary['retention_remaining']) }}</strong></div>
</div>
<div class="payment-content-grid">
@if($kasbonRequests->isNotEmpty())
<section class="project-card kasbon-requests" aria-labelledby="kasbon-requests-heading">
    <h2 id="kasbon-requests-heading">Pengajuan kasbon</h2>
    @foreach($kasbonRequests as $submission)
        <article class="kasbon-request">
            <div>
                <strong>{{ $rupiah(\App\Models\ProyekPayment::toCents($submission->jumlah)) }}</strong>
                <p class="field-hint">{{ $submission->created_at->format('d/m/Y') }} · {{ $submission->user?->name }}</p>
                @if($submission->catatan)<p>{{ $submission->catatan }}</p>@endif
            </div>
            <span class="role-badge job-type-non-unit">{{ $submission->status === 'menunggu' ? 'Menunggu persetujuan' : ucfirst($submission->status) }}</span>
            @can('approve-kasbon')
                @if($submission->status === 'menunggu')
                    <form method="POST" action="{{ route('kasbon.review', [$project, $submission]) }}" class="payment-form-actions">
                        @csrf
                        @method('PATCH')
                        <button type="submit" name="status" value="disetujui" class="btn btn-primary">Setujui</button>
                        <button type="submit" name="status" value="ditolak" class="btn btn-danger">Tolak</button>
                    </form>
                @endif
            @endcan
        </article>
    @endforeach
</section>
@endif
<section class="table-card payment-ledger">
<div class="table-card-heading">
    <h2>Rincian pembayaran</h2>
    <a class="btn btn-print" href="{{ route('payments.recap', ['proyek' => $project, 'week' => $weekEnd->toDateString()]) }}" target="_blank" rel="noopener">Lihat PDF</a>
</div>
<div class="payment-table-scroll"><table class="payment-table" role="table" aria-label="Rincian pembayaran"><thead><tr><th>Tanggal</th><th>Jenis</th><th>Nilai pembayaran</th><th>Sisa proyek</th><th>Keterangan</th><th>Aksi</th></tr></thead>
<tbody><tr class="payment-opening">
    <td data-label="Tanggal">{{ $project->tgl_mulai->format('d/m/Y') }}</td>
    <td data-label="Jenis">Borongan awal</td>
    <td data-label="Nilai pembayaran">–</td>
    <td data-label="Sisa proyek">{{ $rupiah($summary['value']) }}</td>
    <td colspan="2" data-label="Keterangan"></td>
</tr>
@php
    $runningBalance = $summary['value'];
@endphp
@foreach($transactions as $transaction)
@php
    $runningBalance -= $transaction->cashAmountCents();
@endphp
<tr data-payment-id="{{ $transaction->id }}">
    <td data-label="Tanggal">{{ $transaction->tanggal->format('d/m/Y') }}</td>
    <td data-label="Jenis"><span class="role-badge {{ $transaction->jenis === 'kasbon' ? 'job-type-non-unit' : 'job-type-unit' }}">{{ match($transaction->jenis) { 'kasbon' => 'Kasbon', 'retensi' => 'Cair retensi', default => 'Pembayaran' } }}</span></td>
    <td class="payment-cash" data-label="Nilai pembayaran">
        {{ $rupiah($transaction->cashAmountCents()) }}
    </td>
    <td data-label="Sisa proyek">{{ $rupiah($runningBalance) }}</td>
    <td class="payment-note" data-label="Keterangan">{{ $transaction->keterangan ?? '-' }}<small>{{ $transaction->user?->name }}</small></td>
    <td class="payment-actions">
        <div class="row-actions">
            <button class="btn btn-print" type="button" data-receipt-preview="{{ route('payments.receipt', [$project, $transaction]) }}" data-receipt-pdf="{{ route('payments.receipt.pdf', [$project, $transaction]) }}" data-receipt-id="{{ $transaction->id }}" data-receipt-print="{{ route('payments.print', [$project, $transaction]) }}" data-receipt-share="{{ route('payments.share', [$project, $transaction]) }}" aria-haspopup="dialog">Cetak</button>
            <a class="btn btn-edit" href="{{ $transaction->jenis === 'kasbon' ? route('kasbon.index', ['edit' => $transaction->id, 'proyek' => $project->id]) : route('proyek.detail', [$project, 'edit' => $transaction->id]).'#payment-entry' }}">Edit</a>
            <form method="POST" action="{{ route('payments.destroy', $transaction) }}" data-confirm-payment-delete>
                @csrf
                @method('DELETE')
                <button class="btn btn-danger" type="submit">Hapus</button>
            </form>
        </div>
    </td>
</tr>
@endforeach
</tbody></table></div>
</section>
</div>
<dialog class="user-modal receipt-modal" id="receipt-modal" aria-labelledby="receipt-modal-title" data-phone="{{ $project->tukang?->phone }}" data-week="{{ $weekEnd->toDateString() }}">
    <div class="modal-heading">
        <h2 id="receipt-modal-title">Kwitansi pembayaran</h2>
        <form method="dialog"><button type="submit" class="icon-button" aria-label="Tutup kwitansi"><x-icon name="x" /></button></form>
    </div>
    <p class="field-hint" id="receipt-status" role="status" aria-live="polite"></p>
    <iframe id="receipt-frame" title="Pratinjau kwitansi pembayaran"></iframe>
    <div class="receipt-toolbar">
        <form method="POST" id="receipt-print-form" data-loading-form>
            @csrf
            <input type="hidden" name="week" value="{{ $weekEnd->toDateString() }}">
            <button type="submit" class="btn btn-primary" id="receipt-print" disabled><span class="spinner" hidden></span><span data-button-label>Print</span></button>
        </form>
        <a class="btn btn-print" id="receipt-pdf" download>PDF</a>
        <button type="button" class="btn btn-secondary" id="receipt-share" title="Kirim melalui WhatsApp" disabled>Kirim</button>
        <a class="btn btn-secondary" id="receipt-whatsapp" target="_blank" rel="noopener noreferrer" hidden>Buka WhatsApp</a>
    </div>
    <p class="field-hint">Kirim membuat PDF kwitansi dan rekap pembayaran, lalu menyertakan tautan keduanya dalam pesan WhatsApp. Tautan dapat dibuka tanpa login dan berlaku 7 hari.</p>
</dialog>
<dialog class="user-modal payment-entry" id="payment-entry" aria-labelledby="payment-modal-title" @if(! $progressErrors && ! $errors->kasbon->any() && ($editing || $paymentErrors || request()->boolean('tambah'))) data-reopen @endif>
<div class="modal-heading">
    <h2 id="payment-modal-title">{{ $editing ? 'Edit pembayaran' : 'Tambah pembayaran' }}</h2>
    <form method="dialog"><button type="submit" class="icon-button" aria-label="Tutup modal"><x-icon name="x" /></button></form>
</div>
@if($paymentErrors)
    <div class="inline-alert error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
<p class="field-hint">Pembayaran biasanya setiap Sabtu. Tanggal tetap dapat disesuaikan.</p>
<form method="POST" action="{{ $editing ? route('payments.update', $editing) : route('payments.store') }}" data-loading-form id="payment-entry-form" data-edit-id="{{ $editing?->id }}">
@csrf @if($editing) @method('PUT') @endif
<input type="hidden" name="proyek_id" value="{{ $project->id }}">
<div class="field"><label for="payment-date">Tanggal</label><input id="payment-date" type="date" name="tanggal" value="{{ $paymentErrors ? old('tanggal') : ($editing?->tanggal->toDateString() ?? $defaultDate) }}" required></div>
<div class="field"><label for="payment-kind">Jenis</label>@if($editing)<input type="hidden" name="jenis" value="{{ $editing->jenis }}">@endif<select id="payment-kind" name="jenis" @if($editing) disabled @endif><option value="pembayaran" @selected(old('jenis', $editing?->jenis) === 'pembayaran')>Pembayaran mingguan</option><option value="retensi" @selected(old('jenis', $editing?->jenis) === 'retensi')>Pencairan retensi</option></select></div>
<div class="field payment-amount-field"><label for="payment-amount">Nilai pembayaran (Rp)</label><input id="payment-amount" name="jumlah" type="text" data-number-format="currency" data-decimals="2" value="{{ $paymentErrors ? old('jumlah') : $editing?->jumlah }}" inputmode="decimal" required maxlength="22"></div>
<div class="field"><label for="payment-note">Keterangan</label><textarea id="payment-note" name="keterangan" rows="2" maxlength="1000">{{ $paymentErrors ? old('keterangan') : $editing?->keterangan }}</textarea></div>
<p class="field-hint">Kasbon dan pembayaran dicatat terpisah, masing-masing mengurangi sisa proyek. Retensi hanya dicairkan setelah pengerjaan 100%.</p>
<div class="payment-form-actions"><button class="btn btn-primary" type="submit"><span class="spinner" hidden></span><span data-button-label>Simpan pembayaran</span></button>@if($editing)<a class="btn btn-secondary" href="{{ route('proyek.detail', $project) }}">Batal</a>@endif</div>
</form>
@php
    $paymentSchedule = $transactions->map(fn ($transaction): array => [
        'id' => $transaction->id,
        'tanggal' => $transaction->tanggal->toDateString(),
        'jenis' => $transaction->jenis,
        'jumlah' => $transaction->jumlah,
    ]);
@endphp
<script type="application/json" id="payment-schedule">@json($paymentSchedule)</script>
</dialog>
<dialog class="user-modal" id="kasbon-request-modal" aria-labelledby="kasbon-modal-title" @if($errors->kasbon->any()) data-reopen @endif>
    <div class="modal-heading">
        <h2 id="kasbon-modal-title">Ajukan kasbon</h2>
        <form method="dialog"><button type="submit" class="icon-button" aria-label="Tutup modal"><x-icon name="x" /></button></form>
    </div>
    <form method="POST" action="{{ route('kasbon.request', $project) }}" data-loading-form>
        @csrf
        <div class="field">
            <label for="kasbon-request-date">Tanggal kasbon</label>
            <input id="kasbon-request-date" type="date" name="tanggal" value="{{ $errors->kasbon->any() ? old('tanggal') : now()->toDateString() }}" required>
            @error('tanggal', 'kasbon')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="kasbon-request-amount">Nominal kasbon (Rp)</label>
            <input id="kasbon-request-amount" name="jumlah" type="text" inputmode="decimal" data-number-format="currency" data-decimals="2" maxlength="22" value="{{ $errors->kasbon->any() ? old('jumlah') : '' }}" required autofocus>
            @error('jumlah', 'kasbon')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="kasbon-request-note">Keterangan</label>
            <textarea id="kasbon-request-note" name="catatan" rows="2" maxlength="1000">{{ old('catatan') }}</textarea>
            @error('catatan', 'kasbon')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn btn-primary"><span class="spinner" hidden></span><span data-button-label>Kirim pengajuan</span></button>
    </form>
</dialog>
<dialog class="user-modal" id="progress-entry-modal" aria-labelledby="progress-modal-title" @if($progressErrors) data-reopen @endif>
    <div class="modal-heading">
        <h2 id="progress-modal-title">Progres pembangunan</h2>
        <form method="dialog"><button type="submit" class="icon-button" aria-label="Tutup modal"><x-icon name="x" /></button></form>
    </div>
    @if($progressErrors && $errors->any())
        <div class="inline-alert error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @if(auth()->user()->can('update-progress') && (float) $project->pengerjaan_persen < 100)
        @include('proyek.progress-form', ['fromProjectDetail' => true])
    @else
        <p class="field-hint">Progres pengerjaan {{ (float) $project->pengerjaan_persen }}%.</p>
    @endif
    <div class="project-actions">
        <a class="btn btn-secondary" href="{{ route('progress.show', $project) }}">Riwayat progres dan pengajuan pencairan</a>
    </div>
</dialog>
</div>
@endsection
