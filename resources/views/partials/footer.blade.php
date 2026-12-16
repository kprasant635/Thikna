@hasSection('minimal-footer')
<footer class="site-footer" style="background:var(--sx-navy,#0a1628);border-top:none;padding:0;margin-top:0;">
  <div class="wrap footer-bottom" style="color:rgba(255,255,255,0.5);padding:16px 0;">
    <div>&copy; {{ date('Y') }} SKOP-X. All Rights Reserved.</div>
  </div>
</footer>
@else
@php
  $supportPhone = config('skopx.phone');
  $supportPhoneDisplay = config('skopx.phone_display');
  $whatsappNumber = config('skopx.whatsapp');
  $qrTarget = config('skopx.qr_destination') === 'contact' ? route('contact') : route('register');
  $qrLabel = config('skopx.qr_destination') === 'contact' ? 'Scan to contact SKOPX' : 'Scan to register with SKOPX';
  $website = config('skopx.website');
@endphp
<footer class="site-footer sxf">
  <div class="wrap sxf-inner">
    <div class="sxf-grid">
      {{-- Brand --}}
      <div class="sxf-brand">
        <a href="{{ route('home') }}" class="sxf-logo-plate" aria-label="SKOP-X home">
          <img src="{{ asset('images/skopx-logo.png') }}" alt="SKOP-X — People | Skills | Opportunities | Progress" width="200" height="66">
        </a>
        <p class="sxf-about">SKOPX Private Limited — employment opportunities, training and career growth for a better tomorrow.</p>
        <a class="sxf-website" href="https://{{ $website }}" target="_blank" rel="noopener">🌐 {{ $website }}</a>
        <div class="sxf-social">
          <a href="https://wa.me/91{{ $whatsappNumber }}" style="background:#25D366;" title="WhatsApp" aria-label="WhatsApp">💬</a>
          <a href="#" style="background:linear-gradient(45deg,#f09433,#dc2743,#bc1888);" title="Instagram" aria-label="Instagram">📷</a>
          <a href="#" style="background:#111;" title="X" aria-label="X">𝕏</a>
          <a href="#" style="background:#FF0000;" title="YouTube" aria-label="YouTube">▶</a>
          <a href="#" style="background:#1877F2;" title="Facebook" aria-label="Facebook">f</a>
          <a href="#" style="background:#0A66C2;" title="LinkedIn" aria-label="LinkedIn">in</a>
        </div>
      </div>

      {{-- Quick Links --}}
      <nav class="sxf-col" aria-label="Footer quick links">
        <h4>Quick Links</h4>
        <a href="{{ route('home') }}">Home</a>
        <a href="{{ route('courses.catalog') }}">SKOP-X Course</a>
        <a href="{{ route('register') }}">Join Now</a>
        <a href="{{ route('company.info') }}">Company Information</a>
        <a href="{{ route('contact') }}">Contact Us</a>
        <a href="{{ route('terms.conditions') }}">Terms &amp; Conditions</a>
      </nav>

      {{-- Support --}}
      <div class="sxf-col">
        <h4>24×7 Support</h4>
        <a href="tel:+91{{ $supportPhone }}" class="sxf-phone">📞 {{ $supportPhoneDisplay }}</a>
        <a href="https://wa.me/91{{ $whatsappNumber }}" target="_blank" rel="noopener">💬 WhatsApp Us</a>
        <a href="mailto:{{ config('skopx.email') }}">📧 {{ config('skopx.email') }}</a>
      </div>

      {{-- Offices --}}
      <div class="sxf-col sxf-offices">
        <h4>Our Offices</h4>
        @foreach (config('skopx.offices') as $office)
          <div class="sxf-office">
            <div class="sxf-office-label">{{ $office['label'] }}</div>
            <address>
              @if (!empty($office['address']))
                {{ $office['address'] }}<br>
              @endif
              {{ $office['city'] }}, {{ $office['state'] }}
            </address>
          </div>
        @endforeach
      </div>

      {{-- QR --}}
      <div class="sxf-qr">
        <h4>Join SKOPX</h4>
        <a href="{{ $qrTarget }}" class="sxf-qr-plate" aria-label="{{ $qrLabel }}">
          <img src="https://api.qrserver.com/v1/create-qr-code/?size=360x360&amp;qzone=4&amp;ecc=M&amp;format=png&amp;data={{ urlencode($qrTarget) }}"
            alt="{{ $qrLabel }}" width="132" height="132" loading="lazy">
        </a>
        <div class="sxf-qr-caption">{{ $qrLabel }}</div>
      </div>
    </div>

    <div class="sxf-bottom">
      <div>&copy; {{ date('Y') }} SKOPX Private Limited. All Rights Reserved.</div>
      <div>Skill India | Digital India | Atmanirbhar Bharat | Better Tomorrow</div>
    </div>
  </div>
</footer>
@endif
