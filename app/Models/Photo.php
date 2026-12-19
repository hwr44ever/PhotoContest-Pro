<?php
namespace App\Models;
class Photo extends \Illuminate\Database\Eloquent\Model {
 protected $guarded=[];protected $hidden=['original','sha256','identity_id','moderation_result','reason'];protected $casts=['moderation_result'=>'array','approved_at'=>'datetime','slot_restored'=>'boolean','featured'=>'boolean'];
 public function contest(){return $this->belongsTo(Contest::class);}
 public function identity(){return $this->belongsTo(Identity::class);}
 public function votes(){return $this->hasMany(Vote::class);}
 public function scopePublic($q){return $q->where('status','approved')->whereNotNull('image')->whereHas('contest',fn($c)=>$c->where('status','!=','draft'));}
}
