<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ContentRightsController extends Controller {
 public function policy() { return view('content-rights'); }
 public function complain(Request $request) {
  $data=$request->validate(['name'=>'required|string|max:150','email'=>'required|email|max:254',
   'content_reference'=>'required|string|min:5|max:3000','ownership_details'=>'required|string|min:20|max:8000',
   'good_faith'=>'required|accepted']);
  unset($data['good_faith']);
  DB::table('copyright_complaints')->insert($data+['status'=>'pending','created_at'=>now(),'updated_at'=>now()]);
  return back()->with('copyright_received','Your copyright complaint has been received for review.');
 }
 public function index() {
  return view('admin.copyright.index',['agreements'=>\App\Models\ArtistStreamingAgreement::latest('id')->paginate(20,['*'],'agreements_page'),'complaints'=>DB::table('copyright_complaints')->latest('id')->paginate(20),
   'consents'=>DB::table('content_rights_consents')->latest('id')->paginate(20,['*'],'consents_page')]);
 }
 public function evidence(int $id) {
  $consent=DB::table('content_rights_consents')->where('id',$id)->first();abort_unless($consent,404);
  $track=DB::table('tbl_content')->where('id',$consent->content_id)->first(['id','title','channel_id','content_upload_type','is_download']);
  return response()->json(['notice'=>'Uploader declaration, not independent verification of copyright ownership. No historical permissions have been inferred.',
   'consent'=>$consent,'current_track'=>$track])->header('Content-Disposition','attachment; filename="jailaoi-track-permission-'.$id.'.json"')->header('Cache-Control','private, no-store');
 }
 public function review(Request $request,int $id) {
  $data=$request->validate(['status'=>'required|in:pending,investigating,resolved,rejected','review_note'=>'required|string|min:5|max:4000']);
  abort_unless(DB::table('copyright_complaints')->where('id',$id)->exists(),404);
  DB::table('copyright_complaints')->where('id',$id)->update($data+['updated_at'=>now()]);
  return back()->with('success','Complaint review recorded. Content changes must be made separately in the content controls.');
 }
}
