<?php

namespace App\Models;

use App\Enums\SlotRequestStatus;
use App\Enums\SpaceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SlotRequest extends Model
{
    protected $fillable = [
        'exhibitor_id',
        'type',
        'title',
        'summary',
        'speakers',
        'first_choice_slot_id',
        'second_choice_slot_id',
        'status',
        'rejection_reason',
        'assigned_slot_id',
        'processed_by',
        'processed_at',
        'support_details',
        'support_review_status',
        'support_review_note',
        'support_reviewed_at',
        'support_reviewed_by',
        'cancellation_requested_at',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'type' => SpaceType::class,
            'status' => SlotRequestStatus::class,
            'processed_at' => 'datetime',
            'support_reviewed_at' => 'datetime',
            'cancellation_requested_at' => 'datetime',
        ];
    }

    /** L'exposant a demandé l'annulation de cette réservation acceptée (en attente du Responsable). */
    public function hasPendingCancellation(): bool
    {
        return $this->status === SlotRequestStatus::Accepted
            && $this->cancellation_requested_at !== null;
    }

    public function exhibitor(): BelongsTo
    {
        return $this->belongsTo(Exhibitor::class);
    }

    public function firstChoice(): BelongsTo
    {
        return $this->belongsTo(Slot::class, 'first_choice_slot_id');
    }

    public function secondChoice(): BelongsTo
    {
        return $this->belongsTo(Slot::class, 'second_choice_slot_id');
    }

    public function assignedSlot(): BelongsTo
    {
        return $this->belongsTo(Slot::class, 'assigned_slot_id');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(SlotRequestDecision::class);
    }

    /** Identifiants des créneaux proposés par l'exposant. */
    public function choiceIds(): array
    {
        return array_values(array_filter([
            $this->first_choice_slot_id,
            $this->second_choice_slot_id,
        ]));
    }


public function conferenceMessages(): HasMany
{
    return $this->hasMany(
        ConferenceMessage::class,
        'slot_request_id'
    );
}

public function supportReviewer(): BelongsTo
{
    return $this->belongsTo(
        User::class,
        'support_reviewed_by'
    );
}

}
