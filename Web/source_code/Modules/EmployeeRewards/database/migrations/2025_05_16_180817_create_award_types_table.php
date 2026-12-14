<?php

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
        Schema::create('award_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->double('duration')->nullable();
            $table->text('message')->nullable();
            $table->json('badge')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->default(1);
            $table->foreignId('updated_by')->nullable()->constrained('users')->default(1);

            $table->foreignId('company_id')->nullable()->constrained('companies')->default(1);
            $table->foreignId('branch_id')->nullable()->constrained('branches')->default(1);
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
        Schema::dropIfExists('award_types');
    }
};
