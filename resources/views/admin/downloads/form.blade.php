@php
    $saved = collect($download?->files)->keyBy(fn ($file) => basename($file['path']));
    $rows = old('files', $saved->map(fn ($file, $key) => [
        'existing' => $key,
        'label' => $file['label'],
        'note' => $file['note'],
    ])->values()->all()) ?: [[]];
    $maxMb = round(min(10 * 1048576, \Illuminate\Http\UploadedFile::getMaxFilesize()) / 1048576, 1);
@endphp

<div class="card shadow">
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data"
            action="{{ $download ? route('admin.downloads.update', $download) : route('admin.downloads.store') }}">
            @csrf
            @if ($download)
                @method('PUT')
            @endif

            <div class="mb-3">
                <label for="title" class="form-label">Title *</label>
                <input type="text" class="form-control @error('title') is-invalid @enderror" id="title" name="title"
                    value="{{ old('title', $download?->title) }}" maxlength="255" required>
                @error('title')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">Brief *</label>
                <textarea class="form-control @error('description') is-invalid @enderror" id="description"
                    name="description" rows="3" maxlength="2000" required>{{ old('description', $download?->description) }}</textarea>
                <div class="form-text">Short summary shown under the title and on the card.</div>
                @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <fieldset class="mb-3">
                <legend class="form-label fs-6">Files *</legend>
                <div class="form-text mb-2">
                    Excel, CSV, PDF, Word, PowerPoint or ZIP, max {{ $maxMb }} MB per file
                    (server limit for the whole form: {{ ini_get('post_max_size') }}).
                    The first file gets the highlighted button.
                </div>

                <div id="file-rows">
                    @foreach ($rows as $i => $row)
                        @include('admin.downloads.file-row', ['i' => $i, 'row' => $row])
                    @endforeach
                </div>

                <template id="file-row-template">
                    @include('admin.downloads.file-row', ['i' => '__i__', 'row' => []])
                </template>

                <button type="button" class="btn btn-sm btn-outline-primary" id="add-file">
                    <i class="fas fa-plus me-1"></i>Add file
                </button>
            </fieldset>

            <div class="mb-3">
                <label for="body" class="form-label">Content</label>
                <textarea class="form-control" id="body" name="body">{{ old('body', $download?->body) }}</textarea>
            </div>

            <div class="d-flex justify-content-between">
                <a href="{{ route('admin.downloads.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Downloads
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Save Download
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script>
        $(function() {
            $('#body').summernote({
                placeholder: 'Write the page content here...',
                tabsize: 2,
                height: 350,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'underline', 'clear']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['table', ['table']],
                    ['insert', ['link', 'picture']],
                    ['view', ['fullscreen', 'codeview', 'help']]
                ]
            });

            // Summernote's image dialog has an <input type="file" name="files"> inside this form,
            // which would overwrite our files[] uploads on submit. It works without the name.
            $('.note-image-input').removeAttr('name');

            let next = Date.now(); // unique index for new rows

            $('#add-file').on('click', function() {
                $('#file-rows').append($('#file-row-template').html().replaceAll('__i__', next++));
            });

            $('#file-rows').on('click', '.remove-file', function() {
                $(this).closest('.file-row').remove();
            });
        });
    </script>
@endpush
