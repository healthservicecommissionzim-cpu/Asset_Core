<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** Master (core) asset table. Category extensions (vehicles/ICT/movables) arrive in Phase 2. */
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $t) {
            $t->id();
            $t->string('asset_tag')->unique();
            $t->foreignId('category_id')->constrained();
            $t->string('name');
            $t->text('description')->nullable();
            $t->string('serial_number')->nullable()->index(); // serial / VIN
            $t->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $t->date('purchase_date')->nullable();
            $t->decimal('purchase_cost', 14, 2)->nullable();
            $t->char('currency', 3)->default('USD');
            $t->date('warranty_start')->nullable();
            $t->date('warranty_expiry')->nullable()->index();
            $t->string('status', 20)->default('in_stock')->index();
            $t->string('condition', 20)->nullable();           // new|good|fair|poor
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('assets')->nullOnDelete(); // ICT parent-child (Phase 2)
            $t->unsignedInteger('quantity')->default(1);       // bulk non-serialised items
            $t->nullableMorphs('holder');                      // current custodian (user|department|location|asset)
            $t->text('notes')->nullable();
            $t->softDeletes();
            $t->timestamps();
        });

        // Chain of custody
        Schema::create('asset_assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->constrained();
            $t->morphs('assignee');
            $t->foreignId('checked_out_by')->constrained('users');
            $t->timestamp('checked_out_at');
            $t->timestamp('due_at')->nullable()->index();
            $t->foreignId('checked_in_by')->nullable()->constrained('users');
            $t->timestamp('checked_in_at')->nullable()->index();
            $t->string('condition_out', 20)->nullable();
            $t->string('condition_in', 20)->nullable();
            $t->text('notes')->nullable();
            // digital handover sign-off
            $t->boolean('requires_ack')->default(false);
            $t->timestamp('ack_at')->nullable();
            $t->string('ack_method', 20)->nullable();   // email_link|pin|signature
            $t->string('ack_signature')->nullable();
            $t->string('ack_ip', 45)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_assignments');
        Schema::dropIfExists('assets');
    }
};
