<?php
namespace Tests\Feature;
use App\Http\Middleware\DirectArtistUploadsOnly;
use Illuminate\Http\Request;
use Tests\TestCase;
class DirectArtistUploadsOnlyTest extends TestCase {
 private function dispatch(string $path,array $input=[]):int {
  return (new DirectArtistUploadsOnly)->handle(Request::create($path,'POST',$input),fn()=>response('',204))->getStatusCode();
 }
 public function test_import_routes_and_legacy_aliases_are_blocked():void {
  foreach(['/user/music/import-youtube','/user/music/import-youtube-artwork','/user/music/import-youtube-audio','/user/music/youtube-audio/uuid','/api/artist_upload_preview','/api/artist_upload_artwork','/api/artist_upload_youtube_start','/api/artist_upload_youtube_status','/api/artist_upload_start'] as $path)$this->assertSame(410,$this->dispatch($path));
 }
 public function test_direct_upload_and_listener_routes_are_unchanged():void {
  foreach(['/api/artist_upload_options','/api/artist_upload_audio','/api/get_package','/api/artist_upload_publish','/user/music/upload-audio'] as $path)$this->assertSame(204,$this->dispatch($path));
  $this->assertSame(204,$this->dispatch('/user/music',['content_upload_type'=>'server_video']));
 }
 public function test_publish_cannot_reuse_an_import_or_external_url():void {
  foreach(['/user/music','/user/music/7','/api/artist_upload_publish'] as $path){
   $this->assertSame(410,$this->dispatch($path,['youtube_audio_import_id'=>'old-import']));
   $this->assertSame(410,$this->dispatch($path,['content_upload_type'=>'youtube']));
   $this->assertSame(410,$this->dispatch($path,['content_upload_type'=>'external']));
  }
 }
 public function test_no_account_or_admin_setting_can_enable_audio_extraction():void {
  $access=new \App\Services\YouTubeAudioAccess;
  $this->assertFalse($access->settings()['enabled']);
  $this->assertFalse($access->allows(1));$this->assertFalse($access->allows(PHP_INT_MAX));
 }
}
