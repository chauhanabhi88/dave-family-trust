<?php

namespace Modules\Mail\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Mail\Models\MailTemplate;
use Modules\Mail\Support\TrustMailTemplates;

/**
 * Puts every template back to its built-in default, discarding edits. For staging only:
 * run it with `module:seed Mail --class=TrustMailTemplateResetSeeder`.
 */
class TrustMailTemplateResetSeeder extends Seeder
{
    public function run(): void
    {
        foreach (TrustMailTemplates::all() as $slug => $template) {
            MailTemplate::updateOrCreate(
                ['slug' => $slug],
                $template + ['status' => config('core.enabled')]
            );
        }
    }
}
