<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('content_rights_consents', function(Blueprint $t) {
   $t->id(); $t->unsignedBigInteger('user_id')->index(); $t->unsignedBigInteger('content_id')->index();
   $t->string('legal_name',150); $t->string('terms_version',30); $t->char('terms_sha256',64); $t->text('terms_text');
   $t->boolean('downloads_authorized'); $t->char('content_sha256',64); $t->timestamp('accepted_at');
  });
  Schema::create('copyright_complaints',function(Blueprint $t) {
   $t->id(); $t->string('name',150); $t->string('email',254); $t->text('content_reference');
   $t->text('ownership_details'); $t->string('status',30)->default('pending')->index();
   $t->text('review_note')->nullable(); $t->timestamps();
  });
 }
 public function down(): void { Schema::dropIfExists('copyright_complaints'); Schema::dropIfExists('content_rights_consents'); }
};
