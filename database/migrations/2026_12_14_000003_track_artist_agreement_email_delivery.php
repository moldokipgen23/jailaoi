<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up():void {
  Schema::table('artist_streaming_agreements',function(Blueprint $t){
   $t->string('email_status',30)->default('legacy_unknown')->index();$t->unsignedSmallInteger('email_attempts')->default(0);
   $t->timestamp('email_sent_at')->nullable();$t->timestamp('email_next_attempt_at')->nullable()->index();
   $t->string('email_delivery_token',36)->nullable();$t->string('email_last_error',100)->nullable();
  });
  // Earlier sends were not tracked: never pretend they were delivered or resend blindly.
  DB::table('artist_streaming_agreements')->update(['email_status'=>'legacy_unknown']);
 }
 public function down():void {Schema::table('artist_streaming_agreements',function(Blueprint $t){$t->dropColumn(['email_status','email_attempts','email_sent_at','email_next_attempt_at','email_delivery_token','email_last_error']);});}
};
