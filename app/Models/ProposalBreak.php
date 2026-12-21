<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProposalBreak extends Model
{
    use HasFactory;

    protected $table = 'proposal_breaks';

    protected $fillable = [
        'application_id',
        'break_in',
        'break_out',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class, 'application_id');
    }

    protected function durationMinutes(): Attribute
    {
        return Attribute::make(
            get: function (): int {
                if (! $this->break_in || ! $this->break_out) {
                    return 0;
                }

                $start = Carbon::createFromFormat('H:i', $this->break_in);
                $end = Carbon::createFromFormat('H:i', $this->break_out);

                return max(0, $start->diffInMinutes($end, false));
            }
        );
    }
}
