<?php

namespace App\Support;

/**
 * The authors' share of one sale. The pool is floor(price × percent); every photo of the product gets an equal part,
 * the leftover cents go one each to the first photos, so the pool is paid in full and no cent is invented.
 * A photo without an author to pay (the site's own photos, erased accounts) keeps its part with Geo Galleries.
 */
class AuthorShares
{
    /**
     * @param  list<int|null>  $authorIds  the author of each photo, in product order
     * @return array<int, int> author id => cents
     */
    public static function split(int $amountCents, int $percent, array $authorIds): array
    {
        assert($amountCents >= 0 && $percent >= 0 && $percent <= 100);
        $count = count($authorIds);
        $pool = intdiv($amountCents * $percent, 100);
        if ($count === 0 || $pool === 0) {
            return [];
        }

        $base = intdiv($pool, $count);
        $leftover = $pool - $base * $count;
        $shares = [];
        foreach (array_values($authorIds) as $index => $authorId) {
            $part = $base + ($index < $leftover ? 1 : 0);
            if ($authorId !== null && $part > 0) {
                $shares[$authorId] = ($shares[$authorId] ?? 0) + $part;
            }
        }

        return $shares;
    }
}
