<?php

namespace App\Console\Commands;

use App\Jobs\UserPromotionCheckJob;
use App\Jobs\UserResignationCheckJob;
use App\Jobs\UserTerminationCheckJob;
use App\Models\Promotion;
use App\Models\Resignation;
use App\Models\Termination;
use Illuminate\Console\Command;

class UserStatusCheck extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:user-status-check';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command is used to check and update user status, whether user is terminated, retired, laid off or resigned';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Termination
        $terminations = Termination::with('employee:id,name,status')
            ->where('date', '<=', date('Y-m-d'))
            ->where('status', 'approved')
            ->where('is_executed', 0)
            ->get();

        foreach ($terminations->chunk(50) as $termination) {
            UserTerminationCheckJob::dispatch($termination);
        }

        // Resignation
        $resignations = Resignation::with('employee:id,name,status')
            ->where('date', '<=', date('Y-m-d'))
            ->where('status', 'approved')
            ->where('is_executed', 0)
            ->get();

        foreach ($resignations->chunk(50) as $resignation) {
            UserResignationCheckJob::dispatch($resignation);
        }

        // Promotion
        $promotions = Promotion::with([
            'employee:id,name,status',
            'fromPromotion:id,title',
            'toPromotion:id,title',
        ])
            ->where('date', '<=', date('Y-m-d'))
            ->where('status', 'approved')
            ->where('is_executed', 0)
            ->get();

        foreach ($promotions->chunk(50) as $promotion) {
            UserPromotionCheckJob::dispatch($promotion);
        }

        // Auto Unpaid Leave for absent Users

    }
}
