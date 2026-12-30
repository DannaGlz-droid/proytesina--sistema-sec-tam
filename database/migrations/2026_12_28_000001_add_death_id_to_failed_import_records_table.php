<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('failed_import_records', function (Blueprint $table) {
            $table->foreignId('death_id')->nullable()->constrained('deaths')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('failed_import_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('death_id');
        });
    }
};
