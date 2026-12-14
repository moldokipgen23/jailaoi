<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\User\MusicController;
use App\Http\Controllers\User\YouTubeImportController;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Language;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/** Native artist uploads use the same storage and publishing pipeline as the portal. */
class ArtistUploadController extends Controller
{
    private function artist(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 401, 'Please sign in.');
        $artist = Artist::where('user_id', $user->id)->first();
        abort_unless($user->role === 'artist' && $artist && (int)$artist->status === 1, 403, 'An approved artist account is required.');
        abort_if($artist->is_suspended, 423, 'Your artist account is suspended.');
        abort_unless($user->channel_id, 422, 'Your artist channel is not configured. Contact support.');
        return $user;
    }

    private function portal(Request $request, string $controller, string $method, array $extra = [])
    {
        $user = $this->artist($request);
        $guard = Auth::guard('user');
        $previous = $guard->user();
        // Request-scoped identity only: no session login or client-supplied acting user.
        $guard->setUser($user);
        try { return app()->call([app($controller), $method], ['request'=>$request] + $extra); }
        finally { $previous ? $guard->setUser($previous) : $guard->forgetUser(); }
    }

    public function options(Request $request)
    {
        $user = $this->artist($request);
        return response()->json(['status'=>200, 'data'=>[
            'categories'=>Category::where('status', 1)->orderBy('sort_order')->get(['id','name']),
            'languages'=>Language::where('status', 1)->orderBy('sort_order')->get(['id','name']),
            'youtube_audio_enabled'=>false,
            'rights_terms'=>\App\Services\ContentRights::TERMS,
            'rights_version'=>\App\Services\ContentRights::VERSION,
            'agreement_accepted'=>(bool)\App\Services\ArtistStreamingAgreement::current($user->id),
            'agreement_reference'=>\App\Services\ArtistStreamingAgreement::current($user->id)?->reference,
            'max_audio_bytes'=>300*1024*1024,
        ]]);
    }

    public function audio(Request $request)
    {
        $user = $this->artist($request);
        \App\Services\ArtistStreamingAgreement::requireFor($user->id);
        $request->validate(['audio'=>'required|file|mimes:mp3,m4a,aac,flac,wav,ogg|max:307200']);
        $probe = new \Symfony\Component\Process\Process(['ffprobe','-v','error','-show_entries','format=duration','-of','default=noprint_wrappers=1:nokey=1',$request->file('audio')->getRealPath()]);
        $probe->setTimeout(20);
        $probe->run();
        $seconds = (int)round((float)trim($probe->getOutput()));
        abort_unless($probe->isSuccessful() && $seconds > 0 && $seconds < 360000,422,'This file is not a readable audio track.');
        $response = $this->portal($request, MusicController::class, 'uploadAudio');
        $data = $response->getData(true);
        if (($data['status'] ?? null) === 200 && is_string($data['filename'] ?? null)) {
            $data['duration'] = sprintf('%02d:%02d:%02d',intdiv($seconds,3600),intdiv($seconds%3600,60),$seconds%60);
            Cache::put('native-audio-duration:'.$user->id.':'.hash('sha256',$data['filename']),$data['duration'],now()->addDay());
            return response()->json($data);
        }
        if (($data['status'] ?? null) === 200) {
            return response()->json(['status'=>503,'message'=>'Audio storage is unavailable. Please try again.'],503);
        }
        return $response;
    }

    public function publish(Request $request)
    {
        $user = $this->artist($request);
        \App\Services\ArtistStreamingAgreement::requireFor($user->id);
        $data = $request->validate([
            'title'=>'required|string|max:200', 'description'=>'nullable|string|max:10000',
            'lyrics'=>'nullable|string|max:20000',
            'category_id'=>'required|integer|exists:tbl_category,id',
            'language_id'=>'required|integer|exists:tbl_language,id',
            'music'=>['required','string','max:255','regex:#^[A-Za-z0-9_-]+(?:/[A-Za-z0-9_-]+)*\.[A-Za-z0-9]+$#'],
            'content_duration'=>'required|regex:/^\d{2}:\d{2}:\d{2}$/',
            'portrait_img'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'youtube_audio_import_id'=>'nullable|uuid',
            'is_download'=>'required|in:0,1',
        ]);
        if (empty($data['youtube_audio_import_id'])) {
            $verified = Cache::get('native-audio-duration:'.$user->id.':'.hash('sha256',$data['music']));
            abort_unless($verified,422,'Please upload your audio again.');
            $data['content_duration'] = $verified;
        }
        $key = 'native-publish:'.$user->id.':'.hash('sha256',$data['music']);
        $lock = Cache::lock($key.':lock', 300);
        if (!$lock->get()) return response()->json(['message'=>'This track is already being submitted.'],429);
        try {
            if ($saved = Cache::get($key)) return response()->json($saved);
            $input = new Request($data + ['content_upload_type'=>'server_video','is_like'=>1,'is_comment'=>1,'is_download'=>1]);
            $input->setUserResolver(fn()=>$user);
            if ($request->hasFile('portrait_img')) $input->files->set('portrait_img',$request->file('portrait_img'));
            $response = $this->portal($input, MusicController::class, 'store');
            if ($response->getData(true)['status'] === 200) Cache::put($key, $response->getData(true), now()->addDay());
            return $response;
        } finally { $lock->release(); }
    }

    public function preview(Request $request) { abort(410,'Third-party importing is disabled. Upload original files directly.'); }
    public function artwork(Request $request) { abort(410,'Third-party importing is disabled. Upload original artwork directly.'); }
    public function start(Request $request) { abort(410,'Third-party importing is disabled. Upload original files directly.'); }
    public function status(Request $request) { abort(410,'Third-party importing is disabled. Upload original files directly.'); }
}
