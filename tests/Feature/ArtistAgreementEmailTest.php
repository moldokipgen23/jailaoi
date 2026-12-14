<?php
namespace Tests\Feature;
use App\Models\ArtistStreamingAgreement as Agreement;
use App\Services\ArtistAgreementEmailDelivery as Delivery;
use App\Services\ArtistAgreementMailSender as Sender;
use App\Services\ArtistStreamingAgreement as Terms;
use App\Mail\ArtistAgreementAccepted;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;
class ArtistAgreementEmailTest extends TestCase {
 protected function setUp():void {
  parent::setUp();config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','mail.from.address'=>'artists@example.test','mail.mailers.smtp'=>['transport'=>'smtp','host'=>'smtp.example.test','port'=>587,'encryption'=>'tls']]);Mail::fake();
  Schema::create('tbl_smtp_setting',function(Blueprint $t){$t->id();$t->integer('status');$t->timestamps();});
  (require database_path('migrations/2026_12_14_000001_create_content_rights_records.php'))->up();
  (require database_path('migrations/2026_12_14_000002_create_artist_streaming_agreements.php'))->up();
  (require database_path('migrations/2026_12_14_000003_track_artist_agreement_email_delivery.php'))->up();
 }
 private function agreement(array $extra=[]):Agreement {
  return Agreement::create(array_replace(['reference'=>(string)\Illuminate\Support\Str::uuid(),'user_id'=>42+Agreement::count(),'legal_name'=>'Test Artist','artist_name'=>'Test Stage','email'=>'artist@example.test','terms_version'=>Terms::VERSION,'terms_text'=>Terms::TERMS,'terms_sha256'=>hash('sha256',Terms::TERMS),'catalogue_snapshot'=>[],'accepted_at'=>now(),'email_status'=>'pending'],$extra));
 }
 public function test_acceptance_email_sends_once_and_records_smtp_acknowledgement():void {
  $a=$this->agreement();$d=app(Delivery::class);$this->assertTrue($d->deliver($a->id));$this->assertTrue($d->deliver($a->id));
  Mail::assertSent(ArtistAgreementAccepted::class,1);$a->refresh();$this->assertSame('sent',$a->email_status);$this->assertSame(1,$a->email_attempts);$this->assertNotNull($a->email_sent_at);
 }
 public function test_failure_is_retained_and_scheduler_retries_successfully():void {
  $a=$this->agreement();$mock=\Mockery::mock(Sender::class);$mock->shouldReceive('send')->once()->andThrow(new \RuntimeException('private SMTP detail'));$this->app->instance(Sender::class,$mock);
  $this->assertFalse(app(Delivery::class)->deliver($a->id));$a->refresh();$this->assertSame('retry',$a->email_status);$this->assertSame('mail_delivery_unavailable',$a->email_last_error);$this->assertNull($a->email_sent_at);
  $this->app->instance(Sender::class,new Sender);$this->travel(61)->seconds();$this->artisan('artist-agreements:deliver')->assertExitCode(0);
  Mail::assertSent(ArtistAgreementAccepted::class,1);$this->assertSame('sent',$a->fresh()->email_status);$this->assertSame(2,$a->fresh()->email_attempts);
 }
 public function test_an_active_delivery_lease_prevents_a_parallel_send():void {
  $a=$this->agreement();$mock=\Mockery::mock(Sender::class);$mock->shouldReceive('send')->once()->andReturnUsing(function()use($a){$this->assertFalse(app(Delivery::class)->deliver($a->id));});$this->app->instance(Sender::class,$mock);
  $this->assertTrue(app(Delivery::class)->deliver($a->id));$this->assertSame(1,$a->fresh()->email_attempts);
 }
 public function test_abandoned_delivery_recovers_after_lease_expiry():void {
  $a=$this->agreement(['email_status'=>'sending','email_attempts'=>1,'email_next_attempt_at'=>now()->addMinutes(10),'email_delivery_token'=>'old-token']);
  $this->artisan('artist-agreements:deliver')->assertExitCode(0);Mail::assertNothingSent();
  $this->travel(11)->minutes();$this->artisan('artist-agreements:deliver')->assertExitCode(0);Mail::assertSent(ArtistAgreementAccepted::class,1);$this->assertSame('sent',$a->fresh()->email_status);
 }
 public function test_retry_limit_stops_repeated_transport_failures():void {
  $a=$this->agreement(['email_attempts'=>7]);$mock=\Mockery::mock(Sender::class);$mock->shouldReceive('send')->once()->andThrow(new \RuntimeException('failure'));$this->app->instance(Sender::class,$mock);
  $this->assertFalse(app(Delivery::class)->deliver($a->id));$this->assertSame('failed',$a->fresh()->email_status);$this->assertNull($a->fresh()->email_next_attempt_at);$this->assertFalse(app(Delivery::class)->deliver($a->id));
 }
 public function test_missing_address_and_untracked_historical_sends_are_not_blindly_sent():void {
  foreach([['email'=>null],['email_status'=>'legacy_unknown']] as $extra){$a=$this->agreement($extra);$this->assertFalse(app(Delivery::class)->deliver($a->id));}
  Mail::assertNothingSent();
 }
 public function test_professional_email_has_plain_text_and_a_real_pdf_attachment():void {
  $a=$this->agreement();$mail=(new ArtistAgreementAccepted($a))->build();
  $this->assertSame('JailaOi | Your artist agreement and certificate',$mail->subject);$this->assertSame('emails.artist-agreement-text',$mail->textView);
  $this->assertCount(1,$mail->rawAttachments);$this->assertSame('application/pdf',$mail->rawAttachments[0]['options']['mime']);$this->assertStringStartsWith('%PDF',$mail->rawAttachments[0]['data']);
  $html=$mail->render();$this->assertStringContainsString('Test Artist',$html);$this->assertStringContainsString('You do not need to sign again for each track.',$html);$this->assertStringContainsString($a->reference,$html);
 }
}
