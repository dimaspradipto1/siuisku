<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notification_settings')) {
            Schema::create('notification_settings', function (Blueprint $table): void {
                $table->id();
                $table->boolean('wa_enabled')->default(false);
                $table->string('wa_provider', 40)->default('fonnte');
                $table->string('wa_endpoint', 255)->nullable();
                $table->text('wa_api_token')->nullable();
                $table->boolean('email_enabled')->default(false);
                $table->boolean('notify_on_submit')->default(true);
                $table->boolean('notify_on_review')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_settings');
    }
};
