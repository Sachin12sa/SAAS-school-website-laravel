<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-time cleanup: pull legacy contact-form submissions out of
 * school_registrations (where they were stored as fake demo requests with a
 * "contact-XXXX" subdomain) into the proper contact_messages inbox.
 *
 * Idempotent: skips any registration whose email+created_at already exists in
 * contact_messages, so re-running never duplicates. The old registration rows
 * are deleted only after their message is safely copied across.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('school_registrations') || ! Schema::hasTable('contact_messages')) {
            return;
        }

        $legacy = DB::table('school_registrations')
            ->where('subdomain', 'like', 'contact-%')
            ->get();

        foreach ($legacy as $row) {
            // The old contact() prefixed the message with this label in notes.
            $message = (string) ($row->notes ?? '');
            $message = preg_replace('/^Contact page inquiry:\s*/u', '', $message);
            $message = trim($message) !== '' ? trim($message) : 'No message provided.';

            $exists = DB::table('contact_messages')
                ->where('email', $row->admin_email)
                ->where('created_at', $row->created_at)
                ->exists();

            if (! $exists) {
                DB::table('contact_messages')->insert([
                    'name' => $row->admin_name ?: 'Unknown',
                    'email' => $row->admin_email,
                    'phone' => $row->admin_phone,
                    'school_name' => ($row->school_name && $row->school_name !== 'Contact inquiry') ? $row->school_name : null,
                    'subject' => null,
                    'message' => $message,
                    'is_read' => false,
                    'read_at' => null,
                    'ip' => null,
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at ?? $row->created_at,
                ]);
            }

            DB::table('school_registrations')->where('id', $row->id)->delete();
        }
    }

    public function down(): void
    {
        // Legacy rows are intentionally not restored — the data now lives in
        // contact_messages, which is the correct home for it.
    }
};
