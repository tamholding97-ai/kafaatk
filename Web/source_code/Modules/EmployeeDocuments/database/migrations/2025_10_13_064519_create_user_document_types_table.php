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
        Schema::create('user_document_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 91)->unique()->index();
            $table->text('request_template')->nullable()->comment('HTML markup for request template');
            $table->text('response_template')->nullable()->comment('HTML markup for response template');
            $table->enum('status', ['active', 'inactive'])->default('active');

            $table->foreignId('company_id')->nullable()->constrained('companies')->default(1);
            $table->foreignId('branch_id')->nullable()->constrained('branches')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->default(1);
            $table->foreignId('updated_by')->nullable()->constrained('users')->default(1);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_document_types');
    }
};
