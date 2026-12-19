<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class Settings {
 public static function all(): array {return array_merge(['name'=>'PhotoContest Pro','tagline'=>'A community through the lens','primary'=>'#176c56','secondary'=>'#172821','accent'=>'#c39455','website'=>'','footer'=>'Celebrating photography and community.','feature_mode'=>'top','most_viewed'=>'1','banner'=>'','logo'=>'','background'=>''],DB::table('settings')->pluck('value','key')->all());}
 public static function audit(string $action,array $details=[]):void{DB::table('audit_logs')->insert(['user_id'=>auth()->id(),'action'=>$action,'details'=>json_encode($details),'created_at'=>now()]);}
}
