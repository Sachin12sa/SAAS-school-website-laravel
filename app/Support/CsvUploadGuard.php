<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * Defence-in-depth checks for user-uploaded CSV files, on top of Laravel's
 * mime/size validation. Stops disguised executables, scripts and HTML from
 * being uploaded through the import endpoints (a .csv that is really a PHP
 * shell, an Office macro doc, a binary, etc.).
 */
class CsvUploadGuard
{
    /** Allowed file extensions (case-insensitive). */
    private const ALLOWED_EXTENSIONS = ['csv', 'txt'];

    /** Max data size we'll scan / accept, in bytes (5 MB). */
    private const MAX_BYTES = 5 * 1024 * 1024;

    /** Hard cap on data rows to stop oversized-file denial of service. */
    public const MAX_ROWS = 10000;

    /** Signatures that must never appear in a CSV (scripts / markup / binaries). */
    private const FORBIDDEN_SIGNATURES = [
        '<?php', '<?=', '<script', '<html', '<!doctype', '<%',
        "MZ",            // Windows PE executable
        "\x7fELF",       // Linux ELF executable
        "PK\x03\x04",    // ZIP / xlsx / docx
        "%PDF",          // PDF
        "\xD0\xCF\x11\xE0", // legacy MS Office (xls/doc)
        "#!/",           // shell script shebang
    ];

    /**
     * @return string|null  human-readable rejection reason, or null if safe.
     */
    public static function check(UploadedFile $file): ?string
    {
        if (! $file->isValid()) {
            return 'The file failed to upload. Please try again.';
        }

        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (! in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            return 'Only .csv files are allowed.';
        }

        if ($file->getSize() > self::MAX_BYTES) {
            return 'The file is too large (max 5 MB).';
        }

        $handle = @fopen($file->getRealPath(), 'rb');
        if ($handle === false) {
            return 'The file could not be read.';
        }

        $head = (string) fread($handle, 8192);
        fclose($handle);

        // Null bytes ⇒ binary, never a real CSV.
        if (str_contains($head, "\0")) {
            return 'This does not look like a text/CSV file.';
        }

        $lowerHead = strtolower($head);
        foreach (self::FORBIDDEN_SIGNATURES as $sig) {
            // binary magic bytes are matched case-sensitively at the very start
            if (in_array($sig, ["MZ", "\x7fELF", "PK\x03\x04", "%PDF", "\xD0\xCF\x11\xE0", "#!/"], true)) {
                if (str_starts_with($head, $sig)) {
                    return 'This file appears to be an executable or non-CSV document, not a CSV.';
                }

                continue;
            }

            if (str_contains($lowerHead, $sig)) {
                return 'The file contains script or markup content and was rejected.';
            }
        }

        return null;
    }

    /**
     * Neutralise spreadsheet formula injection: a cell that starts with
     * = + - @ (or tab/CR) is treated as a formula by Excel/Sheets. Prefix it
     * with an apostrophe so it's rendered as plain text on any later export.
     */
    public static function sanitizeCell(?string $value): ?string
    {
        if ($value === null || $value === '' || is_numeric($value)) {
            return $value; // leave plain numbers / +977… phone numbers intact
        }

        if (preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
