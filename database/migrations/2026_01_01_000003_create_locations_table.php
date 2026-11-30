<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 150);
            $table->string('city', 100);
            $table->string('country', 100)->index();
            $table->string('type', 30)->default('PORT'); // PORT, AIRPORT, HUB, WAREHOUSE
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->timestamps();

            $table->index(['city', 'country']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
