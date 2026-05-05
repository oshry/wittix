<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTransferStatusChangesTable extends Migration
{
    public function up()
    {
        Schema::create('transfer_status_changes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('internal_transfer_id');
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->string('reason')->default('');
            $table->string('changer_type')->nullable();
            $table->unsignedBigInteger('changer_id')->nullable();
            $table->string('ip_address')->nullable();
            $table->timestamps();

            $table->foreign('internal_transfer_id')->references('id')->on('internal_transfers')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('transfer_status_changes');
    }
}
