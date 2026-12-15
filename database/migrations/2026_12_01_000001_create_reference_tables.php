<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('code', 10)->unique();
            $t->string('address')->nullable();
            $t->timestamps();
        });

        Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('code', 10)->unique();
            $t->timestamps();
        });

        // Site > Building > Floor > Room hierarchy (also stores / workshops)
        Schema::create('locations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('locations')->nullOnDelete();
            $t->string('type', 20)->default('room'); // site|building|floor|room|store|workshop
            $t->string('name');
            $t->timestamps();
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('code', 5)->unique();           // tag prefix: VEH, ICT, MOV
            $t->string('kind', 20);                    // vehicle|ict|movable (drives Phase 2 extensions)
            $t->unsignedInteger('next_sequence')->default(1);
            $t->timestamps();
        });

        Schema::create('vendors', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['vendors', 'categories', 'locations', 'departments', 'branches'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
