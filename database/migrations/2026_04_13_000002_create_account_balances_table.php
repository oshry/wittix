<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAccountBalancesTable extends Migration
{
    public function up()
    {
        Schema::create('account_balances', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('account_id');
            $table->string('currency_code', 3);
            $table->string('type')->default('operational');
            $table->unsignedBigInteger('available_balance')->default(0);
            $table->unsignedBigInteger('locked_fund_balance')->default(0);
            $table->unsignedBigInteger('locked_fee_balance')->default(0);
            $table->timestamps();

            $table->foreign('account_id')->references('id')->on('accounts')->onDelete('cascade');
            $table->unique(['account_id', 'currency_code', 'type'], 'account_balance_unique_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('account_balances');
    }
}
