<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('generated_queries', function (Blueprint $table) {
            $table->id(); $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('question'); $table->longText('sql_query')->nullable();
            $table->text('explanation')->nullable(); $table->string('status')->default('draft');
            $table->json('result_preview')->nullable(); $table->text('error_message')->nullable();
            $table->timestamps(); $table->index(['workspace_id', 'created_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('generated_queries'); }
};
