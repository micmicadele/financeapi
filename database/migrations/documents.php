<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::connection('tfinance')->create('tbl_documents', function (Blueprint $table) {
            $table->id('uid');
            $table->string('branch_code');
            $table->string('document_type');
            $table->string('reference_document');
            $table->string('reference_number');
            $table->string('file_name');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('tfinance')->dropIfExists('tbl_documents');
    }
};
