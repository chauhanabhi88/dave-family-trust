<?php

namespace Modules\Member\Services;

/**
 * The `member` settings group with its defaults.
 */
class MemberSettings
{
    public function directoryRequiresLogin(): bool
    {
        return (int) $this->value('directory_requires_login') === (int) config('core.yes');
    }

    public function directoryPerPage(): int
    {
        return max(1, (int) $this->value('directory_per_page'));
    }

    public function maxFamilyMembers(): int
    {
        return max(1, (int) $this->value('max_family_members'));
    }

    public function forcePasswordChange(): bool
    {
        return (int) $this->value('force_password_change') === (int) config('core.yes');
    }

    public function adminEmail(): string
    {
        return (string) (settings('member', 'notify_admin_email') ?: settings('mail', 'recipient_admin_email'));
    }

    public function defaultAvatarUrl(): ?string
    {
        $avatar = settings('member', 'default_avatar');

        return $avatar ? (getImageUrl(['module' => 'member', 'image' => $avatar]) ?: null) : null;
    }

    private function value(string $key): mixed
    {
        $value = settings('member', $key);

        return $value === null || $value === '' ? config('member.defaults.'.$key) : $value;
    }
}
