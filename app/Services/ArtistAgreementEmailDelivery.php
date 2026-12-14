<?php
namespace App\Services;
use App\Models\ArtistStreamingAgreement as Agreement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
class ArtistAgreementEmailDelivery {
 const MAX_ATTEMPTS=8;
 public function deliver(int $id):bool {
  $claimed=DB::transaction(function()use($id){
   $a=Agreement::whereKey($id)->lockForUpdate()->firstOrFail();
   if($a->email_sent_at)return ['sent'=>true];
   if(in_array($a->email_status,['legacy_unknown','failed','no_email'],true))return null;
   if($a->email_next_attempt_at && $a->email_next_attempt_at->isFuture())return null;
   if($a->email_attempts>=self::MAX_ATTEMPTS){$a->update(['email_status'=>'failed','email_next_attempt_at'=>null,'email_delivery_token'=>null]);return null;}
   if(!filter_var($a->email,FILTER_VALIDATE_EMAIL)){$a->update(['email_status'=>'no_email','email_last_error'=>'registered_email_unavailable']);return null;}
   $token=(string)Str::uuid();$a->update(['email_status'=>'sending','email_attempts'=>$a->email_attempts+1,'email_delivery_token'=>$token,'email_next_attempt_at'=>now()->addMinutes(10),'email_last_error'=>null]);
   return ['agreement'=>$a,'token'=>$token];
  });
  if(!$claimed)return false;if(isset($claimed['sent']))return true;
  $a=$claimed['agreement'];$query=Agreement::whereKey($a->id)->where('email_delivery_token',$claimed['token']);
  try {
   app(ArtistAgreementMailSender::class)->send($a);
   $query->update(['email_status'=>'sent','email_sent_at'=>now(),'email_next_attempt_at'=>null,'email_delivery_token'=>null,'email_last_error'=>null]);return true;
  }catch(\Throwable $e){
   $failed=$a->email_attempts>=self::MAX_ATTEMPTS;
   $delays=[60,300,900,3600,21600,43200,86400,86400];
   $query->update(['email_status'=>$failed?'failed':'retry','email_next_attempt_at'=>$failed?null:now()->addSeconds($delays[min($a->email_attempts-1,7)]),'email_delivery_token'=>null,'email_last_error'=>'mail_delivery_unavailable']);
   Log::warning($failed?'Artist agreement email retry limit reached':'Artist agreement email retry pending',['agreement_id'=>$a->id,'attempt'=>$a->email_attempts,'final'=>$failed]);return false;
  }
 }
}
