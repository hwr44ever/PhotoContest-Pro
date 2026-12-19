<?php
use App\Models\{Contest,User};
use Illuminate\Support\Facades\{Artisan,Schedule,DB};
Artisan::command('contest:admin {email} {name=Administrator}',function(){ $password=$this->secret('Set an administrator password (at least 12 characters)');if(strlen((string)$password)<12){$this->error('Password too short');return 1;}User::create(['email'=>mb_strtolower($this->argument('email')),'name'=>$this->argument('name'),'role'=>'superadmin','password'=>$password]);$this->info('Super administrator created.');});
Artisan::command('contest:tick',function(){Contest::whereNotIn('status',['draft','archived','published'])->chunkById(100,function($contests){foreach($contests as $c){$stage=$c->stage();if($c->status!==$stage)Contest::whereKey($c->id)->where('status',$c->status)->update(['status'=>$stage]);}});});
Artisan::command('contest:cleanup',function(){DB::table('email_tokens')->where('expires_at','<',now()->subDay())->delete();DB::table('visitor_scopes')->where('last_seen','<',now()->subDays(config('contest.retention')))->delete();DB::table('votes')->where('created_at','<',now()->subDays(config('contest.retention')))->update(['network_hash'=>null]);});
Schedule::command('contest:tick')->everyMinute()->withoutOverlapping();
Schedule::command('contest:cleanup')->daily()->withoutOverlapping();
