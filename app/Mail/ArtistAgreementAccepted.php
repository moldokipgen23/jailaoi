<?php
namespace App\Mail;
use App\Models\ArtistStreamingAgreement;
use Illuminate\Mail\Mailable;
class ArtistAgreementAccepted extends Mailable {
 public function __construct(public ArtistStreamingAgreement $agreement){}
 public function build(){return $this->subject('Your JailaOi Artist Streaming Agreement')->view('emails.artist-agreement')->attachData(\App\Services\ArtistAgreementCertificate::pdf($this->agreement),'JailaOi-Agreement-'.$this->agreement->reference.'.pdf',['mime'=>'application/pdf']);}
}
