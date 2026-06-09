<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('discounts', function (Blueprint $table) {
            $table->unsignedBigInteger('theater_id')->nullable()->after('id');
            $table->foreign('theater_id')->references('id')->on('theaters')->nullOnDelete();
            $table->unique(['theater_id', 'code']);
        });
    }

    public function down()
    {
        Schema::table('discounts', function (Blueprint $table) {
            $table->dropUnique(['theater_id', 'code']);
            $table->dropForeign(['theater_id']);
            $table->dropColumn('theater_id');
        });
    }
};
