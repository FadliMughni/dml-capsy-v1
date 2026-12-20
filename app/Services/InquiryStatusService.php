<?php

namespace App\Services;

use App\Enums\InquiryStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\Inquiry;
use App\Models\InquiryStatusHistory;
use App\Models\User;

/**
 * SATU-SATUNYA tempat perubahan status inquiry; setiap perubahan dicatat di inquiry_status_histories (FR-32).
 */
class InquiryStatusService
{
    /**
     * @throws InvalidStatusTransitionException
     */
    public function transition(Inquiry $inquiry, InquiryStatus $to, User $actor, ?string $note = null): Inquiry
    {
        $from = $inquiry->status;

        if (! $from->canTransitionTo($to)) {
            throw InvalidStatusTransitionException::invalidOrder($from, $to);
        }

        if ($to->actorRole() === null || ! $actor->hasRole($to->actorRole())) {
            throw InvalidStatusTransitionException::unauthorizedRole($to);
        }

        $inquiry->status = $to;
        $inquiry->save();

        // FR-32: catat status sebelum & sesudah, waktu, dan pengguna.
        InquiryStatusHistory::record($inquiry, $from, $to, $actor, $note);

        return $inquiry;
    }

    /**
     * @throws InvalidStatusTransitionException
     */
    public function ensureCanTransition(Inquiry $inquiry, InquiryStatus $to): void
    {
        if (! $inquiry->status->canTransitionTo($to)) {
            throw InvalidStatusTransitionException::invalidOrder($inquiry->status, $to);
        }
    }
}
