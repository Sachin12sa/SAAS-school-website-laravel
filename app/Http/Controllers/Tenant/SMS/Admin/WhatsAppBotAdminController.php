<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\WhatsappSession;
use App\Services\WhatsApp\WhatsAppBotService;
use Illuminate\Http\Request;

/**
 * WhatsApp Bot — Admin panel for viewing and managing conversation history.
 *
 * Routes:
 *   GET    admin/whatsapp-bot              → index()        — session list
 *   GET    admin/whatsapp-bot/{session}    → show()         — conversation view
 *   POST   admin/whatsapp-bot/{session}/clear → clearHistory() — wipe history
 *   DELETE admin/whatsapp-bot/{session}    → destroy()      — delete session
 */
class WhatsAppBotAdminController extends Controller
{
    /**
     * List all WhatsApp sessions for this school, newest first.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $sessions = WhatsappSession::with('parent')
            ->when($search, function ($q) use ($search) {
                $q->where('phone_number', 'like', "%{$search}%")
                  ->orWhereHas('parent', fn($p) => $p->where('name', 'like', "%{$search}%"));
            })
            ->orderByDesc('last_message_at')
            ->paginate(25)
            ->withQueryString();

        // Summary stats
        $totalSessions  = WhatsappSession::count();
        $activeSessions = WhatsappSession::where('last_message_at', '>=', now()->subMinutes(30))->count();
        $linkedSessions = WhatsappSession::whereNotNull('parent_id')->count();

        $botEnabled = (bool) SiteSetting::get('whatsapp_phone_number_id');

        return view('tenant.sms.admin.whatsapp-bot.index', compact(
            'sessions', 'search', 'totalSessions', 'activeSessions', 'linkedSessions', 'botEnabled'
        ));
    }

    /**
     * Show the full conversation for a single session (WhatsApp chat view).
     */
    public function show(WhatsappSession $session)
    {
        $session->load('parent');

        return view('tenant.sms.admin.whatsapp-bot.show', compact('session'));
    }

    /**
     * Admin sends a manual reply to the parent via WhatsApp.
     * Pauses the bot for 2 hours so it doesn't interrupt the human conversation.
     */
    public function reply(Request $request, WhatsappSession $session)
    {
        $request->validate([
            'message' => 'required|string|max:4096',
        ]);

        $message       = trim($request->input('message'));
        $accessToken   = SiteSetting::get('whatsapp_access_token', '');
        $phoneNumberId = SiteSetting::get('whatsapp_phone_number_id', '');

        if (! $accessToken || ! $phoneNumberId) {
            return back()->with('error', 'WhatsApp is not connected. Go to Settings → WhatsApp Integration.');
        }

        // Send via Meta API
        $sent = WhatsAppBotService::sendMessage(
            to:            $session->phone_number,
            message:       $message,
            accessToken:   $accessToken,
            phoneNumberId: $phoneNumberId,
        );

        if (! $sent) {
            return back()->with('error', 'Failed to send the message via WhatsApp. Please try again.');
        }

        // Save to history as 'assistant' role + 'sender' = 'admin' so the UI can distinguish
        $history   = $session->history ?? [];
        $history[] = [
            'role'    => 'assistant',
            'content' => $message,
            'sender'  => 'admin',
            'ts'      => now()->toIso8601String(),
        ];

        // Trim history to max turns
        $maxTurns = 16;
        if (count($history) > $maxTurns * 2) {
            $history = array_slice($history, -($maxTurns * 2));
        }

        $session->history         = $history;
        $session->last_message_at = now();
        $session->bot_paused_until = now()->addHours(2);
        $session->save();

        return back()->with('success', 'Message sent! Bot is paused for 2 hours so you can continue this conversation.');
    }

    /**
     * Clear the conversation history for a session (keeps the session row).
     */
    public function clearHistory(WhatsappSession $session)
    {
        $session->update(['history' => []]);

        return back()->with('success', 'Conversation history cleared.');
    }

    /**
     * Delete the session entirely.
     */
    public function destroy(WhatsappSession $session)
    {
        $session->delete();

        return redirect()
            ->route('admin.whatsapp-bot.index')
            ->with('success', 'Session deleted.');
    }
}
