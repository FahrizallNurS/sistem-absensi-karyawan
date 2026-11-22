<?php

namespace App\Livewire\Karyawan\Pengajuan\Cuti;

use Carbon\Carbon;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class FormModal extends Component
{
    use WithFileUploads;

    public bool $open = false;

    /**
     * Tahapan tampilan modal: 'form' | 'confirm' | 'success'
     */
    public string $step = 'form';

    public string $kategori_cuti = '';

    public string $tanggal_mulai = '';

    public string $tanggal_selesai = '';

    public string $alasan = '';

    public $lampiran = null;

    #[On('open-cuti-modal')]
    public function openModal(): void
    {
        $this->resetValidation();

        if ($this->step === 'success') {$this->reset(['kategori_cuti', 'tanggal_mulai', 'tanggal_selesai', 'alasan', 'lampiran']);
        }

        $this->step = 'form';$this->open = true;
    }

    public function closeModal(): void
    {
        $this->open = false;

        if ($this->step === 'success') {
            $this->reset(['kategori_cuti', 'tanggal_mulai', 'tanggal_selesai', 'alasan', 'lampiran']);$this->step = 'form';
        }
    }

    public function updatedTanggalMulai(string $value): void
    {
        if ($value === '') {$this->tanggal_selesai = '';

            return;
        }

        if ($this->tanggal_selesai !== '' && $this->tanggal_selesai <$value) {
            $this->tanggal_selesai =$value;
        }
    }

    public function hapusLampiran(): void
    {
        $this->lampiran = null;
        $this->resetValidation('lampiran');
    }

    public function getTotalHariProperty(): int
    {
        if (in_array('', [$this->tanggal_mulai,$this->tanggal_selesai], true)) {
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

        return $carbon->day . ' ' .$bulan[$carbon->month] . ' ' .$carbon->year;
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

    /**
     * Validasi form lalu lanjut ke halaman Konfirmasi Pengajuan Cuti
     */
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

    /**
     * Kembali ke formulir untuk mengedit isian
     */
    public function kembaliKeForm(): void
    {
        $this->step = 'form';
    }

    /**
     * Simulasi kirim data dummy ke Admin
     */
    public function konfirmasiDanKirim(): void
    {
        $this->dispatch('cuti-dummy-submitted', [
            'jenis'           => 'Cuti',
            'kategori'        => $this->kategori_cuti,
            'tanggal_mulai'   => $this->formatTanggalIndo($this->tanggal_mulai),
            'tanggal_selesai' => $this->formatTanggalIndo($this->tanggal_selesai),
            'total_hari'      => $this->totalHari,
            'alasan'          => $this->alasan,
            'lampiran'        => $this->lampiran?->getClientOriginalName(),
            'status'          => 'Menunggu',
        ]);

        $this->step = 'success';
    }
    public function render(): View
    {
        return view('livewire.karyawan.pengajuan.cuti.form-modal');
    }
}