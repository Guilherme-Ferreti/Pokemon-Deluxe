<?php

declare(strict_types=1);

namespace Shared\Console\Commands;

use App\Trading\Actions\ExpireListingAction;
use App\Trading\Queries\ExpiredOpenListingsQuery;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Shared\Base\DomainException;

#[Signature('trading:expire-listings')]
#[Description('Expire open trade listings past their expiry, refunding the fee and declining their offers')]
final class ExpireListingsCommand extends Command
{
    public function handle(): int
    {
        $expireListing = new ExpireListingAction;
        $expiredCount  = 0;
        $failedCount   = 0;

        foreach (new ExpiredOpenListingsQuery()->handle()->lazyById(100) as $listing) {
            try {
                $expireListing->handle($listing);
                $expiredCount++;
            } catch (DomainException $exception) {
                $failedCount++;
                $this->components->warn("Listing {$listing->id} was not expired: {$exception->getMessage()}");
            }
        }

        $this->components->info("Expired {$expiredCount} listings.");

        return $failedCount === 0 ? self::SUCCESS : self::FAILURE;
    }
}
