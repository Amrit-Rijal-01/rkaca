@extends('admin.layouts.app')

@section('title', 'HTML Pages')
@section('page-title', 'HTML Pages Management')

@section('page-actions')
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.html-pages.create') }}" class="btn btn-primary">
            <i class="fas fa-upload me-2"></i>Upload HTML Page
        </a>
        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#htmlPageCategoriesModal">
            <i class="fas fa-folder-plus me-2"></i>Add Page Category
        </button>
    </div>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card shadow">
        <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="m-0 font-weight-bold text-primary d-inline">All HTML Pages</h6>
                <span id="reorder-status" class="small ms-2" aria-live="polite"></span>
            </div>

            <form method="GET" action="{{ route('admin.html-pages.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                <select name="category" class="form-select form-select-sm w-auto" aria-label="Filter by category" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $selectedCategory === (string) $category->id)>
                            {{ $category->name }} ({{ $category->html_pages_count }})
                        </option>
                    @endforeach
                    <option value="uncategorized" @selected($selectedCategory === 'uncategorized')>Uncategorized</option>
                </select>

                <select name="sort" class="form-select form-select-sm w-auto" aria-label="Sort pages" onchange="this.form.submit()">
                    <option value="order" @selected($selectedSort === 'order')>Custom Order</option>
                    <option value="newest" @selected($selectedSort === 'newest')>Newest First</option>
                    <option value="oldest" @selected($selectedSort === 'oldest')>Oldest First</option>
                    <option value="title_asc" @selected($selectedSort === 'title_asc')>Title (A–Z)</option>
                    <option value="title_desc" @selected($selectedSort === 'title_desc')>Title (Z–A)</option>
                </select>
            </form>
        </div>

        <div class="card-body">
            @if ($selectedSort === 'order' && $htmlPages->count() > 1)
                <p class="text-muted small mb-2">
                    <i class="fas fa-arrows-alt-v me-1"></i>Drag rows or use the arrows to change the display order.
                </p>
            @elseif ($selectedSort !== 'order' && $htmlPages->isNotEmpty())
                <p class="text-muted small mb-2">
                    Switch sort to <strong>Custom Order</strong> to drag and reorder.
                </p>
            @endif

            <div class="table-responsive">
                <table class="table table-striped align-middle" id="html-pages-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>URL</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="html-pages-tbody">
                        @forelse ($htmlPages as $htmlPage)
                            <tr @if ($selectedSort === 'order') draggable="true" @endif data-id="{{ $htmlPage->id }}">
                                <td class="text-nowrap">
                                    @if ($selectedSort === 'order')
                                        <span class="drag-handle text-muted me-2" style="cursor: grab;" title="Drag to reorder">
                                            <i class="fas fa-grip-vertical"></i>
                                        </span>
                                        <span class="order-number badge bg-light text-dark border me-1">{{ $htmlPage->sort_order }}</span>
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1 move-up"
                                            title="Move up" @disabled($loop->first)>
                                            <i class="fas fa-arrow-up"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1 move-down"
                                            title="Move down" @disabled($loop->last)>
                                            <i class="fas fa-arrow-down"></i>
                                        </button>
                                    @else
                                        {{ $htmlPage->sort_order }}
                                    @endif
                                </td>
                                <td>{{ $htmlPage->title }}</td>
                                <td>
                                    @if ($htmlPage->category)
                                        <span class="badge bg-info text-dark">{{ $htmlPage->category->name }}</span>
                                    @else
                                        <span class="text-muted">Uncategorized</span>
                                    @endif
                                </td>
                                <td>
                                    <code>/resources/{{ $htmlPage->slug }}</code>
                                    @if ($htmlPage->no_index)
                                        <span class="badge bg-warning text-dark ms-1" title="Hidden from search engines">noindex</span>
                                    @endif
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.html-pages.toggle-status', $htmlPage) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-{{ $htmlPage->is_active ? 'success' : 'secondary' }}" title="Toggle status">
                                            {{ $htmlPage->is_active ? 'Active' : 'Inactive' }}
                                        </button>
                                    </form>
                                </td>
                                <td>{{ $htmlPage->created_at->format('M j, Y') }}</td>
                                <td>
                                    <div class="btn-group" role="group">
                                        @if ($htmlPage->is_active)
                                            <a href="{{ route('other.show', $htmlPage->slug) }}" class="btn btn-sm btn-info" title="View" target="_blank">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        @endif
                                        <a href="{{ route('admin.html-pages.edit', $htmlPage) }}" class="btn btn-sm btn-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" action="{{ route('admin.html-pages.destroy', $htmlPage) }}" style="display: inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" title="Delete"
                                                    onclick="return confirmDelete('Are you sure you want to delete this page?')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No HTML pages found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="htmlPageCategoriesModal" tabindex="-1" aria-labelledby="htmlPageCategoriesModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="htmlPageCategoriesModalLabel">Page Categories</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="{{ route('admin.html-pages.categories.store') }}" class="mb-3">
                        @csrf
                        <label for="new-page-category-name" class="form-label">Add New Category</label>
                        <div class="input-group">
                            <input type="text" id="new-page-category-name" name="name"
                                class="form-control @error('name') is-invalid @enderror"
                                placeholder="New category name..." value="{{ old('name') }}" maxlength="100" required>
                            <button type="submit" class="btn btn-primary text-nowrap">
                                <i class="fas fa-plus me-1"></i>Add
                            </button>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </form>

                    <hr>

                    <h6 class="mb-3">Existing Categories</h6>
                    @forelse ($categories as $category)
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <form method="POST" action="{{ route('admin.html-pages.categories.update', $category) }}" class="d-flex flex-grow-1 gap-2">
                                @csrf
                                @method('PUT')
                                <input type="text" name="name" class="form-control form-control-sm"
                                    value="{{ $category->name }}" maxlength="100" aria-label="Category name" required>
                                <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap">Save</button>
                            </form>
                            <span class="badge bg-secondary">{{ $category->html_pages_count }}</span>
                            <form method="POST" action="{{ route('admin.html-pages.categories.destroy', $category) }}" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete category"
                                    onclick="return confirmDelete('Delete this category? Pages in it will become uncategorized.')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    @empty
                        <p class="text-muted mb-0">No page categories yet. Add one above to categorize your HTML pages.</p>
                    @endforelse
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            @if ($errors->has('name'))
                new bootstrap.Modal(document.getElementById('htmlPageCategoriesModal')).show();
            @endif

            @if ($selectedSort === 'order')
                const tbody = document.getElementById('html-pages-tbody');
                const statusEl = document.getElementById('reorder-status');
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                let draggedRow = null;

                function syncRowControls() {
                    const rows = Array.from(tbody.querySelectorAll('tr[data-id]'));
                    rows.forEach((row, index) => {
                        const upBtn = row.querySelector('.move-up');
                        const downBtn = row.querySelector('.move-down');
                        if (upBtn) {
                            upBtn.disabled = index === 0;
                        }
                        if (downBtn) {
                            downBtn.disabled = index === rows.length - 1;
                        }
                    });
                }

                async function saveOrder() {
                    const rows = Array.from(tbody.querySelectorAll('tr[data-id]'));
                    const ids = rows.map(row => Number(row.dataset.id));
                    if (ids.length === 0) {
                        return;
                    }

                    syncRowControls();
                    statusEl.className = 'small ms-2 text-muted';
                    statusEl.textContent = 'Saving order...';

                    try {
                        const response = await fetch('{{ route('admin.html-pages.reorder') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({ ids }),
                        });

                        if (!response.ok) {
                            throw new Error('Request failed');
                        }

                        const numbers = rows
                            .map(row => Number(row.querySelector('.order-number')?.textContent || 0))
                            .sort((a, b) => a - b);

                        rows.forEach((row, index) => {
                            const badge = row.querySelector('.order-number');
                            if (badge && numbers[index] !== undefined) {
                                badge.textContent = numbers[index];
                            }
                        });

                        statusEl.className = 'small ms-2 text-success';
                        statusEl.textContent = 'Order saved.';
                    } catch (error) {
                        statusEl.className = 'small ms-2 text-danger';
                        statusEl.textContent = 'Could not save order. Reload and try again.';
                    }
                }

                tbody.addEventListener('dragstart', function(e) {
                    const row = e.target.closest('tr[data-id]');
                    if (!row) {
                        return;
                    }
                    draggedRow = row;
                    row.classList.add('table-active');
                    e.dataTransfer.effectAllowed = 'move';
                });

                tbody.addEventListener('dragover', function(e) {
                    e.preventDefault();
                    const target = e.target.closest('tr[data-id]');
                    if (!draggedRow || !target || target === draggedRow) {
                        return;
                    }
                    const rect = target.getBoundingClientRect();
                    const after = (e.clientY - rect.top) > rect.height / 2;
                    tbody.insertBefore(draggedRow, after ? target.nextSibling : target);
                });

                tbody.addEventListener('dragend', function() {
                    if (!draggedRow) {
                        return;
                    }
                    draggedRow.classList.remove('table-active');
                    draggedRow = null;
                    saveOrder();
                });

                tbody.addEventListener('click', function(e) {
                    const upBtn = e.target.closest('.move-up');
                    const downBtn = e.target.closest('.move-down');
                    const row = e.target.closest('tr[data-id]');
                    if (!row) {
                        return;
                    }

                    if (upBtn && row.previousElementSibling) {
                        tbody.insertBefore(row, row.previousElementSibling);
                        saveOrder();
                    } else if (downBtn && row.nextElementSibling) {
                        tbody.insertBefore(row.nextElementSibling, row);
                        saveOrder();
                    }
                });
            @endif
        });
    </script>
@endpush
