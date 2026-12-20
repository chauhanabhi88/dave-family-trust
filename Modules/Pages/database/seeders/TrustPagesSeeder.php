<?php

namespace Modules\Pages\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Pages\Models\Pages;

/**
 * Knowledge and policy pages. Safe to run again: existing pages and any text the Trust has
 * written are left alone. Titles are confirmed by the Trust (Q12) before production seeding.
 */
class TrustPagesSeeder extends Seeder
{
    /**
     * slug => [title, page_type, show_in_menu, show_in_quick_links, sort_order, status].
     *
     * @var array<string, array{0: string, 1: int, 2: int, 3: int, 4: int, 5: int}>
     */
    protected array $pages = [
        'our-history' => ['Our History', 2, 1, 2, 1, 1],
        'naivadya' => ['Naivadya', 2, 1, 2, 2, 1],
        'mataji-ni-aarti' => ['Mataji Ni Aarti', 2, 1, 1, 3, 1],
        'dada-ni-aarti' => ['Dada Ni Aarti', 2, 1, 1, 4, 1],
        'privacy-policy' => ['Privacy Policy', 3, 2, 2, 10, 1],
        'terms-and-conditions' => ['Terms & Conditions', 3, 2, 2, 11, 1],
        'refund-cancellation-policy' => ['Refund & Cancellation Policy', 3, 2, 2, 12, 2],
    ];

    public function run(): void
    {
        foreach ($this->pages as $slug => [$title, $type, $inMenu, $inQuickLinks, $order, $status]) {
            $page = Pages::firstOrCreate(['slug' => $slug], [
                'status' => $status,
                'page_type' => $type,
                'show_in_menu' => $inMenu,
                'show_in_quick_links' => $inQuickLinks,
                'sort_order' => $order,
            ]);

            $exists = DB::table('pages_translation')->where(['page_id' => $page->id, 'locale' => 'en'])->exists();

            if (! $exists) {
                DB::table('pages_translation')->insert([
                    'page_id' => $page->id,
                    'locale' => 'en',
                    'title' => $title,
                    'body' => $this->placeholderBody($type, $slug),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    protected function placeholderBody(int $type, string $slug): string
    {
        if ($type === Pages::TYPE_KNOWLEDGE) {
            return '<p lang="gu">આ પૃષ્ઠની સામગ્રી ટ્રસ્ટ દ્વારા એડમિન પેનલમાંથી ઉમેરવામાં આવશે.</p>';
        }

        if ($slug === 'privacy-policy') {
            return '<p>This policy explains what we collect when you register as a member or make a donation, including the payment screenshot you upload and, with your consent, the story we may show on the website. Replace this text with the Trust\'s approved policy.</p>';
        }

        return '<p>Replace this text with the Trust\'s approved wording.</p>';
    }
}
