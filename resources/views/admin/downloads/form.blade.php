@php
    $saved = collect($download?->files)->keyBy(fn ($file) => basename($file['path']));
    $rows = old('files', $saved->map(fn ($file, $key) => [
        'existing' => $key,
        'label' => $file['label'],
        'note' => $file['note'],
    ])->values()->all()) ?: [[]];

    // Limits come from the same helper the controller validates with, so the hint can't drift.
    $maxFileBytes = \App\Helpers\UploadHelper::maxFileBytes();
    $maxFileLabel = \App\Helpers\UploadHelper::maxFileLabel();
    $maxPostLabel = \App\Helpers\UploadHelper::maxPostLabel();
    $maxPostBytes = \App\Helpers\UploadHelper::maxPostBytes();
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

            <div class="row g-3 mb-3">
                <div class="col-md-8">
                    <label for="download_category_id" class="form-label">Category</label>
                    <select class="form-select @error('download_category_id') is-invalid @enderror"
                        id="download_category_id" name="download_category_id">
                        <option value="">Uncategorized</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('download_category_id', $download?->download_category_id) === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @if ($categories->isEmpty())
                        <div class="form-text">No categories yet — add one from the Downloads listing page.</div>
                    @endif
                    @error('download_category_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label for="sort_order" class="form-label">Display Order</label>
                    <input type="number" min="0" class="form-control @error('sort_order') is-invalid @enderror"
                        id="sort_order" name="sort_order"
                        value="{{ old('sort_order', $download?->sort_order ?? ($nextSortOrder ?? 0)) }}">
                    <div class="form-text">Lower numbers appear first. You can also drag rows on the listing page.</div>
                    @error('sort_order')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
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
                    Excel, CSV, PDF, Word, PowerPoint or ZIP, max {{ $maxFileLabel }} per file
                    (server limit for the whole form: {{ $maxPostLabel }}).
                    The first file gets the highlighted button.
                    Images pasted into Content count toward the whole-form limit.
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

            // Stop oversized picks before they hit the server, where PHP would drop the whole
            // request and the real fields would come back as "required" errors.
            const maxFileBytes = {{ $maxFileBytes }};
            const maxPostBytes = {{ $maxPostBytes }};
            const megabytes = (bytes) => (bytes / 1048576).toFixed(1);

            $('#file-rows').closest('form').on('submit', function(e) {
                let total = 0;
                let tooBig = null;

                $('#file-rows input[type=file]').each(function() {
                    const file = this.files && this.files[0];
                    if (!file) {
                        return;
                    }
                    if (file.size > maxFileBytes) {
                        tooBig = file;
                        return false;
                    }
                    total += file.size;
                });

                if (tooBig) {
                    e.preventDefault();
                    alert('"' + tooBig.name + '" is ' + megabytes(tooBig.size) +
                        ' MB. The maximum size per file is {{ $maxFileLabel }}.');
                    return;
                }

                // Leave a little room for the text fields and multipart overhead.
                if (maxPostBytes > 0 && total > maxPostBytes * 0.95) {
                    e.preventDefault();
                    alert('The selected files add up to ' + megabytes(total) +
                        ' MB, which is over the server limit for the whole form ({{ $maxPostLabel }}).' +
                        ' Remove a file or compress them first.');
                }
            });
        });
    </script>
@endpush
