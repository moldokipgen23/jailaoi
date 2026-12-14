<?php
namespace App\Services;
/** Third-party importing is permanently disabled for this release. */
class YouTubeAudioAccess {
 public function settings():array { return ['enabled'=>false,'user_ids'=>[]]; }
 public function allows(int $userId):bool { return false; }
}
