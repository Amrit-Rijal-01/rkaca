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
        .other-controls { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 1.75rem; }
        .other-category-pills { display: flex; flex-wrap: wrap; gap: 0.5rem; }
        .other-pill { padding: 0.45rem 1rem; border: 1px solid #cbd5e1; border-radius: 999px; background: var(--white); color: var(--primary); font-weight: 600; font-size: 0.9rem; cursor: pointer; transition: all 0.2s ease; }
        .other-pill:hover { border-color: var(--primary); }
        .other-pill.active { background: var(--primary); border-color: var(--primary); color: #fff; }
        .other-sort { padding: 0.45rem 0.9rem; border: 1px solid #cbd5e1; border-radius: 8px; background: var(--white); color: var(--primary); font-weight: 500; font-size: 0.9rem; }
        .other-category-badge { align-self: flex-start; padding: 0.25rem 0.7rem; border-radius: 999px; background: rgba(0, 144, 212, 0.12); color: var(--primary); font-size: 0.78rem; font-weight: 600; }
        .other-card--media { position: relative; padding: 0; min-height: 0; gap: 0; overflow: hidden; }
        .other-card-media { position: relative; aspect-ratio: 16 / 9; width: 100%; overflow: hidden; background: linear-gradient(135deg, var(--primary), var(--secondary)); display: flex; align-items: center; justify-content: center; }
        .other-card-media img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 0.35s ease; }
        .other-card--media:hover .other-card-media img { transform: scale(1.03); }
        .other-card-media-placeholder { color: rgba(255, 255, 255, 0.75); font-size: 2.5rem; }
        .other-card-media .other-category-badge { position: absolute; top: 0.9rem; left: 0.9rem; z-index: 1; background: rgba(255, 255, 255, 0.92); color: var(--primary); backdrop-filter: blur(6px); box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15); }
        .other-card-body { display: flex; flex-direction: column; flex: 1; gap: 0.75rem; padding: 1.5rem 1.75rem 1.75rem; }
        .other-card--media h3 { margin-bottom: 0; font-size: clamp(1.25rem, 2.2vw, 1.45rem); line-height: 1.3; }
        .other-card--media .other-more::after { content: ''; position: absolute; inset: 0; }
        .other-card--media:focus-within { outline: 2px solid var(--secondary); outline-offset: 2px; }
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
                <section aria-labelledby="downloads-heading" data-filter-section="downloads" data-query-param="category">
                    <h2 id="downloads-heading">Downloads</h2>
                    @if ($downloadCategories->isNotEmpty() || $downloads->count() > 1)
                        <div class="other-controls">
                            @if ($downloadCategories->isNotEmpty())
                                <div class="other-category-pills" role="group" aria-label="Filter downloads by category">
                                    <button type="button" class="other-pill active" data-category="all" aria-pressed="true">All</button>
                                    @foreach ($downloadCategories as $category)
                                        <button type="button" class="other-pill" data-category="{{ $category->slug }}" aria-pressed="false">
                                            {{ $category->name }}
                                        </button>
                                    @endforeach
                                    @if ($hasUncategorizedDownloads)
                                        <button type="button" class="other-pill" data-category="uncategorized" aria-pressed="false">Uncategorized</button>
                                    @endif
                                </div>
                            @endif

                            @if ($downloads->count() > 1)
                                <select id="downloads-sort" class="other-sort" data-sort-select aria-label="Sort downloads">
                                    <option value="order">Default Order</option>
                                    <option value="newest">Newest First</option>
                                    <option value="oldest">Oldest First</option>
                                    <option value="title_asc">Title (A–Z)</option>
                                    <option value="title_desc">Title (Z–A)</option>
                                </select>
                            @endif
                        </div>
                    @endif

                    <div class="row g-4" id="downloads-grid" data-filter-grid>
                        @foreach ($downloads as $download)
                            <div class="col-md-6 col-lg-4 resource-item"
                                data-category="{{ $download->category?->slug ?? 'uncategorized' }}"
                                data-order="{{ $loop->index }}"
                                data-date="{{ $download->created_at->timestamp }}"
                                data-title="{{ mb_strtolower($download->title) }}">
                                <article class="other-card">
                                    @if ($download->category)
                                        <span class="other-category-badge">{{ $download->category->name }}</span>
                                    @endif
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
                <section aria-labelledby="pages-heading" data-filter-section="pages" data-query-param="page_category">
                    <h2 id="pages-heading">Resources</h2>
                    @if ($htmlPageCategories->isNotEmpty() || $htmlPages->count() > 1)
                        <div class="other-controls">
                            @if ($htmlPageCategories->isNotEmpty())
                                <div class="other-category-pills" role="group" aria-label="Filter resources by category">
                                    <button type="button" class="other-pill active" data-category="all" aria-pressed="true">All</button>
                                    @foreach ($htmlPageCategories as $category)
                                        <button type="button" class="other-pill" data-category="{{ $category->slug }}" aria-pressed="false">
                                            {{ $category->name }}
                                        </button>
                                    @endforeach
                                    @if ($hasUncategorizedPages)
                                        <button type="button" class="other-pill" data-category="uncategorized" aria-pressed="false">Uncategorized</button>
                                    @endif
                                </div>
                            @endif

                            @if ($htmlPages->count() > 1)
                                <select id="pages-sort" class="other-sort" data-sort-select aria-label="Sort resources">
                                    <option value="order">Default Order</option>
                                    <option value="newest">Newest First</option>
                                    <option value="oldest">Oldest First</option>
                                    <option value="title_asc">Title (A–Z)</option>
                                    <option value="title_desc">Title (Z–A)</option>
                                </select>
                            @endif
                        </div>
                    @endif

                    <div class="row g-4" id="pages-grid" data-filter-grid>
                        @foreach ($htmlPages as $htmlPage)
                            <div class="col-md-6 col-lg-4 resource-item"
                                data-category="{{ $htmlPage->category?->slug ?? 'uncategorized' }}"
                                data-order="{{ $loop->index }}"
                                data-date="{{ $htmlPage->created_at->timestamp }}"
                                data-title="{{ mb_strtolower($htmlPage->title) }}">
                                <article class="other-card other-card--media">
                                    <div class="other-card-media">
                                        @if ($htmlPage->category)
                                            <span class="other-category-badge">{{ $htmlPage->category->name }}</span>
                                        @endif
                                        @if ($htmlPage->og_image_url)
                                            <img src="{{ $htmlPage->og_image_url }}" alt="" loading="lazy">
                                        @else
                                            <i class="fas fa-file-alt other-card-media-placeholder" aria-hidden="true"></i>
                                        @endif
                                    </div>
                                    <div class="other-card-body">
                                        <h3>{{ $htmlPage->title }}</h3>
                                        <a class="other-more" href="{{ route('other.show', $htmlPage->slug) }}">
                                            Open <i class="fas fa-arrow-right" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                </article>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </main>
    </div>
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const params = new URLSearchParams(window.location.search);

            document.querySelectorAll('[data-filter-section]').forEach(section => {
                const grid = section.querySelector('[data-filter-grid]');
                if (!grid) {
                    return;
                }

                const pills = Array.from(section.querySelectorAll('.other-pill[data-category]'));
                const sortSelect = section.querySelector('[data-sort-select]');
                const items = Array.from(grid.querySelectorAll('.resource-item'));

                function filterCategory(category) {
                    pills.forEach(pill => {
                        const active = pill.dataset.category === category;
                        pill.classList.toggle('active', active);
                        pill.setAttribute('aria-pressed', active ? 'true' : 'false');
                    });

                    items.forEach(item => {
                        item.classList.toggle('d-none', category !== 'all' && item.dataset.category !== category);
                    });
                }

                function sortItems(mode) {
                    const sorted = [...items].sort((a, b) => {
                        switch (mode) {
                            case 'newest':
                                return Number(b.dataset.date) - Number(a.dataset.date) || Number(a.dataset.order) - Number(b.dataset.order);
                            case 'oldest':
                                return Number(a.dataset.date) - Number(b.dataset.date) || Number(a.dataset.order) - Number(b.dataset.order);
                            case 'title_asc':
                                return a.dataset.title.localeCompare(b.dataset.title);
                            case 'title_desc':
                                return b.dataset.title.localeCompare(a.dataset.title);
                            default:
                                return Number(a.dataset.order) - Number(b.dataset.order);
                        }
                    });

                    sorted.forEach(item => grid.appendChild(item));
                }

                pills.forEach(pill => {
                    pill.addEventListener('click', () => filterCategory(pill.dataset.category));
                });

                if (sortSelect) {
                    sortSelect.addEventListener('change', () => sortItems(sortSelect.value));
                }

                const queryParam = section.dataset.queryParam;
                const initialCategory = queryParam ? params.get(queryParam) : null;
                if (initialCategory && pills.some(pill => pill.dataset.category === initialCategory)) {
                    filterCategory(initialCategory);
                }
            });
        });
    </script>
@endsection
