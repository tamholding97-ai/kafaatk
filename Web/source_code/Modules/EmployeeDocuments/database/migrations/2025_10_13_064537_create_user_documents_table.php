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
        Schema::create('user_documents', function (Blueprint $table) {
            $table->id();
            $table->string('document_title', 255)->nullable();
            $table->string('document_number')->nullable();
            $table->date('document_expiration')->nullable();
            $table->text('document_request_description')->nullable();
            $table->enum('status', StatusEnum::all())->default(StatusEnum::ACTIVE);
            $table->date('document_request_date')->nullable();
            $table->date('document_notification_date')->nullable();
            $table->string('attachment')->nullable();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users');
            $table->foreignId('document_id')->constrained('documents')->onDelete('cascade');
            $table->date('submitted_date')->nullable();
            $table->string('document_path')->nullable();

            $table->foreignId('company_id')
                ->default(1)
                ->constrained('companies')
                ->noActionOnDelete();
            $table->foreignId('branch_id')
                ->default(1)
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
        Schema::dropIfExists('user_documents');
    }
};
