<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Calendar Periods (Available / Unavailable Studio Windows).
     */
    public function up(): void
    {
        Schema::create('calendar_periods', function (Blueprint $table) {
            $table->id();
            $table->string('title')->default('Studio Slot');
            $table->date('date')->index();
            $table->string('start_time')->default('09:00 AM');
            $table->string('end_time')->default('05:00 PM');
            $table->string('status')->default('available')->index(); // 'available', 'unavailable'
            $table->string('type')->default('general')->index(); // 'new born', 'maternity', 'events', 'weddings', 'commercial', 'general'
            $table->text('notes')->nullable();
            $table->boolean('is_all_day')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('calendar_periods');
    }
};

