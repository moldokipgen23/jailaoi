<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('artist_streaming_agreements',function(Blueprint $t){
   $t->id();$t->uuid('reference')->unique();$t->unsignedBigInteger('user_id')->index();
   $t->string('legal_name',150);$t->string('artist_name',150);$t->string('email',254)->nullable();
   $t->string('terms_version',30);$t->char('terms_sha256',64);$t->text('terms_text');
   $t->longText('catalogue_snapshot');$t->timestamp('accepted_at');$t->unique(['user_id','terms_version']);
  });
  Schema::table('content_rights_consents',function(Blueprint $t){$t->unsignedBigInteger('agreement_id')->nullable()->index();$t->timestamp('recorded_at')->nullable();});
 }
 public function down():void {
  Schema::table('content_rights_consents',function(Blueprint $t){$t->dropColumn(['agreement_id','recorded_at']);});
  Schema::dropIfExists('artist_streaming_agreements');
 }
};
