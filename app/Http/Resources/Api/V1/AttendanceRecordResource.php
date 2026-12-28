<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceRecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'user' => new UserResource($this->whenLoaded('user')),
            'date' => $this->date?->toDateString() ?? substr((string) $this->date, 0, 10),
            'clock_in' => $this->formatTimeWithSeconds($this->clock_in),
            'clock_out' => $this->formatTimeWithSeconds($this->clock_out),
            'total_time' => $this->total_time,
            'total_break_time' => $this->total_break_time,
            'comment' => $this->comment,
            'breaks' => AttendanceBreakResource::collection($this->whenLoaded('breaks')),
            'applications' => ApplicationResource::collection($this->whenLoaded('applications')),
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

    public static function collection($resource)
    {
        return new class($resource, static::class) extends AnonymousResourceCollection
        {
            public function __construct($resource, string $collects)
            {
                parent::__construct($resource, $collects);
            }

            public function paginationInformation(Request $request, array $paginated, array $default): array
            {
                return [
                    'meta' => [
                        'current_page' => $default['meta']['current_page'],
                        'last_page' => $default['meta']['last_page'],
                        'per_page' => $default['meta']['per_page'],
                        'total' => $default['meta']['total'],
                    ],
                ];
            }
        };
    }
}
