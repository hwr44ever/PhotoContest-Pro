<?php
namespace App\Http;
class VerifiedEmail {
 public function handle($request,\Closure $next){if(!\App\Models\Identity::whereKey(session('identity_id'))->whereNotNull('verified_at')->exists()){if($request->route()?->getActionMethod()==='vote'){$request->session()->put('pending_vote',(int)$request->route('id'));}return redirect('/verify')->with('notice','Verify your email first.');}return $next($request);}
}
