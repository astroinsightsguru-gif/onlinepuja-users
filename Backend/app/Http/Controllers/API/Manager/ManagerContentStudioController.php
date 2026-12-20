<?php
namespace App\Http\Controllers\API\Manager;

use App\Http\Controllers\Controller;
use App\Media\MarketingVideo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

class ManagerContentStudioController extends Controller
{
    public function index()
    {
        $drafts=DB::table('marketing_video_drafts')->orderByDesc('created_at')->limit(30)->get()->map(function($row){
            $brief=json_decode($row->brief,true) ?: [];
            $quality=json_decode($row->quality ?? '{}',true) ?: [];
            return [
                'id'=>$row->id,'title'=>$row->title,'status'=>$row->status,'mode'=>$brief['mode'] ?? 'storyboard',
                'created_at'=>$row->created_at,'duration_seconds'=>$quality['duration_seconds'] ?? null,
                'source_note'=>$brief['source_note'] ?? '', 'caption'=>$brief['caption'] ?? '',
                'can_approve'=>MarketingVideo::approvable($row),
                'preview_url'=>in_array($row->status,['review','approved','revision','scheduled'],true)
                    ? URL::temporarySignedRoute('manager.video.preview',now()->addMinutes(10),['id'=>$row->id]) : null,
            ];
        });
        return response()->json(['success'=>true,'drafts'=>$drafts,'template'=>MarketingVideo::template(),
            'web_studio'=>'https://onlinepuja.live/admin/growth-os/video-studio']);
    }

    public function create(Request $request)
    {
        $brief=$request->validate([
            'title'=>'required|string|max:120','caption'=>'required|string|max:2000',
            'source_note'=>'nullable|string|max:1000','scenes'=>'required|array|size:5',
            'scenes.*.headline'=>'required|string|max:60','scenes.*.voice'=>'required|string|min:10|max:190',
        ]);
        try { $id=MarketingVideo::create($brief); }
        catch(\RuntimeException $e){return response()->json(['success'=>false,'error'=>$e->getMessage()],422);}
        return response()->json(['success'=>true,'id'=>$id,'state'=>'pending','message'=>'Private storyboard draft queued. Add approved footage in the web studio for final approval.'],202);
    }

    public function preview(Request $request,string $id)
    {
        abort_unless($request->hasValidSignature(),403);
        $row=DB::table('marketing_video_drafts')->where('id',$id)->first();
        abort_unless($row && in_array($row->status,['review','approved','revision','scheduled'],true),404);
        $file=MarketingVideo::directory($id).'/preview.mp4';
        abort_unless(is_file($file),404);
        return response()->file($file,['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }
}
