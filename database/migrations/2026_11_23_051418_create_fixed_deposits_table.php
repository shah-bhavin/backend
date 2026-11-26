<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fixed_deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('institution_name', 160)->index();
            $table->string('scheme_name', 160)->nullable();
            $table->string('account_number', 100)->nullable();

            $table->string('category', 30)->index();
            $table->string('payout_type', 30)->default('cumulative');
            $table->string('compounding_frequency', 30)->default('quarterly');
            $table->string('payout_frequency', 30)->default('at_maturity');

            $table->decimal('principal_amount', 15, 2);
            $table->decimal('interest_rate', 5, 2);

            $table->date('start_date')->index();
            $table->unsignedInteger('tenure_months')->default(0);
            $table->unsignedInteger('tenure_days')->default(0);

            $table->date('maturity_date')->index();
            $table->decimal('maturity_amount', 15, 2);

            $table->string('nominee_name', 150)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'maturity_date']);
            $table->index(['user_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fixed_deposits');
    }
};