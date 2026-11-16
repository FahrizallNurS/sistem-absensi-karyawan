<?php

namespace App\Notifications\Mobile;

use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Notification;

abstract class MobileNotification extends Notification implements ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 3;

    /** @return array<int, int> */
    public function backoff(): array
    {
        return [10, 60];
    }

    abstract protected function title(): string;

    abstract protected function body(): string;

    /** @return array<string, string|int> */
    abstract protected function data(): array;

    public function via(object $notifiable): array
    {
        return ['database', FcmChannel::class];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'judul' => $this->title(),
            'pesan' => $this->body(),
            ...$this->data(),
        ];
    }

    /** @return array{title: string, body: string, data: array<string, string>} */
    public function toPush(): array
    {
        return [
            'title' => $this->title(),
            'body' => $this->body(),
            // FCM hanya menerima nilai string pada data.
            'data' => array_map('strval', [
                ...$this->data(),
                'notification_id' => $this->id,
            ]),
        ];
    }
}