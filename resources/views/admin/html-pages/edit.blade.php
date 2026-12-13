@extends('admin.layouts.app')

@section('title', 'Edit HTML Page')
@section('page-title', 'Edit HTML Page')

@section('content')
    <div class="row">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Page Details</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.html-pages.update', $htmlPage) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="title" class="form-label">Title</label>
                            <input type="text" class="form-control @error('title') is-invalid @enderror"
                                   id="title" name="title" value="{{ old('title', $htmlPage->title) }}" maxlength="255">
                            <div class="form-text">
                                Changing the title changes the page URL (currently /other/{{ $htmlPage->slug }}),
                                so existing links to it will stop working.
                            </div>
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="file" class="form-label">Replace HTML File</label>
                            <input type="file" class="form-control @error('file') is-invalid @enderror"
                                   id="file" name="file" accept=".html,.htm">
                            <div class="form-text">
                                Leave empty to keep the current file. Replacing only the file keeps the title and URL.
                                Max 2 MB.
                            </div>
                            @error('file')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Brief description</label>
                            <textarea class="form-control @error('description') is-invalid @enderror"
                                      id="description" name="description" rows="2" maxlength="500">{{ old('description', $htmlPage->description) }}</textarea>
                            <div class="form-text">
                                Optional teaser shown on the Resources listing card. Leave empty to show the card
                                with just the title and link.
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
                                <i class="fas fa-save me-2"></i>Update Page
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
