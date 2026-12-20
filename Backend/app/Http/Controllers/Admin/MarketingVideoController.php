<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Media\MarketingVideo;
use App\Services\GrowthTracking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MarketingVideoController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(GrowthTracking::admin(), 403);
            return $next($request);
        });
    }

    public function index()
    {
        return view('pages.growth-os.video-studio', [
            'template'=>MarketingVideo::template(),
            'drafts'=>DB::table('marketing_video_drafts')->latest()->paginate(10),
            'brandAccounts'=>DB::table('social_accounts')->whereNull('astrologer_id')->where('status','connected')->whereIn('platform',['youtube','instagram','facebook'])->orderBy('platform')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'=>'required|string|max:120',
            'caption'=>'required|string|max:2000',
            'source_note'=>'nullable|string|max:1000',
            'scenes'=>'required|array|size:5',
            'scenes.*.headline'=>'required|string|max:60',
            'scenes.*.voice'=>'required|string|min:10|max:190',
            'media'=>'nullable|array|max:5',
            'media.*'=>'nullable|file|mimetypes:video/mp4,video/quicktime,image/jpeg,image/png|max:25600',
        ]);
        $uploads = $request->file('media', []);
        unset($data['media']);
        if (array_diff(array_keys($uploads), [0,1,2,3,4])) {
            return back()->withErrors(['media'=>'Use only the five scene upload fields.'])->withInput();
        }
        try {
            MarketingVideo::create($data, (int)$request->user()->id, array_filter($uploads));
        } catch (\RuntimeException $e) {
            return back()->withErrors(['render'=>$e->getMessage()])->withInput();
        }
        return redirect()->route('growth-os.video')->with('video_message', 'Draft queued. Rendering starts within a minute. Refresh to see its preview. Nothing will be published.');
    }

    public function review(Request $request, string $id)
    {
        $request->validate(['action'=>'required|in:approve,revise', 'rights'=>'accepted_if:action,approve', 'checked'=>'accepted_if:action,approve']);
        $row = DB::table('marketing_video_drafts')->where('id',$id)->first();
        abort_unless($row,404);
        if ($request->input('action') === 'approve') {
            abort_unless(MarketingVideo::approvable($row), 422, 'Add approved footage, source details and pass rendering checks before approval.');
            $updated = DB::table('marketing_video_drafts')->where('id',$id)->where('status','review')->update([
                'status'=>'approved', 'approved_by'=>$request->user()->id, 'approved_at'=>now(), 'updated_at'=>now(),
            ]);
            abort_unless($updated,409);
        } else {
            DB::table('marketing_video_drafts')->where('id',$id)->whereIn('status',['review','approved'])->update([
                'status'=>'revision', 'approved_by'=>null, 'approved_at'=>null, 'updated_at'=>now(),
            ]);
        }
        return redirect()->route('growth-os.video')->with('video_message','Review saved. Approval allows export; it does not publish to any account.');
    }

    public function schedule(Request $request, string $id)
    {
        $data=$request->validate([
            'account_ids'=>'required|array|min:1|max:3',
            'account_ids.*'=>'required|integer|distinct',
            'scheduled_at'=>'required|date',
        ]);
        try { $count=MarketingVideo::schedule($id,$data['account_ids'],$data['scheduled_at']); }
        catch (\InvalidArgumentException|\RuntimeException $e) { return back()->withErrors(['schedule'=>$e->getMessage()]); }
        return redirect()->route('growth-os.video')->with('video_message',"Approved video queued for {$count} brand channel(s) at the selected time.");
    }

    public function media(Request $request, string $id, string $file)
    {
        abort_unless(in_array($file,['preview.mp4','captions.srt','poster.jpg','package.json']),404);
        $row = DB::table('marketing_video_drafts')->where('id',$id)->first();
        abort_unless($row && in_array($row->status,['review','approved','revision','scheduled']),404);
        $path = MarketingVideo::directory($id).'/'.$file;
        abort_unless(is_file($path),404);
        $headers = ['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff'];
        if ($request->boolean('download')) {
            abort_unless($row->status === 'approved' || $file !== 'package.json',422);
            return response()->download($path, 'OnlinePuja-'.$id.'-'.$file, $headers);
        }
        return response()->file($path, $headers);
    }
}

