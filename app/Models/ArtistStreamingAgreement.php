<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ArtistStreamingAgreement extends Model {
 protected $guarded=[];
 public $timestamps=false;
 protected $casts=['catalogue_snapshot'=>'array','accepted_at'=>'datetime','user_id'=>'integer','email_attempts'=>'integer','email_sent_at'=>'datetime','email_next_attempt_at'=>'datetime'];
}
