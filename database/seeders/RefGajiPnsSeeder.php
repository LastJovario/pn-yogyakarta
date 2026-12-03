<?php

namespace Database\Seeders;

use App\Models\RefGajiPns;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RefGajiPnsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('ref_gaji_pns')->truncate();

        $data = [
            // GOLONGAN I
            // I/a
            ['golongan' => 'I/a', 'mkg' => 0, 'gaji_pokok' => 1685700],
            ['golongan' => 'I/a', 'mkg' => 2, 'gaji_pokok' => 1738800],
            ['golongan' => 'I/a', 'mkg' => 4, 'gaji_pokok' => 1793500],
            ['golongan' => 'I/a', 'mkg' => 6, 'gaji_pokok' => 1850000],
            ['golongan' => 'I/a', 'mkg' => 8, 'gaji_pokok' => 1908300],
            ['golongan' => 'I/a', 'mkg' => 10, 'gaji_pokok' => 1968400],
            ['golongan' => 'I/a', 'mkg' => 12, 'gaji_pokok' => 2030400],
            ['golongan' => 'I/a', 'mkg' => 14, 'gaji_pokok' => 2094400],
            ['golongan' => 'I/a', 'mkg' => 16, 'gaji_pokok' => 2160300],
            ['golongan' => 'I/a', 'mkg' => 18, 'gaji_pokok' => 2228400],
            ['golongan' => 'I/a', 'mkg' => 20, 'gaji_pokok' => 2298500],
            ['golongan' => 'I/a', 'mkg' => 22, 'gaji_pokok' => 2370900],
            ['golongan' => 'I/a', 'mkg' => 24, 'gaji_pokok' => 2445600],
            ['golongan' => 'I/a', 'mkg' => 26, 'gaji_pokok' => 2522600],

            // I/b
            ['golongan' => 'I/b', 'mkg' => 3, 'gaji_pokok' => 1840800],
            ['golongan' => 'I/b', 'mkg' => 5, 'gaji_pokok' => 1898800],
            ['golongan' => 'I/b', 'mkg' => 7, 'gaji_pokok' => 1958600],
            ['golongan' => 'I/b', 'mkg' => 9, 'gaji_pokok' => 2020300],
            ['golongan' => 'I/b', 'mkg' => 11, 'gaji_pokok' => 2083900],
            ['golongan' => 'I/b', 'mkg' => 13, 'gaji_pokok' => 2149500],
            ['golongan' => 'I/b', 'mkg' => 15, 'gaji_pokok' => 2217200],
            ['golongan' => 'I/b', 'mkg' => 17, 'gaji_pokok' => 2287000],
            ['golongan' => 'I/b', 'mkg' => 19, 'gaji_pokok' => 2359100],
            ['golongan' => 'I/b', 'mkg' => 21, 'gaji_pokok' => 2433400],
            ['golongan' => 'I/b', 'mkg' => 23, 'gaji_pokok' => 2510000],
            ['golongan' => 'I/b', 'mkg' => 25, 'gaji_pokok' => 2589100],
            ['golongan' => 'I/b', 'mkg' => 27, 'gaji_pokok' => 2670700],

            // I/c
            ['golongan' => 'I/c', 'mkg' => 3, 'gaji_pokok' => 1918700],
            ['golongan' => 'I/c', 'mkg' => 5, 'gaji_pokok' => 1979100],
            ['golongan' => 'I/c', 'mkg' => 7, 'gaji_pokok' => 2041400],
            ['golongan' => 'I/c', 'mkg' => 9, 'gaji_pokok' => 2105700],
            ['golongan' => 'I/c', 'mkg' => 11, 'gaji_pokok' => 2172000],
            ['golongan' => 'I/c', 'mkg' => 13, 'gaji_pokok' => 2240400],
            ['golongan' => 'I/c', 'mkg' => 15, 'gaji_pokok' => 2311000],
            ['golongan' => 'I/c', 'mkg' => 17, 'gaji_pokok' => 2383800],
            ['golongan' => 'I/c', 'mkg' => 19, 'gaji_pokok' => 2458900],
            ['golongan' => 'I/c', 'mkg' => 21, 'gaji_pokok' => 2536300],
            ['golongan' => 'I/c', 'mkg' => 23, 'gaji_pokok' => 2616200],
            ['golongan' => 'I/c', 'mkg' => 25, 'gaji_pokok' => 2698600],
            ['golongan' => 'I/c', 'mkg' => 27, 'gaji_pokok' => 2783700],

            // I/d
            ['golongan' => 'I/d', 'mkg' => 3, 'gaji_pokok' => 1999900],
            ['golongan' => 'I/d', 'mkg' => 5, 'gaji_pokok' => 2062900],
            ['golongan' => 'I/d', 'mkg' => 7, 'gaji_pokok' => 2127800],
            ['golongan' => 'I/d', 'mkg' => 9, 'gaji_pokok' => 2194800],
            ['golongan' => 'I/d', 'mkg' => 11, 'gaji_pokok' => 2264000],
            ['golongan' => 'I/d', 'mkg' => 13, 'gaji_pokok' => 2335300],
            ['golongan' => 'I/d', 'mkg' => 15, 'gaji_pokok' => 2408800],
            ['golongan' => 'I/d', 'mkg' => 17, 'gaji_pokok' => 2484700],
            ['golongan' => 'I/d', 'mkg' => 19, 'gaji_pokok' => 2562900],
            ['golongan' => 'I/d', 'mkg' => 21, 'gaji_pokok' => 2643600],
            ['golongan' => 'I/d', 'mkg' => 23, 'gaji_pokok' => 2726900],
            ['golongan' => 'I/d', 'mkg' => 25, 'gaji_pokok' => 2812800],
            ['golongan' => 'I/d', 'mkg' => 27, 'gaji_pokok' => 2901400],

            // GOLONGAN II
            // II/a
            ['golongan' => 'II/a', 'mkg' => 0, 'gaji_pokok' => 2184000],
            ['golongan' => 'II/a', 'mkg' => 1, 'gaji_pokok' => 2218400],
            ['golongan' => 'II/a', 'mkg' => 3, 'gaji_pokok' => 2288200],
            ['golongan' => 'II/a', 'mkg' => 5, 'gaji_pokok' => 2360300],
            ['golongan' => 'II/a', 'mkg' => 7, 'gaji_pokok' => 2434600],
            ['golongan' => 'II/a', 'mkg' => 9, 'gaji_pokok' => 2511300],
            ['golongan' => 'II/a', 'mkg' => 11, 'gaji_pokok' => 2590400],
            ['golongan' => 'II/a', 'mkg' => 13, 'gaji_pokok' => 2672000],
            ['golongan' => 'II/a', 'mkg' => 15, 'gaji_pokok' => 2756200],
            ['golongan' => 'II/a', 'mkg' => 17, 'gaji_pokok' => 2843000],
            ['golongan' => 'II/a', 'mkg' => 19, 'gaji_pokok' => 2932500],
            ['golongan' => 'II/a', 'mkg' => 21, 'gaji_pokok' => 3024900],
            ['golongan' => 'II/a', 'mkg' => 23, 'gaji_pokok' => 3120100],
            ['golongan' => 'II/a', 'mkg' => 25, 'gaji_pokok' => 3218400],
            ['golongan' => 'II/a', 'mkg' => 27, 'gaji_pokok' => 3319800],
            ['golongan' => 'II/a', 'mkg' => 29, 'gaji_pokok' => 3424300],
            ['golongan' => 'II/a', 'mkg' => 31, 'gaji_pokok' => 3532200],
            ['golongan' => 'II/a', 'mkg' => 33, 'gaji_pokok' => 3643400],

            // II/b
            ['golongan' => 'II/b', 'mkg' => 3, 'gaji_pokok' => 2385000],
            ['golongan' => 'II/b', 'mkg' => 5, 'gaji_pokok' => 2460100],
            ['golongan' => 'II/b', 'mkg' => 7, 'gaji_pokok' => 2537600],
            ['golongan' => 'II/b', 'mkg' => 9, 'gaji_pokok' => 2617500],
            ['golongan' => 'II/b', 'mkg' => 11, 'gaji_pokok' => 2700000],
            ['golongan' => 'II/b', 'mkg' => 13, 'gaji_pokok' => 2785000],
            ['golongan' => 'II/b', 'mkg' => 15, 'gaji_pokok' => 2872800],
            ['golongan' => 'II/b', 'mkg' => 17, 'gaji_pokok' => 2963200],
            ['golongan' => 'II/b', 'mkg' => 19, 'gaji_pokok' => 3056600],
            ['golongan' => 'II/b', 'mkg' => 21, 'gaji_pokok' => 3152900],
            ['golongan' => 'II/b', 'mkg' => 23, 'gaji_pokok' => 3252200],
            ['golongan' => 'II/b', 'mkg' => 25, 'gaji_pokok' => 3354600],
            ['golongan' => 'II/b', 'mkg' => 27, 'gaji_pokok' => 3460300],
            ['golongan' => 'II/b', 'mkg' => 29, 'gaji_pokok' => 3569300],
            ['golongan' => 'II/b', 'mkg' => 31, 'gaji_pokok' => 3681700],
            ['golongan' => 'II/b', 'mkg' => 33, 'gaji_pokok' => 3797500],

            // II/c
            ['golongan' => 'II/c', 'mkg' => 3, 'gaji_pokok' => 2485900],
            ['golongan' => 'II/c', 'mkg' => 5, 'gaji_pokok' => 2564200],
            ['golongan' => 'II/c', 'mkg' => 7, 'gaji_pokok' => 2645000],
            ['golongan' => 'II/c', 'mkg' => 9, 'gaji_pokok' => 2728300],
            ['golongan' => 'II/c', 'mkg' => 11, 'gaji_pokok' => 2814200],
            ['golongan' => 'II/c', 'mkg' => 13, 'gaji_pokok' => 2902900],
            ['golongan' => 'II/c', 'mkg' => 15, 'gaji_pokok' => 2994300],
            ['golongan' => 'II/c', 'mkg' => 17, 'gaji_pokok' => 3088600],
            ['golongan' => 'II/c', 'mkg' => 19, 'gaji_pokok' => 3185900],
            ['golongan' => 'II/c', 'mkg' => 21, 'gaji_pokok' => 3286200],
            ['golongan' => 'II/c', 'mkg' => 23, 'gaji_pokok' => 3389700],
            ['golongan' => 'II/c', 'mkg' => 25, 'gaji_pokok' => 3496500],
            ['golongan' => 'II/c', 'mkg' => 27, 'gaji_pokok' => 3606600],
            ['golongan' => 'II/c', 'mkg' => 29, 'gaji_pokok' => 3720200],
            ['golongan' => 'II/c', 'mkg' => 31, 'gaji_pokok' => 3837400],
            ['golongan' => 'II/c', 'mkg' => 33, 'gaji_pokok' => 3958200],

            // II/d
            ['golongan' => 'II/d', 'mkg' => 3, 'gaji_pokok' => 2591100],
            ['golongan' => 'II/d', 'mkg' => 5, 'gaji_pokok' => 2672700],
            ['golongan' => 'II/d', 'mkg' => 7, 'gaji_pokok' => 2756900],
            ['golongan' => 'II/d', 'mkg' => 9, 'gaji_pokok' => 2843700],
            ['golongan' => 'II/d', 'mkg' => 11, 'gaji_pokok' => 2933300],
            ['golongan' => 'II/d', 'mkg' => 13, 'gaji_pokok' => 3025700],
            ['golongan' => 'II/d', 'mkg' => 15, 'gaji_pokok' => 3121000],
            ['golongan' => 'II/d', 'mkg' => 17, 'gaji_pokok' => 3219300],
            ['golongan' => 'II/d', 'mkg' => 19, 'gaji_pokok' => 3320700],
            ['golongan' => 'II/d', 'mkg' => 21, 'gaji_pokok' => 3425300],
            ['golongan' => 'II/d', 'mkg' => 23, 'gaji_pokok' => 3533200],
            ['golongan' => 'II/d', 'mkg' => 25, 'gaji_pokok' => 3644500],
            ['golongan' => 'II/d', 'mkg' => 27, 'gaji_pokok' => 3759300],
            ['golongan' => 'II/d', 'mkg' => 29, 'gaji_pokok' => 3877700],
            ['golongan' => 'II/d', 'mkg' => 31, 'gaji_pokok' => 3999800],
            ['golongan' => 'II/d', 'mkg' => 33, 'gaji_pokok' => 4125600],

            // GOLONGAN III
            // III/a
            ['golongan' => 'III/a', 'mkg' => 0, 'gaji_pokok' => 2785700],
            ['golongan' => 'III/a', 'mkg' => 2, 'gaji_pokok' => 2873500],
            ['golongan' => 'III/a', 'mkg' => 4, 'gaji_pokok' => 2963900],
            ['golongan' => 'III/a', 'mkg' => 6, 'gaji_pokok' => 3057300],
            ['golongan' => 'III/a', 'mkg' => 8, 'gaji_pokok' => 3153600],
            ['golongan' => 'III/a', 'mkg' => 10, 'gaji_pokok' => 3252900],
            ['golongan' => 'III/a', 'mkg' => 12, 'gaji_pokok' => 3355400],
            ['golongan' => 'III/a', 'mkg' => 14, 'gaji_pokok' => 3461100],
            ['golongan' => 'III/a', 'mkg' => 16, 'gaji_pokok' => 3570100],
            ['golongan' => 'III/a', 'mkg' => 18, 'gaji_pokok' => 3682500],
            ['golongan' => 'III/a', 'mkg' => 20, 'gaji_pokok' => 3798500],
            ['golongan' => 'III/a', 'mkg' => 22, 'gaji_pokok' => 3918200],
            ['golongan' => 'III/a', 'mkg' => 24, 'gaji_pokok' => 4041600],
            ['golongan' => 'III/a', 'mkg' => 26, 'gaji_pokok' => 4168900],
            ['golongan' => 'III/a', 'mkg' => 28, 'gaji_pokok' => 4300200],
            ['golongan' => 'III/a', 'mkg' => 30, 'gaji_pokok' => 4435600],
            ['golongan' => 'III/a', 'mkg' => 32, 'gaji_pokok' => 4575200],

            // III/b
            ['golongan' => 'III/b', 'mkg' => 0, 'gaji_pokok' => 2903600],
            ['golongan' => 'III/b', 'mkg' => 2, 'gaji_pokok' => 2995000],
            ['golongan' => 'III/b', 'mkg' => 4, 'gaji_pokok' => 3089300],
            ['golongan' => 'III/b', 'mkg' => 6, 'gaji_pokok' => 3186600],
            ['golongan' => 'III/b', 'mkg' => 8, 'gaji_pokok' => 3287000],
            ['golongan' => 'III/b', 'mkg' => 10, 'gaji_pokok' => 3390500],
            ['golongan' => 'III/b', 'mkg' => 12, 'gaji_pokok' => 3497300],
            ['golongan' => 'III/b', 'mkg' => 14, 'gaji_pokok' => 3607400],
            ['golongan' => 'III/b', 'mkg' => 16, 'gaji_pokok' => 3721100],
            ['golongan' => 'III/b', 'mkg' => 18, 'gaji_pokok' => 3838300],
            ['golongan' => 'III/b', 'mkg' => 20, 'gaji_pokok' => 3959200],
            ['golongan' => 'III/b', 'mkg' => 22, 'gaji_pokok' => 4083900],
            ['golongan' => 'III/b', 'mkg' => 24, 'gaji_pokok' => 4212500],
            ['golongan' => 'III/b', 'mkg' => 26, 'gaji_pokok' => 4345200],
            ['golongan' => 'III/b', 'mkg' => 28, 'gaji_pokok' => 4482000],
            ['golongan' => 'III/b', 'mkg' => 30, 'gaji_pokok' => 4623200],
            ['golongan' => 'III/b', 'mkg' => 32, 'gaji_pokok' => 4768800],

            // III/c
            ['golongan' => 'III/c', 'mkg' => 0, 'gaji_pokok' => 3026400],
            ['golongan' => 'III/c', 'mkg' => 2, 'gaji_pokok' => 3121700],
            ['golongan' => 'III/c', 'mkg' => 4, 'gaji_pokok' => 3220100],
            ['golongan' => 'III/c', 'mkg' => 6, 'gaji_pokok' => 3321500],
            ['golongan' => 'III/c', 'mkg' => 8, 'gaji_pokok' => 3426100],
            ['golongan' => 'III/c', 'mkg' => 10, 'gaji_pokok' => 3534100],
            ['golongan' => 'III/c', 'mkg' => 12, 'gaji_pokok' => 3645400],
            ['golongan' => 'III/c', 'mkg' => 14, 'gaji_pokok' => 3760200],
            ['golongan' => 'III/c', 'mkg' => 16, 'gaji_pokok' => 3878700],
            ['golongan' => 'III/c', 'mkg' => 18, 'gaji_pokok' => 4000900],
            ['golongan' => 'III/c', 'mkg' => 20, 'gaji_pokok' => 4126900],
            ['golongan' => 'III/c', 'mkg' => 22, 'gaji_pokok' => 4256900],
            ['golongan' => 'III/c', 'mkg' => 24, 'gaji_pokok' => 4391000],
            ['golongan' => 'III/c', 'mkg' => 26, 'gaji_pokok' => 4529300],
            ['golongan' => 'III/c', 'mkg' => 28, 'gaji_pokok' => 4672000],
            ['golongan' => 'III/c', 'mkg' => 30, 'gaji_pokok' => 4819100],
            ['golongan' => 'III/c', 'mkg' => 32, 'gaji_pokok' => 4970500],

            // III/d
            ['golongan' => 'III/d', 'mkg' => 0, 'gaji_pokok' => 3154400],
            ['golongan' => 'III/d', 'mkg' => 2, 'gaji_pokok' => 3253700],
            ['golongan' => 'III/d', 'mkg' => 4, 'gaji_pokok' => 3356200],
            ['golongan' => 'III/d', 'mkg' => 6, 'gaji_pokok' => 3461900],
            ['golongan' => 'III/d', 'mkg' => 8, 'gaji_pokok' => 3571000],
            ['golongan' => 'III/d', 'mkg' => 10, 'gaji_pokok' => 3683500],
            ['golongan' => 'III/d', 'mkg' => 12, 'gaji_pokok' => 3799500],
            ['golongan' => 'III/d', 'mkg' => 14, 'gaji_pokok' => 3919200],
            ['golongan' => 'III/d', 'mkg' => 16, 'gaji_pokok' => 4042600],
            ['golongan' => 'III/d', 'mkg' => 18, 'gaji_pokok' => 4169900],
            ['golongan' => 'III/d', 'mkg' => 20, 'gaji_pokok' => 4301300],
            ['golongan' => 'III/d', 'mkg' => 22, 'gaji_pokok' => 4436700],
            ['golongan' => 'III/d', 'mkg' => 24, 'gaji_pokok' => 4576400],
            ['golongan' => 'III/d', 'mkg' => 26, 'gaji_pokok' => 4720600],
            ['golongan' => 'III/d', 'mkg' => 28, 'gaji_pokok' => 4869200],
            ['golongan' => 'III/d', 'mkg' => 30, 'gaji_pokok' => 5022600],
            ['golongan' => 'III/d', 'mkg' => 32, 'gaji_pokok' => 5180700],

            // GOLONGAN IV
            // IV/a
            ['golongan' => 'IV/a', 'mkg' => 0, 'gaji_pokok' => 3287800],
            ['golongan' => 'IV/a', 'mkg' => 2, 'gaji_pokok' => 3391400],
            ['golongan' => 'IV/a', 'mkg' => 4, 'gaji_pokok' => 3498200],
            ['golongan' => 'IV/a', 'mkg' => 6, 'gaji_pokok' => 3608400],
            ['golongan' => 'IV/a', 'mkg' => 8, 'gaji_pokok' => 3722000],
            ['golongan' => 'IV/a', 'mkg' => 10, 'gaji_pokok' => 3839200],
            ['golongan' => 'IV/a', 'mkg' => 12, 'gaji_pokok' => 3960200],
            ['golongan' => 'IV/a', 'mkg' => 14, 'gaji_pokok' => 4084900],
            ['golongan' => 'IV/a', 'mkg' => 16, 'gaji_pokok' => 4213600],
            ['golongan' => 'IV/a', 'mkg' => 18, 'gaji_pokok' => 4346300],
            ['golongan' => 'IV/a', 'mkg' => 20, 'gaji_pokok' => 4483200],
            ['golongan' => 'IV/a', 'mkg' => 22, 'gaji_pokok' => 4624400],
            ['golongan' => 'IV/a', 'mkg' => 24, 'gaji_pokok' => 4770100],
            ['golongan' => 'IV/a', 'mkg' => 26, 'gaji_pokok' => 4920300],
            ['golongan' => 'IV/a', 'mkg' => 28, 'gaji_pokok' => 5075300],
            ['golongan' => 'IV/a', 'mkg' => 30, 'gaji_pokok' => 5235200],
            ['golongan' => 'IV/a', 'mkg' => 32, 'gaji_pokok' => 5399900],

            // IV/b
            ['golongan' => 'IV/b', 'mkg' => 0, 'gaji_pokok' => 3426900],
            ['golongan' => 'IV/b', 'mkg' => 2, 'gaji_pokok' => 3534800],
            ['golongan' => 'IV/b', 'mkg' => 4, 'gaji_pokok' => 3646200],
            ['golongan' => 'IV/b', 'mkg' => 6, 'gaji_pokok' => 3761000],
            ['golongan' => 'IV/b', 'mkg' => 8, 'gaji_pokok' => 3879500],
            ['golongan' => 'IV/b', 'mkg' => 10, 'gaji_pokok' => 4001700],
            ['golongan' => 'IV/b', 'mkg' => 12, 'gaji_pokok' => 4127700],
            ['golongan' => 'IV/b', 'mkg' => 14, 'gaji_pokok' => 4257700],
            ['golongan' => 'IV/b', 'mkg' => 16, 'gaji_pokok' => 4391800],
            ['golongan' => 'IV/b', 'mkg' => 18, 'gaji_pokok' => 4530100],
            ['golongan' => 'IV/b', 'mkg' => 20, 'gaji_pokok' => 4672800],
            ['golongan' => 'IV/b', 'mkg' => 22, 'gaji_pokok' => 4820000],
            ['golongan' => 'IV/b', 'mkg' => 24, 'gaji_pokok' => 4971800],
            ['golongan' => 'IV/b', 'mkg' => 26, 'gaji_pokok' => 5128400],
            ['golongan' => 'IV/b', 'mkg' => 28, 'gaji_pokok' => 5289900],
            ['golongan' => 'IV/b', 'mkg' => 30, 'gaji_pokok' => 5456500],
            ['golongan' => 'IV/b', 'mkg' => 32, 'gaji_pokok' => 5628300],

            // IV/c
            ['golongan' => 'IV/c', 'mkg' => 0, 'gaji_pokok' => 3571900],
            ['golongan' => 'IV/c', 'mkg' => 2, 'gaji_pokok' => 3684400],
            ['golongan' => 'IV/c', 'mkg' => 4, 'gaji_pokok' => 3800400],
            ['golongan' => 'IV/c', 'mkg' => 6, 'gaji_pokok' => 3920200],
            ['golongan' => 'IV/c', 'mkg' => 8, 'gaji_pokok' => 4043700],
            ['golongan' => 'IV/c', 'mkg' => 10, 'gaji_pokok' => 4171000],
            ['golongan' => 'IV/c', 'mkg' => 12, 'gaji_pokok' => 4302400],
            ['golongan' => 'IV/c', 'mkg' => 14, 'gaji_pokok' => 4438000],
            ['golongan' => 'IV/c', 'mkg' => 16, 'gaji_pokok' => 4577800],
            ['golongan' => 'IV/c', 'mkg' => 18, 'gaji_pokok' => 4721900],
            ['golongan' => 'IV/c', 'mkg' => 20, 'gaji_pokok' => 4870700],
            ['golongan' => 'IV/c', 'mkg' => 22, 'gaji_pokok' => 5024100],
            ['golongan' => 'IV/c', 'mkg' => 24, 'gaji_pokok' => 5182300],
            ['golongan' => 'IV/c', 'mkg' => 26, 'gaji_pokok' => 5345500],
            ['golongan' => 'IV/c', 'mkg' => 28, 'gaji_pokok' => 5513800],
            ['golongan' => 'IV/c', 'mkg' => 30, 'gaji_pokok' => 5687500],
            ['golongan' => 'IV/c', 'mkg' => 32, 'gaji_pokok' => 5866400],

            // IV/d
            ['golongan' => 'IV/d', 'mkg' => 0, 'gaji_pokok' => 3723000],
            ['golongan' => 'IV/d', 'mkg' => 2, 'gaji_pokok' => 3840300],
            ['golongan' => 'IV/d', 'mkg' => 4, 'gaji_pokok' => 3961200],
            ['golongan' => 'IV/d', 'mkg' => 6, 'gaji_pokok' => 4086000],
            ['golongan' => 'IV/d', 'mkg' => 8, 'gaji_pokok' => 4214700],
            ['golongan' => 'IV/d', 'mkg' => 10, 'gaji_pokok' => 4347500],
            ['golongan' => 'IV/d', 'mkg' => 12, 'gaji_pokok' => 4484300],
            ['golongan' => 'IV/d', 'mkg' => 14, 'gaji_pokok' => 4625500],
            ['golongan' => 'IV/d', 'mkg' => 16, 'gaji_pokok' => 4771200],
            ['golongan' => 'IV/d', 'mkg' => 18, 'gaji_pokok' => 4921500],
            ['golongan' => 'IV/d', 'mkg' => 20, 'gaji_pokok' => 5076500],
            ['golongan' => 'IV/d', 'mkg' => 22, 'gaji_pokok' => 5236400],
            ['golongan' => 'IV/d', 'mkg' => 24, 'gaji_pokok' => 5401300],
            ['golongan' => 'IV/d', 'mkg' => 26, 'gaji_pokok' => 5571400],
            ['golongan' => 'IV/d', 'mkg' => 28, 'gaji_pokok' => 5746900],
            ['golongan' => 'IV/d', 'mkg' => 30, 'gaji_pokok' => 5927900],
            ['golongan' => 'IV/d', 'mkg' => 32, 'gaji_pokok' => 6114500],

            // IV/e
            ['golongan' => 'IV/e', 'mkg' => 0, 'gaji_pokok' => 3880400],
            ['golongan' => 'IV/e', 'mkg' => 2, 'gaji_pokok' => 4002600],
            ['golongan' => 'IV/e', 'mkg' => 4, 'gaji_pokok' => 4128700],
            ['golongan' => 'IV/e', 'mkg' => 6, 'gaji_pokok' => 4258800],
            ['golongan' => 'IV/e', 'mkg' => 8, 'gaji_pokok' => 4392900],
            ['golongan' => 'IV/e', 'mkg' => 10, 'gaji_pokok' => 4531200],
            ['golongan' => 'IV/e', 'mkg' => 12, 'gaji_pokok' => 4673900],
            ['golongan' => 'IV/e', 'mkg' => 14, 'gaji_pokok' => 4821100],
            ['golongan' => 'IV/e', 'mkg' => 16, 'gaji_pokok' => 4972900],
            ['golongan' => 'IV/e', 'mkg' => 18, 'gaji_pokok' => 5129500],
            ['golongan' => 'IV/e', 'mkg' => 20, 'gaji_pokok' => 5291100],
            ['golongan' => 'IV/e', 'mkg' => 22, 'gaji_pokok' => 5457700],
            ['golongan' => 'IV/e', 'mkg' => 24, 'gaji_pokok' => 5629600],
            ['golongan' => 'IV/e', 'mkg' => 26, 'gaji_pokok' => 5806900],
            ['golongan' => 'IV/e', 'mkg' => 28, 'gaji_pokok' => 5989800],
            ['golongan' => 'IV/e', 'mkg' => 30, 'gaji_pokok' => 6178400],
            ['golongan' => 'IV/e', 'mkg' => 32, 'gaji_pokok' => 6373200],
        ];

        $now = now();
        $insertData = array_map(function ($item) use ($now) {
            return array_merge($item, [
                'dasar_hukum' => 'PP No. 5 Tahun 2024',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, $data);

        foreach (array_chunk($insertData, 50) as $chunk) {
            DB::table('ref_gaji_pns')->insert($chunk);
        }
    }
}

