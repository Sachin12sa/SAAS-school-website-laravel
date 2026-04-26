<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    use HasTenantScope;

    protected $table = 'books';

    protected $fillable = [
        'tenant_id', 'title', 'author', 'isbn', 'accession_number',
        'publisher', 'published_location', 'edition', 'publish_year',
        'price', 'pages', 'category', 'language', 'series', 'country',
        'rack_number', 'book_condition', 'can_issue',
        'quantity', 'available', 'fine_per_day',
        'description', 'cover_image', 'status', 'created_by', 'is_delete',
    ];

    // ── Relationships ────────────────────────────────────────────────
    public function issues()
    {
        return $this->hasMany(BookIssue::class, 'book_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Queries ──────────────────────────────────────────────────────
    public static function getRecord(array $filters = [])
    {
        $query = self::where('is_delete', 0);

        if (! empty($filters['title'])) {
            $query->where('title', 'like', '%'.$filters['title'].'%');
        }
        if (! empty($filters['author'])) {
            $query->where('author', 'like', '%'.$filters['author'].'%');
        }
        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }
        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        return $query->orderBy('title')->paginate(15);
    }

    public static function getAvailable()
    {
        return self::where('is_delete', 0)
                   ->where('status', 1)
                   ->where('can_issue', 1)
                   ->where('available', '>', 0)
                   ->orderBy('title')
                   ->get();
    }

    public static function getSingle($id)
    {
        return self::find($id);
    }

    public static function getCategories()
    {
        return self::where('is_delete', 0)
                   ->whereNotNull('category')
                   ->where('category', '!=', '')
                   ->distinct()
                   ->pluck('category')
                   ->sort()
                   ->values();
    }

    public static function getSummary(): array
    {
        $totalCopies = (int) self::where('is_delete', 0)->sum('quantity');
        $booksOut    = (int) BookIssue::whereIn('status', ['issued', 'overdue'])
                                       ->where('is_delete', 0)->count();
        return [
            'total_books'      => self::where('is_delete', 0)->count(),
            'total_copies'     => $totalCopies,
            'available_copies' => $totalCopies - $booksOut,
            'total_issued'     => BookIssue::where('status', 'issued')->where('is_delete', 0)->count(),
            'overdue'          => BookIssue::where('status', 'overdue')->where('is_delete', 0)->count(),
            // kept for backward compat with old views
            'available_books'  => self::where('is_delete', 0)->where('available', '>', 0)->count(),
        ];
    }

    // ── Accessors ────────────────────────────────────────────────────
    public function getStatusBadgeAttribute(): string
    {
        if ($this->status == 0) {
            return '<span class="badge bg-secondary bg-opacity-10 text-secondary">Inactive</span>';
        }
        if ($this->available == 0) {
            return '<span class="badge bg-danger bg-opacity-10 text-danger">All Issued</span>';
        }
        return '<span class="badge bg-success bg-opacity-10 text-success">'.$this->available.' Available</span>';
    }
}
