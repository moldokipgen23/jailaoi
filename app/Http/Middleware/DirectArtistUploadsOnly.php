<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class DirectArtistUploadsOnly {
 public function handle(Request $request,Closure $next) {
  $path=trim($request->path(),'/');
  $blocked=preg_match('#^user/music/(?:import-youtube(?:-artwork|-audio)?|youtube-audio/[^/]+)$#',$path)
   || (str_starts_with($path,'api/artist_upload_') && !in_array($path,['api/artist_upload_options','api/artist_upload_audio','api/artist_upload_publish']));
  $publish=in_array($path,['user/music','api/artist_upload_publish']) || preg_match('#^user/music/\d+$#',$path);
  if ($blocked || ($publish && !$request->isMethod('GET') &&
    ($request->filled('youtube_audio_import_id') || ($request->filled('content_upload_type') && $request->input('content_upload_type')!=='server_video')))) {
   return response()->json(['status'=>410,'message'=>'Third-party importing is disabled. Upload your original audio file and artwork directly.'],410);
  }
  return $next($request);
 }
}
