<?php

namespace App\Console\Commands;

use App\Models\Availability;
use App\Models\Facility;
use App\Models\FacilityAttribute;
use App\Services\Shared\AvailabilityService;
use Illuminate\Support\Facades\DB;

class RecountPlaces extends \Illuminate\Console\Command
{
    protected $signature = 'reservations:recount-places {--dry-run : Only list the wrong days, change nothing}';

    protected $description = 'Correct the free places of all coming days from the bookings that exist';

    public function handle(AvailabilityService $availabilities): int
    {
        $today = today()->toDateString();
        $total = 0;

        foreach (FacilityAttribute::has('facility')->with('facility')->get() as $attribute) {
            $changed = DB::transaction(function () use ($availabilities, $attribute, $today) {
                Facility::lockForUpdate()->find($attribute->facility_id);
                $lastDay = Availability::where('facility_attribute_id', $attribute->id)->max('date_to');

                return $lastDay >= $today
                    ? $availabilities->refresh($attribute, $today, substr($lastDay, 0, 10), ! $this->option('dry-run'))
                    : collect();
            });

            $changed->each(fn (Availability $record) => $this->line(trim("{$attribute->facility->name} {$attribute->room_name}")
                . " on {$record->date_from}: {$record->getOriginal('remaining_capacity')} -> {$record->remaining_capacity}"));
            $total += $changed->count();
        }

        $this->info($this->option('dry-run') ? "{$total} records are wrong. Nothing was changed." : "{$total} records corrected.");

        return self::SUCCESS;
    }
}
