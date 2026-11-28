<?php

use App\Models\Conversation;
use App\Models\Challenge;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('conversation.{conversationId}', function (User $user, int $conversationId) {
    $conversation = Conversation::find($conversationId);

    return $conversation?->canBeAccessedBy($user) ?? false;
});

Broadcast::channel('challenge.{challengeId}', function (User $user, int $challengeId) {
    $challenge = Challenge::find($challengeId);
    if (! $challenge) return false;

    return $user->hasAnyRole(['admin', 'staff'])
        || (int) $challenge->doctor_id === (int) $user->id
        || $challenge->members()->where('users.id', $user->id)->wherePivotIn('status', ['active', 'muted'])->exists();
});

Broadcast::channel('user.{userId}.orders', function (User $user, int $userId) {
    return (int) $user->id === $userId;
});
