<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Laravel's standard in-app notifications table
        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });

        // One row per alert already sent (de-duplication)
        Schema::create('alert_logs', function (Blueprint $t) {
            $t->id();
            $t->string('alert_key', 191)->unique();
            $t->string('type', 30)->index();
            $t->string('severity', 10);
            $t->string('title');
            $t->unsignedInteger('recipients')->default(0);
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->string('phone', 20)->nullable();
            $t->boolean('notify_email')->default(true);
            $t->boolean('notify_sms')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['phone', 'notify_email', 'notify_sms']));
        Schema::dropIfExists('alert_logs');
        Schema::dropIfExists('notifications');
    }
};
