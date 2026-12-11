@extends('new.layouts.sidebar')

@push('seo')
    {!! \App\Helpers\SeoHelper::meta($page->title) !!}
@endpush

@section('content')
    <script>
        function setupHtmlPage(frame) {
            const doc = frame.contentDocument;
            const resize = () => frame.style.height = doc.documentElement.offsetHeight + 'px';

            new ResizeObserver(resize).observe(doc.documentElement);
            resize();

            // Links should leave the frame, except in-page anchors
            doc.querySelectorAll('a[href]:not([href^="#"]):not([target])').forEach(a => a.target = '_top');
        }
    </script>

    {{-- An iframe keeps the file's CSS and the site's CSS from affecting each other --}}
    <iframe src="{{ asset('storage/'.$page->file_path) }}" title="{{ $page->title }}" onload="setupHtmlPage(this)"
        style="display: block; width: 100%; height: 80vh; border: 0;"></iframe>
@endsection
