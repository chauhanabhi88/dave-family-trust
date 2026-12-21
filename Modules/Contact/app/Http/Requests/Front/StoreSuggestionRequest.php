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
     * HTML is removed before the text is checked and stored (04 §2).
     */
    protected function prepareForValidation(): void
    {
        foreach (['name', 'content'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim(strip_tags($this->input($field)))]);
            }
        }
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
