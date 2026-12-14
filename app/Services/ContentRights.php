<?php
namespace App\Services;
use App\Models\Content;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class ContentRights {
 const VERSION = '2026-12-14';
 const TERMS = 'I own or am authorised by all relevant rights holders to provide this recording, composition, lyrics, artwork and any other submitted material. I have obtained any required performer, publisher, label, co-author and other permissions. I grant JailaOi a non-exclusive permission to host, reproduce, transcode, promote and stream this content to listeners worldwide, including through free, advertising-supported and paid subscription access, while I make it available on JailaOi. Offline downloads are permitted only if I separately enable and authorise them. I retain ownership. I will not submit music copied from another service, unauthorised covers, samples or other protected material. I will provide supporting rights documents if requested and notify JailaOi of a rights dispute or withdrawal request. JailaOi may restrict or remove disputed content. This declaration does not replace permissions I need from other rights holders or any separate payment agreement.';
 public static function rules(): array { return [
  'rights_accepted'=>'required|accepted', 'rights_name'=>'required|string|min:2|max:150',
  'rights_version'=>['required',Rule::in([self::VERSION])],
  'download_rights_accepted'=>'exclude_unless:is_download,1|required|accepted',
 ]; }
 public static function record(Request $request, int $userId, Content $content): void {
  // Called inside the same transaction as the content save; never backdate consent.
  DB::table('content_rights_consents')->insert([
   'user_id'=>$userId,'content_id'=>$content->id,'legal_name'=>trim($request->input('rights_name')),
   'terms_version'=>self::VERSION,'terms_sha256'=>hash('sha256',self::TERMS),'terms_text'=>self::TERMS,
   'downloads_authorized'=>$request->boolean('is_download') && $request->boolean('download_rights_accepted'),
   'content_sha256'=>hash('sha256',json_encode($content->only(['title','content','content_upload_type','portrait_img','landscape_img','is_download']),JSON_THROW_ON_ERROR)),
   'accepted_at'=>now(),
  ]);
 }
}
