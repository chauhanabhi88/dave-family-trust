<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\Core\Services\SimpleCaptcha;

class CaptchaController extends Controller
{
    /**
     * Draw a new challenge for the form key and return it as a PNG.
     */
    public function image(SimpleCaptcha $captcha, string $form): Response
    {
        abort_unless($captcha->isAvailable(), 503);

        return response($captcha->image($form), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, max-age=0',
        ]);
    }
}
