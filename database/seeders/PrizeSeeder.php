<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;use App\Models\Prize;
class PrizeSeeder extends Seeder {public function run():void{foreach([200000,500000,1000000,2000000,3000000,6000000,10000000,14000000,22000000,30000000,40000000,60000000,85000000,150000000,250000000] as $i=>$money)Prize::updateOrCreate(['current_level'=>$i+1],['money'=>$money,'deleted'=>false]);}}
