<?php

namespace OpenCredits\Credits\Service;

final class PostCommit
{
    public static function run(callable $callback): void
    {
        try {
            $callback();
        } catch (\Throwable $e) {
            try {
                \XF::logException($e, false, 'OpenCredits committed operation side effect failed: ');
            } catch (\Throwable $loggingFailure) {
                // Even a broken error logger must not report a committed debit as failed.
                error_log('OpenCredits: post-commit side effect and exception logging failed');
            }
        }
    }
}
