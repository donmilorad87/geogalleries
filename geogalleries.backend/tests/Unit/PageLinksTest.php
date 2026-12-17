<?php

namespace Tests\Unit;

use App\Support\PageLinks;
use PHPUnit\Framework\TestCase;

/** Numbered pagination: first 2, current ±1, last 2; null = "…". */
class PageLinksTest extends TestCase
{
    public function test_few_pages_are_all_listed(): void
    {
        $this->assertSame([1], PageLinks::make(1, 1));
        $this->assertSame([1, 2, 3, 4, 5], PageLinks::make(3, 5));
    }

    public function test_ellipsis_between_the_start_the_current_window_and_the_end(): void
    {
        $this->assertSame([1, 2, null, 9, 10], PageLinks::make(1, 10));
        $this->assertSame([1, 2, null, 9, 10, 11, null, 19, 20], PageLinks::make(10, 20));
        $this->assertSame([1, 2, null, 9, 10], PageLinks::make(10, 10));
        $this->assertSame([1, 2, 3, 4, 5, 6, null, 9, 10], PageLinks::make(5, 10)); // 3 alone is shown, not "…"
    }

    public function test_a_single_missing_page_is_shown_instead_of_an_ellipsis(): void
    {
        $this->assertSame([1, 2, 3, 4, 5, 6, 7], PageLinks::make(4, 7));
    }

    public function test_out_of_range_input_is_clamped(): void
    {
        $this->assertSame([1, 2, 3], PageLinks::make(99, 3));
        $this->assertSame([1, 2, 3], PageLinks::make(-5, 3));
        $this->assertSame([], PageLinks::make(1, 0));
    }
}
