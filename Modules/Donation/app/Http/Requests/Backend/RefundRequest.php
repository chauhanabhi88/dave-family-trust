<?php

namespace Modules\Donation\Http\Requests\Backend;

use Illuminate\Foundation\Http\FormRequest;

class RefundRequest extends FormRequest
{
    protected $errorBag = 'refund';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['note' => ['required', 'string', 'max:255']];
    }
}
