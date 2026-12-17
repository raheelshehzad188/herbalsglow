@php
    $assets = $assets_url ?? asset('theme5') . '/';
    $phone = $setting->phone ?? $setting->mobile ?? '0300 1819306';
    $email = $setting->email ?? 'info@haircolors.pk';
    $siteName = $setting->site_title ?? 'Hair Colors';
    $footerLogoPath = trim((string) (($setting->wlogo ?? '') !== '' ? $setting->wlogo : ($setting->logo ?? '')));
    $footerLogoUrl = $footerLogoPath !== '' ? storefront_img($footerLogoPath) : '';
    $whatsappRaw = trim((string) ($setting->whatsapp ?? $setting->phone ?? $phone ?? ''));
    $whatsappNumber = preg_replace('/\D+/', '', $whatsappRaw);
    if ($whatsappNumber !== '' && strpos($whatsappNumber, '92') !== 0) {
        $whatsappNumber = ltrim($whatsappNumber, '0');
        if ($whatsappNumber !== '' && strpos($whatsappNumber, '92') !== 0) {
            $whatsappNumber = '92' . $whatsappNumber;
        }
    }
    $whatsappUrl = $whatsappNumber !== '' ? ('https://wa.me/' . $whatsappNumber) : null;
@endphp
<footer class="footer" id="contact">
    <div class="container">
        <div class="footer__grid">
            <div class="footer__brand">
                <a class="logo logo--light {{ $footerLogoUrl ? 'logo--image' : '' }}" href="{{ url('/') }}" aria-label="{{ $siteName }} home">
                    @if($footerLogoUrl)
                        <img class="logo__img" src="{{ $footerLogoUrl }}" alt="{{ $siteName }}">
                    @else
                        <span class="logo__text">
                            <span class="logo__word">HAIR</span>
                            <span class="logo__sub">COLORS</span>
                        </span>
                    @endif
                </a>
                <p>Premium hair color products for a more confident and beautiful you. 100% original products with fast delivery across Pakistan.</p>
                @php
                    $socialLinks = [];
                    foreach ([
                        'facebook' => 'Facebook',
                        'instagram' => 'Instagram',
                        'youtube' => 'YouTube',
                        'tiktok' => 'TikTok',
                        'twitter' => 'X',
                        'pinterest' => 'Pinterest',
                    ] as $socialKey => $socialLabel) {
                        $socialUrl = trim((string) ($setting->{$socialKey} ?? ''));
                        if ($socialUrl !== '' && preg_match('#^https?://#i', $socialUrl)) {
                            $socialLinks[] = ['key' => $socialKey, 'label' => $socialLabel, 'url' => $socialUrl];
                        }
                    }
                    if ($whatsappUrl) {
                        $socialLinks[] = ['key' => 'whatsapp', 'label' => 'WhatsApp', 'url' => $whatsappUrl];
                    }
                @endphp
                @if($socialLinks)
                <ul class="socials">
                    @foreach($socialLinks as $social)
                        <li>
                            <a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['label'] }}">
                                @if($social['key'] === 'twitter')
                                    <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path fill="currentColor" d="M14.7 10.3 22.4 1.5h-1.8l-6.7 7.6L8.6 1.5H1.8l8.1 11.5L1.5 22.5h1.8l7.1-8.1 5.7 8.1h6.8l-8.2-12.2Zm-2.5 2.9-.8-1.2L4.3 2.9h2.8l5.3 7.5.8 1.2 6.9 9.8h-2.8l-5.1-7.2Z"/></svg>
                                @elseif($social['key'] === 'pinterest')
                                    <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path fill="currentColor" d="M12.3 2C7 2 4 5.6 4 9.7c0 2.3 1.3 5.1 3.3 6 .3.1.5 0 .6-.3l.2-.9c.1-.2 0-.3-.1-.5-.4-.5-.7-1.3-.7-2.1 0-2.7 2-5.3 5.4-5.3 2.9 0 5 2 5 4.8 0 3.2-1.6 5.4-3.7 5.4-1.2 0-2.1-1-1.8-2.2.3-1.4.9-2.9.9-3.9 0-.9-.5-1.6-1.5-1.6-1.2 0-2.1 1.2-2.1 2.8 0 1 .3 1.7.3 1.7l-1.3 5.5c-.4 1.6-.1 3.6-.1 3.8 0 .1.1.1.2.1.1-.2 1.6-2.2 2.1-4.2.1-.5.8-3 .8-3 .4.8 1.6 1.4 2.8 1.4 3.7 0 6.4-3.4 6.4-7.6C20.9 5.3 17.4 2 12.3 2Z"/></svg>
                                @else
                                    <svg class="icon" aria-hidden="true"><use href="#i-{{ $social['key'] }}"></use></svg>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
                @endif
            </div>
            @php
                $footerCol1 = $nav_footer ?? (function_exists('nav_menu') ? nav_menu('footer') : collect());
                $footerCol2 = $nav_footer_2 ?? (function_exists('nav_menu') ? nav_menu('footer_2') : collect());
            @endphp
            <div class="footer__col">
                <h3>Quick Links</h3>
                <ul>
                    @forelse($footerCol1 as $item)
                        <li><a href="{{ $item->href }}" @if($item->target === '_blank') target="_blank" rel="noopener" @endif>{{ $item->title }}</a></li>
                    @empty
                        <li><a href="{{ url('/') }}">Home</a></li>
                        <li><a href="{{ url('/shop') }}">Shop</a></li>
                        <li><a href="{{ url('/collections') }}">Hair Colors</a></li>
                        <li><a href="{{ url('/about') }}">About Us</a></li>
                        <li><a href="{{ url('/contact') }}">Contact Us</a></li>
                    @endforelse
                </ul>
            </div>
            <div class="footer__col">
                <h3>Customer Service</h3>
                <ul>
                    @forelse($footerCol2 as $item)
                        <li><a href="{{ $item->href }}" @if($item->target === '_blank') target="_blank" rel="noopener" @endif>{{ $item->title }}</a></li>
                    @empty
                        <li><a href="{{ url('/login') }}">My Account</a></li>
                        <li><a href="{{ url('/track_order') }}">Track Order</a></li>
                        <li><a href="{{ url('/faq') }}">FAQs</a></li>
                        <li><a href="{{ url('/cart') }}">Cart</a></li>
                    @endforelse
                </ul>
            </div>
            <div class="footer__col footer__contact">
                <h3>Contact Info</h3>
                <ul>
                    <li><svg class="icon" aria-hidden="true"><use href="#i-phone"></use></svg><a href="tel:{{ $phone }}">{{ $phone }}</a></li>
                    <li><svg class="icon" aria-hidden="true"><use href="#i-mail"></use></svg><a href="mailto:{{ $email }}">{{ $email }}</a></li>
                    <li><svg class="icon" aria-hidden="true"><use href="#i-map-pin"></use></svg>Lahore, Pakistan</li>
                </ul>
            </div>
            <div class="footer__col footer__news">
                <h3>Newsletter</h3>
                <p>Subscribe to get special offers, new arrivals and beauty tips.</p>
                <form class="newsletter" data-newsletter novalidate>
                    <input type="email" name="email" placeholder="Your Email Address" aria-label="Your email address" required>
                    <button type="submit">Subscribe</button>
                </form>
                <p class="newsletter__msg" data-newsletter-msg role="status"></p>
                <ul class="payments" aria-label="Accepted payment methods">
                    <li><img src="{{ $assets }}images/icons/visa.svg" alt="Visa" width="52" height="30"></li>
                    <li><img src="{{ $assets }}images/icons/mastercard.svg" alt="Mastercard" width="52" height="30"></li>
                    <li><img src="{{ $assets }}images/icons/easypaisa.svg" alt="Easypaisa" width="52" height="30"></li>
                    <li><img src="{{ $assets }}images/icons/jazzcash.svg" alt="JazzCash" width="52" height="30"></li>
                </ul>
            </div>
        </div>
        <p class="footer__copy">&copy; {{ date('Y') }} Hair Colors. All Rights Reserved.</p>
    </div>
</footer>
@if($whatsappUrl)
<a href="{{ $whatsappUrl }}" class="hc-whatsapp" target="_blank" rel="noopener" aria-label="Chat on WhatsApp">
    <svg viewBox="0 0 32 32" width="30" height="30" aria-hidden="true" focusable="false">
        <path fill="currentColor" d="M16.1 3C9.5 3 4.1 8.3 4.1 14.9c0 2.6.8 5 2.2 7L4 29l7.3-2.2c1.9 1.1 4.1 1.7 6.4 1.7 6.6 0 12-5.4 12-12S22.7 3 16.1 3zm0 21.9c-2 0-3.9-.5-5.6-1.5l-.4-.2-4.3 1.3 1.4-4.2-.3-.4c-1.2-1.8-1.8-3.9-1.8-6 0-5.5 4.5-10 10-10s10 4.5 10 10-4.5 10-10 10zm5.5-7.5c-.3-.2-1.8-.9-2.1-1-.3-.1-.5-.2-.7.2s-.8 1-.9 1.1-.3.2-.6.1c-.3-.2-1.2-.4-2.3-1.4-.8-.8-1.4-1.7-1.6-2-.2-.3 0-.4.1-.6.1-.1.3-.3.4-.5.1-.2.2-.3.3-.5.1-.2 0-.4 0-.5-.1-.2-.7-1.6-.9-2.2-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4s-1 1-1 2.4 1 2.8 1.2 3c.1.2 2 3.1 4.9 4.3.7.3 1.2.5 1.6.6.7.2 1.3.2 1.8.1.5-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4 0-.1-.2-.2-.5-.3z"/>
    </svg>
</a>
@endif
