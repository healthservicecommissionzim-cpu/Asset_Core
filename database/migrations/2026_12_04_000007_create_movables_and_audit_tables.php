<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $t) {
            $t->unsignedInteger('min_quantity')->nullable();            // reorder level for bulk consumables
            $t->boolean('is_shared_tool')->default(false)->index();     // shared tools must be loaned with a return date
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->string('type', 10);                    // in | out | adjust
            $t->integer('quantity');                   // signed change
            $t->unsignedInteger('balance_after');
            $t->string('note')->nullable();
            $t->timestamps();
        });

        // Room-by-room physical audits (stock-takes)
        Schema::create('audit_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('location_id')->constrained();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('started_by')->constrained('users');
            $t->string('status', 15)->default('open');          // open | submitted | signed_off
            $t->timestamp('started_at')->useCurrent();
            $t->timestamp('submitted_at')->nullable();
            $t->foreignId('signed_off_by')->nullable()->constrained('users');
            $t->timestamp('signed_off_at')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('audit_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('audit_session_id')->constrained()->cascadeOnDelete();
            $t->foreignId('asset_id')->constrained();
            $t->boolean('expected')->default(true);             // false = found here but belongs elsewhere
            $t->boolean('found')->default(false);
            $t->timestamp('scanned_at')->nullable();
            $t->foreignId('scanned_by')->nullable()->constrained('users');
            $t->boolean('flagged')->default(false);             // discrepancy flagged by Finance / Audit
            $t->text('flag_note')->nullable();
            $t->foreignId('flagged_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->unique(['audit_session_id', 'asset_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_items');
        Schema::dropIfExists('audit_sessions');
        Schema::dropIfExists('stock_movements');
        Schema::table('assets', fn (Blueprint $t) => $t->dropColumn(['min_quantity', 'is_shared_tool']));
    }
};
