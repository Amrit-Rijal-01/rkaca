@extends('admin.layouts.app')

@section('title', 'Downloads')
@section('page-title', 'Downloads Management')

@section('page-actions')
    <a href="{{ route('admin.downloads.create') }}" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Add Download
    </a>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card shadow">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">All Downloads</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>URL</th>
                            <th>Files</th>
                            <th>Status</th>
                            <th>Updated</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($downloads as $download)
                            <tr>
                                <td>{{ $download->id }}</td>
                                <td>{{ $download->title }}</td>
                                <td><code>/other/downloads/{{ $download->slug }}</code></td>
                                <td>{{ count($download->files) }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.downloads.toggle-status', $download) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-{{ $download->is_active ? 'success' : 'secondary' }}" title="Toggle status">
                                            {{ $download->is_active ? 'Active' : 'Inactive' }}
                                        </button>
                                    </form>
                                </td>
                                <td>{{ $download->updated_at->format('M j, Y') }}</td>
                                <td>
                                    <div class="btn-group" role="group">
                                        @if ($download->is_active)
                                            <a href="{{ route('other.download', $download->slug) }}" class="btn btn-sm btn-info" title="View" target="_blank">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        @endif
                                        <a href="{{ route('admin.downloads.edit', $download) }}" class="btn btn-sm btn-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" action="{{ route('admin.downloads.destroy', $download) }}" style="display: inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" title="Delete"
                                                    onclick="return confirmDelete('Are you sure you want to delete this download and its files?')">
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
