<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supercomputos', function (Blueprint $table) {
            $table->string('description', 255)->nullable()->after('agent_port');
        });
    }

    public function down(): void
    {
        Schema::table('supercomputos', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
};
