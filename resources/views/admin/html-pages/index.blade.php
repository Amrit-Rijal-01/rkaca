@extends('admin.layouts.app')

@section('title', 'HTML Pages')
@section('page-title', 'HTML Pages Management')

@section('page-actions')
    <a href="{{ route('admin.html-pages.create') }}" class="btn btn-primary">
        <i class="fas fa-upload me-2"></i>Upload HTML Page
    </a>
@endsection

@section('content')
    <div class="card shadow">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">All HTML Pages</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>URL</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($htmlPages as $htmlPage)
                            <tr>
                                <td>{{ $htmlPage->id }}</td>
                                <td>{{ $htmlPage->title }}</td>
                                <td>
                                    <code>/other/{{ $htmlPage->slug }}</code>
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
                                        @if($htmlPage->is_active)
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
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
