<?php

namespace Modules\Donation\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Donation\Models\Donation;

/**
 * Rows only; tests that need the screenshot put it on the faked disk themselves.
 *
 * @extends Factory<Donation>
 */
class DonationFactory extends Factory
{
    protected $model = Donation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $uuid = (string) Str::uuid();

        return [
            'uuid' => $uuid,
            'reference' => 'DN-'.strtoupper(Str::random(8)),
            'donor_name' => fake()->name(),
            'donor_email' => fake()->unique()->safeEmail(),
            'donor_phone' => fake()->unique()->numerify('9#########'),
            'donor_address' => '11, Prabhu Residency, Raiya Road, Rajkot',
            'amount' => 1001,
            'payment_method' => config('donation.payment_methods.upi'),
            'payment_date' => now()->subDay()->toDateString(),
            'screenshot_path' => 'donation/screenshots/test/'.$uuid.'.jpg',
            'screenshot_hash' => hash('sha256', $uuid),
            'status' => config('donation.status.pending'),
            'consent_show_name' => config('core.no'),
            'consent_show_amount' => config('core.no'),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => config('donation.status.pending')]);
    }

    public function verified(): static
    {
        return $this->state(fn () => [
            'status' => config('donation.status.verified'),
            'upi_reference' => $reference = fake()->unique()->numerify('############'),
            'upi_reference_normalized' => $reference,
            'verified_at' => now(),
            'receipt_no' => 'TRUST/2026-27/'.fake()->unique()->numerify('9####'),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => [
            'status' => config('donation.status.rejected'), 'rejected_at' => now(), 'rejection_reason' => 'Not found',
        ]);
    }

    public function withConsent(bool $amount = false): static
    {
        return $this->state(fn () => [
            'consent_show_name' => config('core.yes'),
            'consent_show_amount' => $amount ? config('core.yes') : config('core.no'),
            'donor_message' => 'In memory of our parents.',
        ]);
    }

    public function withoutConsent(): static
    {
        return $this->state(fn () => ['consent_show_name' => config('core.no'), 'consent_show_amount' => config('core.no')]);
    }

    public function withDonorPhoto(): static
    {
        return $this->withConsent()->state(fn () => ['donor_photo_path' => 'donation/donor-photos/test/'.Str::random(20).'.jpg']);
    }
}
