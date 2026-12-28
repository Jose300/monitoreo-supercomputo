<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supercomputos', function (Blueprint $table) {
            $table->string('cpu_info')->nullable()->after('description');
            $table->string('gpu_info')->nullable()->after('cpu_info');
            $table->string('ram_type', 50)->nullable()->after('gpu_info');
        });
    }

    public function down(): void
    {
        Schema::table('supercomputos', function (Blueprint $table) {
            $table->dropColumn(['cpu_info', 'gpu_info', 'ram_type']);
        });
    }
};
