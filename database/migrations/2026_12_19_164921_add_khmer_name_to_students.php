<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Existing students' English names mapped to their Khmer names.
     *
     * @var array<string, string>
     */
    private array $khmerNames = [
        'DA MALIN' => 'ដា ម៉ាលីន',
        'HIN BUNNAK' => 'ហុិន ប៊ុនណាក់',
        'KONG NATHEANG' => 'គង់ ណាធៀង',
        'LOCH SOVUTHAPANHA' => 'ឡុច សុវុត្ថាបញ្ញា',
        'LY LINCOLN' => 'លី លីនកុន',
        'NON SAVAN' => 'នន់ សាវ៉ាន់',
        'PHEAROM KIMHEANG' => 'ភារម្យ គឹមហៀង',
        'PIN SOCHEATA' => 'ពិន សុជាតា',
        'SAMBATH DEVID' => 'សម្បត្តិ ដេវីដ',
        'NGORN SEREYMONGKOL' => 'ងន សិរីមង្គល',
        'SOEUN RAKSMEY' => 'សឿន រស្មី',
        'YANN SOKHENG' => 'យ៉ាន់ សុខហេង',
        'YIM KOSAL' => 'យីម កុសល',
        'CHHAN TOLA' => 'ឆាន តុលា',
        'CHHOM KAKRONA' => 'ឈុំ ករុណា',
        'SAK DAROU' => 'សាក់ ដារូ',
        'PHUONG VEASNA' => 'ភួង វាស្នា',
        'SMOEUNG TONGSER' => 'ស្មឿង តុងស៊ឺ',
        'KHIM VANSAK' => 'ឃីម វណ្ណស័ក្ត',
        'HOUR SEAKLEANG' => 'ហ៊ួរ សៀកលាង',
        'VONG SOVANNAPOL' => 'វង្ស សុវណ្ណពល',
        'SOEM SOKMENG' => 'សុឹម សុខមេង',
        'MAB SREYNETH' => 'ម៉ាប់ ស្រីណេត',
        'KEO PICHCHANUDOM' => 'កែវ ពេជច័ន្ទឧត្ដម',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('full_name_kh')->nullable()->after('full_name');
        });

        foreach ($this->khmerNames as $englishName => $khmerName) {
            DB::table('students')
                ->where('full_name', $englishName)
                ->update(['full_name_kh' => $khmerName]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('full_name_kh');
        });
    }
};
