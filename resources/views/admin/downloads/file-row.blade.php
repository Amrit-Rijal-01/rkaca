@php $current = $saved->get($row['existing'] ?? ''); @endphp
<div class="file-row border rounded p-3 mb-2">
    @if ($current)
        <input type="hidden" name="files[{{ $i }}][existing]" value="{{ $row['existing'] }}">
    @endif
    <div class="row g-2">
        <div class="col-md-4">
            <label class="form-label" for="file-{{ $i }}">{{ $current ? 'Replace file' : 'File *' }}</label>
            <input type="file" class="form-control @error("files.$i.file") is-invalid @enderror" id="file-{{ $i }}"
                name="files[{{ $i }}][file]" accept=".xlsx,.xls,.csv,.pdf,.doc,.docx,.ppt,.pptx,.zip"
                @required(!$current)>
            @if ($current)
                <div class="form-text">
                    Current: <a href="{{ asset('storage/' . $current['path']) }}" download="{{ $current['name'] }}">{{ $current['name'] }}</a>
                </div>
            @endif
        </div>
        <div class="col-md-4">
            <label class="form-label" for="label-{{ $i }}">Button label *</label>
            <input type="text" class="form-control @error("files.$i.label") is-invalid @enderror" id="label-{{ $i }}"
                name="files[{{ $i }}][label]" value="{{ $row['label'] ?? '' }}" maxlength="255"
                placeholder="Download the blank tracker" required>
            <div class="form-text">File type and size are added automatically.</div>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="note-{{ $i }}">Note</label>
            <input type="text" class="form-control" id="note-{{ $i }}" name="files[{{ $i }}][note]"
                value="{{ $row['note'] ?? '' }}" maxlength="255" placeholder="Ready to fill">
        </div>
        <div class="col-md-1 d-flex align-items-start" style="padding-top: 2rem;">
            <button type="button" class="btn btn-outline-danger remove-file" title="Remove file" aria-label="Remove file">
                <i class="fas fa-trash"></i>
            </button>
        </div>
    </div>
</div>
