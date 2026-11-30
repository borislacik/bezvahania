<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Contact from the booking form, used only to show the bundle price before the booking is sent.
 * Invalid values are ignored (no price), so the endpoint never reveals more than the price.
 */
class BookingPriceRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['nullable', 'string', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
        ];
    }

    public function contactEmail(): string
    {
        $email = trim((string) $this->input('email'));

        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : '';
    }

    public function contactPhone(): string
    {
        $phone = trim((string) $this->input('phone'));

        return preg_match('/^[0-9 +()\/-]{6,}$/', $phone) === 1 ? $phone : '';
    }
}
