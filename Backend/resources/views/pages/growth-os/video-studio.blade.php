@extends('pages.growth-os.layout')
@section('growth_content')
<style>
.vs-wrap{max-width:1400px;margin:auto}.vs-hero{background:#101e31;color:#fff;padding:28px;border-radius:20px;margin-bottom:22px}.vs-hero h1{font-size:28px;font-weight:800;margin:0 0 8px}.vs-hero p{color:#d3deea;max-width:850px;line-height:1.6}.vs-grid{display:grid;grid-template-columns:minmax(300px,1fr) minmax(330px,1fr);gap:22px}.vs-box{background:#fff;border:1px solid #dce3ec;border-radius:18px;padding:22px;margin-bottom:20px}.vs-box h2{font-size:21px;font-weight:750;margin-bottom:12px}.vs-box h3{font-size:16px;font-weight:700}.vs-box label{display:block;font-size:13px;font-weight:650;margin:14px 0 6px}.vs-box input[type=text],.vs-box textarea{width:100%;border:1px solid #bac8d8;border-radius:9px;padding:11px;color:#142238;background:#fff}.vs-box textarea{min-height:90px}.vs-scene{border-top:1px solid #dce3ec;margin-top:20px;padding-top:16px}.vs-help{font-size:13px;color:#576879;line-height:1.6}.vs-badge{display:inline-block;background:#edf2f7;color:#172b45;padding:6px 12px;border-radius:18px;font-size:12px;font-weight:700}.vs-button{display:inline-block;background:#eeb657;color:#142238;padding:11px 17px;border-radius:9px;border:0;font-weight:750;cursor:pointer;margin:12px 5px 0 0}.vs-link{color:#175ba0;text-decoration:underline;display:inline-block;margin:10px 12px 8px 0}.vs-notice{padding:14px;background:#fff5df;border:1px solid #edd3a0;border-radius:12px;margin-bottom:18px}.vs-error{background:#fff0f0;border-color:#e2b4b4;color:#8c2424}.vs-preview{width:100%;max-width:315px;max-height:560px;display:block;margin:16px auto;background:#101e31;border-radius:16px}.vs-check{display:flex!important;gap:10px;align-items:flex-start;font-weight:400!important;line-height:1.5}.vs-check input{margin-top:4px}.vs-muted{background:#edf2f7;color:#243c59}.vs-box details{margin-top:14px}.vs-box summary{cursor:pointer;font-weight:650}.vs-box pre{white-space:pre-wrap;font:inherit;line-height:1.7;font-size:13px}.vs-links{display:flex;flex-wrap:wrap}@media(max-width:1000px){.vs-grid{grid-template-columns:1fr}.vs-hero h1{font-size:23px}}
</style>
<div class="vs-wrap">
 <div class="vs-hero"><h1>Video Studio</h1><p>Build a Hindi marketing Reel in five scenes. Add your footage, review the narration and preview the finished edit before approving an export.</p><p style="margin-top:12px;color:#edbd6a">Shorts · Reels · 1080 × 1920 · Hindi voice · Captions · Official branding</p></div>
 @if(session('video_message'))<div class="vs-notice" role="status">{{ session('video_message') }}</div>@endif
 @if($errors->any())<div class="vs-notice vs-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
 <div class="vs-grid">
 <section class="vs-box"><h2>Create a marketing draft</h2>
 <p class="vs-help">Start with the Kashi booking brief below or edit it. Without uploaded footage, the result is an illustrative storyboard preview. Add media to at least three scenes and record its source before final approval.</p>
 <form id="video-brief" method="POST" action="{{ route('growth-os.video.store') }}" enctype="multipart/form-data">
 @csrf
 <label for="vtitle">Internal title</label><input id="vtitle" type="text" name="title" maxlength="120" value="{{ old('title',$template['title']) }}" required>
 @foreach($template['scenes'] as $i=>$scene)
 <div class="vs-scene"><h3>Scene {{ $i+1 }} · {{ ['Opening hook','Choose a puja','Confirm details','Participate live','Booking request'][$i] }}</h3>
 <label for="headline-{{ $i }}">On-screen headline</label><input id="headline-{{ $i }}" type="text" name="scenes[{{ $i }}][headline]" maxlength="60" value="{{ old('scenes.'.$i.'.headline',$scene['headline']) }}" required>
 <label for="voice-{{ $i }}">Hindi narration and caption</label><textarea id="voice-{{ $i }}" name="scenes[{{ $i }}][voice]" maxlength="190" minlength="10" required>{{ old('scenes.'.$i.'.voice',$scene['voice']) }}</textarea>
 <label for="media-{{ $i }}">Your footage or image (optional)</label><input id="media-{{ $i }}" type="file" name="media[{{ $i }}]" accept="video/mp4,video/quicktime,image/jpeg,image/png">
 <p class="vs-help">MP4, MOV, JPG or PNG · Up to 25 MB per scene. Use different shots; keep faces and the ritual visible. Source audio is replaced by narration.</p></div>
 @endforeach
 <label for="source-note">Media source and permission notes</label><textarea id="source-note" name="source_note" maxlength="1000" placeholder="Who recorded the footage, when and where; permission from people shown; licence details if applicable.">{{ old('source_note') }}</textarea>
 <label for="vcaption">Social caption</label><textarea id="vcaption" name="caption" maxlength="2000" required>{{ old('caption',$template['caption']) }}</textarea>
 <p class="vs-help">Rendering uses the server and Hindi voice service. No paid image/video model is called. The render creates a private draft and does not schedule a post.</p>
 <button class="vs-button" type="submit">Generate private preview</button><p id="video-submit-status" role="status" class="vs-help"></p>
 </form></section>
 <section><div class="vs-box"><h2>Review drafts</h2><p class="vs-help">Refresh for render status. Check the complete video, pronunciation, captions, factual claims, footage permissions and CTA before approving. A technical pass does not replace your review.</p><a class="vs-link" href="{{ route('growth-os.video') }}">Refresh drafts</a></div>
 @forelse($drafts as $draft)
 @php($brief=json_decode($draft->brief,true) ?: [])
 @php($quality=json_decode($draft->quality ?? '{}',true) ?: [])
 <article class="vs-box"><span class="vs-badge">{{ ucfirst($draft->status) }} · {{ ($brief['mode'] ?? '') === 'storyboard' ? 'Storyboard' : 'Uploaded media' }}</span><h2 style="margin-top:12px">{{ $draft->title }}</h2><p class="vs-help">Created {{ $draft->created_at }}</p>
 @if($draft->error)<div class="vs-notice vs-error">{{ $draft->error }}</div>@endif
 @if(in_array($draft->status,['review','approved','revision','scheduled']))
 <video class="vs-preview" controls playsinline preload="metadata" poster="{{ route('growth-os.video.media',[$draft->id,'poster.jpg']) }}"><source src="{{ route('growth-os.video.media',[$draft->id,'preview.mp4']) }}" type="video/mp4"></video>
 <p class="vs-help">{{ round($quality['duration_seconds'] ?? 0,1) }} seconds · {{ $quality['scene_count'] ?? 0 }} scenes · {{ !empty($quality['passed']) ? 'Technical checks passed' : 'Checks incomplete' }} · Narration only</p>
 <div class="vs-links"><a class="vs-link" href="{{ route('growth-os.video.media',[$draft->id,'preview.mp4','download'=>1]) }}">Download {{ $draft->status === 'approved' ? 'video' : 'review copy' }}</a><a class="vs-link" href="{{ route('growth-os.video.media',[$draft->id,'captions.srt','download'=>1]) }}">Download captions</a>@if($draft->status==='approved')<a class="vs-link" href="{{ route('growth-os.video.media',[$draft->id,'package.json','download'=>1]) }}">Export caption and brief</a>@endif</div>
 @endif
 <details><summary>Script, caption and source notes</summary>@foreach($brief['scenes'] ?? [] as $i=>$scene)<p style="margin-top:12px"><strong>{{ $i+1 }}. {{ $scene['headline'] }}</strong><br>{{ $scene['voice'] }}<br><span class="vs-help">{{ isset($scene['source']) ? 'Uploaded media' : 'Illustrative graphic' }}</span></p>@endforeach<pre>{{ $brief['caption'] ?? '' }}</pre><p class="vs-help">Source: {{ $brief['source_note'] ?: 'Not supplied — required before final approval.' }}</p></details>
 <button class="vs-button vs-muted" type="button" onclick='copyVideoBrief(@json($brief))'>Revise as a new draft</button>
 @if(\App\Media\MarketingVideo::approvable($draft))
 <form method="POST" action="{{ route('growth-os.video.review',$draft->id) }}">@csrf<input type="hidden" name="action" value="approve"><label class="vs-check"><input type="checkbox" name="rights" value="1" required><span>I confirm permission to use the uploaded footage and likenesses.</span></label><label class="vs-check"><input type="checkbox" name="checked" value="1" required><span>I watched the complete video and checked speech, captions, claims and the booking link.</span></label><button class="vs-button">Approve for export</button></form>
 @elseif($draft->status==='review')<div class="vs-notice" style="margin-top:15px">Storyboard preview only. Revise with approved media in at least three scenes and source notes to enable final approval.</div>@endif
 @if($draft->status==='approved')
 <p class="vs-help">Approved {{ $draft->approved_at }}. Choose the OnlinePuja accounts and time to queue this video. The social publisher will post it at that time.</p>
 <form method="POST" action="{{ route('growth-os.video.schedule',$draft->id) }}">@csrf
 <label>Connected brand channels</label>
 @foreach($brandAccounts as $account)<label class="vs-check"><input type="checkbox" name="account_ids[]" value="{{ $account->id }}"><span>{{ ucfirst($account->platform) }} · {{ $account->label }}</span></label>@endforeach
 <label for="schedule-{{ $draft->id }}">Publish time ({{ config('app.timezone') }})</label><input id="schedule-{{ $draft->id }}" type="datetime-local" name="scheduled_at" required style="padding:10px;border:1px solid #bac8d8;border-radius:8px">
 <button class="vs-button" type="submit">Schedule approved video</button></form>
 <form method="POST" action="{{ route('growth-os.video.review',$draft->id) }}">@csrf<input type="hidden" name="action" value="revise"><button class="vs-button vs-muted">Withdraw approval</button></form>
 @elseif($draft->status==='scheduled')<p class="vs-help">Queued for the selected brand channels. Follow delivery in Social Studio.</p>@endif
 </article>
 @empty<div class="vs-box"><p>No drafts yet. Create your first preview using the brief.</p></div>@endforelse
 {{ $drafts->links() }}
 </section></div>
</div>
<script>
function copyVideoBrief(brief){const f=document.getElementById('video-brief');f.querySelector('[name="title"]').value=brief.title;f.querySelector('[name="caption"]').value=brief.caption;f.querySelector('[name="source_note"]').value=brief.source_note||'';brief.scenes.forEach((s,i)=>{document.getElementById('headline-'+i).value=s.headline;document.getElementById('voice-'+i).value=s.voice;document.getElementById('media-'+i).value='';});document.getElementById('video-submit-status').textContent='Brief copied. Reattach approved media for the new version; the original draft is preserved.';f.scrollIntoView({behavior:'smooth'});}
document.getElementById('video-brief').addEventListener('submit',function(e){let total=0;for(const el of this.querySelectorAll('input[type=file]')){if(el.files[0]){total+=el.files[0].size;if(el.files[0].size>25*1024*1024){e.preventDefault();document.getElementById('video-submit-status').textContent='Each scene upload must be 25 MB or less.';return;}}}const btn=this.querySelector('button[type=submit]');btn.disabled=true;btn.textContent='Saving draft…';});
</script>
@endsection
