@extends('frontend.layout.master')

@section('title', 'Request Account & Data Deletion | Online Puja')
@section('description', 'Information and instructions for users and astrologers to request deletion of their Online Puja account and associated data.')

@section('content')
<div class="pt-2 pb-2 bg-red d-md-block onlinepuja-breadcrumb">
    <div class="container">
        <div class="row">
            <div class="col-md-12 d-flex align-items-center">
                <span class="text-white breadcrumbs">
                    <a href="{{ route('front.home') }}" style="color:white;text-decoration:none">
                        <i class="fa fa-home font-18"></i> Home
                    </a>
                    <i class="fa fa-chevron-right mx-2"></i> Account & Data Deletion
                </span>
            </div>
        </div>
    </div>
</div>

<div class="ds-head-body py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card shadow-sm border-0 rounded-4 p-4 p-md-5">
                    <h1 class="h2 font-weight-bold color-off-black mb-3">Online Puja — Account & Data Deletion Policy</h1>
                    <p class="text-muted">Effective Date: October 2026 | Last Updated: October 2026</p>
                    <hr class="my-4">

                    <h4 class="font-weight-bold mt-3">1. How to Delete Your Account</h4>
                    <p>At <strong>Online Puja</strong> (including the <em>OnlinePuja</em> devotee app, <em>OnlinePuja.astro</em> partner app, and <em>onlinepuja.live</em>), you have complete control over your personal data. You may request account deletion at any time through either of the following methods:</p>

                    <div class="row g-3 my-3">
                        <div class="col-md-6">
                            <div class="p-3 border rounded-3 bg-light h-100">
                                <h5 class="font-weight-bold text-primary"><i class="fa fa-mobile mr-2"></i> Method A: In-App Deletion</h5>
                                <p class="small text-muted mb-2">Instant self-service directly on your Android / iOS device:</p>
                                <ol class="small pl-3 mb-0">
                                    <li>Open the <strong>OnlinePuja</strong> or <strong>OnlinePuja.astro</strong> app.</li>
                                    <li>Log into your account.</li>
                                    <li>Go to <strong>Profile</strong> &gt; <strong>Settings</strong>.</li>
                                    <li>Scroll down and tap <strong>"Delete Account"</strong>.</li>
                                    <li>Confirm your request. Your profile will be deactivated immediately.</li>
                                </ol>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 border rounded-3 bg-light h-100">
                                <h5 class="font-weight-bold text-primary"><i class="fa fa-envelope mr-2"></i> Method B: Web / Email Request</h5>
                                <p class="small text-muted mb-2">If you cannot access the mobile app, submit a deletion request to our support team:</p>
                                <p class="small mb-1">Send an email to: <a href="mailto:care@onlinepuja.live?subject=Account%20Deletion%20Request"><strong>care@onlinepuja.live</strong></a></p>
                                <p class="small text-muted mb-0">Include your registered mobile number and/or email address. Our team will verify and process your deletion within <strong>48 to 72 hours</strong>.</p>
                            </div>
                        </div>
                    </div>

                    <h4 class="font-weight-bold mt-4">2. What Data is Deleted</h4>
                    <p>Upon account deletion confirmation, the following data is permanently purged from our active systems:</p>
                    <ul>
                        <li><strong>Personal Profile:</strong> Full name, phone number, email address, profile photo, gender, date and place of birth, Gotra details.</li>
                        <li><strong>Astrologer Partner Credentials:</strong> Bio, skills, certifications, payout settings, working hours.</li>
                        <li><strong>Device Tokens & Sessions:</strong> Push notification tokens (OneSignal/FCM), active JWT sessions, login device histories.</li>
                        <li><strong>Chat & Communication Logs:</strong> In-app chat histories and consultation notes.</li>
                    </ul>

                    <h4 class="font-weight-bold mt-4">3. Data Retention Policy</h4>
                    <p>In compliance with Indian taxation, accounting, and consumer protection laws (including the Information Technology Act and GST regulations), transactional billing invoices and payment gateway records (Razorpay/bank order IDs) are retained securely in archive storage for the statutory retention period (up to 180 days for dispute resolution, and statutory ledger records as mandated by law), after which they are automatically anonymized or purged.</p>

                    <h4 class="font-weight-bold mt-4">4. Contact Data Protection Officer</h4>
                    <p>If you have any questions or require assistance regarding your privacy and account deletion, please contact us:</p>
                    <div class="p-3 bg-light rounded-3">
                        <p class="mb-1"><strong>Online Puja Compliance Team</strong></p>
                        <p class="mb-1">Email: <a href="mailto:care@onlinepuja.live">care@onlinepuja.live</a> | <a href="mailto:Panditji@onlinepuja.live">Panditji@onlinepuja.live</a></p>
                        <p class="mb-1">Website: <a href="https://onlinepuja.live" target="_blank">https://onlinepuja.live</a></p>
                        <p class="mb-0">Varanasi, Uttar Pradesh, India</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
