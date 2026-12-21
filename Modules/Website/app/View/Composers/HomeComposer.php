<?php

namespace Modules\Website\View\Composers;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Modules\Banner\Repositories\BannerGroupRepository;
use Modules\Block\Models\Block;
use Modules\Donation\Repositories\DonorStoryRepository;
use Modules\Donation\Support\DonationSettings;
use Modules\Management\Repositories\TrusteeRepository;
use Modules\Website\Repositories\AdvertisementRepository;
use Modules\Website\Repositories\BulletinRepository;
use Modules\Website\Repositories\ImportantDateRepository;
use Modules\Website\Repositories\StudentAchievementRepository;
use Modules\Website\Support\ModuleCheck;
use Modules\Website\Support\SiteSettings;
use Throwable;

/**
 * Feeds the home page (`pages::frontend.home`). Every source is optional: a module that is
 * disabled, or a table that is empty, simply leaves its section out.
 */
class HomeComposer
{
    public function compose(View $view): void
    {
        $view->with([
            'slides' => $this->slides(),
            'welcome' => $this->welcome(),
            'homeTrustees' => $this->trustees(),
            'importantDates' => $this->safely(fn () => app(ImportantDateRepository::class)->forHome()),
            'bulletins' => $this->safely(fn () => app(BulletinRepository::class)->forHome((int) SiteSettings::get('home_bulletins_count', 5))),
            'advertisements' => $this->safely(fn () => app(AdvertisementRepository::class)->live((int) SiteSettings::get('home_ads_count', 6))),
            'studentAchievements' => $this->safely(fn () => app(StudentAchievementRepository::class)->forHome((int) SiteSettings::get('home_student_corner_count', 8))),
            'donorStories' => $this->donorStories(),
            'donorWall' => $this->donorWall(),
            'sectionOrder' => SiteSettings::sectionOrder(),
            'deities' => [
                'left' => ['image' => SiteSettings::imageUrl('deity_left_image'), 'label' => (string) SiteSettings::get('deity_left_label', '')],
                'right' => ['image' => SiteSettings::imageUrl('deity_right_image'), 'label' => (string) SiteSettings::get('deity_right_label', '')],
            ],
            'homeSettings' => [
                'important_dates_subtitle' => (string) SiteSettings::get('important_dates_subtitle', ''),
                'ads_heading' => (string) SiteSettings::get('home_ads_heading', 'Advertisements'),
                'student_corner_heading' => (string) SiteSettings::get('home_student_corner_heading', 'Student Corner'),
            ],
        ]);
    }

    /**
     * @return Collection<int, mixed>
     */
    protected function slides(): Collection
    {
        return $this->safely(function () {
            $repository = app(BannerGroupRepository::class);

            return method_exists($repository, 'getSlidesForGroup')
                ? $repository->getSlidesForGroup('home-slider', app()->getLocale())
                : collect();
        });
    }

    protected function welcome(): ?object
    {
        try {
            $block = Block::where('slug', 'home-welcome')->where('is_enabled', config('core.enabled'))->first();

            return $block?->translate(app()->getLocale()) ?? $block;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Trustees shown beside the welcome text (Management module, when installed).
     *
     * @return Collection<int, mixed>
     */
    protected function trustees(): Collection
    {
        return $this->safely(function () {
            if (! ModuleCheck::enabled('Management') || ! interface_exists(TrusteeRepository::class)) {
                return collect();
            }

            return app(TrusteeRepository::class)->forHome(2);
        });
    }

    /**
     * Donor stories (Donation module, when installed and the wall is switched on).
     *
     * @return Collection<int, mixed>
     */
    protected function donorStories(): Collection
    {
        return $this->safely(function () {
            if (! ModuleCheck::enabled('Donation') || ! interface_exists(DonorStoryRepository::class)) {
                return collect();
            }

            if ((int) settings('donation', 'donor_wall_enabled', config('core.yes')) !== (int) config('core.yes')) {
                return collect();
            }

            return app(DonorStoryRepository::class)->forWall();
        });
    }

    /**
     * Heading and links of the donor section, or null when the Donation module is off or the
     * wall is switched off.
     *
     * @return array{heading: string, showAll: bool}|null
     */
    protected function donorWall(): ?array
    {
        try {
            if (! ModuleCheck::enabled('Donation') || ! class_exists(DonationSettings::class) || ! DonationSettings::isYes('donor_wall_enabled')) {
                return null;
            }

            return [
                'heading' => DonationSettings::string('donor_wall_heading'),
                'showAll' => DonationSettings::isYes('donors_page_enabled'),
            ];
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * @template T
     *
     * @param  callable(): Collection<int, T>  $callback
     * @return Collection<int, T>
     */
    protected function safely(callable $callback): Collection
    {
        try {
            return $callback();
        } catch (Throwable $e) {
            report($e);

            return collect();
        }
    }
}
