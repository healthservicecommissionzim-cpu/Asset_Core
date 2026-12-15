<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $t) {
            $t->string('depreciation_method', 20)->default('straight_line');   // straight_line | declining_balance
            $t->unsignedTinyInteger('useful_life_years')->default(5);
            $t->unsignedTinyInteger('salvage_percent')->default(10);           // residual value as % of cost
        });
    }

    public function down(): void
    {
        Schema::table('categories', fn (Blueprint $t) => $t->dropColumn(['depreciation_method', 'useful_life_years', 'salvage_percent']));
    }
};
