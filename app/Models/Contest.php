<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Contest extends Model {
 protected $guarded=[];
 protected $casts=['submission_start'=>'datetime','submission_end'=>'datetime','voting_start'=>'datetime','voting_end'=>'datetime','publication_at'=>'datetime','published_at'=>'datetime','featured'=>'boolean'];
 public function photos(){return $this->hasMany(Photo::class);}
 public function stage(): string {
 if(in_array($this->status,['draft','archived','published']))return $this->status;
 $n=now();return match(true){$n->lt($this->submission_start)=>'upcoming',$n->lt($this->submission_end)=>'submissions',$n->lt($this->voting_start)=>'review',$n->lt($this->voting_end)=>'voting',$n->lt($this->publication_at)=>'closed',default=>'results_review'};
 }
 public function accepting():bool{return $this->stage()==='submissions';}
 public function voting():bool{return $this->stage()==='voting';}
}
