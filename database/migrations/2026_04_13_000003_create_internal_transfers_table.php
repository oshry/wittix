<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInternalTransfersTable extends Migration
{
    public function up()
    {
        Schema::create('internal_transfers', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('uid')->unique();
            $table->string('status')->default('draft');
            $table->unsignedBigInteger('sender_account_id');
            $table->unsignedBigInteger('receiver_account_id');
            $table->unsignedBigInteger('sender_balance_id');
            $table->unsignedBigInteger('receiver_balance_id');
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('fee_amount')->default(0);
            $table->unsignedBigInteger('charged_fee_amount')->default(0);
            $table->unsignedBigInteger('refund_fee_amount')->default(0);
            $table->string('currency_code', 3);
            $table->unsignedBigInteger('exchange_source_amount')->nullable();
            $table->unsignedBigInteger('exchange_target_amount')->nullable();
            $table->string('exchange_source_currency', 3)->nullable();
            $table->string('exchange_target_currency', 3)->nullable();
            $table->string('exchange_quote_reference')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->text('system_error')->nullable();
            $table->timestamps();

            $table->foreign('sender_account_id')->references('id')->on('accounts');
            $table->foreign('receiver_account_id')->references('id')->on('accounts');
            $table->foreign('sender_balance_id')->references('id')->on('account_balances');
            $table->foreign('receiver_balance_id')->references('id')->on('account_balances');
            $table->index(['status', 'created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('internal_transfers');
    }
}
