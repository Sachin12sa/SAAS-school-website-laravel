<?php

namespace App\Policies;

use App\Enums\AssessmentStatus;
use App\Models\Assessment\Assessment;
use App\Models\User;

/**
 * Authorization for the Assessment & Result Engine.
 *
 * Two principles, both enforced here rather than in the UI:
 *
 * 1. **Action permissions, not page permissions** (V2 §20). Viewing an
 *    assessment, entering marks, calculating, verifying, approving, publishing
 *    and correcting are separate rights — a teacher who may enter marks must
 *    not thereby be able to publish them.
 *
 * 2. **Permission AND state.** Every governance action also checks the
 *    lifecycle, so an assessment cannot be approved before it is verified even
 *    by someone who holds the approval right. This closes the "authorised user
 *    takes an out-of-order action" hole that permission-only checks leave open.
 *
 * Separation of duties: entry is a teacher right; verification, approval and
 * publication belong to the authority tier (school admin / principal).
 * Correction after publication is the most sensitive action in the module and
 * is admin/principal only — never a teacher.
 *
 * NOTE on permission keys: only keys present in App\Support\PermissionList are
 * ever effective — both inheritedPermissions() and personalPermissions() filter
 * against it, so a key that merely appears in StaffRoleCatalog is silently
 * dropped. The exam-related keys that actually exist are `exams` and `result`.
 * Verification is therefore gated on the authority tier rather than on a
 * finer-grained permission that does not yet exist; introduce a dedicated
 * "exam coordinator" key here if that role is added later.
 */
class AssessmentPolicy
{
    /** School admin. */
    private function isAdmin(User $user): bool
    {
        return (int) $user->user_type === 1;
    }

    /** Principal or vice-principal, by staff role. */
    private function isPrincipal(User $user): bool
    {
        return in_array($user->staff_role ?? '', ['principal', 'vice_principal'], true);
    }

    /** Admin or principal — the authority tier for release decisions. */
    private function isAuthority(User $user): bool
    {
        return $this->isAdmin($user) || $this->isPrincipal($user);
    }

    // ── Read ─────────────────────────────────────────────────────────────────

    public function viewAny(User $user): bool
    {
        return $user->canAccessAny(['exams', 'result']);
    }

    public function view(User $user, Assessment $assessment): bool
    {
        return $this->viewAny($user);
    }

    // ── Setup ────────────────────────────────────────────────────────────────

    public function create(User $user): bool
    {
        return $user->canAccessAny(['exams']);
    }

    /**
     * Setup may only change while the assessment is still open. Once results are
     * verified, changing subjects or mark schemes would invalidate entries that
     * a reviewer has already signed off.
     */
    public function update(User $user, Assessment $assessment): bool
    {
        return $this->create($user)
            && ! $assessment->status->isLockedForEntry();
    }

    public function delete(User $user, Assessment $assessment): bool
    {
        return $this->isAdmin($user)
            && $assessment->status === AssessmentStatus::Draft;
    }

    /**
     * Grading systems and the result rule objects are school-wide academic
     * policy, not per-exam settings. Admin only.
     */
    public function manageConfiguration(User $user): bool
    {
        return $this->isAdmin($user);
    }

    // ── Entry ────────────────────────────────────────────────────────────────

    public function enterMarks(User $user, Assessment $assessment): bool
    {
        return $user->canAccessAny(['exams'])
            && ! $assessment->status->isLockedForEntry();
    }

    // ── Governance ───────────────────────────────────────────────────────────

    public function calculate(User $user, Assessment $assessment): bool
    {
        return $user->canAccessAny(['exams', 'result'])
            && $assessment->canTransitionTo(AssessmentStatus::Calculated);
    }

    /** A reviewer confirms the results are right. Not a plain teacher right. */
    public function verify(User $user, Assessment $assessment): bool
    {
        return $this->isAuthority($user)
            && $assessment->canTransitionTo(AssessmentStatus::Verified);
    }

    /** Send results back to be corrected, with a reason. */
    public function returnForCorrection(User $user, Assessment $assessment): bool
    {
        return $this->isAuthority($user)
            && $assessment->canTransitionTo(AssessmentStatus::Calculated)
            && $assessment->status !== AssessmentStatus::Draft;
    }

    /** Authority tier only. */
    public function approve(User $user, Assessment $assessment): bool
    {
        return $this->isAuthority($user)
            && $assessment->canTransitionTo(AssessmentStatus::Approved);
    }

    /** Releasing results to families is the point of no easy return. */
    public function publish(User $user, Assessment $assessment): bool
    {
        return $this->isAuthority($user)
            && $assessment->canTransitionTo(AssessmentStatus::Published);
    }

    public function withhold(User $user, Assessment $assessment): bool
    {
        return $this->isAuthority($user)
            && $assessment->canTransitionTo(AssessmentStatus::Withheld);
    }

    /**
     * Correcting a published result cascades into grade, GPA, rank and every
     * issued report. Admin/principal only, and only once published — before
     * that, the normal edit path applies.
     */
    public function correct(User $user, Assessment $assessment): bool
    {
        return $this->isAuthority($user)
            && in_array($assessment->status, [
                AssessmentStatus::Published,
                AssessmentStatus::Withheld,
            ], true);
    }

    public function cancel(User $user, Assessment $assessment): bool
    {
        return $this->isAdmin($user)
            && $assessment->canTransitionTo(AssessmentStatus::Cancelled);
    }

    // ── Output ───────────────────────────────────────────────────────────────

    public function export(User $user, Assessment $assessment): bool
    {
        return $user->canAccessAny(['exams', 'result']);
    }
}
