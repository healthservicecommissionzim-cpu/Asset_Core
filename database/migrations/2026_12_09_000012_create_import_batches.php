<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('filename');
            $t->string('path');
            $t->string('status', 12)->default('uploaded');    // uploaded | previewed | committed | undone
            $t->unsignedInteger('total_rows')->default(0);
            $t->unsignedInteger('valid_rows')->default(0);
            $t->unsignedInteger('error_rows')->default(0);
            $t->unsignedInteger('created_count')->default(0);
            $t->json('mapping')->nullable();
            $t->json('options')->nullable();
            $t->timestamps();
        });

        Schema::table('assets', function (Blueprint $t) {
            $t->foreignId('import_batch_id')->nullable()->constrained('import_batches')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('assets', fn (Blueprint $t) => $t->dropConstrainedForeignId('import_batch_id'));
        Schema::dropIfExists('import_batches');
    }
};
