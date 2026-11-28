<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'token',
        'slot_id',
        'slot_number',
        'entry_at',
        'exit_at',
        'qr_scanned_at',
        'paid_at',
        'gate_in_opened_at',
        'reserved_until',
        'duration_minutes',
        'amount',
        'status',
    ];

    protected $casts = [
        'entry_at' => 'datetime',
        'exit_at' => 'datetime',
        'qr_scanned_at' => 'datetime',
        'paid_at' => 'datetime',
        'gate_in_opened_at' => 'datetime',
        'reserved_until' => 'datetime',
        'amount' => 'integer',
        'duration_minutes' => 'integer',
    ];

    public function slot()
    {
        return $this->belongsTo(Slot::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return smartpark_status_label($this->status);
    }
}
