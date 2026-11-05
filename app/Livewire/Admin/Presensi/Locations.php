<?php

namespace App\Livewire\Admin\Presensi;

use App\Models\LokasiKantor;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin', [
    'title' => 'Lokasi Kantor | Presensi Pintar',
])]
class Locations extends Component
{
    private const string ACTION_ACTIVATE = 'activate';

    private const string ACTION_DELETE = 'delete';

    // Dialog konfirmasi dipakai bersama oleh aktivasi dan hapus.
    #[Locked]
    public ?int $pendingId = null;

    #[Locked]
    public ?string $pendingAction = null;

    public ?string $notice = null;

    // 'success' atau 'error'; menentukan warna notifikasi.
    public string $noticeTone = 'success';

    public function requestActivation(int $id): void
    {
        $this->openDialog(self::ACTION_ACTIVATE, $id);
    }

    public function requestDeletion(int $id): void
    {
        $this->openDialog(self::ACTION_DELETE, $id);
    }

    public function cancelAction(): void
    {
        $this->pendingId = null;
        $this->pendingAction = null;
    }

    public function confirmAction(): void
    {
        if ($this->pendingId === null || $this->pendingAction === null) {
            $this->cancelAction();

            return;
        }

        $location = LokasiKantor::query()->find($this->pendingId);

        if ($location === null) {
            $this->cancelAction();
            $this->notify(
                'Lokasi tidak ditemukan. Mungkin sudah dihapus.',
                'error'
            );

            return;
        }

        match ($this->pendingAction) {
            self::ACTION_ACTIVATE => $this->activate($location),
            self::ACTION_DELETE => $this->delete($location),
            default => null,
        };

        $this->cancelAction();
    }

    private function openDialog(string $action, int $id): void
    {
        $location = LokasiKantor::query()->findOrFail($id);

        $this->notice = null;
        $this->pendingId = $location->getKey();
        $this->pendingAction = $action;
    }

    private function activate(LokasiKantor $location): void
    {
        $location->activate();

        $this->notify("Lokasi aktif kini {$location->nama_kantor}.");
    }

    private function delete(LokasiKantor $location): void
    {
        // Dicek ulang di server; tombol di UI hanya pencegahan awal.
        if (! $location->isDeletable()) {
            $this->notify(
                'Lokasi yang sedang aktif tidak dapat dihapus. '
                .'Aktifkan lokasi lain terlebih dahulu.',
                'error'
            );

            return;
        }

        $location->delete();

        $this->notify("Lokasi {$location->nama_kantor} berhasil dihapus.");
    }

    private function notify(string $message, string $tone = 'success'): void
    {
        $this->notice = $message;
        $this->noticeTone = $tone;
    }

    public function render(): View
    {
        $locations = LokasiKantor::query()->orderBy('id')->get();

        $pending = $this->pendingId === null
            ? null
            : $locations->firstWhere('id', $this->pendingId);

        return view('livewire.admin.presensi.locations', [
            'locations' => $locations,
            'activeLocation' => $locations->firstWhere('is_active', true),
            'activationTarget' => $this->pendingAction === self::ACTION_ACTIVATE
                ? $pending
                : null,
            'deletionTarget' => $this->pendingAction === self::ACTION_DELETE
                ? $pending
                : null,
        ]);
    }
}
