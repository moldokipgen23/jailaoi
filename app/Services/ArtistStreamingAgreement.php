<?php
namespace App\Services;
use App\Models\ArtistStreamingAgreement as Agreement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
class ArtistStreamingAgreement {
 const VERSION='2026-12-14-account-v1';
 const TERMS="1. Rights and ownership. I am the artist or an authorised representative named in this agreement. I own or control, or have obtained permission for, all rights necessary in the recordings, compositions, lyrics, performances, artwork and other material I submit through my JailaOi artist account. This includes the current catalogue associated with my artist account that I authorise JailaOi to offer, and my future uploads. I will not upload unauthorised covers, samples, recordings or artwork. An upload from another service is not proof of permission. I will provide supporting evidence if reasonably requested.

2. Licence to JailaOi. I grant JailaOi a non-exclusive, worldwide licence to host, store, reproduce, transcode, deliver, stream and make my submitted material available to listeners, including free, advertising-supported and paid subscription access and in-app offline downloads. I permit use of my submitted artist name, artwork and track information to display and promote that material on JailaOi. I retain copyright. This agreement does not sell or transfer ownership to JailaOi, and grants no rights I do not actually control.

3. Payment and monetisation. Registration and this licence do not guarantee earnings or enrolment in a paid programme. Any revenue share, payout eligibility, fees and payment schedule must be stated in the separate monetisation terms offered to me. I may decline a separate paid arrangement. This agreement is not a sale of my copyright.

4. Duration and withdrawal. This licence covers my submissions while I make them available through JailaOi. I may request withdrawal of my content or termination through my artist account or the copyright contact process at portal.jailaoi.com/content-rights. JailaOi may remove, restrict or suspend content or accounts for a rights dispute, breach or legal requirement. Once content is withdrawn, this licence no longer authorises new public streams or downloads of it, except as needed to comply with law or resolve existing obligations. Copies already downloaded cannot necessarily be recalled; limited backups and records may be retained for legal and operational purposes.

5. Complaints and responsibility. I will promptly notify JailaOi of rights disputes, changes in my authority or withdrawal of necessary permissions. JailaOi may contact me, request evidence, investigate reports and remove disputed material. The copyright complaint process is available at portal.jailaoi.com/content-rights.

6. Electronic acceptance and certificate. By entering my legal or authorised representative name and selecting the acceptance checkbox, I confirm that I have read and agree to this Artist Streaming Agreement. JailaOi records my authenticated account, name, agreement wording, version, catalogue reference snapshot and acceptance time. A copy and acceptance certificate are available in my artist account and may be emailed to my registered address. The certificate records this acceptance; it is not independent verification of copyright ownership, a government licence or an endorsement by Apple. A material change to this agreement requires fresh acceptance. No historical acceptance is inferred or backdated.";
 public static function rules():array { return ['agreement_accepted'=>'required|accepted','agreement_version'=>['required',Rule::in([self::VERSION])],'agreement_name'=>'required|string|min:2|max:150']; }
 public static function current(int $userId):?Agreement { return Agreement::where('user_id',$userId)->where('terms_version',self::VERSION)->first(); }
 public static function accept(User $user,array $input):Agreement {
  $input['agreement_name']=$input['agreement_name']??$input['full_name']??null;
  $data=Validator::make($input,self::rules())->validate();
  return DB::transaction(function()use($user,$input,$data){
   $owner=User::whereKey($user->id)->lockForUpdate()->firstOrFail();
   abort_unless((int)$owner->status===1,403);
   if($existing=self::current($owner->id))return $existing;
   $snapshot=[];
   if($owner->channel_id && Schema::hasTable('tbl_content')){
    foreach(DB::table('tbl_content')->where('channel_id',$owner->channel_id)->get(['id','title']) as $track)$snapshot[]=['table'=>'tbl_content','id'=>$track->id,'title'=>$track->title];
   }
   if(Schema::hasTable('tbl_artist') && Schema::hasTable('tbl_music')){
    $ids=DB::table('tbl_artist')->where('user_id',$owner->id)->pluck('id');
    foreach($ids as $id){
     $tracks=DB::table('tbl_music')->where(function($q)use($id){$q->where('artist_id',(string)$id)->orWhere('artist_id','like',$id.',%')->orWhere('artist_id','like','%,'.$id)->orWhere('artist_id','like','%,'.$id.',%');})->get(['id','title']);
     foreach($tracks as $track)$snapshot['music-'.$track->id]=['table'=>'tbl_music','id'=>$track->id,'title'=>$track->title];
    }
   }
   return Agreement::create(['reference'=>(string)Str::uuid(),'user_id'=>$owner->id,'legal_name'=>trim($data['agreement_name']),
    'artist_name'=>mb_substr(trim((string)($input['artist_name']??$owner->full_name??$data['agreement_name'])),0,150),'email'=>$owner->email,
    'terms_version'=>self::VERSION,'terms_sha256'=>hash('sha256',self::TERMS),'terms_text'=>self::TERMS,'catalogue_snapshot'=>array_values($snapshot),'accepted_at'=>now(),'email_status'=>'pending']);
  });
 }
 public static function requireFor(int $userId):Agreement {
  $agreement=self::current($userId);abort_unless($agreement,428,'Please accept the Artist Streaming Agreement once in your artist account before uploading.');return $agreement;
 }
}
