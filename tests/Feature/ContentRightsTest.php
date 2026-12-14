<?php
namespace Tests\Feature;
use App\Models\User;
use App\Models\Content;
use App\Services\ContentRights;
use App\Services\ArtistStreamingAgreement as Terms;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;
class ContentRightsTest extends TestCase {
 protected function setUp():void {
  parent::setUp();config(['mail.from.address'=>'artists@example.test','mail.mailers.smtp'=>['transport'=>'smtp','host'=>'smtp.example.test','port'=>587,'encryption'=>'tls']]);config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:']);Mail::fake();
  Schema::create('tbl_user',function(Blueprint $t){$t->id();$t->string('role');$t->integer('status');$t->string('channel_id')->nullable();$t->string('full_name')->nullable();$t->string('email')->nullable();$t->string('password')->nullable();$t->string('mobile_number')->nullable();$t->string('country_code')->nullable();$t->string('bio')->nullable();$t->integer('type')->nullable();$t->timestamps();});
  Schema::create('tbl_artist',function(Blueprint $t){$t->id();$t->unsignedBigInteger('user_id');$t->integer('status');$t->boolean('is_suspended')->default(false);$t->timestamps();});
  (require database_path('migrations/2019_12_14_000001_create_personal_access_tokens_table.php'))->up();
  Schema::create('tbl_content',function(Blueprint $t){$t->id();$t->string('channel_id');$t->string('title');});
  Schema::create('tbl_artist_requests',function(Blueprint $t){$t->id();$t->unsignedBigInteger('user_id');$t->string('artist_name');$t->text('bio');$t->string('artist_types');$t->string('status');$t->timestamps();});
  Schema::create('tbl_smtp_setting',function(Blueprint $t){$t->id();$t->integer('status');$t->timestamps();});
  Schema::create('tbl_general_setting',function(Blueprint $t){$t->id();$t->string('key');$t->string('value')->nullable();});
  DB::table('tbl_general_setting')->insert(['key'=>'app_name','value'=>'JailaOi']);
  (require database_path('migrations/2026_12_14_000001_create_content_rights_records.php'))->up();
  (require database_path('migrations/2026_12_14_000002_create_artist_streaming_agreements.php'))->up();
  (require database_path('migrations/2026_12_14_000003_track_artist_agreement_email_delivery.php'))->up();
 }
 private function artist():User{return User::create(['role'=>'artist','status'=>1,'channel_id'=>'artist-42','email'=>'qa@example.test','full_name'=>'QA Artist']);}
 private function acceptance():array{return ['agreement_accepted'=>'1','agreement_name'=>'QA Artist','agreement_version'=>Terms::VERSION];}
 public function test_forged_track_checkboxes_do_not_replace_account_acceptance():void {
  $u=$this->artist();$c=new Content(['title'=>'Original']);$c->id=7;
  try{ContentRights::record(Request::create('/','POST',['rights_accepted'=>1,'rights_name'=>'Forged']),$u->id,$c);$this->fail('Missing account agreement must be refused');}
  catch(\Symfony\Component\HttpKernel\Exception\HttpException $e){$this->assertSame(428,$e->getStatusCode());}
  $this->assertDatabaseCount('content_rights_consents',0);
 }
 public function test_one_agreement_covers_subsequent_uploads_without_more_signatures():void {
  $this->travelTo(now()->startOfSecond());$u=$this->artist();$a=Terms::accept($u,$this->acceptance());$accepted=$a->accepted_at->format('Y-m-d H:i:s');$this->travel(1)->days();
  foreach([7,8] as $id){$c=new Content(['title'=>'Track '.$id,'content'=>'track.mp3','is_download'=>1]);$c->id=$id;ContentRights::record(Request::create('/','POST'),$u->id,$c);}
  $this->assertDatabaseCount('artist_streaming_agreements',1);$this->assertDatabaseCount('content_rights_consents',2);
  foreach(DB::table('content_rights_consents')->get() as $record){$this->assertSame($a->id,$record->agreement_id);$this->assertSame($accepted,$record->accepted_at);$this->assertSame(now()->format('Y-m-d H:i:s'),$record->recorded_at);}
 }
 public function test_stale_version_and_unchecked_acceptance_are_rejected():void {
  $u=$this->artist();foreach([['agreement_accepted'=>0],['agreement_version'=>'outdated'],['agreement_name'=>'']] as $change){
   try{Terms::accept($u,array_replace($this->acceptance(),$change));$this->fail('Invalid acceptance must fail');}catch(\Illuminate\Validation\ValidationException $e){$this->assertNotEmpty($e->errors());}
  }$this->assertDatabaseCount('artist_streaming_agreements',0);
 }
 public function test_repeated_acceptance_preserves_original_identity_time_and_reference():void {
  $u=$this->artist();DB::table('tbl_content')->insert(['channel_id'=>'artist-42','title'=>'Existing track']);
  $a=Terms::accept($u,$this->acceptance()+['user_id'=>999,'terms_text'=>'forged','accepted_at'=>'2000-01-01']);$this->travel(1)->hours();
  $again=Terms::accept($u,array_replace($this->acceptance(),['agreement_name'=>'Different name']));
  $this->assertSame($a->id,$again->id);$this->assertSame('QA Artist',$again->legal_name);$this->assertSame($u->id,$a->user_id);
  $this->assertSame(Terms::TERMS,$a->terms_text);$this->assertSame(hash('sha256',Terms::TERMS),$a->terms_sha256);
  $this->assertCount(1,$a->catalogue_snapshot);$this->assertSame('Existing track',$a->catalogue_snapshot[0]['title']);
 }
 public function test_existing_artist_is_redirected_once_and_can_get_private_certificate():void {
  $u=$this->artist();$this->withoutMiddleware(\App\Http\Middleware\Installation::class)->actingAs($u,'user');
  $this->get('/user/music/create')->assertRedirect(route('user.agreement.index'));
  $this->post('/user/artist-agreement',$this->acceptance())->assertRedirect(route('user.agreement.index'));
  $a=Terms::current($u->id);$this->get('/user/artist-agreement')->assertOk()->assertSee('Your agreement is active');
  $pdf=$this->get('/user/artist-agreement/certificate/'.$a->id)->assertOk()->assertHeader('Content-Type','application/pdf');$this->assertStringStartsWith('%PDF',$pdf->getContent());
  $other=User::create(['role'=>'artist','status'=>1,'channel_id'=>'other']);$this->actingAs($other,'user')->get('/user/artist-agreement/certificate/'.$a->id)->assertNotFound();
 }
 public function test_registration_requires_agreement_and_records_it_with_new_account():void {
  $this->withoutMiddleware(\App\Http\Middleware\Installation::class);
  $input=['full_name'=>'New Artist','artist_name'=>'Stage Name','email'=>'new@example.test','password'=>'example-test-only','password_confirmation'=>'example-test-only','bio'=>'This is an original music artist profile.','artist_types'=>['music']];
  $this->postJson('/user/register',$input)->assertJsonPath('status',400);$this->assertDatabaseCount('tbl_user',0);
  $this->postJson('/user/register',$input+['agreement_accepted'=>1,'agreement_version'=>Terms::VERSION])->assertJsonPath('status',200);
  $this->assertDatabaseCount('artist_streaming_agreements',1);$this->assertDatabaseHas('artist_streaming_agreements',['legal_name'=>'New Artist','artist_name'=>'Stage Name']);
  Mail::assertSent(\App\Mail\ArtistAgreementAccepted::class);
 }
 public function test_native_application_records_only_the_authenticated_users_acceptance():void {
  $u=User::create(['role'=>'user','status'=>1,'full_name'=>'Native Artist','email'=>'native@example.test']);
  $token=$u->createToken('qa',['listener'])->plainTextToken;
  $body=$this->acceptance()+['artist_name'=>'Native Stage','bio'=>'Original artist profile for this test.','user_id'=>999];
  $this->withToken($token)->postJson('/api/apply_artist',$body)->assertJsonPath('status',200);
  $this->assertDatabaseHas('artist_streaming_agreements',['user_id'=>$u->id]);$this->assertDatabaseMissing('artist_streaming_agreements',['user_id'=>999]);
  $this->assertDatabaseHas('tbl_artist_requests',['user_id'=>$u->id,'artist_name'=>'Native Stage']);
 }
 public function test_terms_are_public_but_acceptance_requires_sign_in():void {
  $this->getJson('/api/artist_agreement_terms')->assertOk()->assertJsonPath('data.version',Terms::VERSION);
  $this->postJson('/api/artist_agreement_accept',$this->acceptance())->assertUnauthorized();
 }
 public function test_public_complaint_stores_privately_and_requires_details():void {
  $this->get('/content-rights')->assertOk();
  $this->post('/content-rights/complaints',[])->assertSessionHasErrors(['name','email','content_reference','ownership_details','good_faith']);
  $this->post('/content-rights/complaints',['name'=>'Rights holder','email'=>'rights@example.test','content_reference'=>'Artist / track 7','ownership_details'=>'I own this original recording and did not authorise this upload.','good_faith'=>1])->assertRedirect();
  $this->assertDatabaseHas('copyright_complaints',['email'=>'rights@example.test','status'=>'pending']);$this->get('/content-rights')->assertDontSee('rights@example.test');
 }
 public function test_finance_and_support_roles_cannot_read_private_rights_records():void {
  foreach(['finance','support','staff'] as $role)$this->assertFalse(\App\Http\Middleware\RoleMiddleware::adminHasAccess($role,'admin.copyright.artist-agreement'));
  $this->assertTrue(\App\Http\Middleware\RoleMiddleware::adminHasAccess('super_admin','admin.copyright.artist-agreement'));
 }
}
