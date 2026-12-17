<?php

namespace App\Support;

/**
 * Page numbers for a numbered pager: the first 2 pages, the current page ±1 and the last 2 pages.
 * null marks a gap ("…"); a gap of exactly one page shows that page instead.
 */
final class PageLinks
{
    private const EDGE = 2;

    private const AROUND = 1;

    /** @return list<int|null> */
    public static function make(int $current, int $last): array
    {
        if ($last < 1) {
            return [];
        }
        $current = max(1, min($current, $last));
        $pages = array_merge(range(1, min(self::EDGE, $last)), range(max(1, $last - self::EDGE + 1), $last),
            range(max(1, $current - self::AROUND), min($last, $current + self::AROUND)));
        $pages = array_values(array_unique($pages));
        sort($pages);

        $links = [];
        $previous = 0;
        foreach ($pages as $page) {
            if ($page - $previous === 2) {
                $links[] = $page - 1; // one hidden page: show it rather than "…"
            } elseif ($page - $previous > 2) {
                $links[] = null;
            }
            $links[] = $page;
            $previous = $page;
        }

        return $links;
    }
}
