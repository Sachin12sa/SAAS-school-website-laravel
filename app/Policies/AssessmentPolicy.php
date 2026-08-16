<?php

namespace App\Policies;

use App\Enums\AssessmentStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentSubject;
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

    /**
     * Authority for one specific decision.
     *
     * The engine used to gate verify, approve and publish on user_type and
     * staff_role alone, so a school wanting its exam coordinator to verify
     * results had to make them an administrator of the whole system. That is
     * not a trade any school should be asked to make.
     *
     * ADDITIVE on purpose: an administrator still has everything and a
     * principal keeps what they had, so granting these takes nothing away from
     * anybody. It only lets that authority be delegated.
     */
    private function authorityFor(User $user, string $permission): bool
    {
        return $this->isAuthority($user) || $user->canAccessAny([$permission]);
    }

    // ── Read ─────────────────────────────────────────────────────────────────

    public function viewAny(User $user): bool
    {
        // Both engines' keys: staff carrying only the legacy ones must not lose
        // the module the day this ships.
        return $user->canAccessAny(['assessment_view', 'assessment_marks', 'exams', 'result']);
    }

    public function view(User $user, Assessment $assessment): bool
    {
        return $this->viewAny($user);
    }

    // ── Setup ────────────────────────────────────────────────────────────────

    public function create(User $user): bool
    {
        return $user->canAccessAny(['assessment_view', 'exams']);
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
        // Delegable, but narrowly: grading systems and result rules are
        // school-wide academic policy, so this is its own permission rather
        // than something bundled with entering marks.
        return $this->isAdmin($user) || $user->canAccessAny(['assessment_setup']);
    }

    // ── Entry ────────────────────────────────────────────────────────────────

    public function enterMarks(User $user, Assessment $assessment): bool
    {
        // The MODEL's check, not the status's: entry is closed either by the
        // lifecycle or by an explicit lock. Checking only the status let a
        // locked assessment keep accepting marks, which is the whole thing the
        // lock exists to stop.
        return $user->canAccessAny(['assessment_marks', 'exams', 'cms_marks'])
            && ! $assessment->isLockedForEntry();
    }

    /**
     * May this user enter marks for THIS subject?
     *
     * V1 had two mark registers: an admin one showing every subject, and a
     * teacher one scoped to the classes and subjects that teacher was actually
     * assigned. V2 shipped only the admin grid, so any holder of the `exams`
     * permission could enter marks for a paper they do not teach. This closes
     * that: entry is per subject, not per assessment.
     *
     * The authority tier keeps full access — an exam coordinator entering a
     * missing mark at midnight is a real and legitimate case, and blocking it
     * would push schools back to sharing the admin login.
     *
     * A teacher qualifies two ways, both read from existing assignment data:
     *   - they teach that subject to one of the assessment's scoped classes
     *     (`class_subject_timetables.teacher_id`), or
     *   - they are class teacher of a scoped class/section, which in a Nepali
     *     school means they collect the whole class's results.
     */
    public function enterMarksForSubject(User $user, AssessmentSubject $subject): bool
    {
        $assessment = $subject->assessment;

        return $assessment
            && $this->enterMarks($user, $assessment)
            && $this->isAssignedToSubject($user, $subject);
    }

    /**
     * Is this subject theirs — regardless of whether entry is open right now?
     *
     * Deliberately separate from enterMarksForSubject(). "Is this my paper?"
     * and "may I write to it at this moment?" are different questions, and
     * conflating them made a locked assessment redirect a teacher away from
     * their own marks instead of showing them read-only.
     */
    public function isAssignedToSubject(User $user, AssessmentSubject $subject): bool
    {
        $assessment = $subject->assessment;

        if (! $assessment || ! $user->canAccessAny(['assessment_view', 'assessment_marks', 'exams', 'cms_marks'])) {
            return false;
        }

        if ($this->isAuthority($user)) {
            return true;
        }

        $scope  = $user->teacherScope();
        $scopes = $assessment->scopes;

        // An assessment with no class scope is not restricted to anybody's
        // class, so subject teaching is the only test that can apply.
        if ($scopes->isEmpty()) {
            return in_array((int) $subject->subject_id, $scope->assignedSubjectIds(), true);
        }

        foreach ($scopes as $classScope) {
            $classId   = (int) $classScope->class_id;
            $sectionId = $classScope->section_id !== null ? (int) $classScope->section_id : null;

            if ($scope->isClassTeacherOf($classId, $sectionId)) {
                return true;
            }

            if (in_array((int) $subject->subject_id, $scope->assignedSubjectIds($classId), true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Close or reopen mark entry.
     *
     * The authority tier, not whoever holds `exams`: closing entry stops every
     * teacher writing, and reopening it after results are calculated lets a
     * mark change under a reviewer. Both are coordination decisions.
     *
     * Deliberately available while the assessment is still Draft — "all marks
     * are in, nobody touch anything" is a real instruction a school gives
     * before any result exists.
     */
    public function lockEntry(User $user, Assessment $assessment): bool
    {
        return $this->authorityFor($user, 'assessment_marks')
            && ! $assessment->status->isLockedForEntry();   // already closed by the lifecycle
    }

    // ── Governance ───────────────────────────────────────────────────────────

    public function calculate(User $user, Assessment $assessment): bool
    {
        return $user->canAccessAny(['assessment_verify', 'assessment_marks', 'exams', 'result'])
            && $assessment->canTransitionTo(AssessmentStatus::Calculated);
    }

    /** A reviewer confirms the results are right. Not a plain teacher right. */
    public function verify(User $user, Assessment $assessment): bool
    {
        return $this->authorityFor($user, 'assessment_verify')
            && $assessment->canTransitionTo(AssessmentStatus::Verified);
    }

    /** Send results back to be corrected, with a reason. */
    public function returnForCorrection(User $user, Assessment $assessment): bool
    {
        return $this->authorityFor($user, 'assessment_verify')
            && $assessment->canTransitionTo(AssessmentStatus::Calculated)
            && $assessment->status !== AssessmentStatus::Draft;
    }

    /** Authority tier only. */
    public function approve(User $user, Assessment $assessment): bool
    {
        return $this->authorityFor($user, 'assessment_verify')
            && $assessment->canTransitionTo(AssessmentStatus::Approved);
    }

    /** Releasing results to families is the point of no easy return. */
    public function publish(User $user, Assessment $assessment): bool
    {
        return $this->authorityFor($user, 'assessment_publish')
            && $assessment->canTransitionTo(AssessmentStatus::Published);
    }

    public function withhold(User $user, Assessment $assessment): bool
    {
        return $this->authorityFor($user, 'assessment_publish')
            && $assessment->canTransitionTo(AssessmentStatus::Withheld);
    }

    /**
     * Correcting a published result cascades into grade, GPA, rank and every
     * issued report. Admin/principal only, and only once published — before
     * that, the normal edit path applies.
     */
    public function correct(User $user, Assessment $assessment): bool
    {
        return $this->authorityFor($user, 'assessment_correct')
            && in_array($assessment->status, [
                AssessmentStatus::Published,
                AssessmentStatus::Withheld,
            ], true);
    }

    /**
     * Who may ASK for a mark to be changed after entry has closed.
     *
     * Deliberately wider than who may approve it. The person who notices a
     * wrong mark is nearly always the subject teacher, and a request changes
     * nothing on its own — refusing them the ask is how a wrong mark stays on
     * a marksheet.
     */
    public function requestCorrection(User $user, AssessmentSubject $subject): bool
    {
        return $this->isAssignedToSubject($user, $subject);
    }

    /**
     * Who may decide. Approving APPLIES the mark and re-freezes a published
     * result, so it is the same authority that publishes one.
     */
    public function reviewCorrection(User $user, Assessment $assessment): bool
    {
        return $this->authorityFor($user, 'assessment_correct');
    }

    /**
     * Filing away is tidying, not a result decision — but it hides an exam from
     * everyone's queues, so it stays with the authority that runs them.
     */
    public function archive(User $user, Assessment $assessment): bool
    {
        return $this->authorityFor($user, 'assessment_publish')
            && $assessment->canTransitionTo(AssessmentStatus::Archived);
    }

    public function restore(User $user, Assessment $assessment): bool
    {
        return $this->authorityFor($user, 'assessment_publish') && $assessment->status->isArchived();
    }

    public function cancel(User $user, Assessment $assessment): bool
    {
        return $this->isAdmin($user)
            && $assessment->canTransitionTo(AssessmentStatus::Cancelled);
    }

    // ── Output ───────────────────────────────────────────────────────────────

    public function export(User $user, Assessment $assessment): bool
    {
        return $user->canAccessAny(['assessment_view', 'exams', 'result']);
    }
}
