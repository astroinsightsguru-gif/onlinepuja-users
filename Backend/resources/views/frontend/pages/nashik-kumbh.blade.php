@extends('frontend.layout.master')

@section('title', 'Nashik Kumbh Mela 2027 Camp Booking | Saket Dham Ashram Stay')
@section('description', 'Book your Nashik-Trimbakeshwar Simhastha Kumbh 2027 camp stay near Ramkund and Kushavarta with Saket Dham Ashram. Amrit Snan dates, camp enquiries and pilgrim guidance.')
@section('canonical', url('/nashik-kumbh-mela-2027'))
@section('og_image', asset('public/storage/brain_media/opt_kashi_kalash_ritual.webp'))

@section('schema_markup')
{!! \App\Brain\VedicSchemaEngine::breadcrumb([
    ['name' => 'Home', 'item' => url('/')],
    ['name' => 'Nashik Kumbh Mela 2027', 'item' => url('/nashik-kumbh-mela-2027')],
]) !!}
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@type": "Event",
  "name": "Nashik-Trimbakeshwar Simhastha Kumbh Mela 2027",
  "startDate": "2027-06-15",
  "endDate": "2027-09-30",
  "eventAttendanceMode": "https://schema.org/OfflineEventAttendanceMode",
  "location": [
    {"@type": "Place", "name": "Ramkund, Panchavati, Nashik", "address": {"@type": "PostalAddress", "addressLocality": "Nashik", "addressRegion": "Maharashtra", "addressCountry": "IN"}},
    {"@type": "Place", "name": "Kushavarta Kund, Trimbakeshwar", "address": {"@type": "PostalAddress", "addressLocality": "Trimbakeshwar", "addressRegion": "Maharashtra", "addressCountry": "IN"}}
  ],
  "organizer": {"@type": "Organization", "name": "Saket Dham Ashram", "url": "https://saketdhamashram.org"},
  "description": "The Simhastha Kumbh Mela at Nashik and Trimbakeshwar on the Godavari. Major mela period 15 June to 30 September 2027 with Amrit Snans on 2 August, 31 August and 11-12 September 2027.",
  "offers": {"@type": "Offer", "url": "{{ url('/nashik-kumbh-mela-2027') }}", "priceCurrency": "INR", "price": "3500", "description": "Saket Dham Ashram Camp, Nashik stay: INR 3,500 per person per day on non-snan days; INR 5,500 per person per day on Amrit Snan days (2 Aug, 31 Aug, 11-12 Sep 2027)."}
}
</script>
{!! \App\Brain\VedicSchemaEngine::forFaq([
    ['q' => 'What are the Nashik Kumbh Mela 2027 dates?', 'a' => 'The Simhastha opens with Dhwajarohan on 31 October 2026. The major mela period runs from 15 June to 30 September 2027, and concludes with Dhwajavatarana on 24 July 2028, as notified by the Maharashtra Simhastha Kumbh Mela Authority.'],
    ['q' => 'What are the Amrit Snan (Shahi Snan) dates in Nashik Kumbh 2027?', 'a' => 'The three Amrit Snans fall on 2 August 2027 and 31 August 2027 at both Nashik (Ramkund) and Trimbakeshwar (Kushavarta), and on 11 September 2027 at Nashik followed by 12 September 2027 at Trimbakeshwar.'],
    ['q' => 'Where will the Saket Dham Ashram camp be located?', 'a' => 'The camp is hosted at the Saket Dham Ashram Camp in Nashik, with the ashram team guiding pilgrims for Amrit Snan at Ramkund (Nashik) and Kushavarta (Trimbakeshwar) during the Simhastha. Check-in is from 10:00 AM. Share your travel dates on the enquiry form and our desk will confirm your camp sector and booking formalities.'],
    ['q' => 'How much does a Kumbh Mela camp stay cost?', 'a' => 'Camp stay at Saket Dham Ashram Camp, Nashik is INR 3,500 per person per day on non-snan days, and INR 5,500 per person per day on Amrit Snan days (2 August, 31 August and 11-12 September 2027). Share your dates and group size on the enquiry form to confirm availability for your window.'],
    ['q' => 'How do I reach Nashik for the Kumbh Mela?', 'a' => 'Nashik Road is the main railway station, about 15 km from Ramkund in Panchavati. Trimbakeshwar, home of the Kushavarta kund and the Tryambakeshwara Jyotirlinga, is about 28 km from Nashik city. Nashik is well connected by road and rail from Mumbai, Pune and Shirdi.'],
    ['q' => 'Is there any entry pass needed for Nashik Kumbh 2027?', 'a' => 'No general-visitor pass has been announced by the Kumbh Mela Authority. Pilgrims are advised to pre-book organized accommodation early, as crowd density rules during Snan days prioritise registered camps and ashrams.'],
    ['q' => 'What facilities are included at the Saket Dham Ashram camp?', 'a' => 'Check-in from 10:00 AM, morning tea and nasta, fresh food served after 10:00 AM, family tents (2-3 beds) and common rooms (4-8 persons), daily satsang and guided Amrit Snan assistance, and 24-hour electricity as arranged by the government for the mela zone. Hot water is not available at camp.'],
    ['q' => 'What is the cancellation policy for Kumbh camp booking?', 'a' => 'Advance paid towards camp booking is non-refundable on cancellation. Please confirm your Snan dates and group size carefully before booking.'],
]) !!}
@endsection

@section('content')
<main class="margin-top-header">
    {{-- Hero --}}
    <section class="py-5" style="background:linear-gradient(160deg,#3b0764 0%,#7c2d12 55%,#b45309 100%);color:#fff;">
        <div class="container py-4 text-center">
            <p class="mb-2" style="letter-spacing:.25em;font-size:.8rem;">SIMHASTHA MAHAKUMBH · NASHIK–TRIMBAKESHWAR</p>
            <h1 class="display-5 fw-bold mb-3">Nashik Kumbh Mela 2027 — Religious Camp Stay Booking</h1>
            <p class="lead mx-auto mb-4" style="max-width:820px;">
                Stay in the blessed camp of <strong>Saket Dham Ashram</strong> during the Simhastha Kumbh —
                daily satsang, Vedic rituals and guided Amrit Snan on the sacred Godavari, booked through OnlinePuja.live.
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
                <span class="badge rounded-pill px-3 py-2" style="background:#f59e0b;color:#1c1005;">Major Mela: 15 Jun – 30 Sep 2027</span>
                <span class="badge rounded-pill px-3 py-2 border border-warning text-warning">Amrit Snan: 2 Aug · 31 Aug · 11–12 Sep 2027</span>
                <span class="badge rounded-pill px-3 py-2" style="background:#fff;color:#7c2d12;">Camp stay from ₹3,500/person/day</span>
            </div>
            <p class="mb-4" style="font-size:1.05rem;">First Amrit Snan begins in <strong id="kumbh-countdown">—</strong></p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a href="#kumbh-enquiry" class="btn btn-warning btn-lg fw-bold px-4">Enquire for Camp Booking</a>
                <a class="btn btn-outline-light btn-lg px-4" target="_blank" rel="noopener"
                   href="https://wa.me/917007158014?text={{ urlencode('Om Namah Shivay! I want to enquire about the Nashik Kumbh Mela 2027 camp stay with Saket Dham Ashram via OnlinePuja.live. Please share camp options and tariff.') }}">
                    <i class="fa-brands fa-whatsapp"></i> WhatsApp Kashi Desk
                </a>
            </div>
            <p class="mt-3 mb-0 small" style="opacity:.85;">Camp hosted by Saket Dham Ashram · Bookings assisted by OnlinePuja.live, Varanasi</p>
        </div>
    </section>

    {{-- Amrit Snan calendar --}}
    <section class="py-5">
        <div class="container">
            <h2 class="text-center fw-bold mb-4">Amrit Snan &amp; Key Dates — Nashik Kumbh 2027</h2>
            <p class="text-center text-muted mb-4">As notified by the Maharashtra Simhastha Kumbh Mela Authority (simhasthamahakumbh.maharashtra.gov.in)</p>
            <div class="table-responsive mx-auto" style="max-width:900px;">
                <table class="table table-bordered align-middle text-center">
                    <thead class="table-dark"><tr><th>Date</th><th>Event</th><th>Place</th></tr></thead>
                    <tbody>
                        <tr><td>31 Oct 2026</td><td>Dhwajarohan — Simhastha commencement</td><td>Ramkund, Nashik &amp; Kushavarta, Trimbakeshwar</td></tr>
                        <tr><td>15 Jun 2027</td><td>Major Mela period begins</td><td>Nashik &amp; Trimbakeshwar</td></tr>
                        <tr><td>29 Jul 2027</td><td>Nagar Pradakshina</td><td>Nashik</td></tr>
                        <tr class="table-warning fw-bold"><td>2 Aug 2027</td><td>First Amrit Snan (Ashadh Somvati Amavasya)</td><td>Ramkund &amp; Kushavarta</td></tr>
                        <tr class="table-warning fw-bold"><td>31 Aug 2027</td><td>Second Amrit Snan — Mahakumbh Snan (Shravan Amavasya)</td><td>Ramkund &amp; Kushavarta</td></tr>
                        <tr class="table-warning fw-bold"><td>11 Sep 2027</td><td>Third Amrit Snan (Vaishnav)</td><td>Ramkund, Nashik</td></tr>
                        <tr class="table-warning fw-bold"><td>12 Sep 2027</td><td>Third Amrit Snan (Shaiva)</td><td>Kushavarta, Trimbakeshwar</td></tr>
                        <tr><td>24 Jul 2028</td><td>Dhwajavatarana — conclusion of Simhastha</td><td>Nashik &amp; Trimbakeshwar</td></tr>
                    </tbody>
                </table>
            </div>
            <p class="text-center text-muted small">Amrit Snan days are the peak crowd windows. Camp inventory for these dates is limited and priced separately — enquire early for your preferred Snan.</p>
        </div>
    </section>

    {{-- Camp options --}}
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="text-center fw-bold mb-2">Camp Stay Options at Saket Dham Ashram</h2>
            <p class="text-center text-muted mb-5">A religious camp environment at Saket Dham Ashram Camp, Nashik — satsang, bhajan, yagya and seva-bound volunteers, not a commercial resort. Tariff is per person per day and depends on your Snan window.</p>
            <div class="row g-4 justify-content-center">
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div style="font-size:2.2rem;">⛺</div>
                            <h3 class="h5 fw-bold mt-2">Pilgrim Camp Stay</h3>
                            <p class="text-muted">Common-room stay (4–8 persons) for individual pilgrims, with morning tea + nasta, food after 10 AM, and daily satsang with ritual guidance from the ashram team.</p>
                            <p class="small fw-bold text-success">₹3,500/person/day non-snan · ₹5,500/person/day Amrit Snan</p>
                            <a href="#kumbh-enquiry" class="btn btn-outline-dark btn-sm camp-pick" data-camp="Pilgrim Camp Stay">Enquire</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm border-warning">
                        <div class="card-body text-center p-4">
                            <div style="font-size:2.2rem;">👨‍👩‍👧‍👦</div>
                            <h3 class="h5 fw-bold mt-2">Family Camp Stay</h3>
                            <p class="text-muted">Family tent (2–3 beds) with morning tea + nasta and food after 10 AM, guided Amrit Snan assistance and senior-citizen friendly support from sevadars.</p>
                            <p class="small fw-bold text-success">₹3,500/person/day non-snan · ₹5,500/person/day Amrit Snan</p>
                            <a href="#kumbh-enquiry" class="btn btn-warning btn-sm camp-pick" data-camp="Family Camp Stay">Enquire</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div style="font-size:2.2rem;">🚌</div>
                            <h3 class="h5 fw-bold mt-2">Group &amp; Yatra Parties</h3>
                            <p class="text-muted">For temple trusts, housing societies, bhajan mandals and tour groups — dedicated group coordination, sankalp puja arrangements and bulk camp booking.</p>
                            <p class="small fw-bold text-success">₹3,500/person/day non-snan · ₹5,500/person/day Amrit Snan · group rates on enquiry</p>
                            <a href="#kumbh-enquiry" class="btn btn-outline-dark btn-sm camp-pick" data-camp="Group / Yatra Party Camp">Enquire</a>
                        </div>
                    </div>
                </div>
            </div>
            <p class="text-center text-muted small mt-4">Camp tariff: <strong>₹3,500 per person per day</strong> on non-snan days and <strong>₹5,500 per person per day</strong> on Amrit Snan days (2 Aug, 31 Aug, 11–12 Sep 2027) at Saket Dham Ashram Camp, Nashik. No payment is taken on this page — our desk confirms availability and the advance-payment schedule on WhatsApp/call. <strong class="text-danger">Cancellation policy: advance paid towards camp booking is non-refundable on cancellation.</strong></p>
        </div>
    </section>

    {{-- Partnership --}}
    <section class="py-5">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-lg-5 text-center">
                    <img src="{{ asset('public/storage/brain_media/opt_kashi_kalash_ritual.webp') }}" alt="Vedic kalash ritual arrangement for Kumbh pilgrims" class="img-fluid rounded shadow" width="640" height="640" loading="lazy">
                </div>
                <div class="col-lg-7">
                    <h2 class="fw-bold mb-3">Hosted by Saket Dham Ashram</h2>
                    <p>Saket Dham Ashram, established under the guidance of <strong>Jagadguru Swami Ram Subhag Devacharya Ji</strong>, is dedicated to the preservation and practice of Sanatan Dharma — Vedic yagyas, hawan, katha-satsang and pilgrim seva at Prayagraj Magh Mela and now the Nashik–Trimbakeshwar Simhastha Kumbh 2027.</p>
                    <p>Devotees staying at the ashram camp experience the Kumbh the authentic way: morning prayer and satsang, guided Snan with experienced sevadars, annadan and satvik bhojan, and the company of sadhus and fellow yatris.</p>
                    <p><strong>Camp location:</strong> Saket Dham Ashram Camp, Nashik — serving pilgrims for both Ramkund (Nashik) and Kushavarta (Trimbakeshwar) snans during the Simhastha.</p>
                    <ul class="mb-3">
                        <li><strong>Check-in:</strong> from 10:00 AM at Saket Dham Ashram Camp, Nashik</li>
                        <li><strong>Morning:</strong> tea + nasta served daily</li>
                        <li><strong>Food:</strong> fresh food served after 10:00 AM</li>
                        <li><strong>Tent types:</strong> Family tent (2–3 beds) and common rooms (4–8 persons)</li>
                        <li>Daily satsang and Vedic rituals at camp; guided Amrit Snan assistance by the ashram team</li>
                        <li><strong>Power:</strong> 24-hour electricity supply as arranged by the government for the mela zone</li>
                        <li><strong>Please note:</strong> hot-water facility is not available at camp</li>
                    </ul>
                    <p class="small text-danger fw-bold">Cancellation policy: advance paid towards camp booking is non-refundable on cancellation. Please confirm your dates and group size carefully before booking.</p>
                    <p class="mb-0">Official ashram website: <a href="https://saketdhamashram.org" target="_blank" rel="noopener">saketdhamashram.org</a> · Ashram helpline: <a href="tel:+919340892833">+91 93408 92833</a></p>
                </div>
            </div>
        </div>
    </section>

    {{-- How to reach --}}
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="text-center fw-bold mb-4">How to Reach Nashik Kumbh 2027</h2>
            <div class="row g-4 text-center">
                <div class="col-md-3"><div class="p-4 bg-white rounded shadow-sm h-100"><div style="font-size:2rem;">🚉</div><h3 class="h6 fw-bold mt-2">By Rail</h3><p class="small text-muted mb-0">Nashik Road station (~15 km from Ramkund) is the main railhead, connected to Mumbai, Pune, Delhi and most pilgrim cities.</p></div></div>
                <div class="col-md-3"><div class="p-4 bg-white rounded shadow-sm h-100"><div style="font-size:2rem;">🛣️</div><h3 class="h6 fw-bold mt-2">By Road</h3><p class="small text-muted mb-0">Mumbai (~170 km) and Pune (~210 km) are on direct highways. Shirdi is ~90 km away — many yatris combine both darshans.</p></div></div>
                <div class="col-md-3"><div class="p-4 bg-white rounded shadow-sm h-100"><div style="font-size:2rem;">🛕</div><h3 class="h6 fw-bold mt-2">Trimbakeshwar</h3><p class="small text-muted mb-0">The Tryambakeshwara Jyotirlinga and Kushavarta Kund are ~28 km from Nashik city — plan a separate day for the Shaiva Snan.</p></div></div>
                <div class="col-md-3"><div class="p-4 bg-white rounded shadow-sm h-100"><div style="font-size:2rem;">📅</div><h3 class="h6 fw-bold mt-2">Best Window</h3><p class="small text-muted mb-0">Non-snan days in June–July are peaceful; the three Amrit Snans (Aug–Sep) are the spiritual peak — and sell out first.</p></div></div>
            </div>
        </div>
    </section>

    {{-- Enquiry --}}
    <section class="py-5" id="kumbh-enquiry">
        <div class="container" style="max-width:760px;">
            <h2 class="text-center fw-bold mb-2">Enquire for Nashik Kumbh 2027 Camp Booking</h2>
            <p class="text-center text-muted mb-4">Share your dates and group size — our Kashi desk will confirm camp availability, exact tariff for your Snan window, and the advance-payment schedule. No payment on this page.</p>
            <form id="kumbh-form" class="row g-3 bg-white p-4 rounded shadow-sm border">
                <div class="col-md-6">
                    <label class="form-label fw-bold" for="k-name">Full Name *</label>
                    <input class="form-control" id="k-name" name="contact_name" required placeholder="Your name">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold" for="k-email">Email *</label>
                    <input class="form-control" id="k-email" name="contact_email" type="email" required placeholder="you@example.com">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold" for="k-from">Check-in Date</label>
                    <input class="form-control" id="k-from" type="date" min="2027-06-15" max="2028-07-24">
                    <div class="form-text">Check-in from 10:00 AM</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold" for="k-to">Check-out Date</label>
                    <input class="form-control" id="k-to" type="date" min="2027-06-15" max="2028-07-29">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold" for="k-camp">Camp Type</label>
                    <select class="form-select" id="k-camp">
                        <option>Pilgrim Camp Stay</option>
                        <option>Family Camp Stay</option>
                        <option>Group / Yatra Party Camp</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold" for="k-count">Devotees (approx.)</label>
                    <input class="form-control" id="k-count" type="number" min="1" max="500" value="2">
                </div>
                <div class="col-12">
                    <label class="form-label fw-bold" for="k-msg">Message</label>
                    <textarea class="form-control" id="k-msg" name="contact_message" rows="4" required placeholder="Travel dates, city you will travel from, any special needs (senior citizens, children, wheelchair...)"></textarea>
                </div>
                <div class="col-12 text-center">
                    <button type="submit" class="btn btn-warning btn-lg fw-bold px-5" id="k-submit">Send Enquiry</button>
                    <p class="small text-muted mt-2 mb-0">Or reach us instantly on WhatsApp: <a target="_blank" rel="noopener" href="https://wa.me/917007158014?text={{ urlencode('Om Namah Shivay! I want to enquire about Nashik Kumbh Mela 2027 camp stay with Saket Dham Ashram.') }}">+91 70071 58014</a></p>
                </div>
                <div class="col-12 d-none" id="k-success">
                    <div class="alert alert-success mb-0 text-center">🙏 Dhanyavaad! Your enquiry is received. Our Kashi desk will contact you with camp availability and tariff for your window. For faster response, message us on WhatsApp.</div>
                </div>
            </form>
        </div>
    </section>

    {{-- Related --}}
    <section class="pb-5">
        <div class="container text-center">
            <p class="text-muted">While you plan: <a href="{{ route('front.pujaCategory') }}">Browse temple pujas</a> · <a href="{{ url('/book-pandit/varanasi') }}">Book a pandit in Varanasi</a> · <a href="{{ route('front.getPanchang') }}">Today Panchang</a> · <a href="{{ route('front.getBlog') }}">Kumbh &amp; festival guides on our blog</a></p>
        </div>
    </section>
</main>

@push('scripts')
<script>
(function () {
    var target = new Date('2027-08-02T00:00:00+05:30').getTime();
    var el = document.getElementById('kumbh-countdown');
    function tick() {
        var diff = target - Date.now();
        if (!el) return;
        if (diff <= 0) { el.textContent = 'Amrit Snan has begun'; return; }
        var d = Math.floor(diff / 86400000);
        el.textContent = d + ' days';
    }
    tick();
    setInterval(tick, 3600000);

    document.querySelectorAll('.camp-pick').forEach(function (a) {
        a.addEventListener('click', function () {
            var sel = document.getElementById('k-camp');
            if (sel) sel.value = a.getAttribute('data-camp');
        });
    });

    var form = document.getElementById('kumbh-form');
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var from = document.getElementById('k-from').value || 'flexible';
        var to = document.getElementById('k-to').value || 'flexible';
        var camp = document.getElementById('k-camp').value;
        var count = document.getElementById('k-count').value || '2';
        var msg = document.getElementById('k-msg');
        var composed = 'Nashik Kumbh Mela 2027 camp enquiry (Saket Dham Ashram)\n' +
            'Travel dates: ' + from + ' to ' + to + ' (check-in 10:00 AM)\nCamp type: ' + camp + '\nDevotees: ' + count + '\n\n' + msg.value;
        var btn = document.getElementById('k-submit');
        btn.disabled = true;
        btn.textContent = 'Sending...';
        var fd = new FormData();
        fd.append('contact_name', document.getElementById('k-name').value);
        fd.append('contact_email', document.getElementById('k-email').value);
        fd.append('contact_message', composed);
        fetch('{{ route("front.store.contact") }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body: fd
        }).then(function (r) { return r.json().catch(function () { return {}; }); })
          .then(function () {
              document.getElementById('k-success').classList.remove('d-none');
              form.reset();
              btn.disabled = false;
              btn.textContent = 'Send Enquiry';
              document.getElementById('k-success').scrollIntoView({ behavior: 'smooth', block: 'center' });
          }).catch(function () {
              btn.disabled = false;
              btn.textContent = 'Send Enquiry';
              alert('Could not submit right now. Please WhatsApp us at +91 70071 58014.');
          });
    });
})();
</script>
@endpush
