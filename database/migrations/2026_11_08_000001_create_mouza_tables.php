<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Land records for the Mouza Map (naqsha) builder.
 *
 * district -> tehsil -> mouza -> block -> murabba (5x5 killas each).
 * The Excel import fills blocks/murabbas; the admin map builder positions each
 * block on the satellite (anchor + bearing + killa size) and publishes the mouza.
 * Paid users get access through the mouza_user pivot.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_ur')->nullable();
            $table->string('slug')->unique();
            $table->string('province')->default('Punjab');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index('is_active');
        });

        Schema::create('tehsils', function (Blueprint $table) {
            $table->id();
            $table->foreignId('district_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('name_ur')->nullable();
            $table->string('slug');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['district_id', 'slug']);
        });

        Schema::create('mouzas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tehsil_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('name_ur')->nullable();
            $table->string('slug');
            // Grid calibration for the whole mouza (blocks may override).
            $table->decimal('bearing', 6, 3)->default(0);        // clockwise from true north
            $table->decimal('killa_m', 8, 3)->default(63.616);   // side of a 1-acre killa, metres
            $table->decimal('center_lat', 10, 7)->nullable();
            $table->decimal('center_lon', 10, 7)->nullable();
            $table->unsignedTinyInteger('zoom')->default(16);
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['tehsil_id', 'slug']);
            $table->index('status');
        });

        Schema::create('mouza_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mouza_id')->constrained()->cascadeOnDelete();
            $table->string('block_no');                 // e.g. "232"
            // Placement: anchor point + which murabba/killa of this block it marks.
            $table->decimal('anchor_lat', 10, 7)->nullable();
            $table->decimal('anchor_lon', 10, 7)->nullable();
            $table->unsignedTinyInteger('anchor_murabba')->nullable();
            $table->unsignedTinyInteger('anchor_killa')->nullable();
            $table->decimal('bearing', 6, 3)->nullable();   // override mouza bearing
            $table->decimal('killa_m', 8, 3)->nullable();   // override mouza killa size
            $table->boolean('placed')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['mouza_id', 'block_no']);
        });

        Schema::create('mouza_murabbas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mouza_id')->constrained()->cascadeOnDelete();
            $table->string('block_no');
            $table->unsignedTinyInteger('murabba_no');   // 1..16
            $table->json('killas')->nullable();          // killa numbers listed in the Excel
            $table->timestamps();
            $table->unique(['mouza_id', 'block_no', 'murabba_no']);
            $table->index(['mouza_id', 'block_no']);
        });

        Schema::create('mouza_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mouza_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->unique(['mouza_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mouza_user');
        Schema::dropIfExists('mouza_murabbas');
        Schema::dropIfExists('mouza_blocks');
        Schema::dropIfExists('mouzas');
        Schema::dropIfExists('tehsils');
        Schema::dropIfExists('districts');
    }
};
