<?php

namespace Tests\Unit;

use App\Support\AuthorShares;
use PHPUnit\Framework\TestCase;

/** The authors' share of a sale: percent of the price, split evenly per photo, summed per author, never a lost cent. */
class AuthorSharesTest extends TestCase
{
    public function test_single_photo_gets_the_whole_share(): void
    {
        $this->assertSame([7 => 300], AuthorShares::split(1000, 30, [7]));
    }

    public function test_bundle_splits_per_photo_and_sums_per_author(): void
    {
        // 2000 * 30% = 600 over 3 photos = 200 each; author 7 has two of them.
        $this->assertSame([7 => 400, 9 => 200], AuthorShares::split(2000, 30, [7, 9, 7]));
    }

    public function test_leftover_cents_go_to_the_first_photos_so_the_pool_is_paid_in_full(): void
    {
        // 1000 * 10% = 100 over 3 photos = 33, 33, 33 + 1 leftover cent to the first.
        $shares = AuthorShares::split(1000, 10, [1, 2, 3]);
        $this->assertSame([1 => 34, 2 => 33, 3 => 33], $shares);
        $this->assertSame(100, array_sum($shares));
    }

    public function test_photos_without_an_author_to_pay_keep_their_part_with_geo_galleries(): void
    {
        // Site photos (null author): their part of the pool is not paid to anyone else.
        $this->assertSame([5 => 150], AuthorShares::split(1000, 30, [5, null]));
        $this->assertSame([], AuthorShares::split(1000, 30, [null]));
    }

    public function test_zero_percent_or_price_or_no_photos_pays_nothing(): void
    {
        $this->assertSame([], AuthorShares::split(1000, 0, [1]));
        $this->assertSame([], AuthorShares::split(0, 30, [1]));
        $this->assertSame([], AuthorShares::split(1000, 30, []));
    }
}
