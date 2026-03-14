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
        Schema::create('simulation_logs', function (Blueprint $table) {
            $table->id();
            $table->integer('year');
            $table->float('model_coverage');        // model's coverage for that year
            $table->float('coverage_used');         // actual coverage used in the sim (override or model)
            $table->float('buffer_pct');            // % buffer applied
            $table->bigInteger('infant_pop');       // infant population (0–4)
            $table->bigInteger('doses_base');       // doses before buffer
            $table->bigInteger('doses_with_buffer'); // doses after buffer
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('simulation_logs');
    }
};