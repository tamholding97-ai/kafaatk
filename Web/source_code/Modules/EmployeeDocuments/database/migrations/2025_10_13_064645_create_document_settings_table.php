<?php

use App\Enums\StatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('document_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 91)->index()->nullable();
            $table->text('value')->nullable();
            $table->enum('status', StatusEnum::all())->default(StatusEnum::ACTIVE);
            $table->boolean('is_boolean')->default(0)->comment('0=No,1=Yes');

            $table->foreignId('company_id')
                ->constrained('companies')
                ->noActionOnDelete();
            $table->foreignId('branch_id')
                ->constrained('branches')
                ->noActionOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_settings');
    }
};
