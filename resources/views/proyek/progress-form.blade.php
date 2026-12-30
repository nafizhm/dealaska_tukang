@php
    $savedPhotos = $errors->has('photos') || $errors->has('photo_paths.*')
        ? []
        : array_slice(array_filter((array) old('photo_paths', []), 'is_string'), 0, 10);
@endphp
<form method="POST" action="{{ route('progress.store', $project) }}" enctype="multipart/form-data" data-loading-form id="progress-entry-form" data-photo-upload="{{ route('progress.photo-upload', $project) }}">
    @csrf
    @if($fromProjectDetail ?? false)
        <input type="hidden" name="from_project_detail" value="1">
    @endif
    <div class="field">
        <label for="progress-percentage">Progres pengerjaan sekarang (%) <span class="required">*</span></label>
        <input type="number" id="progress-percentage" name="pengerjaan_persen" min="{{ $project->pengerjaan_persen }}" max="100" step="0.01" value="{{ old('pengerjaan_persen', (float) $project->pengerjaan_persen) }}" required inputmode="decimal" aria-describedby="progress-minimum">
        <p id="progress-minimum" class="field-hint">Progres terakhir {{ (float) $project->pengerjaan_persen }}%. Nilai baru tidak boleh lebih kecil.</p>
    </div>
    <div class="field">
        <label for="progress-photos">Foto progres</label>
        <input type="file" id="progress-photos" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple aria-describedby="progress-photo-hint">
        <p class="field-hint" id="progress-photo-hint">Foto langsung diunggah ke server. Pilih hingga 10 foto, masing-masing maksimal 5 MB (JPG, PNG, WebP).</p>
        <div id="progress-photo-preview" class="progress-photo-grid"></div>
        <div id="progress-photo-paths">
            @foreach($savedPhotos as $photoToken)
                <input type="hidden" name="photo_paths[]" value="{{ $photoToken }}">
            @endforeach
        </div>
        <p id="progress-photo-status" class="field-hint" role="status">@if($savedPhotos){{ count($savedPhotos) }} foto sudah diunggah.@endif</p>
    </div>
    <button type="submit" class="btn btn-primary"><span class="spinner" hidden></span><span data-button-label>Simpan progres</span></button>
</form>
