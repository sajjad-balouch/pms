<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ground control points for accurate georeferencing of a mouza.
 * Each row is a known killa (block/murabba/killa) with its real GPS coordinate.
 * With 2+ points the grid's bearing, scale and position are fitted (least-squares)
 * instead of assumed from a single anchor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mouza_control_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mouza_id')->constrained()->cascadeOnDelete();
            $table->string('block_no');
            $table->unsignedTinyInteger('murabba_no');
            $table->unsignedTinyInteger('killa_no');
            $table->decimal('lat', 10, 7);
            $table->decimal('lon', 10, 7);
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index('mouza_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mouza_control_points');
    }
};
