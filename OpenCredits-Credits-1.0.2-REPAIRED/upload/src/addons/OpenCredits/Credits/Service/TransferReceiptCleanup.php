<?php

namespace OpenCredits\Credits\Service;

use XF\Service\AbstractService;

final class TransferReceiptCleanup extends AbstractService
{
    // A token is valid for at most one day after receipt creation. Keep six extra days.
    public const RETENTION = 7 * TransferRequest::TTL;
    public const BATCH_SIZE = 250;
    public const MAX_BATCHES = 4;

    public function prune(int $batchSize = self::BATCH_SIZE, int $maxBatches = self::MAX_BATCHES): array
    {
        $batchSize = max(1, min(self::BATCH_SIZE, $batchSize));
        $maxBatches = max(1, min(self::MAX_BATCHES, $maxBatches));
        $cutoff = \XF::$time - self::RETENTION;
        $db = $this->db();
        $deleted = 0;
        $batches = 0;
        do {
            // Non-locking candidate selection avoids range/gap locks on current receipts.
            $rows = $db->fetchAll(
                'SELECT token_hash FROM xf_oc_transfer_request FORCE INDEX (created_date)'
                . ' WHERE created_date < ? ORDER BY created_date, token_hash LIMIT ' . $batchSize,
                $cutoff
            );
            $batches++;
            foreach ($rows as $row) {
                // Exact primary-key deletes only lock obsolete receipts, never member/balance rows.
                // Recheck the cutoff so a changed candidate cannot be deleted from a stale read.
                $deleted += $db->delete(
                    'xf_oc_transfer_request',
                    'token_hash = ? AND created_date < ?',
                    [$row['token_hash'], $cutoff]
                );
            }
        } while (count($rows) === $batchSize && $batches < $maxBatches);

        return ['deleted' => $deleted, 'batches' => $batches];
    }
}
