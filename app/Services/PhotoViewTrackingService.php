<?php
namespace App\Services;
use Illuminate\Support\Facades\{DB,RateLimiter};
use Illuminate\Http\Request;
class PhotoViewTrackingService {
 public function track(Request $r,string $scope):void{
 if(auth()->check() || $r->method()!=='GET' || preg_match('/bot|crawl|spider|preview|monitor|curl|wget|headless/i',$r->userAgent()??'') || !$r->userAgent() || str_contains(strtolower($r->header('Purpose','').' '.$r->header('Sec-Purpose','')),'prefetch'))return;
 $token=$r->session()->get('visitor');if(!$token){$token=bin2hex(random_bytes(24));$r->session()->put('visitor',$token);}
 $id=hash_hmac('sha256',$token,config('app.key'));if(!RateLimiter::attempt("view:$id:$scope",1,fn()=>true,30))return;
 DB::transaction(function()use($scope,$id){
 DB::table('traffic_totals')->insertOrIgnore(['scope'=>$scope]); 
 DB::table('traffic_totals')->where('scope',$scope)->lockForUpdate()->first();
 $existing=DB::table('visitor_scopes')->where(['scope'=>$scope,'visitor'=>$id])->first();if($existing && now()->diffInSeconds(\Illuminate\Support\Carbon::parse($existing->last_seen),true)<30)return;
 $unique=DB::table('visitor_scopes')->insertOrIgnore(['scope'=>$scope,'visitor'=>$id,'last_seen'=>now()]);
 DB::table('visitor_scopes')->where(['scope'=>$scope,'visitor'=>$id])->update(['last_seen'=>now()]);
 DB::table('traffic_totals')->where('scope',$scope)->incrementEach(['views'=>1,'unique_visitors'=>$unique]);
 $day=now()->toDateString();DB::table('traffic_daily')->insertOrIgnore(['scope'=>$scope,'day'=>$day]);DB::table('traffic_daily')->where(['scope'=>$scope,'day'=>$day])->increment('views');
 },3);
 }
 public static function total(string $scope):object{return DB::table('traffic_totals')->where('scope',$scope)->first()??(object)['views'=>0,'unique_visitors'=>0,'shares'=>0];}
}
