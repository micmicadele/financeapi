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
        Schema::connection('tfinance')->create('trea_tbl_files', function (Blueprint $table) {
            $table->id('file_id');
            $table->string('file_name');
            $table->unsignedBigInteger('file_size');
            $table->string('path');
            $table->string('file_type');
            $table->string('uploaded_by');
            $table->foreign('uploaded_by')->references('emp_id')->on('users');
            $table->integer('deleted_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('files');
    }
};
