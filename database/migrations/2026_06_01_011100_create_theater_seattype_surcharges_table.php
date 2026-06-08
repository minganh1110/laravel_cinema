<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('theater_seattype_surcharges', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('theater_id');
            $table->unsignedBigInteger('seattype_id');
            $table->integer('surcharge')->default(0);
            $table->timestamps();

            $table->unique(['theater_id', 'seattype_id'], 'uniq_theater_seattype_surcharge');
            $table->foreign('theater_id')->references('id')->on('theaters')->cascadeOnDelete();
            $table->foreign('seattype_id')->references('id')->on('seattypes')->cascadeOnDelete();
        });
    }

    public function down()
    {
        Schema::dropIfExists('theater_seattype_surcharges');
    }
};

