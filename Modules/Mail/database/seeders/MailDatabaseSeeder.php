<?php

namespace Modules\Mail\Database\Seeders;

use Illuminate\Database\Seeder;

class MailDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(TrustMailTemplateSeeder::class);
    }
}
