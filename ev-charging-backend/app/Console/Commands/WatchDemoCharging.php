<?php

namespace App\Console\Commands;

use App\Models\ChargingSession;
use App\Services\LocalDemoCharging;
use Illuminate\Console\Command;

class WatchDemoCharging extends Command
{
    protected $signature = 'demo:watch-charging {--once : Reconcile once and exit}';
    protected $description = 'Finish fictional local charging at its battery target even when the app is closed';

    public function handle(LocalDemoCharging $demo): int
    {
        if (!app()->environment(['local','testing']) || !config('ocpi.enabled')) return self::FAILURE;
        $nextQueueCheck = 0;
        do {
            foreach (ChargingSession::with('charger')->where('status','active')
                ->where('transaction_id','like','FYP-LOCAL-DEMO-%')->limit(100)->get() as $session) {
                if (!$demo->supports($session->charger)) continue;
                try { $demo->reading($session); } catch (\Throwable $e) { report($e); }
            }
            if (time() >= $nextQueueCheck) {
                app(\App\Services\Ocpi\ChargingQueue::class)->reconcileWaitingBays();
                $nextQueueCheck = time() + 4;
            }
            if ($this->option('once')) break;
            usleep(1000000);
        } while (true);
        return self::SUCCESS;
    }
}
