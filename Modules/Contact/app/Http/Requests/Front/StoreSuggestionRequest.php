<?php

namespace Modules\Contact\Http\Requests\Front;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Rules\Captcha;
use Modules\Core\Rules\Honeypot;

class StoreSuggestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:191'],
            'content' => ['required', 'string', 'max:2000'],
            'captcha' => Captcha::rules('suggestion'),
            'website_url' => [new Honeypot],
        ];
    }

    /**
     * Back to the suggestion form on the page the visitor came from.
     */
    protected function getRedirectUrl(): string
    {
        return strtok((string) url()->previous(), '#').'#suggestion';
    }
}
