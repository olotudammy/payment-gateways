<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('gateway')->index();
            $table->string('reference')->unique()->index();
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('NGN');
            $table->string('status')->default('pending')->index();
            $table->string('customer_email')->nullable();
            $table->string('customer_name')->nullable();
            $table->json('metadata')->nullable();
            $table->json('gateway_response')->nullable();
            $table->timestamps();

            $table->index(['gateway', 'status']);
            $table->index(['gateway', 'reference']);
            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'gateway']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};

