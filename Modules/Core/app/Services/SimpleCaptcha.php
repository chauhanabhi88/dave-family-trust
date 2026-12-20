<?php

namespace Modules\Core\Services;

use Illuminate\Support\Facades\Log;

/**
 * Self-hosted image captcha drawn with PHP's GD extension.
 *
 * A challenge belongs to a form key ("contact", "register", ...). Only a keyed
 * hash of the answer is kept in the session, a challenge can be checked once,
 * and it expires after `captcha_ttl_minutes`. No third-party service is used.
 */
class SimpleCaptcha
{
    public const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public const TYPE_MATH = 'math';

    public const TYPE_CODE = 'code';

    public const WIDTH = 180;

    public const HEIGHT = 56;

    /**
     * Whether the captcha is switched on. Unset settings fall back to "on" in production only.
     */
    public function isEnabled(): bool
    {
        $value = settings('core', 'captcha_enabled');

        if ($value === null || $value === '') {
            return app()->isProduction();
        }

        return (int) $value === (int) config('core.enabled');
    }

    public function isAvailable(): bool
    {
        if (! function_exists('imagecreatetruecolor')) {
            Log::error('SimpleCaptcha: the GD extension is not loaded, so the captcha fails closed.');

            return false;
        }

        return true;
    }

    public function type(): string
    {
        return settings('core', 'captcha_type') === self::TYPE_CODE ? self::TYPE_CODE : self::TYPE_MATH;
    }

    public function codeLength(): int
    {
        return max(4, min(6, (int) (settings('core', 'captcha_length') ?: 5)));
    }

    public function ttlMinutes(): int
    {
        return max(1, (int) (settings('core', 'captcha_ttl_minutes') ?: 10));
    }

    /**
     * Create a fresh challenge for the form, replacing any earlier one.
     *
     * @param  string|null  $forcedAnswer  Tests only: the answer to store instead of the generated one.
     * @return array{text: string, type: string}
     */
    public function issue(string $form, ?string $forcedAnswer = null): array
    {
        if ($this->type() === self::TYPE_CODE) {
            $text = '';
            $max = strlen(self::CODE_ALPHABET) - 1;
            for ($i = 0; $i < $this->codeLength(); $i++) {
                $text .= self::CODE_ALPHABET[random_int(0, $max)];
            }
            $answer = $text;
        } else {
            $a = random_int(1, 9);
            $b = random_int(1, 9);
            if (random_int(0, 1) === 1) {
                [$a, $b] = [max($a, $b), min($a, $b)];
                $text = "{$a} - {$b} = ?";
                $answer = (string) ($a - $b);
            } else {
                $text = "{$a} + {$b} = ?";
                $answer = (string) ($a + $b);
            }
        }

        session()->put($this->sessionKey($form), [
            'hash' => $this->hashAnswer($forcedAnswer ?? $answer),
            'expires' => now()->addMinutes($this->ttlMinutes())->getTimestamp(),
        ]);

        return ['text' => $text, 'type' => $this->type()];
    }

    /**
     * Check an answer. The challenge is consumed whether or not the answer is right.
     */
    public function check(string $form, ?string $input): bool
    {
        $challenge = session()->pull($this->sessionKey($form));

        if (! is_array($challenge) || ! isset($challenge['hash'], $challenge['expires'])) {
            return false;
        }

        if ($challenge['expires'] < now()->getTimestamp()) {
            return false;
        }

        return hash_equals($challenge['hash'], $this->hashAnswer((string) $input));
    }

    /**
     * Issue a new challenge for the form and draw it as PNG bytes.
     */
    public function image(string $form): string
    {
        $challenge = $this->issue($form);
        $text = $challenge['text'];

        $small = imagecreatetruecolor(72, 22);
        imagefill($small, 0, 0, imagecolorallocate($small, random_int(235, 250), random_int(235, 250), random_int(235, 250)));

        $length = strlen($text);
        $charWidth = 9;
        $x = (int) max(2, (72 - $length * $charWidth) / 2);
        for ($i = 0; $i < $length; $i++) {
            $color = imagecolorallocate($small, random_int(10, 90), random_int(10, 90), random_int(10, 90));
            imagestring($small, 5, $x + $i * $charWidth, random_int(1, 6), $text[$i], $color);
        }

        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagecopyresampled($image, $small, 0, 0, 0, 0, self::WIDTH, self::HEIGHT, 72, 22);

        for ($i = 0; $i < 150; $i++) {
            $dot = imagecolorallocate($image, random_int(120, 220), random_int(120, 220), random_int(120, 220));
            imagesetpixel($image, random_int(0, self::WIDTH - 1), random_int(0, self::HEIGHT - 1), $dot);
        }
        for ($i = 0, $lines = random_int(4, 6); $i < $lines; $i++) {
            $line = imagecolorallocate($image, random_int(100, 200), random_int(100, 200), random_int(100, 200));
            imageline($image, random_int(0, self::WIDTH), random_int(0, self::HEIGHT), random_int(0, self::WIDTH), random_int(0, self::HEIGHT), $line);
        }

        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    protected function sessionKey(string $form): string
    {
        return 'captcha_challenge.'.$form;
    }

    protected function hashAnswer(string $answer): string
    {
        return hash_hmac('sha256', strtoupper(trim($answer)), (string) config('app.key'));
    }
}
