<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
class AccountDeletionTest extends TestCase {
 protected function setUp():void {
  parent::setUp();config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:']);
  Schema::create('tbl_user',function(Blueprint $t){$t->id();$t->integer('status');$t->string('email');$t->timestamps();});
  (require database_path('migrations/2019_12_14_000001_create_personal_access_tokens_table.php'))->up();
  foreach(['tbl_favorite','tbl_history','tbl_comment','tbl_transaction'] as $table)Schema::create($table,function(Blueprint $t){$t->id();$t->unsignedBigInteger('user_id');});
 }
 public function test_guests_cannot_delete_an_account():void {
  $this->postJson('/api/account/delete',['user_id'=>42,'confirmation'=>'DELETE'])->assertUnauthorized();
 }
 public function test_confirmation_is_required():void {
  $u=User::create(['status'=>1,'email'=>'qa@example.test']);$token=$u->createToken('qa',['listener'])->plainTextToken;
  $this->withToken($token)->postJson('/api/account/delete',[])->assertStatus(422);$this->assertDatabaseHas('tbl_user',['id'=>$u->id]);
 }
 public function test_deletes_only_authenticated_owner_and_revokes_all_sessions():void {
  $u=User::create(['status'=>1,'email'=>'qa@example.test']);$other=User::create(['status'=>1,'email'=>'other@example.test']);
  $token=$u->createToken('qa',['listener'])->plainTextToken;$u->createToken('other-device',['listener']);
  foreach(['tbl_favorite','tbl_history','tbl_comment','tbl_transaction'] as $table)DB::table($table)->insert([['user_id'=>$u->id],['user_id'=>$other->id]]);
  $this->withToken($token)->postJson('/api/account/delete',['confirmation'=>'DELETE','user_id'=>$other->id])->assertOk()->assertJsonPath('status',200);
  $this->assertDatabaseMissing('tbl_user',['id'=>$u->id]);$this->assertDatabaseHas('tbl_user',['id'=>$other->id]);$this->assertSame(0,$u->tokens()->count());
  foreach(['tbl_favorite','tbl_history','tbl_comment'] as $table){$this->assertDatabaseMissing($table,['user_id'=>$u->id]);$this->assertDatabaseHas($table,['user_id'=>$other->id]);}
  $this->assertDatabaseHas('tbl_transaction',['user_id'=>0]);$this->withToken($token)->postJson('/api/get_profile')->assertUnauthorized();
 }
}
