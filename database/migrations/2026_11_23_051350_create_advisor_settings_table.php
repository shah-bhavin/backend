<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advisor_settings', function (Blueprint $table) {
            $table->id();
            $table->string('firm_name', 180);
            $table->string('advisor_name', 150);
            $table->string('logo_path', 255)->nullable();
            $table->string('phone', 25)->nullable();
            $table->string('whatsapp_number', 25)->nullable();
            $table->string('email', 190)->nullable();
            $table->text('address')->nullable();
            $table->text('disclaimer')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advisor_settings');
    }
};