<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('employee_id', 8)->unique()->nullable()->after('id');
            $table->string('first_name')->nullable()->after('employee_id');
            $table->string('last_name')->nullable()->after('first_name');
            $table->string('designation')->nullable()->after('department_id');
            $table->foreignId('location_id')->nullable()->after('designation')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('location_id');
            $table->dropColumn(['employee_id', 'first_name', 'last_name', 'designation']);
        });
    }
};
