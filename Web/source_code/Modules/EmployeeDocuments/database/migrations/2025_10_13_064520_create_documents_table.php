<?php

use App\Enums\StatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('document_name');
            $table->boolean('is_optional')->default(false);
            $table->enum('status', StatusEnum::all())->default(StatusEnum::ACTIVE);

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
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('employee_documents');
    }
};
