@extends('frontend.layout.master')

@section('seo')
    <title>Book Verified Pandit in {{ $cityData['name'] }} | Home & Office Pujas - OnlinePuja.live</title>
    <meta name="description" content="{{ $cityData['description'] }} Book experienced Hindi, {{ implode(', ', array_slice($cityData['languages'], 0, 3)) }} speaking Purohits with pure Samagri." />
    <link rel="canonical" href="{{ url('/book-pandit/' . $cityData['key']) }}" />

    <!-- OpenGraph / Facebook -->
    <meta property="og:type" content="service" />
    <meta property="og:title" content="Book Verified Pandit in {{ $cityData['name'] }} | OnlinePuja.live" />
    <meta property="og:description" content="{{ $cityData['description'] }}" />
    <meta property="og:url" content="{{ url('/book-pandit/' . $cityData['key']) }}" />
    <meta property="og:image" content="{{ asset('public/frontend/images/pandit-booking-banner.jpg') }}" />

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="Book Vedic Pandit in {{ $cityData['name'] }} | OnlinePuja.live" />
    <meta name="twitter:description" content="{{ $cityData['description'] }}" />

    <!-- JSON-LD Structured Data: Service + LocalBusiness + FAQPage -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@graph": [
            {
                "@type": "Service",
                "@id": "{{ url('/book-pandit/' . $cityData['key']) }}#service",
                "name": "Doorstep Vedic Pandit Booking in {{ $cityData['name'] }}",
                "serviceType": "Religious and Vedic Ceremonial Rituals",
                "description": "{{ $cityData['description'] }}",
                "provider": {
                    "@type": "Organization",
                    "name": "OnlinePuja.live",
                    "url": "https://onlinepuja.live",
                    "logo": "{{ url('/build/assets/images/logo.png') }}"
                },
                "areaServed": {
                    "@type": "City",
                    "name": "{{ $cityData['name'] }}",
                    "containedInPlace": {
                        "@type": "State",
                        "name": "{{ $cityData['state'] }}"
                    }
                },
                "hasOfferCatalog": {
                    "@type": "OfferCatalog",
                    "name": "Sacred Vedic Rituals in {{ $cityData['name'] }}",
                    "itemListElement": [
                        @foreach($cityData['popular_pujas'] as $pIndex => $pName)
                        {
                            "@type": "Offer",
                            "itemOffered": {
                                "@type": "Service",
                                "name": "{{ $pName }} in {{ $cityData['name'] }}"
                            }
                        }{{ !$loop->last ? ',' : '' }}
                        @endforeach
                    ]
                },
                "aggregateRating": {
                    "@type": "AggregateRating",
                    "ratingValue": "4.9",
                    "reviewCount": "348",
                    "bestRating": "5",
                    "worstRating": "1"
                }
            },
            {
                "@type": "BreadcrumbList",
                "itemListElement": [
                    {
                        "@type": "ListItem",
                        "position": 1,
                        "name": "Home",
                        "item": "https://onlinepuja.live"
                    },
                    {
                        "@type": "ListItem",
                        "position": 2,
                        "name": "Book Pandit",
                        "item": "https://onlinepuja.live/book-pandit"
                    },
                    {
                        "@type": "ListItem",
                        "position": 3,
                        "name": "{{ $cityData['name'] }}",
                        "item": "{{ url('/book-pandit/' . $cityData['key']) }}"
                    }
                ]
            },
            {
                "@type": "FAQPage",
                "mainEntity": [
                    @foreach($faqs as $fIndex => $faq)
                    {
                        "@type": "Question",
                        "name": "{{ $faq['q'] }}",
                        "acceptedAnswer": {
                            "@type": "Answer",
                            "text": "{{ $faq['a'] }}"
                        }
                    }{{ !$loop->last ? ',' : '' }}
                    @endforeach
                ]
            }
        ]
    }
    </script>
@endsection

@section('content')
<main role="main" class="margin-top-header">

    <!-- Breadcrumb -->
    <div class="pt-2 pb-2 bg-red text-white">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 py-0" style="background:transparent;">
                    <li class="breadcrumb-item"><a href="/" class="text-white"><i class="fa fa-home"></i> Home</a></li>
                    <li class="breadcrumb-item"><a href="/book-pandit" class="text-white">Book Pandit</a></li>
                    <li class="breadcrumb-item active text-warning" aria-current="page">{{ $cityData['name'] }}</li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Hero Section -->
    <section class="py-5 bg-gradient-light" style="background: linear-gradient(135deg, #fff7ed 0%, #fff1f2 100%);">
        <div class="container py-3">
            <div class="row align-items-center">
                <div class="col-lg-7 mb-4 mb-lg-0">
                    <span class="badge px-3 py-2 rounded-pill bg-warning text-dark fw-bold mb-3">
                        <i class="fa-solid fa-om me-1"></i> Certified Vedic Purohits in {{ $cityData['name'] }}
                    </span>
                    <h1 class="display-5 fw-bold text-dark mb-3">
                        Book Verified Vedic Pandit in <span class="text-danger">{{ $cityData['name'] }}</span>
                    </h1>
                    <p class="lead text-secondary mb-4">
                        {{ $cityData['description'] }} Experienced purohits fluent in <strong>{{ implode(', ', $cityData['languages']) }}</strong> with 100% pure authentic ritual samagri kit delivered to your doorstep.
                    </p>

                    <div class="d-flex flex-wrap gap-3 mb-4">
                        <div class="d-flex align-items-center bg-white shadow-sm rounded px-3 py-2 border">
                            <i class="fa-solid fa-circle-check text-success fs-4 me-2"></i>
                            <div>
                                <div class="fw-bold fs-6">Kashi & Haridwar Certified</div>
                                <small class="text-muted">10+ Years Experience</small>
                            </div>
                        </div>
                        <div class="d-flex align-items-center bg-white shadow-sm rounded px-3 py-2 border">
                            <i class="fa-solid fa-box-open text-danger fs-4 me-2"></i>
                            <div>
                                <div class="fw-bold fs-6">Complete Samagri Kit</div>
                                <small class="text-muted">Pure Desi Ghee & Havan</small>
                            </div>
                        </div>
                        <div class="d-flex align-items-center bg-white shadow-sm rounded px-3 py-2 border">
                            <i class="fa-solid fa-clock text-warning fs-4 me-2"></i>
                            <div>
                                <div class="fw-bold fs-6">Auspicious Muhurat</div>
                                <small class="text-muted">Gotra & Rashi Sankalp</small>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-3">
                        <a href="#bookingForm" class="btn btn-danger btn-lg px-4 shadow">
                            <i class="fa-solid fa-calendar-check me-2"></i> Book Pandit Now
                        </a>
                        <a href="https://wa.me/917007158014?text={{ urlencode('Namaste, I want to book a Pandit in ' . $cityData['name']) }}" target="_blank" class="btn btn-success btn-lg px-4 shadow">
                            <i class="fa-brands fa-whatsapp me-2"></i> WhatsApp Inquiry
                        </a>
                    </div>
                </div>

                <!-- Booking / Inquiry Card -->
                <div class="col-lg-5" id="bookingForm">
                    <div class="card shadow-lg border-0 rounded-4">
                        <div class="card-header bg-danger text-white p-3 rounded-top-4 text-center">
                            <h4 class="mb-0 fw-bold"><i class="fa-solid fa-hands-praying me-2"></i> Instant Pandit Booking</h4>
                            <small class="text-white-50">Fast confirmation in {{ $cityData['name'] }}</small>
                        </div>
                        <div class="card-body p-4">
                            <form action="{{ route('front.store.contact') }}" method="POST">
                                @csrf
                                <input type="hidden" name="city" value="{{ $cityData['name'] }}">
                                <input type="hidden" name="subject" value="Doorstep Pandit Booking in {{ $cityData['name'] }}">

                                <div class="mb-3">
                                    <label class="form-label fw-bold small">Your Full Name *</label>
                                    <input type="text" name="name" class="form-control form-control-lg" placeholder="e.g. Rahul Sharma" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold small">Mobile / WhatsApp Number *</label>
                                    <input type="tel" name="phone" class="form-control form-control-lg" placeholder="10-digit Mobile Number" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold small">Select Auspicious Ritual *</label>
                                    <select name="puja_name" class="form-select form-select-lg" required>
                                        <option value="">-- Choose Ritual in {{ $cityData['name'] }} --</option>
                                        @foreach($cityData['popular_pujas'] as $pName)
                                            <option value="{{ $pName }}">{{ $pName }}</option>
                                        @endforeach
                                        <option value="Navgrah Shanti Havan">Navgrah Shanti Havan</option>
                                        <option value="Maha Mrityunjaya Jaap">Maha Mrityunjaya Jaap</option>
                                        <option value="Mundan Sanskar">Mundan Sanskar</option>
                                        <option value="Kaal Sarp Dosh Nivaran">Kaal Sarp Dosh Nivaran</option>
                                        <option value="Custom Vedic Puja">Custom Vedic Puja / Consultation</option>
                                    </select>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-6">
                                        <label class="form-label fw-bold small">Preferred Date</label>
                                        <input type="date" name="preferred_date" class="form-control" min="{{ date('Y-m-d') }}">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label fw-bold small">Language</label>
                                        <select name="language" class="form-select">
                                            @foreach($cityData['languages'] as $lang)
                                                <option value="{{ $lang }}">{{ $lang }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold small">Your Locality / Pin Code in {{ $cityData['name'] }}</label>
                                    <input type="text" name="locality" class="form-control" placeholder="e.g. {{ implode(', ', array_slice($cityData['localities'], 0, 3)) }}">
                                </div>

                                <button type="submit" class="btn btn-warning w-100 py-3 fw-bold fs-5 text-dark shadow-sm">
                                    <i class="fa-solid fa-bell me-2"></i> Request Pandit & Muhurat SLA
                                </button>
                                <div class="text-center mt-2">
                                    <small class="text-muted"><i class="fa-solid fa-lock me-1"></i> Fixed Dakshina • Zero Hidden Charges</small>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Popular Pujas in City -->
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <span class="text-danger fw-bold text-uppercase tracking-wider">Sacred Vedic Rituals</span>
                <h2 class="display-6 fw-bold mt-1">Most Booked Pujas in {{ $cityData['name'] }}</h2>
                <p class="text-muted">Conducted strictly as per Vedic Shastras by verified Purohits</p>
            </div>

            <div class="row g-4">
                @foreach($cityData['popular_pujas'] as $pujaName)
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm rounded-4 p-4 hover-shadow transition-all bg-white border-top border-4 border-danger">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="badge bg-danger-subtle text-danger px-3 py-1 rounded-pill fw-bold">Doorstep Puja</span>
                            <span class="text-warning"><i class="fa-solid fa-star"></i> 4.9</span>
                        </div>
                        <h4 class="fw-bold text-dark mb-2">{{ $pujaName }}</h4>
                        <p class="text-muted small mb-4">Complete Vedic anushthan at your residence or office with personalized Gotra Sankalp and pure Samagri.</p>
                        
                        <ul class="list-unstyled small mb-4 text-secondary">
                            <li class="mb-2"><i class="fa-solid fa-check text-success me-2"></i> Verified Purohit at your location</li>
                            <li class="mb-2"><i class="fa-solid fa-check text-success me-2"></i> Optional Pure Samagri Kit</li>
                            <li class="mb-2"><i class="fa-solid fa-check text-success me-2"></i> Muhurat Consultation Included</li>
                        </ul>

                        <div class="mt-auto d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted d-block">Dakshina Starts</small>
                                <span class="fw-bold fs-5 text-danger">₹2,100</span>
                            </div>
                            <a href="#bookingForm" class="btn btn-outline-danger rounded-pill px-4">
                                Book Now
                            </a>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Localities Covered in City -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-5 mb-4 mb-lg-0">
                    <span class="text-danger fw-bold text-uppercase">100% City Coverage</span>
                    <h3 class="fw-bold display-6 mb-3">Serving All Localities in {{ $cityData['name'] }}</h3>
                    <p class="text-secondary">
                        Our network of verified Vedic Pandits is distributed across all major sectors and neighborhoods of {{ $cityData['name'] }}. We ensure on-time arrival even for early morning Brahma Muhurat pujas.
                    </p>
                    <div class="alert alert-warning border-0 d-flex align-items-center rounded-3">
                        <i class="fa-solid fa-location-dot fs-3 text-danger me-3"></i>
                        <div>
                            <strong>Guaranteed On-Time Arrival</strong>
                            <div class="small text-muted">Pandits arrive 30 minutes prior to setup the sacred altar and havan kund.</div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="row g-2">
                        @foreach($cityData['localities'] as $loc)
                        <div class="col-6 col-md-4">
                            <div class="p-3 bg-white rounded-3 shadow-sm border text-center">
                                <i class="fa-solid fa-map-pin text-danger me-1"></i>
                                <span class="fw-medium text-dark">{{ $loc }}</span>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Why Choose Us -->
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <span class="text-danger fw-bold text-uppercase">The OnlinePuja Advantage</span>
                <h2 class="display-6 fw-bold">Why Thousands of Devotees Trust Us in {{ $cityData['name'] }}</h2>
            </div>

            <div class="row g-4 text-center">
                <div class="col-md-3">
                    <div class="p-4 bg-white rounded-4 shadow-sm border h-100">
                        <div class="rounded-circle bg-danger text-white d-inline-flex align-items-center justify-content-center mb-3" style="width:65px; height:65px;">
                            <i class="fa-solid fa-graduation-cap fs-3"></i>
                        </div>
                        <h5 class="fw-bold">Vedic Certified</h5>
                        <p class="text-muted small">Purohits trained from renowned Sanskrit Vidyapeeths in Kashi, Haridwar, and Tirupati.</p>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="p-4 bg-white rounded-4 shadow-sm border h-100">
                        <div class="rounded-circle bg-warning text-dark d-inline-flex align-items-center justify-content-center mb-3" style="width:65px; height:65px;">
                            <i class="fa-solid fa-leaf fs-3"></i>
                        </div>
                        <h5 class="fw-bold">Pure Organic Samagri</h5>
                        <p class="text-muted small">Authentic pure havan herbs, desi cow ghee, sacred gangajal, and natural samagri.</p>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="p-4 bg-white rounded-4 shadow-sm border h-100">
                        <div class="rounded-circle bg-success text-white d-inline-flex align-items-center justify-content-center mb-3" style="width:65px; height:65px;">
                            <i class="fa-solid fa-coins fs-3"></i>
                        </div>
                        <h5 class="fw-bold">Transparent Dakshina</h5>
                        <p class="text-muted small">No last-minute negotiations or hidden charges. Fixed, respectful Dakshina upfront.</p>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="p-4 bg-white rounded-4 shadow-sm border h-100">
                        <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3" style="width:65px; height:65px;">
                            <i class="fa-solid fa-language fs-3"></i>
                        </div>
                        <h5 class="fw-bold">Linguistic Preference</h5>
                        <p class="text-muted small">Purohits available in {{ implode(', ', $cityData['languages']) }} to match your regional traditions.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="py-5 bg-light">
        <div class="container" style="max-width: 900px;">
            <div class="text-center mb-5">
                <span class="text-danger fw-bold text-uppercase">Got Questions?</span>
                <h2 class="display-6 fw-bold">Frequently Asked Questions — {{ $cityData['name'] }}</h2>
            </div>

            <div class="accordion shadow-sm rounded-4 overflow-hidden" id="faqAccordion">
                @foreach($faqs as $fIndex => $faq)
                <div class="accordion-item border-0 border-bottom">
                    <h2 class="accordion-header" id="heading{{ $fIndex }}">
                        <button class="accordion-button fw-bold fs-6 py-3 {{ $fIndex > 0 ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#collapse{{ $fIndex }}" aria-expanded="{{ $fIndex === 0 ? 'true' : 'false' }}" aria-controls="collapse{{ $fIndex }}">
                            <i class="fa-regular fa-circle-question text-danger me-2"></i> {{ $faq['q'] }}
                        </button>
                    </h2>
                    <div id="collapse{{ $fIndex }}" class="accordion-collapse collapse {{ $fIndex === 0 ? 'show' : '' }}" aria-labelledby="heading{{ $fIndex }}" data-bs-parent="#faqAccordion">
                        <div class="accordion-body text-secondary lh-lg py-3">
                            {{ $faq['a'] }}
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Other Cities Links (Internal Silo Linking) -->
    <section class="py-4 bg-white border-top">
        <div class="container text-center">
            <h5 class="fw-bold text-dark mb-3">Book Vedic Pandits Across Other Cities</h5>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                @foreach(['delhi' => 'Delhi NCR', 'mumbai' => 'Mumbai', 'bengaluru' => 'Bengaluru', 'pune' => 'Pune', 'hyderabad' => 'Hyderabad', 'kolkata' => 'Kolkata', 'ahmedabad' => 'Ahmedabad', 'jaipur' => 'Jaipur', 'lucknow' => 'Lucknow', 'varanasi' => 'Varanasi', 'haridwar' => 'Haridwar', 'ujjain' => 'Ujjain', 'patna' => 'Patna'] as $cKey => $cTitle)
                    @if($cKey !== $cityData['key'])
                        <a href="{{ url('/book-pandit/' . $cKey) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1">
                            Pandit in {{ $cTitle }}
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
    </section>

</main>
@endsection
