@extends('admin.layouts.app')

@section('title', 'Add Download')
@section('page-title', 'Add Download')

@section('content')
    @include('admin.downloads.form', ['download' => null])
@endsection
