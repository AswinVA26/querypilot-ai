<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('dashboards', function (Blueprint $table) {
            $table->id(); $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name'); $table->timestamps();
        });
        Schema::create('dashboard_widgets', function (Blueprint $table) {
            $table->id(); $table->foreignId('dashboard_id')->constrained()->cascadeOnDelete();
            $table->string('title'); $table->string('chart_type')->default('table');
            $table->json('config'); $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('dashboard_widgets'); Schema::dropIfExists('dashboards'); }
};
