<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('vehicle_details', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('registration_plate')->nullable()->unique();
            $t->string('fuel_type', 20)->nullable();
            $t->unsignedInteger('odometer_km')->default(0);
            $t->timestamp('odometer_updated_at')->nullable();
            $t->unsignedInteger('engine_hours')->nullable();
            $t->unsignedInteger('service_interval_km')->default(10000);
            $t->unsignedInteger('last_service_km')->default(0);
            $t->date('last_service_date')->nullable();
            $t->string('insurance_provider')->nullable();
            $t->string('insurance_policy_no')->nullable();
            $t->date('insurance_expiry')->nullable()->index();
            $t->date('road_licence_expiry')->nullable()->index();
            $t->foreignId('assigned_driver_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('vehicle_trips', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $t->foreignId('driver_id')->constrained('users');
            $t->unsignedInteger('start_odometer');
            $t->unsignedInteger('end_odometer');
            $t->dateTime('started_at');
            $t->dateTime('ended_at');
            $t->string('origin')->nullable();
            $t->string('destination')->nullable();
            $t->string('purpose')->nullable();
            $t->timestamps();
            $t->index(['asset_id', 'started_at']);
        });

        Schema::create('fuel_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->date('filled_at');
            $t->decimal('litres', 8, 2);
            $t->decimal('total_cost', 10, 2)->default(0);
            $t->unsignedInteger('odometer_km');
            $t->string('station')->nullable();
            $t->timestamps();
        });

        Schema::create('vehicle_incidents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $t->foreignId('reported_by')->constrained('users');
            $t->dateTime('occurred_at');
            $t->string('type', 20);                       // accident|breakdown|theft|damage|other
            $t->text('description');
            $t->string('police_report_no')->nullable();
            $t->decimal('estimated_cost', 12, 2)->nullable();
            $t->string('status', 15)->default('open');    // open|closed
            $t->timestamps();
        });

        // Digital compliance vault (any asset; vehicles use it most)
        Schema::create('asset_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $t->string('type', 30);                       // insurance|road_licence|fitness|registration|warranty|invoice|manual|other
            $t->string('title');
            $t->string('path');
            $t->string('original_name');
            $t->string('mime', 100)->nullable();
            $t->unsignedBigInteger('size')->default(0);
            $t->date('expires_on')->nullable()->index();
            $t->foreignId('uploaded_by')->constrained('users');
            $t->softDeletes();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['asset_documents', 'vehicle_incidents', 'fuel_logs', 'vehicle_trips', 'vehicle_details'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
