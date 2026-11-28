<?php

namespace App\Events;

use App\Models\ChallengeMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class ChallengeMessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public ChallengeMessage $message)
    {
        $this->message->loadMissing('sender:id,name');
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('challenge.'.$this->message->challenge_id);
    }

    public function broadcastAs(): string
    {
        return 'challenge.message.sent';
    }

    public function broadcastWith(): array
    {
        return ['message' => [
            'id' => $this->message->id,
            'body' => $this->message->body,
            'attachment_url' => $this->message->attachment_path ? Storage::disk('public')->url($this->message->attachment_path) : null,
            'attachment_type' => $this->message->attachment_type,
            'is_pinned' => $this->message->is_pinned,
            'sender' => $this->message->sender,
            'created_at' => $this->message->created_at?->toISOString(),
        ]];
    }
}
