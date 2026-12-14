<?php
namespace App\Console\Commands;
use App\Models\ArtistStreamingAgreement;
use App\Services\ArtistAgreementEmailDelivery;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
class DeliverArtistAgreementEmails extends Command {
 protected $signature='artist-agreements:deliver {--limit=20}';
 protected $description='Deliver and retry pending artist agreement certificate emails';
 public function handle(ArtistAgreementEmailDelivery $delivery):int {
  if(!Schema::hasColumn('artist_streaming_agreements','email_status')){$this->warn('Agreement email migration required.');return 1;}
  $ids=ArtistStreamingAgreement::whereNull('email_sent_at')->whereIn('email_status',['pending','retry','sending'])->where(fn($q)=>$q->where('email_attempts','<',ArtistAgreementEmailDelivery::MAX_ATTEMPTS)->orWhere('email_status','sending'))
   ->where(fn($q)=>$q->whereNull('email_next_attempt_at')->orWhere('email_next_attempt_at','<=',now()))->orderBy('id')->limit(max(1,min((int)$this->option('limit'),100)))->pluck('id');
  $sent=0;foreach($ids as $id){try{$sent+=(int)$delivery->deliver($id);}catch(\Throwable $e){report($e);}}
  $this->info('Checked '.$ids->count().' pending agreements; SMTP accepted '.$sent.'.');return 0;
 }
}
