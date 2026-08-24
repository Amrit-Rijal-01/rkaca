@extends('new.layouts.sidebar')

@push('seo')
    {!! \App\Helpers\SeoHelper::meta('Home', 'Welcome to Roshan Kumar & Associates, Chartered Accountants. We provide professional audit, tax, advisory, and consulting services in Nepal.', 'chartered accountants, audit, tax compliance, financial advisory, Nepal') !!}
@endpush

@section('styles')
    <link rel="stylesheet" href="@versionedAsset('css/home.css')">
    <!-- Slick Slider CSS (Non-render-blocking) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.9.0/slick.min.css" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.9.0/slick-theme.min.css" media="print" onload="this.media='all'">
    <noscript>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.9.0/slick.min.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.9.0/slick-theme.min.css">
    </noscript>
    <style>
        /* Critical CSS: Prevent hero slider CLS before Slick JS initializes */
        .hero-section { min-height: 80vh; overflow: hidden; }
        .hero-slider { min-height: 80vh; }
        .hero-slider:not(.slick-initialized) { display: block; overflow: hidden; height: 80vh; }
        .hero-slider:not(.slick-initialized) .hero-slide:not(:first-child) { display: none !important; }
        .hero-slider:not(.slick-initialized) .hero-slide:first-child { display: flex !important; height: 80vh; }
    </style>
@endsection

@section('content')
    <div class="rka-scope">
        <main>
            <!-- Hero Section -->
            <section class="hero-section">
                <div class="hero-slider">
                    @if ($jumbotrons && $jumbotrons->isNotEmpty())
                        @foreach ($jumbotrons as $index => $jumbotron)
                            <div class="hero-slide hero-slide-{{ $index + 1 }}"
                                style="background-image: linear-gradient(135deg, rgba(0, 33, 63, 0.75), rgba(0, 144, 212, 0.65)), url('{{ $jumbotron->background_image_url ?: 'https://images.unsplash.com/photo-1559526324-4b87b5e36e44?q=80&w=1600&auto=format&fit=crop' }}'); background-position: center; background-size: cover; background-repeat: no-repeat;">
                                <div class="hero-content gsap-animate">
                                    <h1>{{ $jumbotron->title }}</h1>
                                    <p>{{ $jumbotron->subtitle }}</p>
                                    <div class="d-flex flex-wrap justify-content-center gap-3">
                                        @if (!empty($jumbotron->button_text))
                                            <a href="{{ $jumbotron->button_link ?: '/contact' }}" class="btn-primary-filled">{{ $jumbotron->button_text }} <i
                                                    class="fas fa-arrow-right"></i></a>
                                        @endif
                                        <a href="{{ $jumbotron->button_link ?: '/about' }}" class="btn-primary-outline">Learn More <i
                                                class="fas fa-arrow-right"></i></a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="hero-slide hero-slide-1"
                            style="background-image: linear-gradient(135deg, rgba(0, 33, 63, 0.75), rgba(0, 144, 212, 0.65)), url('https://images.unsplash.com/photo-1559526324-4b87b5e36e44?q=80&w=1600&auto=format&fit=crop'); background-position: center; background-size: cover; background-repeat: no-repeat;">
                            <div class="hero-content gsap-animate">
                                <h1>Welcome to Roshan Kumar & Associates</h1>
                                <p>Your trusted partner for comprehensive accounting, taxation, and business advisory services in Nepal.</p>
                                <div class="d-flex flex-wrap justify-content-center gap-3">
                                    <a href="/contact" class="btn-primary-filled">Get Started <i class="fas fa-arrow-right"></i></a>
                                    <a href="/about" class="btn-primary-outline">Learn More <i class="fas fa-arrow-right"></i></a>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </section>
            <div class="home-main-container">
                <!-- Latest Insights -->
                <section class="home-insights-section">
                    <div class="section-container">
                        <h2 class="gsap-animate">Latest Insights</h2>
                        <p class="lead gsap-animate">Stay updated with our latest insights and expert commentary.</p>
                        <div class="row g-4">
                            @foreach ($insights as $index => $insight)
                                <div class="col-12 col-md-6 col-lg-4 gsap-animate" data-delay="{{ $index * 0.1 }}">
                                    <a href="{{ route('insights.detail', $insight->slug) }}" class="article-card-link" style="text-decoration: none; color: inherit; display: block;">
                                        <div class="article-card" @if($insight->featured_image) style="background-image: url('{{ asset('storage/' . $insight->featured_image) }}'); background-size: cover; background-position: center;" @endif>
                                            @if($insight->featured_image)
                                                <div class="card-img-overlay"></div>
                                            @endif
                                            <span class="category-badge-normal">{{ $insight->category }}</span>
                                            <div class="default-title">
                                                <h3>{{ $insight->title }}</h3>
                                            </div>
                                            <div class="content-overlay">
                                                <div class="content-details">
                                                    <h3>{{ $insight->title }}</h3>
                                                    <p>{{ $insight->excerpt }}</p>
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                        <div class="btn-all-container gsap-animate">
                            <a href="{{ route('insights') }}" class="btn-all">View All Insights <i class="fas fa-arrow-right"></i></a>
                        </div>
                    </div>
                </section>

                <!-- Key Statistics -->
                <section class="stats-section">
                    <div class="section-container">
                        <h2 class="gsap-animate">Our Impact by the Numbers</h2>
                        <div class="row g-4">
                            @foreach ($stats as $index => $stat)
                                <div class="col-6 col-md-3">
                                    <div class="stat-item gsap-animate" data-delay="{{ $index * 0.1 }}">
                                        <div class="stat-number" data-target="{{ $stat['number'] ?? 0 }}">
                                            {{ $stat['number'] ?? 0 }}+</div>
                                        <div class="stat-label">{{ $stat['label'] }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

                <!-- Core Services -->
                <section class="services-section">
                    <div class="section-container">
                        <h2 class="gsap-animate">Our Core Services</h2>
                        <p class="lead gsap-animate">Comprehensive chartered accountancy services designed to drive your
                            business forward with precision, integrity, and strategic insight.</p>
                        <div class="row g-4">
                            @foreach ($services as $index => $service)
                                <div class="col-md-6 col-lg-4 gsap-animate" data-delay="{{ $index * 0.1 }}">
                                    <div class="service-card">
                                        <h3>{{ $service->title }}</h3>
                                        <p>{{ $service->description }}</p>
                                        <a href="{{ route('serviceDetails', $service->slug) }}" class="learn-more">Learn More
                                            <i class="fas fa-arrow-right"></i></a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <a href="/services" class="btn-all gsap-animate">View Services</a>
                    </div>
                </section>

                <!-- Why Choose Us -->
                <section class="why-choose-us">
                    <div class="section-container">
                        <h2 class="gsap-animate">Why Choose
                            {{ $footerSetting ? $footerSetting->company_name : 'Roshan Kumar & Associates' }}</h2>
                        <p class="lead gsap-animate">Partner with us for unmatched expertise, innovative solutions, and a
                            dedication to your business success.</p>
                        <div class="why-choose-grid">
                            <div class="why-choose-image gsap-animate">
                                <img src="https://images.unsplash.com/photo-1600880292203-757bb62b4baf?ixlib=rb-4.0.3&q=85&fm=jpg&crop=entropy&cs=srgb&w=800&h=600"
                                    alt="Team collaboration" width="800" height="600" loading="lazy" decoding="async" class="w-100">
                            </div>
                            @foreach ($why_choose_us as $index => $item)
                                <div class="feature-item gsap-animate choice-card-{{ $index + 1 }}">
                                    <div class="feature-icon"><i class="{{ $item->icon }}"></i></div>
                                    <div>
                                        <h4 class="feature-title">{{ $item->title }}</h4>
                                        <p class="feature-description">{{ $item->description }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

                <!-- Industries We Serve -->
                <section class="industries-section">
                    <div class="section-container">
                        <h2 class="gsap-animate">Industries We Serve</h2>
                        <p class="lead gsap-animate">Deep industry expertise across diverse sectors, bringing specialized
                            knowledge to meet your unique challenges.</p>
                        <div class="row g-4">
                            @foreach ($industries as $index => $industry)
                                <div class="col-6 col-md-3 gsap-animate" data-delay="{{ $index * 0.1 }}">
                                    <div class="industry-item">
                                        <div class="industries-icon">
                                            <svg width="40" height="40" viewBox="0 0 24 24" fill="none"
                                                stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                                stroke-linejoin="round" class="stat-svg-icon">
                                                @if (!empty($industry->svg_icon))
                                                    <path d="{{ $industry->svg_icon }}" />
                                                @else
                                                    {{-- Default fallback icon (factory) --}}
                                                    <path d="M2 20a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8l-7 5V8l-7 5V4a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z" />
                                                    <path d="M17 18h1" />
                                                    <path d="M12 18h1" />
                                                    <path d="M7 18h1" />
                                                @endif
                                            </svg>
                                        </div>

                                        <p class="industry-name">{{ $industry->name }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <a href="/industries" class="btn-all gsap-animate">View All Industries</a>
                    </div>
                </section>
                @include('new.layouts.contactusform')

                <!-- Call to Action -->
                <section class="cta-section">
                    <div class="section-container">
                        <div class="gsap-animate">
                            <h2>Elevate Your Business Today</h2>
                            <p>Join forces with {{ $footerSetting ? $footerSetting->company_name : 'Roshan Kumar & Associates' }} to
                                unlock expert guidance and transformative solutions
                                tailored to your needs.</p>
                            <div class="cta-buttons">
                                <a href="/contact" class="btn-primary-filled">Get Started Now <i
                                        class="fas fa-arrow-right"></i></a>
                                <a href="/services" class="btn-primary-outline">Discover Our Services <i
                                        class="fas fa-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- jQuery & Slick Slider JS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.9.0/slick.min.js"></script>
    <script>
        $(document).ready(function() {
            $('.hero-slider').slick({
                dots: false,
                infinite: true,
                speed: 800,
                fade: true,
                cssEase: 'cubic-bezier(0.4, 0, 0.2, 1)',
                autoplay: true,
                autoplaySpeed: 5000,
                arrows: false,
                pauseOnHover: true,
                pauseOnFocus: true,
                responsive: [{
                        breakpoint: 768,
                        settings: {
                            speed: 600,
                            autoplaySpeed: 4000
                        }
                    },
                    {
                        breakpoint: 576,
                        settings: {
                            speed: 500,
                            autoplaySpeed: 3500
                        }
                    }
                ]
            });

            $('.hero-slider').on('beforeChange', function(event, slick, currentSlide, nextSlide) {
                if (typeof gsap !== 'undefined') {
                    const nextContent = $(slick.$slides[nextSlide]).find('.hero-content');
                    gsap.fromTo(nextContent, {
                        opacity: 0,
                        y: 30
                    }, {
                        opacity: 1,
                        y: 0,
                        duration: 0.8,
                        ease: 'power2.out'
                    });
                }
            });
        });

        // Equalize industry card text heights: find the card using the most
        // text lines and force all name containers to that many line heights.
        function equalizeIndustryNames() {
            const names = document.querySelectorAll('.industries-section .industry-name');
            if (!names.length) return;

            names.forEach((el) => (el.style.minHeight = ''));

            let maxLines = 1;
            names.forEach((el) => {
                const styles = getComputedStyle(el);
                const lineHeight = parseFloat(styles.lineHeight) || parseFloat(styles.fontSize) || 16;
                const lines = Math.max(1, Math.round(el.scrollHeight / lineHeight));
                if (lines > maxLines) maxLines = lines;
            });

            if (maxLines <= 1) return;

            const ref = getComputedStyle(names[0]);
            const lineHeight = parseFloat(ref.lineHeight) || parseFloat(ref.fontSize) || 16;
            names.forEach((el) => (el.style.minHeight = maxLines * lineHeight + 'px'));
        }

        let industryResizeTimer;
        window.addEventListener('resize', () => {
            clearTimeout(industryResizeTimer);
            industryResizeTimer = setTimeout(equalizeIndustryNames, 150);
        });
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(equalizeIndustryNames);
        }
        window.addEventListener('load', equalizeIndustryNames);

        // Initialize GSAP Animations
        function initAnimations() {
            if (typeof gsap === 'undefined' || typeof ScrollTrigger === 'undefined') return;

            gsap.registerPlugin(ScrollTrigger);
            const nf = new Intl.NumberFormat();

            function animateNumber(num) {
                const target = parseInt(num.getAttribute('data-target'), 10);
                if (!Number.isFinite(target)) return;

                const obj = { val: 0 };
                gsap.to(obj, {
                    val: target,
                    duration: 1.5,
                    ease: 'power2.out',
                    onUpdate: () => {
                        num.textContent = nf.format(Math.round(obj.val)) + '+';
                    }
                });
            }

            gsap.utils.toArray('.gsap-animate').forEach((el) => {
                const delay = parseFloat(el.getAttribute('data-delay')) || 0;
                const statNum = el.querySelector('.stat-number');
                if (statNum) {
                    statNum.textContent = '0+';
                }

                gsap.fromTo(el, {
                    opacity: 0,
                    y: 30
                }, {
                    opacity: 1,
                    y: 0,
                    duration: 0.8,
                    delay: delay,
                    ease: 'power2.out',
                    scrollTrigger: {
                        trigger: el,
                        start: 'top 88%',
                        once: true
                    },
                    onStart: () => {
                        if (statNum) {
                            animateNumber(statNum);
                        }
                    }
                });
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initAnimations);
        } else {
            initAnimations();
        }
    </script>
@endsection
