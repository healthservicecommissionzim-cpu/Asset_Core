<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('resource_requests', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 20)->nullable()->unique();
            $t->foreignId('requested_by')->constrained('users');
            $t->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('category_id')->constrained();
            $t->string('title');
            $t->text('justification')->nullable();
            $t->unsignedInteger('quantity')->default(1);
            $t->string('urgency', 10)->default('normal');           // low | normal | high | urgent
            $t->date('needed_by')->nullable();
            // submitted -> approved | rejected -> (ordered -> received) -> issued ; or cancelled
            $t->string('status', 12)->default('submitted')->index();
            $t->string('route', 10)->nullable();                    // stock | procure
            $t->foreignId('decided_by')->nullable()->constrained('users');
            $t->timestamp('decided_at')->nullable();
            $t->text('decision_note')->nullable();
            // procurement
            $t->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $t->string('po_number', 60)->nullable();
            $t->date('expected_at')->nullable();
            $t->decimal('estimated_cost', 14, 2)->nullable();
            $t->foreignId('ordered_by')->nullable()->constrained('users');
            $t->timestamp('ordered_at')->nullable();
            $t->foreignId('received_by')->nullable()->constrained('users');
            $t->timestamp('received_at')->nullable();
            // issue to the requester
            $t->unsignedInteger('issued_count')->default(0);
            $t->foreignId('issued_by')->nullable()->constrained('users');
            $t->timestamp('issued_at')->nullable();
            $t->timestamps();
        });

        Schema::table('assets', function (Blueprint $t) {
            $t->foreignId('request_id')->nullable()->constrained('resource_requests')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('assets', fn (Blueprint $t) => $t->dropConstrainedForeignId('request_id'));
        Schema::dropIfExists('resource_requests');
    }
};
