<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Photos and videos of an information. A file is sent before its form: until then it
     * belongs to no information, and the daily task removes the ones left behind.
     */
    public function up(): void
    {
        Schema::create('announcement_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('path');
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamps();
            $table->index(['announcement_id', 'position']);
            $table->index('user_id');
        });

        // Same protection as the other tables (see lock_public_schema_for_supabase_api).
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE public.announcement_media ENABLE ROW LEVEL SECURITY');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('announcement_media');
    }
};
