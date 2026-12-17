<?php

namespace Database\Seeders;

use BlazingSun\Gdpr\Models\Policy;
use Illuminate\Database\Seeder;

/**
 * Version 1 of the terms, privacy policy and cookie policy. Safe in production (php artisan db:seed --class=LegalSeeder
 * --force): a document that already has a version is left alone; later versions are published in Admin → GDPR → Policies.
 */
class LegalSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['terms' => 'Terms and Conditions', 'privacy' => 'Privacy Policy', 'cookies' => 'Cookie Policy'] as $document => $title) {
            if (! Policy::where('document', $document)->exists()) {
                Policy::publish(['document' => $document, 'title' => $title, 'body' => trim(file_get_contents(__DIR__."/data/legal/{$document}.txt")), 'requires_reconsent' => false]);
            }
        }
    }
}
