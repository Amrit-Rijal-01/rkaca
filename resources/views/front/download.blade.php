@extends('new.layouts.sidebar')

@push('seo')
    {!! \App\Helpers\SeoHelper::meta($download->title, $download->description) !!}
@endpush

@section('styles')
    <style>
        .dl-page { max-width: 860px; margin: 0 auto; padding: 3rem 1.5rem 4rem; overflow-wrap: break-word; }
        .dl-category { display: inline-block; margin-bottom: 0.75rem; padding: 0.3rem 0.85rem; border-radius: 999px; background: rgba(0, 144, 212, 0.12); color: var(--primary); font-size: 0.85rem; font-weight: 600; text-decoration: none; }
        .dl-category:hover { background: rgba(0, 144, 212, 0.2); color: var(--primary); }
        .rka-scope .dl-page h1 { color: var(--primary); font-size: clamp(2rem, 5vw, 3rem); font-weight: 700; line-height: 1.2; margin-bottom: 1.25rem; }
        .dl-brief { max-width: 680px; color: var(--gray); font-size: 1.125rem; line-height: 1.75; white-space: pre-line; margin-bottom: 2rem; }

        .dl-buttons { display: flex; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.25rem; }
        .dl-button { display: flex; flex-direction: column; gap: 0.25rem; padding: 0.9rem 1.4rem; border: 2px solid var(--primary); border-radius: 8px; background: #fff; color: var(--primary); text-decoration: none; }
        .dl-button:first-child { background: var(--primary); color: #fff; }
        .dl-button:hover { color: var(--primary); box-shadow: 0 6px 20px var(--shadow); }
        .dl-button:first-child:hover { color: #fff; }
        .dl-button strong { font-weight: 700; }
        .dl-button small { opacity: 0.8; }
        .dl-updated { color: var(--gray); font-size: 0.875rem; margin-bottom: 2.5rem; }

        .dl-content { color: #374151; line-height: 1.8; }
        .dl-content :is(h1, h2, h3, h4, h5, h6) { font-family: 'Lora', serif; font-weight: 700; color: var(--primary) !important; margin: 2rem 0 0.85rem; }
        .dl-content h1 { font-size: 1.9rem !important; }
        .dl-content h2 { font-size: 1.65rem; }
        .dl-content h3 { font-size: 1.35rem; }
        .dl-content h4 { font-size: 1.15rem; }
        .dl-content p { margin-bottom: 1.25rem; }
        .dl-content ul { list-style: disc; padding-left: 1.75rem; margin-bottom: 1.5rem; }
        .dl-content ol { list-style: decimal; padding-left: 1.75rem; margin-bottom: 1.5rem; }
        .dl-content li { margin-bottom: 0.5rem; }
        .dl-content a { color: var(--secondary); text-decoration: underline; }
        .dl-content img { display: block; width: 100%; max-width: 100%; height: auto !important; border-radius: 12px; margin: 1.25rem 0; box-shadow: 0 4px 20px var(--shadow); }
        .dl-table-wrap { overflow-x: auto; }
        .dl-content table { width: 100%; border-collapse: collapse; margin-bottom: 1.5rem; }
        .dl-content :is(th, td) { padding: 0.75rem 1rem; border: 1px solid #e2e8f0; text-align: left; }
        .dl-content th { background: var(--primary); color: #fff; font-weight: 600; }
        .dl-content blockquote { border-left: 4px solid var(--secondary); padding: 1rem 1.5rem; margin: 1.5rem 0; background: rgba(0, 144, 212, 0.05); font-style: italic; }

        @media (max-width: 576px) {
            .dl-buttons { flex-direction: column; }
        }
    </style>
@endsection

@section('content')
    {{-- The theme's page background is navy; this page uses dark text --}}
    <div class="rka-scope" style="background: #fff;">
        <main class="dl-page">
            @if ($download->category)
                <a class="dl-category" href="{{ route('other.index', ['category' => $download->category->slug]) }}">
                    {{ $download->category->name }}
                </a>
            @endif
            <h1>{{ $download->title }}</h1>
            <p class="dl-brief">{{ $download->description }}</p>

            <div class="dl-buttons">
                @foreach ($download->files as $file)
                    <a class="dl-button" href="{{ asset('storage/' . $file['path']) }}" download="{{ $file['name'] }}">
                        <strong>{{ $file['label'] }} ({{ \App\Models\Download::fileMeta($file) }})</strong>
                        @if ($file['note'])
                            <small>{{ $file['note'] }}</small>
                        @endif
                    </a>
                @endforeach
            </div>

            <p class="dl-updated">Last updated {{ $download->updated_at->format('j F Y') }}</p>

            @if ($download->body)
                {{-- Sanitised with Purifier on save --}}
                <div class="dl-content dl-table-wrap">{!! $download->body !!}</div>
            @endif
        </main>
    </div>
@endsection
