<?php

namespace App\Http\Requests\Api\Devices;

use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeviceReadingsRequest extends FormRequest
{
    /**
     * Authorization is checked in the controller (can('view', $device), 404
     * on failure) rather than here, the same pattern as the other device
     * endpoints.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // A day in the Netherlands, so "today" is today in Amsterdam
            // rather than in the server's UTC.
            'date' => [
                'required',
                Rule::date()
                    ->format('Y-m-d')
                    ->beforeOrEqual(LocalTime::today()->toDateString()),
            ],
        ];
    }

    /**
     * Midnight at the start of the requested day, in Europe/Amsterdam.
     */
    public function day(): CarbonImmutable
    {
        return LocalTime::startOfDay($this->string('date')->toString());
    }
}
