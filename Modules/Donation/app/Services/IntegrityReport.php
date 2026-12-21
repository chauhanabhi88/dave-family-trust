<?php

namespace Modules\Donation\Services;

use Modules\Donation\Models\DonationIntegrityCheck;

/**
 * The outcome of one payment-details check, and what the public page may show because of it.
 */
class IntegrityReport
{
    /**
     * @param  array<string, array{status: string, expected: string, found: string}>  $items  values masked
     * @param  array<string, string>  $values  the values that were checked, as the page prints them
     */
    public function __construct(
        public array $items,
        public array $values,
        public int $result,
        public string $fingerprint,
        public bool $failClosed,
    ) {}

    /**
     * Whether every payment card must be replaced by the "details are being updated" message.
     */
    public function isBlocked(): bool
    {
        return $this->failClosed && $this->result === DonationIntegrityCheck::MISMATCH;
    }

    /**
     * The checked value of an item, or '' when it must not be shown.
     */
    public function value(string $item): string
    {
        if ($this->isBlocked() || ($this->items[$item]['status'] ?? null) === 'mismatch') {
            return '';
        }

        return $this->values[$item] ?? '';
    }

    /**
     * @return array<string, array{status: string, expected: string, found: string}>
     */
    public function failures(): array
    {
        return array_filter($this->items, fn (array $item) => $item['status'] === 'mismatch');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'items' => $this->items, 'values' => $this->values, 'result' => $this->result,
            'fingerprint' => $this->fingerprint, 'failClosed' => $this->failClosed,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data['items'], $data['values'], $data['result'], $data['fingerprint'], $data['failClosed']);
    }
}
