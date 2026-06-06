<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\FinanceApprovalRequest;
use App\Models\OfficeAccount;
use App\Models\OfficeTransaction;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\LibraryService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LibraryController extends Controller
{
    public function __construct(private LibraryService $library) {}

    // ── Helpers (delegated to LibraryService) ────────────────────────────────

    private function ds(mixed $date): string
    {
        if ($date instanceof Carbon) return $date->format('Y-m-d');
        return substr((string) $date, 0, 10);
    }

    private function daysLate(mixed $dueDate, mixed $returnDate): int
    {
        return $this->library->daysLate($dueDate, $returnDate);
    }

    // ═══════════════════════════════════════════════════════════════
    //  DASHBOARD
    // ═══════════════════════════════════════════════════════════════

    public function dashboard()
    {
        $this->library->syncOverdue();   // use service (tenant-scoped)

        $tid = tenant('id');
        $bookSummary  = Book::getSummary();
        $issueSummary = BookIssue::getSummary();

        // BUG 3 FIX: add tenant_id filter to every raw DB::table query
        $recentIssues = DB::table('book_issues')
            ->join('books as b', 'b.id', '=', 'book_issues.book_id')
            ->join('users as m', 'm.id', '=', 'book_issues.member_id')
            ->select([
                'book_issues.id', 'book_issues.status', 'book_issues.due_date',
                'book_issues.fine_status', 'book_issues.fine_amount',
                'b.title as book_title',
                'm.name as member_name', 'm.last_name as member_last_name',
                'm.user_type',
            ])
            ->where('book_issues.tenant_id', $tid)   // tenant scope
            ->where('book_issues.is_delete', 0)
            ->orderByDesc('book_issues.created_at')
            ->limit(10)
            ->get();

        $topBorrowers = DB::table('book_issues')
            ->join('users as m', 'm.id', '=', 'book_issues.member_id')
            ->select([
                'm.id', 'm.name', 'm.last_name', 'm.user_type', 'm.admission_number',
                DB::raw('COUNT(book_issues.id) as borrow_count'),
            ])
            ->where('book_issues.tenant_id', $tid)   // tenant scope
            ->where('book_issues.is_delete', 0)
            ->groupBy('m.id', 'm.name', 'm.last_name', 'm.user_type', 'm.admission_number')
            ->orderByDesc('borrow_count')
            ->limit(5)
            ->get();

        $popularBooks = DB::table('books')
            ->leftJoin('book_issues', function ($j) use ($tid) {
                $j->on('book_issues.book_id', '=', 'books.id')
                  ->where('book_issues.tenant_id', $tid);
            })
            ->select([
                'books.id', 'books.title', 'books.author', 'books.available', 'books.quantity',
                DB::raw('COUNT(book_issues.id) as issue_count'),
            ])
            ->where('books.tenant_id', $tid)         // tenant scope
            ->where('books.is_delete', 0)
            ->groupBy('books.id', 'books.title', 'books.author', 'books.available', 'books.quantity')
            ->orderByDesc('issue_count')
            ->limit(5)
            ->get();

        $lowStock = Book::where('is_delete', 0)->where('available', '<=', 2)->orderBy('available')->get();

        return view('tenant.sms.admin.library.dashboard', compact(
            'bookSummary', 'issueSummary', 'recentIssues', 'topBorrowers', 'popularBooks', 'lowStock'
        ));
    }

    // ═══════════════════════════════════════════════════════════════
    //  MEMBER HISTORY
    // ═══════════════════════════════════════════════════════════════

    public function memberHistory(Request $request)
    {
        $memberId   = $request->get('member_id');
        $memberType = $request->get('member_type', 'student');
        $status     = $request->get('status');

        $members = User::whereIn('user_type', [2, 3])
            ->where('is_delete', 0)
            ->where('status', 1)
            ->orderBy('user_type')
            ->orderBy('name')
            ->get(['id', 'name', 'last_name', 'user_type', 'admission_number']);

        $history = collect();
        $member  = null;
        $stats   = null;

        if ($memberId) {
            $member = User::find($memberId);
            $tid    = tenant('id');

            $query = DB::table('book_issues')
                ->join('books as b', 'b.id', '=', 'book_issues.book_id')
                ->select([
                    'book_issues.id', 'book_issues.issue_date', 'book_issues.due_date',
                    'book_issues.return_date', 'book_issues.status',
                    'book_issues.fine_status', 'book_issues.fine_amount',
                    'book_issues.return_type', 'book_issues.renewal_count',
                    'b.title as book_title', 'b.author as book_author', 'b.category',
                ])
                ->where('book_issues.tenant_id', $tid)   // BUG 3 FIX
                ->where('book_issues.member_id', $memberId)
                ->where('book_issues.is_delete', 0);

            if ($status) $query->where('book_issues.status', $status);

            $history = $query->orderByDesc('book_issues.issue_date')->paginate(15)->withQueryString();

            $allIssues = DB::table('book_issues')
                ->where('tenant_id', $tid)               // BUG 3 FIX
                ->where('member_id', $memberId)
                ->where('is_delete', 0)
                ->selectRaw('
                    COUNT(*) as total,
                    SUM(CASE WHEN status IN ("issued","overdue") THEN 1 ELSE 0 END) as active,
                    SUM(CASE WHEN status = "overdue" THEN 1 ELSE 0 END) as overdue,
                    SUM(CASE WHEN fine_status = "unpaid" THEN fine_amount ELSE 0 END) as unpaid_fine,
                    SUM(CASE WHEN fine_status = "paid" THEN fine_amount ELSE 0 END) as paid_fine
                ')
                ->first();

            $stats = $allIssues;
        }

        return view('tenant.sms.admin.library.member_history', compact(
            'members', 'memberId', 'member', 'history', 'stats', 'status'
        ));
    }

    // ═══════════════════════════════════════════════════════════════
    //  RENEW
    // ═══════════════════════════════════════════════════════════════

    public function renewForm($id)
    {
        $issue = BookIssue::with(['book', 'member'])->findOrFail($id);
        if ($issue->status === 'returned')
            abort(403, 'Returned books cannot be renewed.');

        return view('tenant.sms.admin.library.issue.renew', compact('issue'));
    }

    public function renewIssue(Request $request, $id)
    {
        $request->validate([
            'new_due_date' => 'required|date|after:today',
            'note'         => 'nullable|string|max:255',
        ]);

        $issue = BookIssue::findOrFail($id);

        try {
            $maxR = $this->library->maxRenewals();
            $updated = $this->library->renewIssue($issue, $request->new_due_date, $request->note);
            $msg = 'Due date extended to ' . Carbon::parse($request->new_due_date)->format('d M Y') . '.';
            if ($maxR > 0) {
                $remaining = $maxR - $updated->renewal_count;
                $msg .= " Renewals remaining: {$remaining}.";
            }
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect(url('admin/library/issue/list'))->with('success', $msg);
    }

    // ═══════════════════════════════════════════════════════════════
    //  BOOKS
    // ═══════════════════════════════════════════════════════════════

    public function bookList(Request $request)
    {
        return view('tenant.sms.admin.library.book.list', [
            'getRecord'     => Book::getRecord($request->only(['title', 'author', 'category', 'status'])),
            'getCategories' => Book::getCategories(),
            'summary'       => Book::getSummary(),
        ]);
    }

    public function bookAdd()
    {
        return view('tenant.sms.admin.library.book.add', [
            'getCategories' => Book::getCategories(),
        ]);
    }

    public function returnPolicy()
    {
        return view('tenant.sms.admin.library.return_policy', [
            'settings' => [
                'default_loan_days'       => $this->library->defaultLoanDays(),
                'max_books_per_member'    => $this->library->maxBooksPerMember(),
                'block_on_unpaid_fine'    => $this->library->blockOnUnpaidFine(),
                'max_renewals'            => $this->library->maxRenewals(),
                'default_fine_per_day'    => $this->library->defaultFinePerDay(),
            ],
        ]);
    }

    /**
     * Library Settings — configurable loan policy stored in site_settings.
     */
    public function settings()
    {
        $settings = [
            'library_default_loan_days'       => SiteSetting::get('library_default_loan_days', 14),
            'library_max_books_per_member'    => SiteSetting::get('library_max_books_per_member', 3),
            'library_block_on_unpaid_fine'    => SiteSetting::get('library_block_on_unpaid_fine', '1'),
            'library_max_renewals'            => SiteSetting::get('library_max_renewals', 2),
            'library_default_fine_per_day'    => SiteSetting::get('library_default_fine_per_day', 5),
        ];

        return view('tenant.sms.admin.library.settings', compact('settings'));
    }

    public function saveSettings(Request $request)
    {
        $request->validate([
            'library_default_loan_days'    => 'required|integer|min:1|max:365',
            'library_max_books_per_member' => 'required|integer|min:0|max:50',
            'library_max_renewals'         => 'required|integer|min:0|max:10',
            'library_default_fine_per_day' => 'required|numeric|min:0',
        ]);

        $keys = [
            'library_default_loan_days', 'library_max_books_per_member',
            'library_block_on_unpaid_fine', 'library_max_renewals',
            'library_default_fine_per_day',
        ];

        foreach ($keys as $key) {
            SiteSetting::set($key, $request->input($key, ''));
        }

        return back()->with('success', 'Library settings saved.');
    }

    public function bookInsert(Request $request)
    {
        $request->validate([
            'title'        => 'required|string|max:255',
            'author'       => 'required|string|max:255',
            // BUG 4 FIX: uniqueness scoped to current tenant only
            'isbn'             => ['nullable', 'string', 'max:30', Rule::unique('books', 'isbn')->where('tenant_id', tenant('id'))],
            'accession_number' => ['nullable', 'string', 'max:30', Rule::unique('books', 'accession_number')->where('tenant_id', tenant('id'))],
            'publisher' => 'nullable|string|max:30',
            'published_location' => 'nullable|string|max:30',
            'edition' => 'nullable|string|max:30',
            'publish_year' => 'nullable|integer|min:0',
            'price' => 'nullable|integer|min:0',
            'pages' => 'nullable|integer|min:0',
            'category' => 'nullable|string|max:30',
            'language' => 'nullable|string|max:30',
            'series' => 'nullable|string|max:30',
            'country' => 'nullable|string|max:30',
            'rack_number' => 'nullable|string|max:30',
            'book_condition' => 'nullable|string|max:30',
            'can_issue' => 'nullable|integer|min:0',
            'quantity'     => 'required|integer|min:1',
            'status'       => 'required|in:0,1',
            'fine_per_day' => 'nullable|integer|min:0',
            'cover_image'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $book = new Book;
        $book->fill([
            'tenant_id'          => tenant('id'),
            'title'              => trim($request->title),
            'author'             => trim($request->author),
            'isbn'               => trim($request->isbn),
            'accession_number'   => trim($request->accession_number),
            'publisher'          => trim($request->publisher),
            'published_location' => trim($request->published_location),
            'edition'            => trim($request->edition),
            'publish_year'       => $request->publish_year ?: null,
            'price'              => $request->price ?: null,
            'pages'              => $request->pages ?: null,
            'category'           => trim($request->category),
            'language'           => trim($request->language),
            'series'             => trim($request->series),
            'country'            => trim($request->country),
            'rack_number'        => trim($request->rack_number),
            'book_condition'     => $request->book_condition ?? 'new',
            'can_issue'          => $request->boolean('can_issue', true) ? 1 : 0,
            'quantity'           => $request->quantity,
            'available'          => $request->quantity,
            'fine_per_day'       => $request->fine_per_day ?? 0,
            'description'        => $request->description,
            'status'             => $request->status,
            'created_by'         => Auth::id(),
        ]);

        if ($request->hasFile('cover_image')) {
            $file = $request->file('cover_image');
            $book->cover_image = $file->storeAs(
                'library/covers/'.tenant('id'),
                Str::slug($request->title).'-'.time().'.'.$file->getClientOriginalExtension(),
                'public'
            );
        }

        $book->save();
        return redirect(url('admin/library/book/list'))->with('success', 'Book added successfully.');
    }

    public function bookEdit($id)
    {
        $getRecord = Book::findOrFail($id);
        return view('tenant.sms.admin.library.book.edit', [
            'getRecord'     => $getRecord,
            'getCategories' => Book::getCategories(),
        ]);
    }

    public function bookUpdate($id, Request $request)
    {
        $request->validate([
            'title'        => 'required|string|max:255',
            'author'       => 'required|string|max:255',
            'quantity'     => 'required|integer|min:1',
            // BUG 4 FIX: tenant-scoped uniqueness with ignore
            'isbn'             => ['nullable', 'string', 'max:30', Rule::unique('books', 'isbn')->where('tenant_id', tenant('id'))->ignore($id)],
            'accession_number' => ['nullable', 'string', 'max:30', Rule::unique('books', 'accession_number')->where('tenant_id', tenant('id'))->ignore($id)],
            'status'       => 'required|in:0,1',
            'fine_per_day' => 'nullable|integer|min:0',
            'cover_image'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $book   = Book::findOrFail($id);
        $issued = $book->quantity - $book->available;

        $book->fill([
            'title'              => trim($request->title),
            'author'             => trim($request->author),
            'isbn'               => trim($request->isbn),
            'accession_number'   => trim($request->accession_number),
            'publisher'          => trim($request->publisher),
            'published_location' => trim($request->published_location),
            'edition'            => trim($request->edition),
            'publish_year'       => $request->publish_year ?: null,
            'price'              => $request->price ?: null,
            'pages'              => $request->pages ?: null,
            'category'           => trim($request->category),
            'language'           => trim($request->language),
            'series'             => trim($request->series),
            'country'            => trim($request->country),
            'rack_number'        => trim($request->rack_number),
            'book_condition'     => $request->book_condition ?? $book->book_condition,
            'can_issue'          => $request->boolean('can_issue', true) ? 1 : 0,
            'quantity'           => $request->quantity,
            'available'          => max(0, $request->quantity - $issued),
            'fine_per_day'       => $request->fine_per_day ?? 0,
            'description'        => $request->description,
            'status'             => $request->status,
        ]);

        if ($request->hasFile('cover_image')) {
            $file = $request->file('cover_image');
            $book->cover_image = $file->storeAs(
                'library/covers/'.tenant('id'),
                Str::slug($request->title).'-'.time().'.'.$file->getClientOriginalExtension(),
                'public'
            );
        }

        $book->save();
        return redirect(url('admin/library/book/list'))->with('success', 'Book updated.');
    }

    public function bookDelete($id)
    {
        // BUG 5 FIX: block deletion when active issues exist
        $activeIssues = BookIssue::where('book_id', $id)
            ->whereIn('status', ['issued', 'overdue'])
            ->where('is_delete', 0)
            ->count();

        if ($activeIssues > 0) {
            return back()->with('error', "Cannot delete: {$activeIssues} active issue(s) exist for this book. Return them first.");
        }

        Book::where('id', $id)->update(['is_delete' => 1]);
        return redirect(url('admin/library/book/list'))->with('success', 'Book deleted.');
    }

    // ═══════════════════════════════════════════════════════════════
    //  BOOK ISSUES
    // ═══════════════════════════════════════════════════════════════

    public function issueList(Request $request)
    {
        $this->library->syncOverdue();
        return view('tenant.sms.admin.library.issue.list', [
            'getRecord' => BookIssue::getRecord($request->only(['member_name', 'book_id', 'status'])),
            'getBooks'  => Book::where('is_delete', 0)->orderBy('title')->get(),
            'summary'   => BookIssue::getSummary(),
        ]);
    }

    public function issueAdd()
    {
        $heEnabled = tenant()->hasFeature('higher_education');

        // K-12 students: have a class_id
        $k12Students = User::where('user_type', 3)
            ->where('is_delete', 0)
            ->where('status', 1)
            ->whereNotNull('class_id')
            ->orderBy('name')
            ->get(['id', 'name', 'last_name', 'admission_number', 'class_id']);

        // HE students: enrolled in at least one program
        $heStudents = collect();
        if ($heEnabled) {
            $heStudentIds = \App\Models\HigherEd\ProgramEnrollment::where('status', 'active')
                ->pluck('student_id')
                ->unique();
            if ($heStudentIds->isNotEmpty()) {
                $heStudents = User::whereIn('id', $heStudentIds)
                    ->where('is_delete', 0)
                    ->where('status', 1)
                    ->orderBy('name')
                    ->get(['id', 'name', 'last_name', 'admission_number']);
            }
        }

        $teachers = User::where('user_type', 2)
            ->where('is_delete', 0)
            ->where('status', 1)
            ->orderBy('name')
            ->get(['id', 'name', 'last_name']);

        return view('tenant.sms.admin.library.issue.add', [
            'getBooks'    => Book::getAvailable(),
            'k12Students' => $k12Students,
            'heStudents'  => $heStudents,
            'teachers'    => $teachers,
            'heEnabled'   => $heEnabled,
            // Kept for backward compat in case anything still references it
            'getMembers'  => $k12Students->concat($teachers),
        ]);
    }

    public function issueInsert(Request $request)
    {
        $request->validate([
            'book_id'      => ['required', Rule::exists('books', 'id')->where('tenant_id', tenant('id'))],
            'member_id'    => ['required', Rule::exists('users', 'id')->where('tenant_id', tenant('id'))],
            'issue_date'   => 'required|date',
            'due_date'     => 'required|date|after_or_equal:issue_date',
            'fine_per_day' => 'nullable|numeric|min:0',
        ]);

        $member = User::whereKey($request->member_id)
            ->whereIn('user_type', [2, 3])
            ->where('is_delete', 0)
            ->where('status', 1)
            ->first();

        if (! $member) {
            return back()->withInput()->withErrors(['member_id' => 'Select an active student or employee.']);
        }

        try {
            // LibraryService handles: race condition lock, availability, eligibility, max books, unpaid fines
            $this->library->issueBook(
                (int) $request->book_id,
                $member,
                $request->issue_date,
                $request->due_date,
                $request->filled('fine_per_day') ? (int) $request->fine_per_day : null,
                $request->note
            );
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['book_id' => $e->getMessage()]);
        }

        return redirect(url('admin/library/issue/list'))->with('success', 'Book issued successfully.');
    }

    public function issueEdit($id)
    {
        return view('tenant.sms.admin.library.issue.edit', [
            'getRecord' => BookIssue::with(['book', 'member'])->findOrFail($id),
        ]);
    }

    public function issueUpdate(Request $request, $id)
    {
        // BUG 6 FIX: add validation (previously had zero validation)
        $rules = [
            'issue_date'   => 'required|date',
            'due_date'     => 'required|date|after_or_equal:issue_date',
            'fine_per_day' => 'nullable|numeric|min:0',
            'note'         => 'nullable|string|max:500',
        ];

        $issue = BookIssue::findOrFail($id);
        if ($issue->status === 'returned') {
            $rules['return_date']    = 'required|date|after_or_equal:issue_date';
            $rules['fine_amount']    = 'nullable|numeric|min:0';
            $rules['fine_status']    = 'nullable|in:none,unpaid,paid,waived';
            $rules['book_condition'] = 'nullable|in:good,damaged,torn,lost';
            $rules['damage_charge']  = 'nullable|numeric|min:0';
            $rules['damage_note']    = 'nullable|string|max:500';
        }

        $request->validate($rules);

        $issue->issue_date   = $request->issue_date;
        $issue->due_date     = $request->due_date;
        $issue->fine_per_day = $request->fine_per_day ?: $issue->fine_per_day;
        $issue->note         = $request->note;

        if ($issue->status === 'returned') {
            $issue->return_date    = $request->return_date;
            $issue->fine_amount    = $request->fine_amount ?? 0;
            $issue->fine_status    = $request->fine_status ?? 'none';
            $issue->book_condition = $request->book_condition ?? 'good';
            $issue->damage_charge  = $request->damage_charge ?? 0;
            $issue->damage_note    = $request->damage_note;
        }

        $issue->save();
        return redirect(url('admin/library/issue/list'))->with('success', 'Issue record updated.');
    }

    public function issueDelete($id)
    {
        $issue = BookIssue::findOrFail($id);
        if ($issue->status !== 'returned')
            return back()->with('error', 'Cannot delete an active issue. Return the book first.');
        $issue->update(['is_delete' => 1]);
        return redirect(url('admin/library/issue/list'))->with('success', 'Record deleted.');
    }

    public function returnForm($id)
    {
        return view('tenant.sms.admin.library.issue.return', [
            'getRecord' => BookIssue::with(['book', 'member'])->findOrFail($id),
        ]);
    }

    /**
     * RETURN FLOW:
     * 1. Calc late fine (days × rate)
     * 2. Check condition: good/damaged → book back to stock; torn/lost → decrement quantity
     * 3. damaged adds damage_charge on top of late fine
     * 4. fine_status = unpaid if any charge > 0, else none
     * 5. Fine payment is a SEPARATE step in Library → Fines
     */
    public function returnBook($id, Request $request)
    {
        $request->validate([
            'return_date'   => 'nullable|date',
            'book_condition'=> 'nullable|in:good,damaged,torn,lost',
            'damage_charge' => 'nullable|numeric|min:0',
            'damage_note'   => 'nullable|string|max:500',
            'note'          => 'nullable|string|max:500',
        ]);

        $issue = BookIssue::findOrFail($id);

        try {
            // LibraryService handles stock integrity (torn/lost fix), fine calc, transaction
            $result = $this->library->returnBook(
                $issue,
                $request->return_date ?? now()->toDateString(),
                $request->book_condition ?? 'good',
                (float) ($request->damage_charge ?? 0),
                $request->damage_note,
                $request->note
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $msg = 'Book returned.';
        if ($result['late_days'] > 0)     $msg .= ' ' . $result['late_days'] . ' day(s) late.';
        if ($result['late_fine'] > 0)     $msg .= ' Late fine: Rs.' . number_format($result['late_fine'], 2) . '.';
        if ($result['damage_charge'] > 0) $msg .= ' Damage: Rs.' . number_format($result['damage_charge'], 2) . '.';
        if ($result['total_fine'] > 0)    $msg .= ' Total Rs.' . number_format($result['total_fine'], 2) . ' recorded as unpaid.';

        return redirect(url('admin/library/issue/list'))->with('success', $msg);
    }

    // ═══════════════════════════════════════════════════════════════
    //  FINES
    // ═══════════════════════════════════════════════════════════════

    public function fineList(Request $request)
    {
        $this->library->syncOverdue();

        $tab        = $request->get('tab', 'unpaid');
        $memberName = $request->get('member_name');
        $memberType = $request->get('member_type');

        $tid = tenant('id');
        $query = DB::table('book_issues')
            ->join('books as b',  'b.id',  '=', 'book_issues.book_id')
            ->join('users as m',  'm.id',  '=', 'book_issues.member_id')
            ->leftJoin('users as fc', 'fc.id', '=', 'book_issues.fine_collected_by')
            ->select([
                'book_issues.id', 'book_issues.status', 'book_issues.fine_status',
                'book_issues.fine_amount', 'book_issues.fine_per_day',
                'book_issues.fine_payment_method', 'book_issues.fine_paid_at', 'book_issues.fine_note',
                'book_issues.due_date', 'book_issues.return_date', 'book_issues.issue_date',
                'book_issues.book_condition', 'book_issues.damage_charge', 'book_issues.damage_note',
                DB::raw("CASE
                    WHEN book_issues.status='returned' AND book_issues.return_date IS NOT NULL
                    THEN GREATEST(0, DATEDIFF(DATE(book_issues.return_date), DATE(book_issues.due_date)))
                    WHEN book_issues.status='overdue'
                    THEN GREATEST(0, DATEDIFF(CURDATE(), DATE(book_issues.due_date)))
                    ELSE 0
                END as days_late"),
                'b.title as book_title',
                'm.name as member_name', 'm.last_name as member_last_name',
                'm.user_type as member_type', 'm.admission_number',
                DB::raw("TRIM(CONCAT(COALESCE(fc.name,''),' ',COALESCE(fc.last_name,''))) as collector_name"),
            ])
            ->where('book_issues.tenant_id', $tid)   // BUG 3 FIX
            ->where('book_issues.is_delete', 0);

        match ($tab) {
            'unpaid'  => $query->where('book_issues.status', 'returned')->where('book_issues.fine_status', 'unpaid'),
            'overdue' => $query->where('book_issues.status', 'overdue')->whereNotIn('book_issues.fine_status', ['waived', 'paid']),
            'paid'    => $query->where('book_issues.fine_status', 'paid'),
            'waived'  => $query->where('book_issues.fine_status', 'waived'),
            default   => null,
        };

        if ($memberName) {
            $query->where(function ($q) use ($memberName) {
                $q->where('m.name', 'like', '%'.$memberName.'%')
                  ->orWhere('m.last_name', 'like', '%'.$memberName.'%');
            });
        }
        if ($memberType) {
            $query->where('m.user_type', $memberType);
        }

        return view('tenant.sms.admin.library.fine.list', [
            'getRecord'   => $query->orderByDesc('book_issues.due_date')->paginate(15),
            'fineSummary' => BookIssue::getFineSummary(),
            'tab'         => $tab,
        ]);
    }

    public function fineCollect($id)
    {
        $issue    = BookIssue::with(['book', 'member'])->findOrFail($id);
        $daysLate = 0;
        $liveFine = (float) $issue->fine_amount;

        if ($issue->status === 'overdue') {
            $daysLate = $this->daysLate($this->ds($issue->due_date), now()->toDateString());
            $liveFine = $daysLate * (int) $issue->fine_per_day;
        }

        return view('tenant.sms.admin.library.fine.collect', [
            'getRecord' => $issue,
            'liveFine'  => $liveFine,
            'daysLate'  => $daysLate,
        ]);
    }

    public function fineCollectSubmit($id, Request $request)
    {
        $request->validate([
            'fine_payment_method' => 'required|in:cash,bank,online',
            'fine_paid_at'        => 'required|date',
            'office_account_id'   => 'nullable|exists:office_accounts,id',
        ]);

        $issue = BookIssue::findOrFail($id);
        if ($issue->fine_status === 'paid')
            return back()->with('error', 'This fine is already paid.');

        $fineAmount = (float) $issue->fine_amount;
        if ($issue->status === 'overdue') {
            $fineAmount = $this->daysLate($this->ds($issue->due_date), now()->toDateString())
                          * (int) $issue->fine_per_day;
        }

        DB::transaction(function () use ($id, $issue, $fineAmount, $request) {
            DB::table('book_issues')->where('id', $id)->update([
                'fine_amount'         => $fineAmount,
                'fine_status'         => 'paid',
                'fine_payment_method' => $request->fine_payment_method,
                'fine_paid_at'        => $request->fine_paid_at,
                'fine_collected_by'   => Auth::id(),
                'fine_note'           => $request->fine_note,
                'updated_at'          => now(),
            ]);

            // Post to accounting ledger
            $account = $request->office_account_id
                ? OfficeAccount::find($request->office_account_id)
                : OfficeAccount::first();

            if ($account && $fineAmount > 0) {
                $newBalance = (float) $account->current_balance + $fineAmount;

                OfficeTransaction::create([
                    'tenant_id'         => tenant('id'),
                    'office_account_id' => $account->id,
                    'type'              => 'deposit',
                    'amount'            => $fineAmount,
                    'credit'            => $fineAmount,
                    'debit'             => 0,
                    'balance_after'     => $newBalance,
                    'ref_no'            => null,
                    'pay_via'           => $request->fine_payment_method,
                    'description'       => 'Library fine – ' . ($issue->student->name ?? 'Member') . ' – ' . $request->fine_paid_at,
                    'transaction_date'  => $request->fine_paid_at,
                    'created_by'        => Auth::id(),
                ]);

                $account->update(['current_balance' => $newBalance]);
            }
        });

        return redirect(url('admin/library/fine/list?tab=paid'))
            ->with('success', 'Fine of Rs.'.number_format($fineAmount, 2).' collected and posted to ledger.');
    }

    public function fineWaive($id, Request $request)
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $issue = BookIssue::findOrFail($id);
        if ($issue->fine_status === 'paid')
            return back()->with('error', 'Fine is already paid — cannot waive.');

        FinanceApprovalRequest::create([
            'request_type' => 'library_fine_waiver',
            'source_type' => BookIssue::class,
            'source_id' => $issue->id,
            'title' => 'Library fine waiver',
            'amount' => (float) $issue->fine_amount,
            'requested_by' => Auth::id(),
            'metadata' => ['reason' => trim($validated['reason'])],
        ]);

        return redirect(url('admin/library/fine/list?tab=unpaid'))
            ->with('success', 'Fine waiver sent to Finance for approval.');
    }

    public function fineReport(Request $request)
    {
        $dateFrom = $request->get('date_from', now()->startOfMonth()->toDateString());
        $dateTo   = $request->get('date_to',   now()->toDateString());

        $tid  = tenant('id');
        // BUG 3 FIX + BUG 13 FIX: include overdue (still-out) fines, not just returned
        $base = DB::table('book_issues')
            ->join('books as b', 'b.id', '=', 'book_issues.book_id')
            ->join('users as m', 'm.id', '=', 'book_issues.member_id')
            ->where('book_issues.tenant_id', $tid)   // tenant scope
            ->where('book_issues.is_delete', 0)
            ->where(function ($q) use ($dateFrom, $dateTo) {
                $q->where(function ($r) use ($dateFrom, $dateTo) {
                    // Returned books in date range
                    $r->where('book_issues.status', 'returned')
                      ->whereRaw('DATE(book_issues.return_date) BETWEEN ? AND ?', [$dateFrom, $dateTo]);
                })->orWhere(function ($r) use ($dateTo) {
                    // Overdue books due before report end date (accruing fines)
                    $r->where('book_issues.status', 'overdue')
                      ->whereRaw('DATE(book_issues.due_date) <= ?', [$dateTo]);
                });
            });

        $fineBase = (clone $base)->where('book_issues.fine_amount', '>', 0);

        $byMethod = (clone $fineBase)
            ->where('book_issues.fine_status', 'paid')
            ->select('book_issues.fine_payment_method', DB::raw('COUNT(*) as cnt'), DB::raw('SUM(book_issues.fine_amount) as total'))
            ->groupBy('book_issues.fine_payment_method')
            ->get();

        $topMembers = (clone $fineBase)
            ->select(
                'm.name as member_name', 'm.last_name as member_last_name', 'm.user_type as member_type',
                DB::raw('COUNT(*) as fine_count'),
                DB::raw('SUM(book_issues.fine_amount) as total_fine'),
                DB::raw('SUM(CASE WHEN book_issues.fine_status="paid" THEN book_issues.fine_amount ELSE 0 END) as paid_fine'),
                DB::raw('SUM(CASE WHEN book_issues.fine_status="unpaid" THEN book_issues.fine_amount ELSE 0 END) as unpaid_fine')
            )
            ->groupBy('book_issues.member_id', 'm.name', 'm.last_name', 'm.user_type')
            ->orderByDesc('total_fine')->limit(10)->get();

        $transactions = (clone $base)
            ->select([
                'book_issues.id', 'book_issues.fine_amount', 'book_issues.fine_status',
                'book_issues.fine_payment_method', 'book_issues.fine_paid_at',
                'book_issues.due_date', 'book_issues.return_date',
                'book_issues.book_condition', 'book_issues.damage_charge',
                'b.title as book_title',
                'm.name as member_name', 'm.last_name as member_last_name', 'm.user_type as member_type',
            ])
            ->orderByDesc('book_issues.return_date')->paginate(20);

        return view('tenant.sms.admin.library.fine.report', [
            'dateFrom'     => $dateFrom,
            'dateTo'       => $dateTo,
            'transactions' => $transactions,
            'report' => [
                'total'        => (clone $fineBase)->count(),
                'totalReturns' => (clone $base)->count(),
                'collected'    => (float)(clone $fineBase)->where('book_issues.fine_status', 'paid')->sum('book_issues.fine_amount'),
                'unpaid'       => (float)(clone $fineBase)->where('book_issues.fine_status', 'unpaid')->sum('book_issues.fine_amount'),
                'waived'       => (float)(clone $fineBase)->where('book_issues.fine_status', 'waived')->sum('book_issues.fine_amount'),
                'damageTotal'  => (float)(clone $base)->where('book_issues.damage_charge', '>', 0)->sum('book_issues.damage_charge'),
                'byMethod'     => $byMethod,
                'topMembers'   => $topMembers,
            ],
        ]);
    }
}
