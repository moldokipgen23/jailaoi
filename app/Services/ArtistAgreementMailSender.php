<?php
namespace App\Services;
use App\Models\ArtistStreamingAgreement;
use App\Models\Smtp;
use Illuminate\Support\Facades\Mail;
class ArtistAgreementMailSender {
 public function transport():array {
  $smtp=Smtp::latest()->first();
  if($smtp && (int)$smtp->status!==1)throw new \RuntimeException('Mail is disabled in the admin settings.');
  if($smtp){
   $host=(string)$smtp->host;$port=(int)$smtp->port;$address=(string)$smtp->from_email;
   $config=['transport'=>'smtp','scheme'=>$port===465?'smtps':'smtp','host'=>$host,'port'=>$port,'encryption'=>'tls','username'=>$smtp->user,'password'=>$smtp->pass,'timeout'=>20];
  }else{
   $config=config('mail.mailers.smtp',[]);$config['timeout']=20;$address=(string)config('mail.from.address');
  }
  if(empty($config['host']) || !filter_var($address,FILTER_VALIDATE_EMAIL))throw new \RuntimeException('Mail transport is not configured.');
  // Named Laravel 10 mailer: do not overwrite the application's complete mail configuration.
  config(['mail.mailers.artist_agreements'=>$config]);
  return ['mailer'=>'artist_agreements','from'=>$address];
 }
 public function send(ArtistStreamingAgreement $agreement):void {
  $settings=$this->transport();
  $mailable=(new \App\Mail\ArtistAgreementAccepted($agreement))->from($settings['from'],'JailaOi Artists');
  $domain=substr(strrchr($settings['from'],'@'),1);
  $mailable->withSymfonyMessage(function($message)use($agreement,$domain){$headers=$message->getHeaders();$headers->removeAll('Message-ID');$headers->addIdHeader('Message-ID','jailaoi-artist-agreement.'.$agreement->reference.'@'.$domain);});
  Mail::mailer($settings['mailer'])->to($agreement->email)->send($mailable);
 }
}
