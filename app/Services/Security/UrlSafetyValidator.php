<?php

namespace App\Services\Security;

use InvalidArgumentException;

class UrlSafetyValidator
{
    /**
     * Validate that an external URL or domain does not resolve to private, loopback, or metadata IP ranges.
     *
     * @throws InvalidArgumentException
     */
    public static function assertSafeExternalUrl(string $urlOrDomain): string
    {
        $url = str_starts_with($urlOrDomain, 'http://') || str_starts_with($urlOrDomain, 'https://')
            ? $urlOrDomain
            : 'https://'.ltrim($urlOrDomain, '/');

        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new InvalidArgumentException('رابط أو نطاق غير صالح.');
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0', '169.254.169.254'], true) || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new InvalidArgumentException('غير مسموح بفحص النطاقات الداخلية أو المحلية.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if (! self::isPublicIp($host)) {
                throw new InvalidArgumentException('غير مسموح بفحص عناوين الشبكات الخاصة.');
            }

            return $url;
        }

        $records = @dns_get_record($host, DNS_A + DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                $ip = $record['ip'] ?? ($record['ipv6'] ?? null);
                if ($ip && ! self::isPublicIp($ip)) {
                    throw new InvalidArgumentException('النطاق يشير إلى عنوان شبكة داخلية غير مسموح به.');
                }
            }
        }

        return $url;
    }

    public static function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }
}
