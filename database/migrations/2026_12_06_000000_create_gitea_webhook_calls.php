<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gitea_webhook_calls', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 64);
            $table->string('delivery_id', 100);
            $table->text('url');
            $table->string('event_name', 100);
            $table->string('event_type', 100);
            $table->text('action')->nullable();
            $table->json('headers');
            $table->json('payload');
            $table->longText('signed_body');
            $table->json('exception')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['name', 'delivery_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gitea_webhook_calls');
    }
};
