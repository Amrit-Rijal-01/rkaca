@extends('new.layouts.sidebar')

@push('seo')
    {!! \App\Helpers\SeoHelper::meta('Resources', 'Free downloads, tools and other resources.') !!}
@endpush

@section('styles')
    {{-- Hero banner styles, shared with the Offices page --}}
    <link rel="stylesheet" href="@versionedAsset('css/offices.css')">
    <style>
        .hero-content a { justify-content: center; }
        /* Spacing and cards match the Services listing (public/css/services.css) */
        .other-page { max-width: 1400px; margin: 0 auto; padding: 4rem 1rem; }
        @media (min-width: 1400px) { .other-page { padding-right: 6rem; } }
        .rka-scope .other-page h1, .other-page h2 { font-family: 'Lora', serif; font-size: clamp(1.8rem, 4vw, 2.5rem); font-weight: 700; color: var(--primary); text-align: center; margin-bottom: 2rem; }
        .other-page section + section { margin-top: 4rem; }
        .other-card { display: flex; flex-direction: column; gap: 0.75rem; height: 100%; min-height: 320px; padding: 2.5rem; background: linear-gradient(135deg, var(--white), var(--light)); border-radius: 20px; box-shadow: 0 10px 30px var(--shadow); transition: transform 0.3s ease; }
        .other-card:hover { transform: translateY(-5px); }
        .other-card h3 { font-family: 'Lora', serif; font-size: clamp(1.5rem, 3vw, 1.8rem); font-weight: 700; line-height: 1.2; color: var(--primary); margin-bottom: 0.5rem; overflow-wrap: anywhere; }
        .other-card p { color: var(--gray); line-height: 1.8; text-align: justify; margin: 0; display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 5; overflow: hidden; }
        .other-card a { color: var(--secondary); font-weight: 600; text-decoration: none; overflow-wrap: anywhere; }
        .other-card a:hover { text-decoration: underline; }
        .other-card .other-more { margin-top: auto; padding-top: 0.5rem; }
    </style>
@endsection

@section('content')
    {{-- The theme's page background is navy; this page uses dark text --}}
    <div class="rka-scope" style="background: var(--light);">
        @if ($jumbotron)
            <header class="hero-section"
                style="background-image: url('{{ $jumbotron->background_image_url }}'); background-position: center; background-size: cover;">
                <div class="hero-content">
                    <h1>{{ $jumbotron->title }}</h1>
                    <p>{{ $jumbotron->subtitle }}</p>
                    <nav class="d-flex flex-wrap flex-column flex-md-row justify-content-center align-items-center gap-3"
                        aria-label="Hero actions">
                        <a href="/contact" class="btn-primary-filled">Contact Us
                            <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                        @if ($jumbotron->button_text && $jumbotron->button_link)
                            <a href="{{ $jumbotron->button_link }}" class="btn-primary-outline">{{ $jumbotron->button_text }}
                                <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                        @endif
                    </nav>
                </div>
            </header>
        @endif

        <main class="other-page">
            @unless ($jumbotron)
                <h1>Resources</h1>
            @endunless

            @if ($downloads->isNotEmpty())
                <section aria-labelledby="downloads-heading">
                    <h2 id="downloads-heading">Downloads</h2>
                    <div class="row g-4">
                        @foreach ($downloads as $download)
                            <div class="col-md-6 col-lg-4">
                                <article class="other-card">
                                    <h3>{{ $download->title }}</h3>
                                    <p>{{ $download->description }}</p>
                                    @foreach ($download->files as $file)
                                        <a href="{{ asset('storage/' . $file['path']) }}" download="{{ $file['name'] }}">
                                            <i class="fas fa-download me-1" aria-hidden="true"></i>
                                            {{ $file['label'] }} ({{ \App\Models\Download::fileMeta($file) }})
                                        </a>
                                    @endforeach
                                    <a class="other-more" href="{{ route('other.download', $download->slug) }}">
                                        View details <i class="fas fa-arrow-right" aria-hidden="true"></i>
                                    </a>
                                </article>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($htmlPages->isNotEmpty())
                <section aria-labelledby="pages-heading">
                    <h2 id="pages-heading">Pages</h2>
                    <div class="row g-4">
                        @foreach ($htmlPages as $htmlPage)
                            <div class="col-md-6 col-lg-4">
                                <article class="other-card">
                                    <h3>{{ $htmlPage->title }}</h3>
                                    @if (filled($htmlPage->description))
                                        <p>{{ $htmlPage->description }}</p>
                                    @endif
                                    <a class="other-more" href="{{ route('other.show', $htmlPage->slug) }}">
                                        Open <i class="fas fa-arrow-right" aria-hidden="true"></i>
                                    </a>
                                </article>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </main>
    </div>
@endsection
