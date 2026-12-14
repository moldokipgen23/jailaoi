<?php
namespace Tests\Feature;
use App\Models\User;
use App\Models\Artist;
use App\Services\ContentRights;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
class NativeArtistUploadPolicyTest extends TestCase {
 protected function setUp():void {
  parent::setUp();config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:']);
  Schema::create('tbl_user',function(Blueprint $t){$t->id();$t->integer('status');$t->string('role');$t->string('channel_id')->nullable();$t->timestamps();});
  Schema::create('tbl_artist',function(Blueprint $t){$t->id();$t->unsignedBigInteger('user_id');$t->integer('status');$t->boolean('is_suspended');$t->timestamps();});
  foreach(['tbl_category','tbl_language'] as $table)Schema::create($table,function(Blueprint $t){$t->id();$t->string('name');$t->integer('status');$t->integer('sort_order');});
  (require database_path('migrations/2019_12_14_000001_create_personal_access_tokens_table.php'))->up();
  (require database_path('migrations/2026_12_14_000001_create_content_rights_records.php'))->up();
  (require database_path('migrations/2026_12_14_000002_create_artist_streaming_agreements.php'))->up();
 }
 public function test_direct_upload_endpoints_require_authentication():void {
  foreach(['options','audio','publish'] as $action)$this->postJson('/api/artist_upload_'.$action)->assertUnauthorized();
 }
 public function test_approved_artist_receives_current_terms_and_no_import_capability():void {
  $u=User::create(['status'=>1,'role'=>'artist','channel_id'=>'artist-42']);Artist::create(['user_id'=>$u->id,'status'=>1,'is_suspended'=>0]);
  $token=$u->createToken('test',['listener'])->plainTextToken;
  $this->withToken($token)->postJson('/api/artist_upload_options')->assertOk()->assertJsonPath('data.youtube_audio_enabled',false)->assertJsonPath('data.rights_version',ContentRights::VERSION)->assertJsonPath('data.rights_terms',ContentRights::TERMS)->assertJsonPath('data.agreement_accepted',false);
 }
 public function test_listener_cannot_access_another_artist_uploads():void {
  $u=User::create(['status'=>1,'role'=>'user','channel_id'=>'listener']);Artist::create(['user_id'=>$u->id,'status'=>1,'is_suspended'=>0]);$token=$u->createToken('test',['listener'])->plainTextToken;
  $this->withToken($token)->postJson('/api/artist_upload_options',['user_id'=>999])->assertForbidden();
 }
 public function test_native_publish_refuses_legacy_missing_consent():void {
  $u=User::create(['status'=>1,'role'=>'artist','channel_id'=>'artist-42']);Artist::create(['user_id'=>$u->id,'status'=>1,'is_suspended'=>0]);$token=$u->createToken('test',['listener'])->plainTextToken;
  $this->withToken($token)->postJson('/api/artist_upload_publish',['rights_confirmed'=>1])->assertStatus(428);
 }
}
