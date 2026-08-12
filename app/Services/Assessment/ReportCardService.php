<?php

namespace App\Services\Assessment;

use App\Models\AcademicSessionModel;
use App\Models\Assessment\Assessment;
use App\Models\MarksheetTemplate;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Branded report cards for V2 results (map rows 9 and 10).
 *
 * V2 could produce a marksheet, but only as a plain table. A school cannot hand
 * that to a parent: a report card carries the school's letterhead, logo,
 * background, three signatures and a chosen page size, and that is what gets
 * signed and filed. So the whole reason V1 could not retire was that its Report
 * Card Builder had no V2 equivalent.
 *
 * The builder itself is reused, not rebuilt. `marksheet_templates` already
 * models the layout a school designed, and those designs must survive the
 * engine change — a school that spent an afternoon on its report card should
 * not have to do it again. What changes is where the numbers come from:
 *
 *   V1  computed marks live from the marks register at print time
 *   V2  reads the FROZEN ResultVersion
 *
 * That difference is the point. A report card reprinted next year must show
 * what was published, not what the current grading scale would say today.
 */
class ReportCardService
{
    public function __construct(private ReportService $reports) {}

    /**
     * Build the render payload for a set of students.
     *
     * @param  array<int,int>  $studentIds  empty = every student with a result
     * @return array{
     *   template: MarksheetTemplate, assessment: Assessment, cards: Collection,
     *   final: bool, version: ?int, school: array<string,string>,
     *   printDate: string, sessionName: string
     * }
     */
    public function build(Assessment $assessment, MarksheetTemplate $template, array $studentIds = []): array
    {
        $sheet = $this->reports->classMarksheet($assessment);

        $rows = $sheet['rows'];
        if ($studentIds !== []) {
            $rows = $rows->filter(fn (array $row) => in_array((int) $row['student_id'], $studentIds, true))->values();
        }

        $school      = $this->schoolInfo();
        $logoUrl     = $this->logoUrl();
        $signatures  = $this->signatures($template);
        $printDate   = bs_date(now(), 'd M Y');
        $sessionName = AcademicSessionModel::getCurrent()?->name ?? '';

        $cards = $rows->map(function (array $row) use (
            $assessment, $template, $school, $logoUrl, $signatures, $printDate, $sessionName
        ) {
            $variables = $this->variables(
                $row, $assessment, $school, $logoUrl, $signatures, $printDate, $sessionName
            );

            return [
                'row'        => $row,
                'student'    => $row['student'],
                'headerHtml' => $this->substitute($template->header_content ?? '', $variables),
                'footerHtml' => $this->substitute($template->footer_content ?? '', $variables),
            ];
        });

        return [
            'template'    => $template,
            'assessment'  => $assessment,
            'cards'       => $cards,
            // Provisional until publication — printed on the card itself, so a
            // draft can never be mistaken for the real document.
            'final'       => $sheet['final'],
            'version'     => $sheet['version'],
            'school'      => $school,
            'printDate'   => $printDate,
            'sessionName' => $sessionName,
        ];
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /**
     * The token map for one student.
     *
     * Same token vocabulary as V1's builder, so a template designed there keeps
     * working. The values now come from the frozen result.
     *
     * @return array<string,string>
     */
    private function variables(
        array $row, Assessment $assessment, array $school,
        string $logoUrl, array $signatures, string $printDate, string $sessionName
    ): array {
        /** @var User|null $student */
        $student = $row['student'];
        $parent  = $student?->parents->first();

        $photoUrl = $student?->profile_pic
            ? url(Storage::url($student->profile_pic))
            : url('dist/assets/img/user.jpg');

        $fmt = fn ($d) => $d ? bs_date($d, 'd M Y') : '';

        return [
            // ── Student identity ──
            '{name}'              => trim(($student->name ?? '').' '.($student->last_name ?? '')),
            '{first_name}'        => $student->name ?? '',
            '{last_name}'         => $student->last_name ?? '',
            '{gender}'            => ucfirst($student->gender ?? ''),
            '{father_name}'       => $parent ? trim(($parent->name ?? '').' '.($parent->last_name ?? '')) : '',
            '{mother_name}'       => $student->mother_name ?? '',
            '{register_no}'       => $student->admission_number ?? '',
            '{roll}'              => $student->roll_number ?? '',
            '{birthday}'          => $fmt($student->date_of_birth ?? null),
            '{admission_date}'    => $fmt($student->admission_date ?? null),
            '{email}'             => $student->email ?? '',
            '{mobileno}'          => $student->mobile_number ?? '',
            '{blood_group}'       => $student->blood_group ?? '',
            '{present_address}'   => $student->present_address ?? ($student->address ?? ''),
            '{permanent_address}' => $student->permanent_address ?? '',
            '{student_photo}'     => '<img src="'.$photoUrl.'" alt="" style="width:80px;height:96px;object-fit:cover;">',

            // ── Result. Null is preserved as an empty string, never invented:
            //    a school with no pass rule must not see "FAIL" on a card, and
            //    a school with no GPA must not see "0.00".
            '{academic_session}'  => $sessionName,
            '{exam_name}'         => $assessment->name,
            '{print_date}'        => $printDate,
            '{position}'          => $this->ordinal($row['rank'] ?? null),
            '{result}'            => match ($row['is_pass'] ?? null) {
                true    => 'PASS',
                false   => 'FAIL',
                default => '',
            },
            '{gpa}'               => $row['gpa'] !== null ? number_format((float) $row['gpa'], 2) : '',
            '{cumulative_average}'=> $row['gpa'] !== null ? number_format((float) $row['gpa'], 2) : '',
            '{grade}'             => $row['grade'] ?? '',
            '{percentage}'        => $row['percentage'] !== null
                ? number_format((float) $row['percentage'], 1).'%' : '',
            '{remark}'            => match ($row['is_pass'] ?? null) {
                true    => 'Promoted',
                false   => 'Needs Improvement',
                default => '',
            },
            '{marks_table}'       => '',   // the print view renders the table itself

            // ── Branding ──
            '{logo}'                => $logoUrl,
            '{left_signature}'      => $signatures['left'],
            '{middle_signature}'    => $signatures['middle'],
            '{right_signature}'     => $signatures['right'],
            '{institute_name}'      => $school['institute_name'],
            '{institute_address}'   => $school['institute_address'],
            '{institute_email}'     => $school['institute_email'],
            '{institute_mobile_no}' => $school['institute_mobile_no'],
        ];
    }

    /**
     * Fill a template fragment.
     *
     * Layout tags only — a template is school-authored HTML, so scripts and
     * event handlers must not survive it, and any token we do not recognise is
     * dropped rather than printed literally on a document a parent receives.
     *
     * @param  array<string,string>  $variables
     */
    private function substitute(string $html, array $variables): string
    {
        $allowed = '<p><br><b><strong><i><em><u><span><div><h1><h2><h3><h4>'
                  .'<ul><ol><li><table><tr><td><th><thead><tbody><img><hr>';

        $html = strip_tags($html, $allowed);
        $html = str_replace(array_keys($variables), array_values($variables), $html);

        return preg_replace('/\{[a-z0-9_]+\}/i', '', $html);
    }

    /** @return array<string,string> */
    private function schoolInfo(): array
    {
        return [
            'institute_name'      => SiteSetting::get('institute_name', tenant('name') ?? 'School'),
            'institute_address'   => SiteSetting::get('institute_address', ''),
            'institute_email'     => SiteSetting::get('institute_email', ''),
            'institute_mobile_no' => SiteSetting::get('institute_phone', ''),
        ];
    }

    /** The logo may be stored as a relative path or an absolute URL. */
    private function logoUrl(): string
    {
        $raw = SiteSetting::get('school_logo') ?: SiteSetting::get('logo');

        if (! $raw) {
            return '';
        }

        return str_starts_with($raw, '/') || str_starts_with($raw, 'http')
            ? url($raw)
            : url(Storage::url($raw));
    }

    /** @return array{left:string, middle:string, right:string} */
    private function signatures(MarksheetTemplate $template): array
    {
        $img = fn (?string $path) => $path
            ? '<img src="'.url(Storage::url($path)).'" alt="" style="max-height:46px;max-width:150px;object-fit:contain;">'
            : '';

        return [
            'left'   => $img($template->left_signature),
            'middle' => $img($template->middle_signature),
            'right'  => $img($template->right_signature),
        ];
    }

    private function ordinal(mixed $n): string
    {
        $n = (int) $n;
        if ($n <= 0) {
            return '';
        }

        $suffix = ['th', 'st', 'nd', 'rd'];
        $mod = $n % 100;

        return $n.($suffix[($mod - 20) % 10] ?? $suffix[$mod] ?? $suffix[0]);
    }
}
