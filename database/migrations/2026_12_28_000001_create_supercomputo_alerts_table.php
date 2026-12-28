<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supercomputo_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supercomputo_id')->constrained('supercomputos')->cascadeOnDelete();
            $table->string('level')->default('warning'); // warning, danger
            $table->string('title');
            $table->text('message');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supercomputo_alerts');
    }
};
