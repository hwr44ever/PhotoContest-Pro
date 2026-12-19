<?php
namespace App\Jobs;
use App\Models\Photo;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\{Storage,Http};
class ProcessPhoto implements ShouldQueue {
 use Queueable; public int $tries=3;public int $timeout=120;
 public function __construct(public int $photoId){}
 public function backoff():array{return [30,120,300];}
 public function handle():void {
 $p=Photo::findOrFail($this->photoId);if($p->status!=='pending')return;
 $disk=Storage::disk('local');$bytes=$disk->get($p->original);$im=@imagecreatefromstring($bytes);if(!$im)throw new \RuntimeException('Cannot decode photograph');
 foreach(['image'=>2000,'thumbnail'=>640] as $field=>$max){$w=imagesx($im);$h=imagesy($im);$scale=min(1,$max/max($w,$h));$dst=imagecreatetruecolor(max(1,(int)($w*$scale)),max(1,(int)($h*$scale)));imagealphablending($dst,false);imagesavealpha($dst,true);imagecopyresampled($dst,$im,0,0,0,0,imagesx($dst),imagesy($dst),$w,$h);ob_start();imagewebp($dst,null,84);$out=ob_get_clean();imagedestroy($dst);if(!$out)throw new \RuntimeException('WebP encoding failed');$path='processed/'.$p->id.'-'.$field.'.webp';$disk->put($path,$out);$p->$field=$path;}
 imagedestroy($im);$p->save();
 try{$secret=config('contest.moderation_secret');if(!$secret)throw new \RuntimeException('Moderation secret is missing');$res=Http::timeout(60)->withToken($secret)->attach('file',$disk->get($p->image),'photo.webp')->post(rtrim(config('contest.moderation_url'),'/').'/classify')->throw()->json();if(!in_array($res['status']??'',['safe','flagged'],true))throw new \RuntimeException('Invalid moderation response');$p->update(['moderation'=>$res['status'],'moderation_result'=>$res]);}
 catch(\Throwable $e){$p->update(['moderation'=>'failed']);throw $e;}
 }
 public function failed(\Throwable $e):void{Photo::whereKey($this->photoId)->where('status','pending')->update(['moderation'=>'failed']);}
}
