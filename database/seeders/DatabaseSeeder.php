<?php
namespace Database\Seeders;
use App\Models\Contest;
use Illuminate\Database\Seeder;
class DatabaseSeeder extends Seeder {
 public function run():void{
 Contest::firstOrCreate(['slug'=>'moments-in-nature'],['title'=>'Moments in Nature','description'=>'A sample draft contest. Share the beauty of the natural world.','rules'=>'Submit only original photographs you have permission to publish. Maximum ten submissions. Equal valid vote totals share a rank.','submission_start'=>now()->addDay(),'submission_end'=>now()->addDays(15),'voting_start'=>now()->addDays(16),'voting_end'=>now()->addDays(30),'publication_at'=>now()->addDays(31),'submission_limit'=>10,'status'=>'draft','featured'=>true]);
 }
}
