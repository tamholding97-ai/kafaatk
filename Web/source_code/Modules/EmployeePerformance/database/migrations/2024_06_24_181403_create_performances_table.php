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
        Schema::create('performances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('team_leader_or_rep')->nullable(); // Team Leader / Rep
            $table->string('shift')->nullable(); // Day / Night Shift / Mid-Day
            $table->enum('employment_status', ['Permanent', 'On Probation'])->nullable(); // Employment status enum
            $table->enum('overall_performance', ['Below Average', 'Average', 'Good'])->nullable(); // Overall performance enum
            $table->enum('leave_status', ['Less', 'Moderate', 'High', 'Excessive'])->nullable()->comment('Less / Moderate ( 1 every month) / High (more than 1 every month) / Excessive (too many leaves without proper reasoning)');
            $table->boolean('leaves_on_monday_or_friday')->nullable(); // Yes / No
            $table->integer('verbal_warning_count')->nullable(); // **
            $table->integer('write_up_count')->nullable(); // **
            $table->enum('tl_ranking', ['Below Average', 'Average', 'Good'])->nullable(); // TL Ranking enum
            $table->text('tl_review')->nullable(); // Review text for TL
            $table->enum('hr_ranking', ['Below Average', 'Average', 'Good'])->nullable(); // HR Ranking enum
            $table->text('hr_review')->nullable(); // Review text for HR based on stats
            $table->date('date')->nullable();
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
        Schema::dropIfExists('performances');
    }
};
