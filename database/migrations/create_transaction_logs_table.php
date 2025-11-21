<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_logs', function (Blueprint $table) {
            $table->id();
            $table->string('gateway')->index();
            $table->string('request_id')->index();
            $table->string('method', 10);
            $table->text('url');
            $table->json('request_data')->nullable();
            $table->json('response_data')->nullable();
            $table->integer('status_code')->default(0);
            $table->float('duration_ms')->nullable();
            $table->string('reference')->nullable()->index();
            $table->timestamps();

            $table->index(['gateway', 'reference']);
            $table->index(['gateway', 'request_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_logs');
    }
};

