<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'attendance_record_id' => $this->attendance_record_id,
            'new_date' => $this->new_date?->toDateString(),
            'new_clock_in' => $this->formatTimeWithSeconds($this->new_clock_in),
            'new_clock_out' => $this->formatTimeWithSeconds($this->new_clock_out),
            'comment' => $this->comment,
            'approval_status' => $this->approval_status,
            'application_date' => $this->application_date?->toDateString(),
        ];
    }

    private function formatTimeWithSeconds(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $time = (string) $value;

        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $time) === 1) {
            return $time;
        }

        if (preg_match('/^\d{2}:\d{2}$/', $time) === 1) {
            return $time.':00';
        }

        return $time;
    }
}
