<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Preventive maintenance plans: by time interval OR by usage (km / engine hours)
        Schema::create('maintenance_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->string('trigger_type', 10);                  // time | usage
            $t->unsignedInteger('interval_days')->nullable();
            $t->unsignedInteger('interval_usage')->nullable();
            $t->string('usage_unit', 10)->nullable();        // km | hours
            $t->date('last_done_at')->nullable();
            $t->unsignedInteger('last_done_usage')->nullable();
            $t->boolean('active')->default(true);
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
        });

        // One table for preventive jobs and repair tickets
        Schema::create('work_orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $t->foreignId('plan_id')->nullable()->constrained('maintenance_plans')->nullOnDelete();
            $t->string('kind', 12);                          // preventive | repair
            $t->string('title');
            $t->text('description')->nullable();
            $t->string('priority', 10)->default('normal');   // low | normal | high | urgent
            $t->string('status', 15)->default('open')->index(); // open | in_progress | completed | cancelled
            $t->foreignId('reported_by')->constrained('users');
            $t->foreignId('assigned_to')->nullable()->constrained('users');
            $t->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('reported_at')->useCurrent();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->unsignedInteger('usage_at_completion')->nullable();
            $t->boolean('moved_asset')->default(false);     // we put the asset In Maintenance and must restore it
            $t->text('resolution')->nullable();
            $t->timestamps();
        });

        // Repair cost log (add-only)
        Schema::create('work_order_costs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('work_order_id')->constrained()->cascadeOnDelete();
            $t->string('type', 10);                          // labour | parts | other
            $t->string('description');
            $t->decimal('amount', 12, 2);
            $t->foreignId('logged_by')->constrained('users');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_order_costs');
        Schema::dropIfExists('work_orders');
        Schema::dropIfExists('maintenance_plans');
    }
};
