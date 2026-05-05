<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLedgerEntriesTable extends Migration
{
    public function up()
    {
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('internal_transfer_id')->nullable();
            $table->unsignedBigInteger('balance_id');
            $table->string('entry_type');
            $table->bigInteger('amount');
            $table->unsignedBigInteger('pre_balance');
            $table->unsignedBigInteger('post_balance');
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->foreign('internal_transfer_id')->references('id')->on('internal_transfers')->onDelete('set null');
            $table->foreign('balance_id')->references('id')->on('account_balances')->onDelete('cascade');
            $table->index(['balance_id', 'created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('ledger_entries');
    }
}
