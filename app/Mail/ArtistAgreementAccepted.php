<?php
namespace App\Mail;
use App\Models\ArtistStreamingAgreement;
use Illuminate\Mail\Mailable;
class ArtistAgreementAccepted extends Mailable {
 public function __construct(public ArtistStreamingAgreement $agreement){}
 public function build(){return $this->subject('JailaOi | Your artist agreement and certificate')->view('emails.artist-agreement')->text('emails.artist-agreement-text')->attachData(\App\Services\ArtistAgreementCertificate::pdf($this->agreement),'JailaOi-Agreement-'.$this->agreement->reference.'.pdf',['mime'=>'application/pdf']);}
}
