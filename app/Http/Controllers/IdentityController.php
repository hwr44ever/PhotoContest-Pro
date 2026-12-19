<?php
namespace App\Http\Controllers;
use App\Models\Identity;
use App\Jobs\SendNotice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class IdentityController {
 public function request(Request $r){
 $v=$r->validate(['email'=>'required|email:rfc|max:254','website'=>'prohibited']);$email=mb_strtolower(trim($v['email']));
 if(!\Illuminate\Support\Facades\RateLimiter::attempt('verify-email:'.hash('sha256',$email),3,fn()=>true,900))return back()->with('notice','If delivery succeeds, your verification link will arrive shortly.');
 $i=Identity::firstOrCreate(['email'=>$email]);$token=bin2hex(random_bytes(32));DB::table('email_tokens')->insert(['identity_id'=>$i->id,'digest'=>hash('sha256',$token),'expires_at'=>now()->addMinutes(20),'created_at'=>now(),'updated_at'=>now()]);
 SendNotice::dispatch($email,'Your PhotoContest verification link',"Verify your email within 20 minutes: ".url('/verify/'.$token)."\nIf you did not request this, ignore this message.");
 return back()->with('notice','If delivery succeeds, your verification link will arrive shortly.');
 }
 public function confirm(string $token){abort_unless(preg_match('/^[a-f0-9]{64}$/D',$token),404);return view('verify-confirm',compact('token'));}
 public function verify(Request $r,string $token){
 $id=DB::transaction(function()use($token){$t=DB::table('email_tokens')->where('digest',hash('sha256',$token))->lockForUpdate()->first();abort_unless($t && !$t->used_at && now()->lt(\Illuminate\Support\Carbon::parse($t->expires_at)),410);DB::table('email_tokens')->where('id',$t->id)->update(['used_at'=>now()]);Identity::whereKey($t->identity_id)->update(['verified_at'=>now()]);return $t->identity_id;});
 $r->session()->regenerate();$r->session()->put('identity_id',$id);if($pending=$r->session()->pull('pending_vote')){ $p=\App\Models\Photo::public()->with('contest')->find($pending);if($p && $p->contest->voting()){app(ParticipantController::class)->vote($r,$pending);return redirect(route('photo',[$p->contest->slug,$p->slug]))->with('notice','Email verified and vote recorded.');}}return redirect('/participant')->with('notice','Email verified.');
 }
 public function logout(Request $r){$r->session()->forget('identity_id');$r->session()->regenerate();return redirect('/');}
}
