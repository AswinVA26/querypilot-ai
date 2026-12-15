<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('query_executions', function (Blueprint $table) {
            $table->id(); $table->foreignId('generated_query_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('duration_ms')->default(0); $table->unsignedInteger('row_count')->default(0);
            $table->string('status'); $table->text('error_message')->nullable(); $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('query_executions'); }
};
