<?php

namespace Modules\Donation\Http\Requests\Backend;

use Illuminate\Foundation\Http\FormRequest;

class RejectRequest extends FormRequest
{
    protected $errorBag = 'reject';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:255']];
    }
}
