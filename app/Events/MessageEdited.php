<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageEdited implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $id;
    public $newMessage;

    public function __construct($id, $newMessage)
    {
        $this->id = $id;
        $this->newMessage = $newMessage;
    }

    public function broadcastOn()
    {
        return new Channel('public-chat');
    }

    public function broadcastAs()
    {
        return 'chat.edited';
    }
}
