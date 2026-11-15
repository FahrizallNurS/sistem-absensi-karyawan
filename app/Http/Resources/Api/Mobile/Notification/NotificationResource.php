<?php

namespace App\Http\Resources\Api\Mobile\Notification;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Arr;

/** @mixin DatabaseNotification */
final class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = $this->data;

        return [
            'id' => $this->id,
            'kategori' => $data['kategori'],
            'tipe' => $data['tipe'],
            'judul' => $data['judul'],
            'pesan' => $data['pesan'],
            'referensi' => Arr::except($data, ['kategori', 'tipe', 'judul', 'pesan']),
            'dibaca' => $this->read_at !== null,
            'dibaca_pada' => $this->read_at?->toIso8601String(),
            'dibuat_pada' => $this->created_at->toIso8601String(),
        ];
    }
}