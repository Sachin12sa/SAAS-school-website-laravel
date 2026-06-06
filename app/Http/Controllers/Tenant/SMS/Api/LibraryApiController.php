<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookIssue;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LibraryApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/library
     * Books currently issued, overdue, or returned for the authenticated user.
     */
    public function myBooks(Request $request): JsonResponse
    {
        try {
            $user   = $request->user();
            $issues = BookIssue::getMemberBooks($user->id);

            $data = $issues->map(function ($issue) {
                $status = $issue->status ?? 'issued';

                // Auto-compute overdue if not already set
                if ($status === 'issued' && $issue->due_date && Carbon::parse($issue->due_date)->isPast()) {
                    $status = 'overdue';
                }

                return [
                    'id'          => $issue->id,
                    'book_title'  => $issue->book?->title ?? null,
                    'author'      => $issue->book?->author ?? null,
                    'isbn'        => $issue->book?->isbn ?? null,
                    'issue_date'  => $issue->issue_date instanceof Carbon
                        ? $issue->issue_date->format('Y-m-d')
                        : (string) $issue->issue_date,
                    'due_date'    => $issue->due_date instanceof Carbon
                        ? $issue->due_date->format('Y-m-d')
                        : (string) $issue->due_date,
                    'return_date' => $issue->return_date instanceof Carbon
                        ? $issue->return_date->format('Y-m-d')
                        : $issue->return_date,
                    'status'      => $status,
                    'fine_amount' => (float) ($issue->fine_amount ?? 0),
                ];
            });

            return $this->success(['books' => $data, 'total' => $data->count()]);
        } catch (\Throwable $e) {
            return $this->error('Failed to fetch library books: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/v1/library/search?q=
     * Search books by title or author. Returns first 20 results.
     */
    public function search(Request $request): JsonResponse
    {
        try {
            $q = trim((string) $request->input('q', ''));

            if ($q === '') {
                return $this->error('Search query (q) is required.', 422);
            }

            $books = Book::where('is_delete', 0)
                ->where(function ($query) use ($q) {
                    $query->where('title',  'like', '%' . $q . '%')
                          ->orWhere('author', 'like', '%' . $q . '%');
                })
                ->orderBy('title')
                ->limit(20)
                ->get(['id', 'title', 'author', 'isbn', 'available', 'status']);

            $data = $books->map(fn ($book) => [
                'id'               => $book->id,
                'title'            => $book->title,
                'author'           => $book->author,
                'isbn'             => $book->isbn,
                'available_copies' => (int) ($book->available ?? 0),
                'status'           => $book->status ? 'active' : 'inactive',
            ]);

            return $this->success(['query' => $q, 'results' => $data, 'count' => $data->count()]);
        } catch (\Throwable $e) {
            return $this->error('Failed to search books: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/v1/library/catalog
     * Librarian view: all books with availability.
     */
    public function catalog(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! in_array((int) $user->user_type, [1, 2])) {
            return $this->error('Not authorized.', 403);
        }

        try {
            $q     = trim((string) $request->input('q', ''));
            $query = Book::where('is_delete', 0);

            if ($q !== '') {
                $query->where(function ($qb) use ($q) {
                    $qb->where('title',  'like', "%$q%")
                       ->orWhere('author', 'like', "%$q%");
                });
            }

            $books = $query->orderBy('title')->limit(30)->get(['id', 'title', 'author', 'isbn', 'available', 'quantity', 'status', 'can_issue', 'fine_per_day']);

            return $this->success([
                'books' => $books->map(fn ($b) => [
                    'id'               => $b->id,
                    'title'            => $b->title,
                    'author'           => $b->author,
                    'isbn'             => $b->isbn,
                    'available_copies' => (int) ($b->available ?? 0),
                    'total_copies'     => (int) ($b->quantity ?? 0),
                    'can_issue'        => (bool) $b->can_issue,
                    'fine_per_day'     => (int) ($b->fine_per_day ?? 0),
                ]),
            ]);
        } catch (\Throwable $e) {
            return $this->error('Failed to load catalog: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/v1/library/issued
     * Librarian: all currently issued/overdue books.
     */
    public function issued(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! in_array((int) $user->user_type, [1, 2])) {
            return $this->error('Not authorized.', 403);
        }

        try {
            $issues = BookIssue::join('books as b', 'b.id', '=', 'book_issues.book_id')
                ->join('users as m', 'm.id', '=', 'book_issues.member_id')
                ->select(
                    'book_issues.id', 'book_issues.issue_date', 'book_issues.due_date',
                    'book_issues.status', 'book_issues.fine_amount',
                    'b.title as book_title', 'b.author',
                    'm.name as member_name', 'm.admission_number'
                )
                ->whereIn('book_issues.status', ['issued', 'overdue'])
                ->where('book_issues.is_delete', 0)
                ->orderBy('book_issues.due_date')
                ->limit(50)
                ->get();

            return $this->success([
                'issues' => $issues->map(fn ($i) => [
                    'id'               => $i->id,
                    'book_title'       => $i->book_title,
                    'author'           => $i->author,
                    'member_name'      => $i->member_name,
                    'admission_number' => $i->admission_number,
                    'issue_date'       => $i->issue_date,
                    'due_date'         => $i->due_date,
                    'status'           => $i->status,
                    'fine_amount'      => (float) ($i->fine_amount ?? 0),
                ]),
            ]);
        } catch (\Throwable $e) {
            return $this->error('Failed to load issued books: ' . $e->getMessage(), 500);
        }
    }

    /**
     * POST /api/v1/library/issue
     * Issue a book to a member. Librarian or admin only.
     */
    public function issue(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! in_array((int) $user->user_type, [1, 2])) {
            return $this->error('Not authorized.', 403);
        }

        $validated = $request->validate([
            'book_id'   => ['required', 'integer'],
            'member_id' => ['required', 'integer'],
            'due_date'  => ['required', 'date', 'after:today'],
        ]);

        $book = Book::findOrFail($validated['book_id']);

        if ((int) ($book->available ?? 0) <= 0) {
            return $this->error('No copies available for this book.', 422);
        }
        if (! $book->can_issue) {
            return $this->error('This book is not available for issuing.', 422);
        }

        $alreadyIssued = BookIssue::where('book_id', $validated['book_id'])
            ->where('member_id', $validated['member_id'])
            ->whereIn('status', ['issued', 'overdue'])
            ->where('is_delete', 0)
            ->exists();

        if ($alreadyIssued) {
            return $this->error('This member already has this book issued.', 422);
        }

        $issue = BookIssue::create([
            'book_id'      => $validated['book_id'],
            'member_id'    => $validated['member_id'],
            'issue_date'   => now()->toDateString(),
            'due_date'     => $validated['due_date'],
            'fine_per_day' => (int) ($book->fine_per_day ?? 0),
            'status'       => 'issued',
            'created_by'   => $user->id,
            'is_delete'    => 0,
        ]);

        $book->decrement('available');

        return $this->success([
            'message'    => 'Book issued successfully.',
            'issue_id'   => $issue->id,
            'book_title' => $book->title,
            'due_date'   => $validated['due_date'],
        ]);
    }

    /**
     * POST /api/v1/library/return/{id}
     * Return a book. Librarian or admin only.
     */
    public function returnBook(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (! in_array((int) $user->user_type, [1, 2])) {
            return $this->error('Not authorized.', 403);
        }

        $issue = BookIssue::findOrFail($id);

        if ($issue->status === 'returned') {
            return $this->error('This book has already been returned.', 422);
        }

        $today = now()->toDateString();

        // Calculate accrued fine
        $fineAmount = 0;
        if ($issue->status === 'overdue' && (int) ($issue->fine_per_day ?? 0) > 0) {
            $days       = (int) Carbon::parse($issue->due_date)->diffInDays(now(), false);
            $fineAmount = max(0, $days) * (int) $issue->fine_per_day;
        }

        $issue->update([
            'status'      => 'returned',
            'return_date' => $today,
            'fine_amount' => $fineAmount,
            'fine_status' => $fineAmount > 0 ? 'unpaid' : 'none',   // BUG 7 FIX: 'na' is invalid
            'returned_by' => $user->id,
        ]);

        // Restore available copy
        if ($issue->book) {
            $issue->book->increment('available');
        }

        return $this->success([
            'message'     => 'Book returned successfully.',
            'fine_amount' => (float) $fineAmount,
            'return_date' => $today,
        ]);
    }
}
