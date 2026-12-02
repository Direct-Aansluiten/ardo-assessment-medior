<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();

            // Start of the measured hour, stored in UTC.
            $table->timestampTz('hour_start');

            // Watt-hours consumed in that hour. Null when the device was
            // offline and nothing was measured.
            $table->integer('energy')->nullable();

            $table->unique(['device_id', 'hour_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('readings');
    }
};
