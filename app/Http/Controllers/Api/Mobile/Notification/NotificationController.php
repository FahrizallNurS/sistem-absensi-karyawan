<?php

namespace App\Http\Controllers\Api\Mobile\Notification;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Mobile\Notification\ListNotificationsRequest;
use App\Http\Resources\Api\Mobile\Notification\NotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class NotificationController extends Controller
{
    public function index(ListNotificationsRequest $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $notifications = ($request->boolean('unread')
            ? $user->unreadNotifications()
            : $user->notifications())
            ->when(
                $request->validated('kategori'),
                fn ($query, string $kategori) => $query->where('data->kategori', $kategori),
            )
            ->orderByDesc('id') // pembeda urutan agar cursor pagination stabil
            ->cursorPaginate((int) $request->validated('per_page', 20));

        return NotificationResource::collection($notifications)->additional([
            'success' => true,
            'message' => 'Data notifikasi berhasil diambil.',
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => ['unread_count' => $request->user()->unreadNotifications()->count()],
        ]);
    }

    public function read(Request $request, string $id): JsonResponse
    {
        $request->user()->notifications()->whereKey($id)->firstOrFail()->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi ditandai sudah dibaca.',
        ]);
    }

    public function readAll(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi ditandai sudah dibaca.',
        ]);
    }
}