<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('theater_roomtype_surcharges', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('theater_id');
            $table->unsignedBigInteger('roomtype_id');
            $table->integer('surcharge')->default(0);
            $table->timestamps();

            $table->unique(['theater_id', 'roomtype_id'], 'uniq_theater_roomtype_surcharge');
            $table->foreign('theater_id')->references('id')->on('theaters')->cascadeOnDelete();
            $table->foreign('roomtype_id')->references('id')->on('roomtypes')->cascadeOnDelete();
        });
    }

    public function down()
    {
        Schema::dropIfExists('theater_roomtype_surcharges');
    }
};

