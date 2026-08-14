@extends('new.layouts.sidebar')

@push('seo')
    {!! \App\Helpers\SeoHelper::meta('Meet Our Team', 'Get to know the partners, directors, and professional staff at Roshan Kumar & Associates.', 'our team, partners, experts, team members, professional staff, Nepal') !!}
@endpush

@section('styles')
    <link rel="stylesheet" href="@versionedAsset('css/ourteam.css')">
    @include('new.layouts.links')
@endsection

@section('content')
    <div class="rka-scope" id="main-content">
        <main>
            <!-- Hero Section -->
            <section class="hero-section">
                <div class="hero-content gsap-animate">
                    <h1>Meet Our Team</h1>
                    <p>Meet our team of dedicated professionals delivering exceptional results for our clients.</p>
                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a href="{{ route('careers') }}" class="btn-primary-filled"><i class="fas fa-briefcase"></i> Join Our
                            Team</a>
                        <a href="{{ route('contact') }}" class="btn-primary-outline"><i class="fas fa-envelope"></i> Contact
                            Us</a>
                    </div>
                </div>
            </section>

            <!-- Team Section -->
            <section class="team-section">
                <div class="section-container">
                    <h2 class="gsap-animate">Meet Our Team</h2>
                    <p class="lead gsap-animate">Meet our team of dedicated professionals delivering exceptional results for
                        our clients.</p>
                    <div class="row g-3">
                        @foreach ($teams as $index => $team)
                            <div class="col-lg-4 col-md-6 col-12 gsap-animate d-flex align-items-stretch" data-delay="{{ ($index % 3) * 0.08 }}">
                                <div class="team-card w-100">
                                    @if ($team->image)
                                        <img src="{{ Storage::url($team->image) }}" alt="{{ $team->name }}"
                                            class="gsap-image">
                                    @else
                                        <img src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?q=80&w=400&auto=format&fit=crop"
                                            alt="{{ $team->name }}" class="gsap-image">
                                    @endif
                                    <div class="content">
                                        <h3><span class="name-text" title="{{ $team->name }}">{{ $team->name }}</span></h3>
                                        <p class="role" title="{{ $team->position }}">{{ $team->position }}</p>
                                        <div class="team-bio">
                                            <p class="bio">{{ $team->bio }}</p>
                                        </div>
                                        <button type="button" class="read-more-btn" data-bs-toggle="modal"
                                            data-bs-target="#teamModal"
                                            aria-label="Read more about {{ $team->name }}">Read More</button>

                                        @if ($team->linkedin_url || $team->twitter_url || $team->email)
                                            <div class="social-links mt-3">
                                                @if ($team->email)
                                                    <a href="mailto:{{ $team->email }}" class="text-primary me-2"
                                                        title="Email">
                                                        <i class="fas fa-envelope"></i>
                                                    </a>
                                                @endif
                                                @if ($team->linkedin_url)
                                                    <a href="{{ $team->linkedin_url }}" target="_blank"
                                                        class="text-primary me-2" title="LinkedIn">
                                                        <i class="fab fa-linkedin-in"></i>
                                                    </a>
                                                @endif
                                                @if ($team->twitter_url)
                                                    <a href="{{ $team->twitter_url }}" target="_blank"
                                                        class="text-primary me-2" title="Twitter">
                                                        <i class="fab fa-twitter"></i>
                                                    </a>
                                                @endif

                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        </main>
    </div>
    @include('new.layouts.contactusform')

    <!-- Team Member Modal -->
    <div class="modal fade" id="teamModal" tabindex="-1" aria-labelledby="teamModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="teamModalLabel">Team Member</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="team-modal-image text-center mb-4">
                        <img id="teamModalImage" src="" alt="" class="team-modal-img">
                    </div>
                    <h3 id="teamModalName" class="text-center"></h3>
                    <p id="teamModalPosition" class="text-center team-modal-position"></p>
                    <p id="teamModalBio"></p>
                    <div id="teamModalSocialLinks" class="social-links mt-4 text-center justify-content-center" style="display: none;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- GSAP and ScrollTrigger -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/ScrollTrigger.min.js"></script>
    <script>
        $(document).ready(function() {
            // Team Modal - populate with selected member's details
            $('.team-card .read-more-btn').on('click', function() {
                var $card = $(this).closest('.team-card');
                var image = $card.find('img').attr('src');
                var name = $card.find('h3 .name-text').text().trim() || $card.find('h3').text().trim();
                var position = $card.find('.role').text().trim();
                var bio = $card.find('.bio').text().trim();
                var $socialLinks = $card.find('.social-links');

                $('#teamModalImage').attr('src', image).attr('alt', name);
                $('#teamModalName').text(name);
                $('#teamModalPosition').text(position);
                $('#teamModalBio').text(bio);

                if ($socialLinks.length && $socialLinks.children().length > 0) {
                    $('#teamModalSocialLinks').html($socialLinks.html()).css('display', 'flex');
                } else {
                    $('#teamModalSocialLinks').empty().hide();
                }
            });
        });

        // GSAP Animations
        window.addEventListener('load', function() {
            gsap.registerPlugin(ScrollTrigger);

            // General reveal animations for text and cards
            gsap.utils.toArray('.gsap-animate').forEach((el) => {
                const delay = parseFloat(el.getAttribute('data-delay')) || 0;
                gsap.fromTo(el, {
                    opacity: 0,
                    y: 40
                }, {
                    opacity: 1,
                    y: 0,
                    duration: 1,
                    delay,
                    ease: 'power4.out',
                    scrollTrigger: {
                        trigger: el,
                        start: 'top 85%',
                        once: true,
                        invalidateOnRefresh: true
                    }
                });
            });

            // Button animations
            gsap.utils.toArray('.btn-primary-filled, .btn-primary-outline').forEach((btn) => {
                gsap.fromTo(btn, {
                    opacity: 0,
                    scale: 0.9
                }, {
                    opacity: 1,
                    scale: 1,
                    duration: 0.8,
                    ease: 'power4.out',
                    scrollTrigger: {
                        trigger: btn,
                        start: 'top 90%',
                        once: true
                    }
                });
            });

            // Team card image animations
            gsap.utils.toArray('.gsap-image').forEach((img, i) => {
                gsap.fromTo(img, {
                    opacity: 0,
                    scale: 0.8
                }, {
                    opacity: 1,
                    scale: 1,
                    duration: 0.8,
                    delay: i * 0.08,
                    ease: 'power4.out',
                    scrollTrigger: {
                        trigger: img,
                        start: 'top 85%',
                        once: true
                    }
                });
            });

            // Team card animations
            gsap.utils.toArray('.team-card').forEach((card, i) => {
                gsap.fromTo(card, {
                    opacity: 0,
                    y: 20
                }, {
                    opacity: 1,
                    y: 0,
                    duration: 0.8,
                    delay: i * 0.08,
                    ease: 'power4.out',
                    scrollTrigger: {
                        trigger: card,
                        start: 'top 85%',
                        once: true
                    }
                });
            });

            // Recalc positions after images affect layout
            ScrollTrigger.refresh();
        });
    </script>
@endsection
