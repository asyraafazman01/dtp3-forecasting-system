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
    Schema::create('forecast_results', function (Blueprint $table) {
        $table->id();
        $table->integer('year');
        $table->float('cov_pred');              // predicted coverage (%)
        $table->bigInteger('infant_pop_pred');  // predicted 0-4 population
        $table->bigInteger('doses_base');       // base doses
        $table->bigInteger('doses_buffer_10');  // doses with 10% buffer
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
{
    Schema::dropIfExists('forecast_results');
}
};
