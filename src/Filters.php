<?php

declare(strict_types=1);

namespace Malipopay;

/**
 * The filters of a list, in the names the server reads.
 *
 * @internal
 */
final class Filters
{
    /**
     * Add the row number that starts the page asked for.
     *
     * The lists start at `skip` and do not look at `page`, so asking for page 2
     * used to return page 1 again. transactions->paginate does read `page`.
     *
     * @param array<string, mixed>|null $params
     * @return array<string, mixed>|null
     */
    public static function paged(?array $params): ?array
    {
        $page = (int) ($params['page'] ?? 1);
        if ($params === null || $page < 2 || isset($params['skip'])) {
            return $params;
        }

        return $params + ['skip' => ($page - 1) * (int) ($params['limit'] ?? 10)];
    }

    /**
     * Send the dates as `dateFrom` and `dateTo`.
     *
     * The server ignores every other name, so a list for one month held every
     * month. `from` and `to` are still accepted, and so are the names our guide
     * used, `startDate` and `endDate`.
     *
     * @param array<string, mixed>|null $params
     * @return array<string, mixed>|null
     */
    public static function dated(?array $params): ?array
    {
        return $params === null ? null : self::rename($params, 'dateFrom', 'dateTo');
    }

    /**
     * A payment report reads `from` and `to`, unlike the lists.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public static function report(array $params): array
    {
        return self::rename($params, 'from', 'to');
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    private static function rename(array $params, string $first, string $last): array
    {
        $names = ['from' => $first, 'startDate' => $first, 'dateFrom' => $first, 'to' => $last, 'endDate' => $last, 'dateTo' => $last];
        foreach ($names as $old => $name) {
            if ($old !== $name && array_key_exists($old, $params)) {
                $params += [$name => $params[$old]];
                unset($params[$old]);
            }
        }

        return $params;
    }
}
