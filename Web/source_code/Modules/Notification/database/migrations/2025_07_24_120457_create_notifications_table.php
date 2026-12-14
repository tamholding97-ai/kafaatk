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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receiver_id')->constrained('users')->onDelete('cascade');
            $table->string('title')->nullable();
            $table->text('message')->nullable();

            $table->boolean('is_seen')->default(false);
            $table->timestamp('seen_at')->nullable();
            $table->string('web_redirect_url')->nullable();
            $table->string('mobile_redirect_url')->nullable();
            $table->json('extra_data')->nullable();

            /*
             * MySQL only. sqlite has no FULLTEXT index and refuses the
             * statement outright, which took the whole test suite down with
             * it. This is a search optimisation, not a correctness
             * requirement, so skipping it on other drivers loses nothing.
             */
            if (Schema::getConnection()->getDriverName() === 'mysql') {
                $table->fullText(['title', 'message']);
            }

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
        Schema::dropIfExists('notifications');
    }
};
