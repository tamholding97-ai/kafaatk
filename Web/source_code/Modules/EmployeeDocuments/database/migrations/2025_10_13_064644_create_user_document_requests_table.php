<?php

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
        Schema::create('user_document_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->noActionOnDelete();
            $table->foreignId('user_document_type_id')->constrained('user_document_types')->default(1);
            $table->text('response_description')->nullable();
            $table->date('response_date')->nullable();
            $table->foreignId('response_by')->nullable()->constrained('users');
            $table->foreignId('request_by')->nullable()->constrained('users');
            $table->text('request_description')->nullable();
            $table->string('request_file')->nullable();
            $table->date('request_date')->nullable();
            $table->foreignId('authorized_person')->nullable()->constrained('users');
            $table->string('official_seal')->nullable();
            $table->foreignId('informed_to')->nullable()->constrained('users');
            $table->foreignId('forward_person')->nullable()->constrained('users');
            $table->text('note')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'forward'])->default('pending');
            $table->foreignId('created_by')->nullable()->constrained('users')->default(1);
            $table->foreignId('updated_by')->nullable()->constrained('users')->default(1);
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->dateTime('approved_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users');
            $table->dateTime('rejected_at')->nullable();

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
        Schema::dropIfExists('user_document_requests');
    }
};
