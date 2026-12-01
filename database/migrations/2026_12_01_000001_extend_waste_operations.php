<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bins', function (Blueprint $table) {
            $table->unsignedTinyInteger('flood_risk_score')->default(0);
            $table->timestamp('flood_risk_expires_at')->nullable();
            $table->decimal('fill_rate_per_day', 6, 2)->default(0);
            $table->timestamp('fill_rate_updated_at')->nullable();
        });

        Schema::table('collections', function (Blueprint $table) {
            $table->string('proof_token', 64)->nullable()->unique();
            $table->timestamp('proof_verified_at')->nullable();
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->string('reporter_phone')->nullable();
            $table->string('source', 12)->default('web');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('preferred_locale', 5)->default('en');
        });

        Schema::create('weather_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('area_name');
            $table->string('severity', 12);
            $table->decimal('rainfall_mm', 7, 2);
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('radius_km', 6, 2)->default(5);
            $table->string('source')->default('weather_provider');
            $table->timestamp('valid_until');
            $table->timestamps();
            $table->index(['valid_until', 'severity']);
        });

        Schema::create('waste_pickers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->unique();
            $table->string('service_area');
            $table->string('materials')->nullable();
            $table->string('status', 12)->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waste_pickers');
        Schema::dropIfExists('weather_alerts');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('preferred_locale');
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn(['reporter_phone', 'source']);
        });

        Schema::table('collections', function (Blueprint $table) {
            $table->dropUnique(['proof_token']);
            $table->dropColumn(['proof_token', 'proof_verified_at']);
        });

        Schema::table('bins', function (Blueprint $table) {
            $table->dropColumn(['flood_risk_score', 'flood_risk_expires_at', 'fill_rate_per_day', 'fill_rate_updated_at']);
        });
    }
};
