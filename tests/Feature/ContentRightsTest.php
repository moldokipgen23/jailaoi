<?php
namespace Tests\Feature;
use App\Models\Content;
use App\Services\ContentRights;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;
class ContentRightsTest extends TestCase {
 protected function setUp():void {
  parent::setUp();config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:']);
  (require database_path('migrations/2026_12_14_000001_create_content_rights_records.php'))->up();
 }
 private function declaration():array { return ['rights_accepted'=>'1','rights_name'=>'Test Artist','rights_version'=>ContentRights::VERSION,'is_download'=>'0']; }
 public function test_missing_or_stale_consent_cannot_publish():void {
  foreach([[],['rights_accepted'=>'0'],['rights_version'=>'old-version'],['rights_name'=>'']] as $change) {
   $input=$change ? array_replace($this->declaration(),$change) : [];
   $this->assertTrue(Validator::make($input,ContentRights::rules())->fails());
  }
  $this->assertSame(0,DB::table('content_rights_consents')->count());
 }
 public function test_downloads_need_separate_permission():void {
  $input=$this->declaration();$this->assertFalse(Validator::make($input,ContentRights::rules())->fails());
  $input['is_download']='1';$this->assertTrue(Validator::make($input,ContentRights::rules())->fails());
  $input['download_rights_accepted']='1';$this->assertFalse(Validator::make($input,ContentRights::rules())->fails());
 }
 public function test_each_acceptance_keeps_server_terms_and_current_time():void {
  $this->travelTo(now()->startOfSecond());
  $c=new Content(['title'=>'Original work','content'=>'track.mp3','is_download'=>0]);$c->id=7;
  $r=Request::create('/','POST',$this->declaration()+['terms_text'=>'forged','user_id'=>999,'accepted_at'=>'2000-01-01']);
  ContentRights::record($r,42,$c);$c->title='Revised work';ContentRights::record($r,42,$c);
  $rows=DB::table('content_rights_consents')->orderBy('id')->get();$this->assertCount(2,$rows);
  $this->assertSame(42,$rows[0]->user_id);$this->assertSame(ContentRights::TERMS,$rows[0]->terms_text);
  $this->assertSame(hash('sha256',ContentRights::TERMS),$rows[0]->terms_sha256);
  $this->assertSame(now()->format('Y-m-d H:i:s'),$rows[0]->accepted_at);
  $this->assertNotSame($rows[0]->content_sha256,$rows[1]->content_sha256);
 }
 public function test_failed_transaction_does_not_create_permission():void {
  $c=new Content(['title'=>'Original']);$c->id=7;
  try { DB::transaction(function()use($c){ContentRights::record(Request::create('/','POST',$this->declaration()),42,$c);throw new \RuntimeException('save failed');}); }catch(\RuntimeException $e){}
  $this->assertSame(0,DB::table('content_rights_consents')->count());
 }
 public function test_public_complaint_stores_privately_and_requires_details():void {
  $this->get('/content-rights')->assertOk()->assertSee('artist upload terms',false);
  $this->post('/content-rights/complaints',[])->assertSessionHasErrors(['name','email','content_reference','ownership_details','good_faith']);
  $this->post('/content-rights/complaints',['name'=>'Rights holder','email'=>'rights@example.test','content_reference'=>'Artist / track 7','ownership_details'=>'I own this original recording and did not authorise this upload.','good_faith'=>'1'])->assertRedirect();
  $this->assertDatabaseHas('copyright_complaints',['email'=>'rights@example.test','status'=>'pending']);
  $this->get('/content-rights')->assertDontSee('rights@example.test');
  $this->get('/admin/copyright')->assertRedirect(route('admin.login'));
 }
 public function test_artist_cannot_save_a_track_without_track_permission():void {
  \Illuminate\Support\Facades\Schema::create('tbl_user',function(\Illuminate\Database\Schema\Blueprint $t){$t->id();$t->string('role');$t->integer('status');$t->string('channel_id');$t->timestamps();});
  $artist=\App\Models\User::create(['role'=>'artist','status'=>1,'channel_id'=>'artist-42']);
  $this->withoutMiddleware(\App\Http\Middleware\Installation::class)->actingAs($artist,'user');
  $input=['title'=>'Original','category_id'=>1,'language_id'=>1,'content_upload_type'=>'server_video','content_duration'=>'00:01:00','is_comment'=>1,'is_download'=>0,'is_like'=>1,'music'=>'track.mp3'];
  foreach(['/user/music','/user/music/7'] as $url) {
   $response=$this->postJson($url,$url==='/user/music' ? $input : $input+['_method'=>'PUT','id'=>7]);
   $response->assertJsonPath('status',400);
   $this->assertStringContainsString('rights',strtolower(json_encode($response->json('errors'))));
  }
  $this->assertSame(0,DB::table('content_rights_consents')->count());
 }
 public function test_finance_and_support_roles_cannot_read_private_rights_records():void {
  foreach(['finance','support','staff'] as $role)$this->assertFalse(\App\Http\Middleware\RoleMiddleware::adminHasAccess($role,'admin.copyright.index'));
  $this->assertTrue(\App\Http\Middleware\RoleMiddleware::adminHasAccess('super_admin','admin.copyright.index'));
 }
}
