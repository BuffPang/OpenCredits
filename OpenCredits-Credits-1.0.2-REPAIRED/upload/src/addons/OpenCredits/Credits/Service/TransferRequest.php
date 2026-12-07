<?php

namespace OpenCredits\Credits\Service;

final class TransferRequest
{
    public const TTL = 86400;

    public static function issue(int $userId): string
    {
        $payload = $userId . ':' . (\XF::$time + self::TTL) . ':' . bin2hex(random_bytes(32));
        return $payload . ':' . hash_hmac('sha256', 'oc-transfer:' . $payload, \XF::config('globalSalt'));
    }

    public static function valid(string $token, int $userId): bool
    {
        if (!preg_match('/^([1-9][0-9]*):([0-9]{10}):([a-f0-9]{64}):([a-f0-9]{64})$/D', $token, $m)) {
            return false;
        }
        $expiry = (int)$m[2];
        $payload = $m[1] . ':' . $m[2] . ':' . $m[3];
        return (int)$m[1] === $userId && $expiry >= \XF::$time
            && $expiry <= \XF::$time + self::TTL
            && hash_equals(hash_hmac('sha256', 'oc-transfer:' . $payload, \XF::config('globalSalt')), $m[4]);
    }
}
