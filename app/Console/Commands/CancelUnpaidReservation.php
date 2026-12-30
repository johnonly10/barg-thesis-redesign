<?php

namespace App\Console\Commands;

use App\Services\Shared\UnpaidReservationService;

class CancelUnpaidReservation extends \Illuminate\Console\Command
{
    protected $signature = 'reservations:cancel-unpaid-reservations';

    protected $description = 'Automatically cancel unpaid reservations exactly 14 days before the earliest reservation date';

    public function handle(UnpaidReservationService $reservations): int
    {
        $due = $reservations->due();

        if ($due->isEmpty()) {
            $this->info("No unpaid reservations found with earliest date on {$reservations->dueDate()}.");

            return self::SUCCESS;
        }

        $this->info("Found {$due->count()} unpaid reservation(s) to cancel (earliest date: {$reservations->dueDate()}).");
        $canceledCount = 0;

        foreach ($due as $reservation) {
            try {
                if ($reservations->cancel($reservation)) {
                    $this->info("✓ Canceled Reservation #{$reservation->id} (User: {$reservation->user->name})");
                    $canceledCount++;
                }
            } catch (\Exception $e) {
                $this->error("✗ Failed to cancel Reservation #{$reservation->id}: " . $e->getMessage());
            }
        }

        $canceledCount > 0
            ? $this->info("Successfully canceled {$canceledCount} unpaid reservation(s).")
            : $this->warn('No reservations were successfully canceled.');

        return self::SUCCESS;
    }
}
