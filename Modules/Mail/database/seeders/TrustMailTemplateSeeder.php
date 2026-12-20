<?php

namespace Modules\Mail\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Mail\Models\MailTemplate;
use Modules\Mail\Support\TrustMailTemplates;

/**
 * Seeds every email template the site needs. Safe to run again: a template that already
 * exists (and may have been edited by the Trust) is never touched.
 */
class TrustMailTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (TrustMailTemplates::all() as $slug => $template) {
            MailTemplate::firstOrCreate(
                ['slug' => $slug],
                $template + ['status' => config('core.enabled')]
            );
        }
    }
}
