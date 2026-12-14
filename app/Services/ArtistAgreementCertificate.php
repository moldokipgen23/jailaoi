<?php
namespace App\Services;
use App\Models\ArtistStreamingAgreement;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
class ArtistAgreementCertificate {
 public static function pdf(ArtistStreamingAgreement $agreement,bool $sample=false):string {
  return Pdf::loadView('user.agreement.certificate',['agreement'=>$agreement,'sample'=>$sample])->setPaper('a4')->setOptions(['isRemoteEnabled'=>false,'defaultFont'=>'DejaVu Sans'])->output();
 }
 public static function email(ArtistStreamingAgreement $agreement):bool {
  try{return app(ArtistAgreementEmailDelivery::class)->deliver($agreement->id);}
  catch(\Throwable $e){Log::warning('Artist agreement email is pending',['agreement_id'=>$agreement->id]);return false;}
 }
}
