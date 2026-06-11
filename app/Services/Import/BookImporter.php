<?php

namespace App\Services\Import;

use App\Models\Book;
use App\Models\ImportBatch;
use Illuminate\Support\Facades\Auth;

class BookImporter extends BaseImporter
{
    private ?array $usedIsbns = null;
    private ?array $usedAccessions = null;

    public function type(): string
    {
        return 'books';
    }

    public function label(): string
    {
        return 'Library Books';
    }

    public function icon(): string
    {
        return 'bi-book';
    }

    public function requiredFields(): array
    {
        return ['title'];
    }

    public function systemFields(): array
    {
        return [
            'skip'             => '— Skip / ignore this column —',
            'title'            => 'Book title (required)',
            'author'           => 'Author name',
            'isbn'             => 'ISBN number',
            'accession_number' => 'Accession / catalogue number',
            'publisher'        => 'Publisher',
            'edition'          => 'Edition (e.g. 3rd)',
            'publish_year'     => 'Year published',
            'price'            => 'Price (NPR)',
            'pages'            => 'Number of pages',
            'category'         => 'Category (e.g. Fiction, Science)',
            'language'         => 'Language',
            'rack_number'      => 'Rack / shelf number',
            'quantity'         => 'Number of copies (default 1)',
            'fine_per_day'     => 'Late fine per day (NPR)',
        ];
    }

    public function fieldAliases(): array
    {
        return [
            'title'            => ['title', 'book_title', 'book_name', 'name'],
            'author'           => ['author', 'writer', 'author_name'],
            'isbn'             => ['isbn', 'isbn_no', 'isbn_number'],
            'accession_number' => ['accession_number', 'accession', 'acc_no', 'catalogue_number'],
            'publisher'        => ['publisher', 'publication', 'press'],
            'edition'          => ['edition', 'ed'],
            'publish_year'     => ['publish_year', 'year', 'published_year', 'publication_year'],
            'price'            => ['price', 'cost', 'amount', 'rate'],
            'pages'            => ['pages', 'page_count', 'no_of_pages'],
            'category'         => ['category', 'genre', 'subject', 'type'],
            'language'         => ['language', 'lang', 'bhasa'],
            'rack_number'      => ['rack_number', 'rack', 'shelf', 'shelf_number', 'location'],
            'quantity'         => ['quantity', 'copies', 'qty', 'no_of_copies', 'stock'],
            'fine_per_day'     => ['fine_per_day', 'fine', 'late_fine', 'penalty'],
        ];
    }

    public function detectionKeywords(): array
    {
        return ['isbn', 'author', 'publisher', 'accession', 'title', 'edition', 'rack'];
    }

    public function templateColumns(): array
    {
        return ['title', 'author', 'isbn', 'publisher', 'publish_year',
            'price', 'pages', 'category', 'language', 'rack_number', 'quantity', 'fine_per_day'];
    }

    public function sampleRows(): array
    {
        return [
            ['Muna Madan',                      'Laxmi Prasad Devkota', '9789937241001', 'Sajha Prakashan',      '1936', '250',  '64',  'Poetry',          'Nepali',  'A-1', '5', '5'],
            ['Palpasa Cafe',                    'Narayan Wagle',        '9789937241002', 'Nepalaya',             '2005', '450',  '256', 'Fiction',         'Nepali',  'A-2', '3', '5'],
            ['Seto Dharti',                     'Amar Neupane',         '9789937241003', 'FinePrint',            '2012', '495',  '352', 'Fiction',         'Nepali',  'A-2', '2', '5'],
            ['Karnali Blues',                   'Buddhisagar',          '9789937241004', 'FinePrint',            '2010', '480',  '380', 'Fiction',         'Nepali',  'A-3', '3', '5'],
            ['Summit Mathematics Grade 10',     'D.R. Simkhada',        '9789937241005', 'Vidyarthi Pustak',     '2022', '650',  '420', 'Mathematics',     'English', 'B-1', '10', '5'],
            ['Principles of Physics XI',        'S.K. Gautam',          '9789937241006', 'Asmita Publication',   '2021', '850',  '560', 'Science',         'English', 'B-2', '8', '5'],
            ['Modern Chemistry XII',            'R.P. Adhikari',        '9789937241007', 'Heritage Publishers',  '2021', '825',  '540', 'Science',         'English', 'B-2', '8', '5'],
            ['English Grammar in Use',          'Raymond Murphy',       '9780521189064', 'Cambridge UP',         '2019', '1200', '380', 'Language',        'English', 'C-1', '6', '10'],
            ['Harry Potter and the Philosopher\'s Stone', 'J.K. Rowling', '9780747532699', 'Bloomsbury',         '1997', '950',  '223', 'Fiction',         'English', 'C-2', '4', '10'],
            ['The Alchemist',                   'Paulo Coelho',         '9780062315007', 'HarperOne',            '1988', '750',  '208', 'Fiction',         'English', 'C-2', '3', '10'],
            ['Atlas of Nepal',                  'Survey Department',    '9789937241008', 'Government of Nepal',  '2018', '1500', '120', 'Reference',       'English', 'D-1', '2', '20'],
            ['Nepali Brihat Shabdakosh',        'Nepal Pragya Pratisthan', '9789937241009', 'Pragya Pratisthan', '2075', '2200', '1340', 'Reference',      'Nepali',  'D-1', '2', '20'],
        ];
    }

    public function importRow(array $data, ImportBatch $batch): ?string
    {
        $tenantId = $batch->tenant_id;
        $title = trim($data['title'] ?? '');

        if ($title === '') {
            return 'Missing title';
        }

        $this->loadCaches($tenantId);

        $isbn = trim($data['isbn'] ?? '') ?: null;
        if ($isbn && isset($this->usedIsbns[$isbn])) {
            return "Duplicate ISBN: {$isbn} ({$title})";
        }

        $accession = trim($data['accession_number'] ?? '') ?: null;
        if ($accession && isset($this->usedAccessions[$accession])) {
            return "Duplicate accession number: {$accession} ({$title})";
        }

        $quantity = max(1, (int) ($data['quantity'] ?? 1));

        $book = Book::create([
            'tenant_id'        => $tenantId,
            'title'            => $title,
            'author'           => trim($data['author'] ?? '') ?: null,
            'isbn'             => $isbn,
            'accession_number' => $accession,
            'publisher'        => trim($data['publisher'] ?? '') ?: null,
            'edition'          => trim($data['edition'] ?? '') ?: null,
            'publish_year'     => (int) ($data['publish_year'] ?? 0) ?: null,
            'price'            => (int) ($data['price'] ?? 0) ?: null,
            'pages'            => (int) ($data['pages'] ?? 0) ?: null,
            'category'         => trim($data['category'] ?? '') ?: null,
            'language'         => trim($data['language'] ?? '') ?: null,
            'rack_number'      => trim($data['rack_number'] ?? '') ?: null,
            'book_condition'   => 'new',
            'can_issue'        => 1,
            'quantity'         => $quantity,
            'available'        => $quantity,
            'fine_per_day'     => (int) ($data['fine_per_day'] ?? 0),
            'status'           => 1,
            'is_delete'        => 0,
            'created_by'       => Auth::id(),
        ]);

        $this->createdIds[] = $book->id;
        if ($isbn) {
            $this->usedIsbns[$isbn] = true;
        }
        if ($accession) {
            $this->usedAccessions[$accession] = true;
        }

        return null;
    }

    public function rollback(ImportBatch $batch): int
    {
        return Book::withoutGlobalScope('tenant')
            ->where('tenant_id', $batch->tenant_id)
            ->whereIn('id', $batch->created_ids ?? [])
            ->delete();
    }

    // ── Internals ────────────────────────────────────────────────────────

    private function loadCaches(string $tenantId): void
    {
        if ($this->usedIsbns !== null) {
            return;
        }

        $this->usedIsbns = Book::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)->whereNotNull('isbn')
            ->pluck('isbn')->mapWithKeys(fn ($i) => [$i => true])->toArray();

        $this->usedAccessions = Book::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)->whereNotNull('accession_number')
            ->pluck('accession_number')->mapWithKeys(fn ($a) => [$a => true])->toArray();
    }
}
