<?php
namespace App\Http\Controllers;
use App\Models\{Contest,Photo,Identity,Vote};
use App\Jobs\{ProcessPhoto,SendNotice};
use App\Services\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Support\Str;
class ParticipantController {
 public function dashboard(){ $id=session('identity_id');$photos=Photo::where('identity_id',$id)->with('contest')->latest()->paginate(24);$contests=Contest::whereNotIn('status',['draft','archived','published'])->get()->filter(fn($c)=>$c->accepting());$slots=Photo::where('identity_id',$id)->where('slot_restored',false)->selectRaw('contest_id,count(*) as used')->groupBy('contest_id')->pluck('used','contest_id');return view('participant',compact('photos','contests','slots'));}
 public function submit(Request $r,int $id){
 $v=$r->validate(['name'=>'required|string|max:100','title'=>'required|string|max:150','description'=>'nullable|string|max:2000','category'=>'nullable|string|max:80','photos'=>'required|array|min:1|max:10','photos.*'=>'required|file|mimes:jpg,jpeg,png,webp|max:'.(config('contest.upload_mb')*1024),'rules'=>'accepted','website'=>'prohibited']);
 $identity=session('identity_id');$files=[];$created=[];try{
 foreach($r->file('photos') as $file){$info=@getimagesize($file->getRealPath());abort_unless($info && in_array($info['mime'],['image/jpeg','image/png','image/webp']) && $info[0]>=100 && $info[1]>=100 && $info[0]*$info[1]<=24000000,422,'Invalid image dimensions or format.');$hash=hash_file('sha256',$file->getRealPath());$path=$file->storeAs('originals',Str::uuid().'.bin','local');$files[]=['path'=>$path,'hash'=>$hash];}
 $created=DB::transaction(function()use($identity,$id,$v,$files){$c=Contest::lockForUpdate()->findOrFail($id);abort_unless($c->accepting(),422,'Submissions are closed.');Identity::lockForUpdate()->findOrFail($identity);$used=Photo::where(['contest_id'=>$id,'identity_id'=>$identity,'slot_restored'=>false])->count();abort_if($used+count($files)>min(10,$c->submission_limit),422,'Submission limit reached.');$out=[];foreach($files as $f){abort_if(Photo::where(['contest_id'=>$id,'sha256'=>$f['hash']])->exists(),422,'Duplicate photograph.');$out[]=Photo::create(['contest_id'=>$id,'identity_id'=>$identity,'name'=>$v['name'],'title'=>$v['title'],'slug'=>Str::slug($v['title']).'-'.Str::random(12),'description'=>$v['description']??null,'category'=>$v['category']??null,'original'=>$f['path'],'sha256'=>$f['hash']])->id;}return $out;},3);
 }catch(\Throwable $e){foreach($files as $f)Storage::disk('local')->delete($f['path']);throw $e;}
 foreach($created as $photo)ProcessPhoto::dispatch($photo);SendNotice::dispatch(Identity::findOrFail($identity)->email,'Submission received','Your photographs are pending administrator review.');return $r->expectsJson()?response()->json(['submitted'=>count($created)]):back()->with('notice','Photographs submitted for review.');
 }
 public function vote(Request $r,int $id){$identity=session('identity_id');$p=Photo::public()->findOrFail($id);$created=DB::transaction(function()use($p,$identity,$r){$c=Contest::lockForUpdate()->findOrFail($p->contest_id);$p=Photo::public()->whereKey($p->id)->lockForUpdate()->firstOrFail();abort_unless($c->voting(),422,'Voting is closed.');$network=hash_hmac('sha256',$r->ip().'|'.now()->format('Y-m-d'),config('app.key'));$suspicious=Vote::where('network_hash',$network)->where('created_at','>',now()->subMinutes(10))->distinct()->count('identity_id')>=20;$insert=DB::table('votes')->insertOrIgnore(['photo_id'=>$p->id,'identity_id'=>$identity,'network_hash'=>$network,'suspicious'=>$suspicious,'created_at'=>now(),'updated_at'=>now()]);if($insert)Settings::audit('vote.recorded',['photo'=>$p->id,'vote_identity'=>$identity,'suspicious'=>$suspicious]);return $insert;},3);return $r->expectsJson()?response()->json(['voted'=>true]):back()->with('notice',$created?'Vote recorded.':'You already voted for this photo.');}
}
