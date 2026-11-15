<?php

namespace App\Notifications\Channels;

use App\Models\TokenPerangkat;
use App\Notifications\Mobile\MobileNotification;
use Illuminate\Support\Arr;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FcmNotification;

final class FcmChannel
{
    public function __construct(private readonly Messaging $messaging) {}

    public function send(object $notifiable, MobileNotification $notification): void
    {
        $tokens = Arr::wrap($notifiable->routeNotificationFor('fcm', $notification));

        if ($tokens === []) {
            return;
        }

        ['title' => $title, 'body' => $body, 'data' => $data] = $notification->toPush();

        $message = CloudMessage::new()
            ->withNotification(FcmNotification::create($title, $body))
            ->withData($data)
            ->withAndroidConfig(['priority' => 'high']);

        $report = $this->messaging->sendMulticast($message, $tokens);

        $dead = [...$report->unknownTokens(), ...$report->invalidTokens()];

        if ($dead !== []) {
            TokenPerangkat::query()->whereIn('token', $dead)->delete();
        }
    }
}