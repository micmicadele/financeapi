<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'tfinance';

    public function up(): void
    {
        Schema::connection('tfinance')->table('tHoAcct', function (Blueprint $table) {
            $table->string('program', 50)->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('tfinance')->table('tHoAcct', function (Blueprint $table) {
            $table->dropColumn('program');
        });
    }
};
