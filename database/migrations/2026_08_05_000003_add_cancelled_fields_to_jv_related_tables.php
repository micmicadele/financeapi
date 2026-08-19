<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = [
        'tJvDvBody',
        'tJvDvDetail',
        'tJvDvBodyDetail',
        'tJvDvAr',
        'tJvDvSharing',
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::connection('tfinance')->table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::connection('tfinance')->hasColumn($tableName, 'cancelled')) {
                    $table->integer('cancelled')->default(0);
                }

                if (!Schema::connection('tfinance')->hasColumn($tableName, 'canceldate')) {
                    $table->dateTime('canceldate')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->tables) as $tableName) {
            Schema::connection('tfinance')->table($tableName, function (Blueprint $table) use ($tableName) {
                if (Schema::connection('tfinance')->hasColumn($tableName, 'canceldate')) {
                    $table->dropColumn('canceldate');
                }

                if (Schema::connection('tfinance')->hasColumn($tableName, 'cancelled')) {
                    $table->dropColumn('cancelled');
                }
            });
        }
    }
};

