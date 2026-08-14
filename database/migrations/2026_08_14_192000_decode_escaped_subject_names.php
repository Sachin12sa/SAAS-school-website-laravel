<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Undo HTML entities stored in subject names.
 *
 * "Language & Literacy" was stored as "Language &amp;amp; Literacy" — escaped
 * on the way into the database, then escaped again by Blade on the way out. It
 * renders as `Language &amp;amp; Literacy` on the marks screen, the routine and
 * every report card.
 *
 * Blade escaping output is correct and stays. The fix is that the stored value
 * should be the plain text a school typed. Decoding repeatedly handles a name
 * that was escaped more than once, which is exactly how this one got here.
 */
return new class extends Migration
{
    public function up(): void
    {
        $rows = DB::table('subjects')
            ->where('name', 'like', '%&%;%')
            ->get(['id', 'name']);

        foreach ($rows as $row) {
            $name = (string) $row->name;

            // Decode until it stops changing: "&amp;amp;" needs two passes.
            for ($i = 0; $i < 5; $i++) {
                $decoded = html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if ($decoded === $name) {
                    break;
                }
                $name = $decoded;
            }

            if ($name !== $row->name) {
                DB::table('subjects')->where('id', $row->id)->update(['name' => $name]);
            }
        }
    }

    public function down(): void
    {
        // Deliberately irreversible: re-escaping would restore the bug.
    }
};
