<?php

namespace App\Services\AI\Tools;

use App\Models\NoticeBoardModel;
use App\Models\User;

/**
 * WRITE tool: post a notice to the school notice board. isWrite() = true, so the
 * agent never executes it directly — it files an AiActionDraft for an admin to
 * approve, and only then does execute() run (through the audited registry).
 */
class PostNoticeTool implements AiTool
{
    public function name(): string
    {
        return 'post_notice';
    }

    public function description(): string
    {
        return 'Post a notice to the school notice board (title + message). Requires admin approval before it is published.';
    }

    public function parameters(): array
    {
        return [
            'type'       => 'object',
            'properties' => [
                'title'   => ['type' => 'string', 'description' => 'Short notice title.'],
                'message' => ['type' => 'string', 'description' => 'The notice body text.'],
            ],
            'required' => ['title', 'message'],
        ];
    }

    public function isWrite(): bool
    {
        return true;
    }

    public function authorize(User $user, array $args): bool
    {
        // Only School Admins may post notices (and only they can approve drafts).
        return (int) $user->user_type === 1;
    }

    public function execute(User $user, array $args): array
    {
        $title   = trim((string) ($args['title'] ?? ''));
        $message = trim((string) ($args['message'] ?? ''));

        if ($title === '' || $message === '') {
            throw new \InvalidArgumentException('A notice needs both a title and a message.');
        }

        // tenant_id is set by HasTenantScope on create.
        $notice = NoticeBoardModel::create([
            'title'        => $title,
            'message'      => $message,
            'notice_date'  => now()->toDateString(),
            'publish_date' => now()->toDateString(),
            'is_delete'    => 0,
            'created_by'   => $user->id,
        ]);

        return ['notice_id' => $notice->id, 'title' => $title, 'posted' => true];
    }
}
