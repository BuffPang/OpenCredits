<?php

declare(strict_types=1);

namespace OpenCredits\Credits\Cron;

use OpenCredits\Credits\Service\TransferReceiptCleanup;

class TransferRequests
{
    public static function run(): void
    {
        \XF::service(TransferReceiptCleanup::class)->prune();
    }
}
