@extends('admin.layouts.app')

@section('title', 'Edit HTML Page')
@section('page-title', 'Edit HTML Page')

@section('content')
    <form method="POST" action="{{ route('admin.html-pages.update', $htmlPage) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="row">
            <div class="col-md-8">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Page Details</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="title" class="form-label">Title</label>
                            <input type="text" class="form-control @error('title') is-invalid @enderror"
                                   id="title" name="title" value="{{ old('title', $htmlPage->title) }}" maxlength="255">
                            <div class="form-text">
                                Changing the title keeps the existing URL (<code>/resources/{{ $htmlPage->slug }}</code>). Edit
                                the URL Slug in SEO Settings if you want to change the link.
                            </div>
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-8">
                                <label for="html_page_category_id" class="form-label">Category</label>
                                <select class="form-select @error('html_page_category_id') is-invalid @enderror"
                                    id="html_page_category_id" name="html_page_category_id">
                                    <option value="">Uncategorized</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected((string) old('html_page_category_id', $htmlPage->html_page_category_id) === (string) $category->id)>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @if ($categories->isEmpty())
                                    <div class="form-text">No categories yet — add one from the HTML Pages listing page.</div>
                                @endif
                                @error('html_page_category_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label for="sort_order" class="form-label">Display Order</label>
                                <input type="number" min="0" class="form-control @error('sort_order') is-invalid @enderror"
                                    id="sort_order" name="sort_order" value="{{ old('sort_order', $htmlPage->sort_order) }}">
                                <div class="form-text">Lower numbers appear first.</div>
                                @error('sort_order')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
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
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">SEO Settings</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="slug" class="form-label">URL Slug</label>
                            <div class="input-group">
                                <span class="input-group-text">/resources/</span>
                                <input type="text" class="form-control @error('slug') is-invalid @enderror"
                                       id="slug" name="slug" value="{{ old('slug', $htmlPage->slug) }}" maxlength="255">
                                @error('slug')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-text">Warning: changing an indexed slug will break existing links.</div>
                        </div>

                        <div class="mb-3">
                            <label for="meta_title" class="form-label">Meta Title</label>
                            <input type="text" class="form-control @error('meta_title') is-invalid @enderror"
                                   id="meta_title" name="meta_title" value="{{ old('meta_title', $htmlPage->meta_title) }}" maxlength="255">
                            <div class="form-text">Optional. Defaults to page title (~60 chars ideal).</div>
                            @error('meta_title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="meta_description" class="form-label">Meta Description</label>
                            <textarea class="form-control @error('meta_description') is-invalid @enderror"
                                      id="meta_description" name="meta_description" rows="3" maxlength="500">{{ old('meta_description', $htmlPage->meta_description) }}</textarea>
                            <div class="form-text">
                                Optional. Defaults to Brief description (~155 chars ideal).
                            </div>
                            @error('meta_description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="meta_keywords" class="form-label">Meta Keywords</label>
                            <input type="text" class="form-control @error('meta_keywords') is-invalid @enderror"
                                   id="meta_keywords" name="meta_keywords" value="{{ old('meta_keywords', $htmlPage->meta_keywords) }}" maxlength="500">
                            <div class="form-text">Comma-separated keywords for search engines.</div>
                            @error('meta_keywords')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="og_image" class="form-label">Social Share Image (OG Image)</label>
                            @if ($htmlPage->og_image)
                                <div class="mb-2">
                                    <img src="{{ $htmlPage->og_image_url }}" alt="Current OG image"
                                         class="img-thumbnail d-block mb-2" style="max-height: 120px;">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="remove_og_image"
                                               name="remove_og_image" value="1" @checked(old('remove_og_image'))>
                                        <label class="form-check-label text-danger" for="remove_og_image">
                                            Remove current image
                                        </label>
                                    </div>
                                </div>
                            @endif
                            <input type="file" class="form-control @error('og_image') is-invalid @enderror"
                                   id="og_image" name="og_image" accept="image/jpeg,image/png,image/webp">
                            <div class="form-text">Optional social share image (JPG/PNG/WebP, max 2 MB).</div>
                            @error('og_image')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="no_index" name="no_index" value="1"
                                   @checked(old('no_index', $htmlPage->no_index))>
                            <label class="form-check-label" for="no_index">
                                Hide from search engines (noindex)
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
