<?php
namespace App\Http\Controllers;
use App\Models\ArtistStreamingAgreement as Agreement;
use App\Services\ArtistStreamingAgreement as Terms;
use App\Services\ArtistAgreementCertificate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class ArtistAgreementController extends Controller {
 public function page(){ $user=Auth::guard('user')->user();abort_unless($user,401);return view('user.agreement.index',['agreement'=>Terms::current($user->id),'user'=>$user]); }
 public function accept(Request $request){
  $user=Auth::guard('user')->user();abort_unless($user,401);$existing=Terms::current($user->id);$agreement=Terms::accept($user,$request->all());
  $sent=$existing ? null : ArtistAgreementCertificate::email($agreement);
  return redirect()->route('user.agreement.index')->with('success','Your agreement is recorded. Your certificate is ready to download.'.($sent===false?' Email delivery was unavailable; download your copy below.':''));
 }
 public function certificate(int $id){$agreement=Agreement::findOrFail($id);abort_unless($agreement->user_id===(int)Auth::guard('user')->id(),404);return $this->download($agreement);}
 public function adminCertificate(int $id){return $this->download(Agreement::findOrFail($id));}
 private function download(Agreement $agreement){return response(ArtistAgreementCertificate::pdf($agreement))->header('Content-Type','application/pdf')->header('Content-Disposition','attachment; filename="JailaOi-Agreement-'.$agreement->reference.'.pdf"')->header('Cache-Control','private, no-store');}
 public function apiTerms(){return response()->json(['status'=>200,'data'=>['version'=>Terms::VERSION,'terms'=>Terms::TERMS]]);}
 public function apiAccept(Request $request){$user=$request->user();abort_unless($user && $user->role==='artist' && (int)$user->status===1,403);$previous=Terms::current($user->id);$a=Terms::accept($user,$request->all());$sent=$previous?null:ArtistAgreementCertificate::email($a);return response()->json(['status'=>200,'data'=>['reference'=>$a->reference,'accepted_at'=>$a->accepted_at->toIso8601String(),'email_sent'=>$sent]]);}
}
