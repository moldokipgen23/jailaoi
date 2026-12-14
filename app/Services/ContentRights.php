<?php
namespace App\Services;
use App\Models\Content;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ContentRights {
 const VERSION=ArtistStreamingAgreement::VERSION;
 const TERMS=ArtistStreamingAgreement::TERMS;
 // Kept for older publishing callers: consent is checked against the account record, never a per-track checkbox.
 public static function rules():array {return [];}
 public static function record(Request $request,int $userId,Content $content):void {
  $agreement=ArtistStreamingAgreement::requireFor($userId);
  DB::table('content_rights_consents')->insert([
   'user_id'=>$userId,'content_id'=>$content->id,'agreement_id'=>$agreement->id,'legal_name'=>$agreement->legal_name,
   'terms_version'=>$agreement->terms_version,'terms_sha256'=>$agreement->terms_sha256,'terms_text'=>$agreement->terms_text,
   'downloads_authorized'=>true,
   'content_sha256'=>hash('sha256',json_encode($content->only(['title','content','content_upload_type','portrait_img','landscape_img','is_download']),JSON_THROW_ON_ERROR)),
   'accepted_at'=>$agreement->accepted_at,'recorded_at'=>now(),
  ]);
 }
}
