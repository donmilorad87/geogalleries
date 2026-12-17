<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

/** Starting FAQ in every shipped language. Safe in production: does nothing once any question exists. */
class FaqSeeder extends Seeder
{
    public function run(): void
    {
        if (Faq::exists()) {
            return;
        }
        $entries = json_decode(file_get_contents(__DIR__.'/data/faq.json'), true, flags: JSON_THROW_ON_ERROR);
        foreach ($entries as $locale => $items) {
            foreach ($items as $position => [$question, $answer]) {
                Faq::create(compact('locale', 'question', 'answer') + ['position' => $position + 1]);
            }
        }
    }
}
