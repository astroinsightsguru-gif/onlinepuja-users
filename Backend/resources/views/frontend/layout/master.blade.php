<!DOCTYPE html>
<html lang="@yield('lang', 'en')">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
@php
    $logo = $systemFlags->get('AdminLogo');
    $walletTypeFlag = $systemFlags->get('walletType');
    $gtmId = \App\Brain\Vault::get('gtm_container_id');
@endphp

@if(!empty($gtmId))
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ $gtmId }}');</script>
<!-- End Google Tag Manager -->
@endif

        <meta name="robots" content="@yield('robots', 'index, follow')" />
    <meta name="description" content="@yield('description', 'Book verified pandits for online puja, havan and kundli matching. Trusted Vedic rituals and live astrology consultation, brought to your home.')" />
    <meta name="keywords" content="@yield('keywords', 'online puja, book puja online, online pandit booking, puja booking platform, kundli matching online, live astrology consultation, hire pandit online, havan online, vedic rituals online, e-puja services')" />
    <link rel="canonical" href="@yield('canonical', url()->current())" />
    @yield('hreflang')
    <meta property="og:type" content="website" />
    <meta property="og:site_name" content="Online Puja" />
    <meta property="og:locale" content="@yield('og_locale', 'en_IN')" />
    <meta property="og:title" content="@yield('title', 'Online Puja | Book Verified Pandits & Astrologers')" />
    <meta property="og:description" content="@yield('description', 'Book verified pandits for online puja, havan and kundli matching. Trusted Vedic rituals and live astrology consultation, brought to your home.')" />
    <meta property="og:image" content="@yield('og_image', 'https://onlinepuja.live/public/storage/images/AdminLogo1732085016.png')" />
    {{-- Was `{ request()->url() }` — single braces are not Blade, so every
         page shipped that literal string as its og:url instead of a real URL. --}}
    <meta property="og:url" content="@yield('canonical', url()->current())" />
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="@yield('title', 'Online Puja | Book Verified Pandits & Astrologers')" />
    <meta name="twitter:description" content="@yield('description', 'Book verified pandits for online puja, havan and kundli matching. Trusted Vedic rituals and live astrology consultation, brought to your home.')" />
    <meta name="twitter:image" content="@yield('og_image', 'https://onlinepuja.live/public/storage/images/AdminLogo1732085016.png')" />
    <script type="application/ld+json">{"@@context":"https://schema.org","@type":"Organization","name":"Online Puja","url":"https://onlinepuja.live","logo":"https://onlinepuja.live/public/storage/images/AdminLogo1732085016.png","sameAs":["https://www.facebook.com/OnlinePujaLive","https://www.instagram.com/OnlinePujaLive","https://www.youtube.com/@OnlinePujaLive","https://in.linkedin.com/company/onlinepuja-live"]}</script>
    <title>@yield('title', 'Online Puja | Book Verified Pandits & Astrologers')</title>
    @yield('seo')
    @yield('schema_markup')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- A second canonical tag used to live here, hardcoded to the current
         URL. Two canonicals on one page make search engines ignore both, and
         it silently overrode the @yield('canonical') one above — so pages
         with query strings self-canonicalised to the wrong URL. --}}
    <link href="{{asset($logo->value)}}" rel="shortcut icon" type="image/x-icon" />

    <link rel="preconnect" as="font"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/fonts/fontawesome-webfont.woff2?v=4.7.0"
        type="font/woff2" crossorigin />

        <!-- Google Fonts: Outfit and Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('public/frontend/css/newcss.css?v=1.1.0') }}">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('public/frontend/css/app.min.css?v=1.1.0') }}">
    <link rel="stylesheet" href="{{ asset('public/frontend/css/app.css?v=1.1.0') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
        integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />


    <link href="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/css/font/stylesheet.css') }}"
        rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/fontawesome.min.css" />
    </noscript>

    <link rel="stylesheet"
        href="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/css/carousel/owl.carousel.min.css') }}">
    <link rel="stylesheet"
        href="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/css/carousel/owl.carousel.css') }}">
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />


    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.10.8/sweetalert2.min.css"
        integrity="sha512-OWGg8FcHstyYFwtjfkiCoYHW2hG3PDWwdtczPAPUcETobBJOVCouKig8rqED0NMLcT9GtE4jw6IT1CSrwY87uw=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />

    <script src="{{ asset('public/build/assets/jquery.min.js') }}"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">

    <link rel="preload" href="https://translate.google.com/translate_a/element.js?cb=googleTranslateInit" as="script">
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
    <style>
        body.Is-Offer{
            top: 0px !important;
        }
    </style>


</head>
@include('frontend.layout.header')

<body class="english country-in Is-Offer ">
@if(!empty($gtmId))<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $gtmId }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>@endif
    <div class="wrapper">

        @yield('content')

    </div>
@include('partials.voice_assistant_widget')
</body>

@include('frontend.layout.footer')

@yield('scripts')


<script
    src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/js/carousel/owl.carousel.min.js') }}">
</script>
<script src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/js/carousel/owl.carousel.js') }}">
</script>
<script src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/js/popper.min.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.12.2/lottie.min.js"></script>
<script src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/js/bootstrap.min.js') }}">
</script>
<script async src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/js/popper.min.js') }}">
</script>
<script async src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/js/momentum.js') }}"></script>
<script async src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/js/bootstrap-datepicker.min.js') }}">
</script>
<script async src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/js/js.cookie.min.js') }}"></script>
<script async src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/bundle/js/AfterLoginJs.js') }}">
</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.10.8/sweetalert2.min.js"
    integrity="sha512-FbWDiO6LEOsPMMxeEvwrJPNzc0cinzzC0cB/+I2NFlfBPFlZJ3JHSYJBtdK7PhMn0VQlCY1qxflEG+rplMwGUg=="
    crossorigin="anonymous" referrerpolicy="no-referrer"></script>



<script src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/js/duDatepicker.js') }}"></script>
<script src="https://unpkg.com/aos@next/dist/aos.js"></script>


@php
    $webLanguage=$systemFlags->get('WebLanguage');
    $selectedLanguages = json_decode($webLanguage->value, true) ?: [];
    $includedLanguages = implode(',', $selectedLanguages);
@endphp


<script>
     AOS.init();

     (function() {
    // Check if the script is already loaded
    if (typeof google === 'undefined' || !google.translate || !google.translate.TranslateElement) {
        var gtScript = document.createElement('script');
        gtScript.type = 'text/javascript';
        gtScript.async = true;
        gtScript.defer = true;
        gtScript.src = 'https://translate.google.com/translate_a/element.js?cb=googleTranslateInit';
        document.head.appendChild(gtScript);
    } else {
        console.log('Google Translate script is already loaded.');
    }
})();

var translateInitialized = false;

function googleTranslateInit() {
    if (translateInitialized) {
        console.log('Google Translate already initialized.');
        return; // Prevent multiple initializations
    }

    try {
        new google.translate.TranslateElement(
            {
                pageLanguage: 'en',
                includedLanguages: '{{ $includedLanguages }}',
            },
            'google_translate_button'
        );
        translateInitialized = true; // Mark as initialized

        // Use MutationObserver to detect when the dropdown is rendered
        const observer = new MutationObserver((mutationsList, observer) => {
            const selectLanguageElement = document.querySelector('.goog-te-combo');
            if (selectLanguageElement && selectLanguageElement.options.length > 0) {
                // Change the default text from "Select Language" to "English"
                selectLanguageElement.options[0].text = 'English';
                observer.disconnect(); // Stop observing once the change is made
            }
        });

        // Start observing the document for changes
        observer.observe(document.body, { childList: true, subtree: true });

    } catch (error) {
        console.error('Google Translate failed to initialize:', error);
    }
}
    </script>

</html>
