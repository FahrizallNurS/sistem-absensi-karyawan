<?php

namespace App\Livewire\Karyawan\Pengajuan;

use Carbon\Carbon;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.karyawan')]
#[Title('Pengajuan Cuti')]
class Create extends Component
{
    use WithFileUploads;

    #[Url]
    public string $jenis = 'cuti';

    public string $step = 'form';

    public string $kategori_cuti = '';

    public string $tanggal_mulai = '';

    public string $tanggal_selesai = '';

    public string $alasan = '';

    public $lampiran = null;

    public function closeModal(): void
    {
        $this->redirect(route('karyawan.pengajuan.index'), navigate: true);
    }

    public function updatedTanggalMulai(string $value): void
    {
        if ($value === '') {
            $this->tanggal_selesai = '';

            return;
        }

        if ($this->tanggal_selesai !== '' && $this->tanggal_selesai < $value) {
            $this->tanggal_selesai = $value;
        }
    }

    public function hapusLampiran(): void
    {
        $this->lampiran = null;
        $this->resetValidation('lampiran');
    }

    public function getTotalHariProperty(): int
    {
        if (in_array('', [$this->tanggal_mulai, $this->tanggal_selesai], true)) {
            return 0;
        }

        $mulai = Carbon::parse($this->tanggal_mulai)->startOfDay();
        $selesai = Carbon::parse($this->tanggal_selesai)->startOfDay();

        if ($selesai->lt($mulai)) {
            return 0;
        }

        return (int) $mulai->diffInDays($selesai) + 1;
    }

    public function formatTanggalIndo(?string $date): string
    {
        if (! $date) {
            return '-';
        }

        $bulan = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $carbon = Carbon::parse($date);

        return $carbon->day . ' ' . $bulan[$carbon->month] . ' ' . $carbon->year;
    }

    public function formatHariIndo(?string $date): string
    {
        if (! $date) {
            return '';
        }

        $hari = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];

        return $hari[Carbon::parse($date)->dayOfWeek];
    }

    public function submit(): void
    {
        $this->validate([
            'kategori_cuti'   => ['required', 'string', 'max:30'],
            'tanggal_mulai'   => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'alasan'          => ['required', 'string', 'max:200'],
            'lampiran'        => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'kategori_cuti.required'         => 'Jenis cuti wajib diisi.',
            'kategori_cuti.max'              => 'Maksimal 30 karakter.',
            'tanggal_mulai.required'         => 'Tanggal mulai cuti wajib dipilih terlebih dahulu.',
            'tanggal_selesai.required'       => 'Tanggal selesai cuti wajib dipilih.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'alasan.required'                => 'Alasan cuti wajib diisi.',
            'alasan.max'                     => 'Alasan maksimal 200 karakter.',
            'lampiran.mimes'                 => 'Format lampiran harus JPG, PNG, atau PDF.',
            'lampiran.max'                   => 'Ukuran file maksimal 2 MB.',
        ]);

        $this->step = 'confirm';
    }

    public function kembaliKeForm(): void
    {
        $this->step = 'form';
    }

    public function konfirmasiDanKirim(): void
    {
        $this->step = 'success';
    }

    public function render(): View
    {
        return view('livewire.karyawan.pengajuan.create');
    }
}