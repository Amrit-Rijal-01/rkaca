<link rel="stylesheet" href="@versionedAsset('css/footer.css')">
<div class="rka-footer-scope">
    <footer class="footer">
        <div class="section-container">
            <div class="footer-grid text-justify">
                <div class="gsap-animate floating-element">
                    <h3>About Us</h3>
                    <p>{{ $footerSetting->company_name ?? 'Roshan Kumar & Associates' }} is a premier chartered
                        accountancy firm in Nepal, delivering expert audit, tax, risk advisory, and consulting
                        services for sustainable growth.</p>
                    <p class="company-tagline">
                        {{ $footerSetting->company_tagline ?? 'Your trusted partner for financial excellence.' }}
                    </p>
                    @if ($footerSetting && $footerSetting->company_slogan)
                        <p class="company-slogan">{{ $footerSetting->company_slogan }}</p>
                    @endif
                    <div style="margin-top: 1rem; margin-bottom: 0.5rem;">
                        <a href="https://wa.me/9779860675996" target="_blank" rel="noopener noreferrer"
                            style="display: inline-flex; align-items: center; gap: 8px; color: #25d366; text-decoration: none; font-size: 0.95rem; font-weight: 600; transition: opacity 0.2s ease;">
                            <img src="{{ asset('images/whatsapp.svg') }}" alt="WhatsApp" style="width: 22px; height: 22px; vertical-align: middle;">
                            <span>Chat on WhatsApp</span>
                        </a>
                    </div>
                    <div class="social-icons">
                        <a href="https://wa.me/9779860675996" target="_blank" rel="noopener noreferrer" title="WhatsApp"
                            aria-label="Chat on WhatsApp">
                            <img src="{{ asset('images/whatsapp.svg') }}" alt="WhatsApp" style="width: 24px; height: 24px;">
                        </a>
                        @if ($footerSetting && $footerSetting->social_links && is_array($footerSetting->social_links))
                            @if (!empty($footerSetting->social_links['linkedin']))
                                <a href="{{ $footerSetting->social_links['linkedin'] }}" title="LinkedIn"
                                    aria-label="Follow us on LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                            @endif
                            @if (!empty($footerSetting->social_links['twitter']))
                                <a href="{{ $footerSetting->social_links['twitter'] }}" title="Twitter"
                                    aria-label="Follow us on Twitter"><i class="fab fa-twitter"></i></a>
                            @endif
                            @if (!empty($footerSetting->social_links['facebook']))
                                <a href="{{ $footerSetting->social_links['facebook'] }}" title="Facebook"
                                    aria-label="Follow us on Facebook"><i class="fab fa-facebook-f"></i></a>
                            @endif
                            @if (!empty($footerSetting->social_links['instagram']))
                                <a href="{{ $footerSetting->social_links['instagram'] }}" title="Instagram"
                                    aria-label="Follow us on Instagram"><i class="fab fa-instagram"></i></a>
                            @endif
                        @else
                            <a href="#" title="LinkedIn" aria-label="Follow us on LinkedIn"><i
                                    class="fab fa-linkedin-in"></i></a>
                            <a href="#" title="Twitter" aria-label="Follow us on Twitter"><i
                                    class="fab fa-twitter"></i></a>
                            <a href="#" title="Facebook" aria-label="Follow us on Facebook"><i
                                    class="fab fa-facebook-f"></i></a>
                            <a href="#" title="Instagram" aria-label="Follow us on Instagram"><i
                                    class="fab fa-instagram"></i></a>
                        @endif
                    </div>
                </div>
                @php
                    $footerServices = \Illuminate\Support\Facades\Cache::remember('footer_services_links', 3600, function () {
                        return \Illuminate\Support\Facades\DB::table('services')
                            ->select('id', 'title', 'slug')
                            ->where('status', 'active')
                            ->where('is_sub_service', 0)
                            ->whereNull('parent_id')
                            ->orderBy('sort_order', 'asc')
                            ->limit(5)
                            ->get();
                    });
                @endphp
                <div class="gsap-animate">
                    <h3>Services</h3>
                    <div class="footer-links">
                        @foreach ($footerServices as $service)
                            <a href="{{ route('serviceDetails', $service->slug) }}">{{ $service->title }}</a>
                        @endforeach
                    </div>
                </div>

                <div class="gsap-animate">
                    <h3>Quick Links</h3>
                    <div class="footer-links">
                        @if ($footerSetting && $footerSetting->quick_links && is_array($footerSetting->quick_links))
                            @foreach ($footerSetting->quick_links as $link)
                                @if (isset($link['label']) && isset($link['url']))
                                    <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                                @endif
                            @endforeach
                        @else
                            <a href="/industries">Industries</a>
                            <a href="/about">About Us</a>
                            <a href="https://wa.me/9779860675996" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                            <a href="/careers">Careers</a>
                            <a href="/contact">Contact Us</a>
                            <a href="/blog">Insights</a>
                        @endif
                    </div>
                </div>

                <div class="gsap-animate floating-element">
                    <h3>Stay Connected</h3>
                    <p>Subscribe to receive the latest insights, industry updates, and expert analysis from our team
                        of professionals.</p>
                    @if ($footerSetting && ($footerSetting->address || $footerSetting->phone || $footerSetting->email))
                        <div class="contact-info" style="margin-bottom: 15px; font-size: 14px; color: #94a3b8;">
                            @if ($footerSetting->address)
                                <p><i class="fas fa-map-marker-alt"
                                        style="margin-right: 8px;"></i>{{ $footerSetting->address }}</p>
                            @endif
                            @if ($footerSetting->phone)
                                <p><i class="fas fa-phone"
                                        style="margin-right: 8px;"></i>{{ $footerSetting->phone }}</p>
                            @endif
                            @if ($footerSetting->email)
                                <p><i class="fas fa-envelope"
                                        style="margin-right: 8px;"></i>{{ $footerSetting->email }}</p>
                            @endif
                        </div>
                    @endif
                    <div class="newsletter">
                        <form onsubmit="handleNewsletterSubmit(event)" role="form"
                            aria-label="Newsletter subscription">
                            <input type="email" placeholder="Enter your email address" required
                                aria-label="Email address">
                            <button type="submit">Subscribe</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="footer-bottom gsap-animate">
                <p>{{ $footerSetting->copyright_text ?? '© 2025 Roshan Kumar & Associates. All rights reserved.' }}
                </p>
            </div>
        </div>
    </footer>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof gsap !== 'undefined' && typeof ScrollTrigger !== 'undefined') {
            gsap.fromTo('.rka-footer-scope .gsap-animate', {
                opacity: 0,
                y: 30
            }, {
                opacity: 1,
                y: 0,
                duration: 0.8,
                stagger: 0.15,
                ease: 'power2.out',
                scrollTrigger: {
                    trigger: '.rka-footer-scope .footer',
                    start: 'top 90%',
                    once: true
                }
            });
        }
    });

    function handleNewsletterSubmit(event) {
        event.preventDefault();
        const email = event.target.querySelector('input').value;
        const button = event.target.querySelector('button');
        const originalText = button.textContent;
        button.textContent = 'Subscribed!';
        button.style.background = 'linear-gradient(135deg, #10b981, #059669)';

        setTimeout(() => {
            button.textContent = originalText;
            button.style.background = '';
            event.target.reset();
        }, 2000);
    }
</script>
