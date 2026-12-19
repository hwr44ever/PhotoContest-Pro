<?php
namespace App\Http;
class AdminAccess {
 public function handle($request,\Closure $next){abort_unless(auth()->check() && in_array(auth()->user()->role,['administrator','superadmin']),403);return $next($request);}
}
