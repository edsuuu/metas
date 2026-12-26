<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * O canal é público: transmite só o id, e cada tela relê o post com as próprias permissões.
 */
final class SocialPostUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public readonly int $postId)
    {
    }

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [new Channel('social-feed')];
    }

    /**
     * @return array{post_id: int}
     */
    public function broadcastWith(): array
    {
        return ['post_id' => $this->postId];
    }
}
