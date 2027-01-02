<link rel="manifest" href="{{ route('mobile.manifest') }}" />
<meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)" />
<meta name="theme-color" content="#0f172a" media="(prefers-color-scheme: dark)" />
<meta name="mobile-web-app-capable" content="yes" />
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}" />
<script>
    window.mobileApp = {{ Js::from(['serviceWorker' => route('mobile.service-worker', absolute: false), 'scope' => '/app']) }};
</script>
@vite ('resources/js/mobile-app.js')
