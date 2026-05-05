<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateExchangeRequestsTable extends Migration
{
    public function up()
    {
        Schema::create('exchange_requests', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('quote_reference')->unique();
            $table->string('execution_reference')->nullable();
            $table->string('source_currency', 3);
            $table->string('target_currency', 3);
            $table->unsignedBigInteger('source_amount');
            $table->unsignedBigInteger('target_amount');
            $table->unsignedBigInteger('fee_amount');
            $table->string('status')->default('quoted');
            $table->json('provider_payload')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('exchange_requests');
    }
}
