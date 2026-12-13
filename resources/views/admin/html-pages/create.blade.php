@extends('admin.layouts.app')

@section('title', 'Upload HTML Page')
@section('page-title', 'Upload HTML Page')

@section('content')
    <div class="row">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Page Details</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.html-pages.store') }}" enctype="multipart/form-data">
                        @csrf

                        <div class="mb-3">
                            <label for="file" class="form-label">HTML File *</label>
                            <input type="file" class="form-control @error('file') is-invalid @enderror"
                                   id="file" name="file" accept=".html,.htm" required>
                            <div class="form-text">A single self-contained .html or .htm file, max 2 MB.</div>
                            @error('file')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="title" class="form-label">Title</label>
                            <input type="text" class="form-control @error('title') is-invalid @enderror"
                                   id="title" name="title" value="{{ old('title') }}" maxlength="255">
                            <div class="form-text">
                                Leave empty to use the file's &lt;title&gt; tag, or the filename. The page URL is
                                /other/title-of-page.
                            </div>
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Brief description</label>
                            <textarea class="form-control @error('description') is-invalid @enderror"
                                      id="description" name="description" rows="2" maxlength="500">{{ old('description') }}</textarea>
                            <div class="form-text">
                                Optional teaser shown on the Resources listing card. Leave empty to use the
                                page's own &lt;meta name="description"&gt; when it has one.
                            </div>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('admin.html-pages.index') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Back to HTML Pages
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-upload me-2"></i>Upload Page
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
