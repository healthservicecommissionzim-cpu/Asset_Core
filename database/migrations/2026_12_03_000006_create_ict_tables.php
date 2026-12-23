<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ict_details', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('hostname')->nullable();
            $t->string('mac_address', 17)->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->string('os')->nullable();
            $t->string('cpu')->nullable();
            $t->unsignedSmallInteger('ram_gb')->nullable();
            $t->unsignedInteger('storage_gb')->nullable();
            $t->boolean('requires_wipe')->default(true);   // false for monitors, docks, etc.
            $t->timestamps();
        });

        Schema::create('software_licenses', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $t->text('license_key')->nullable();            // stored encrypted
            $t->unsignedInteger('seats_total')->default(1);
            $t->date('expires_on')->nullable()->index();
            $t->decimal('cost', 12, 2)->nullable();
            $t->text('notes')->nullable();
            $t->softDeletes();
            $t->timestamps();
        });

        Schema::create('license_seats', function (Blueprint $t) {
            $t->id();
            $t->foreignId('software_license_id')->constrained()->cascadeOnDelete();
            $t->foreignId('asset_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('assigned_by')->constrained('users');
            $t->timestamps();
            $t->unique(['software_license_id', 'asset_id']);
            $t->unique(['software_license_id', 'user_id']);
        });

        Schema::create('data_wipe_checks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $t->foreignId('assignment_id')->nullable()->constrained('asset_assignments')->nullOnDelete();
            $t->json('items')->nullable();
            $t->foreignId('completed_by')->nullable()->constrained('users');
            $t->timestamp('completed_at')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['data_wipe_checks', 'license_seats', 'software_licenses', 'ict_details'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
