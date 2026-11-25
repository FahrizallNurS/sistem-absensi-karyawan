<?php

namespace App\Livewire\Karyawan\Pengajuan\Izin;

use App\Actions\Submissions\Mobile\StoreIzinSubmission;
use App\Exceptions\Mobile\MobileSubmissionException;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class FormModal extends Component
{
    use WithFileUploads;

    #[Locked]
    public bool $open = false;

    #[Locked]
    public string $step = 'form';

    #[Locked]
    public string $uuidPengajuan = '';

    public string $jenisIzin = '';

    public string $tanggalMulai = '';

    public string $tanggalSelesai = '';

    public string $alasan = '';

    public ?TemporaryUploadedFile $lampiran = null;

    public ?string $successMessage = null;

    public function mount(): void
    {
        $this->uuidPengajuan = (string) Str::uuid();
    }

    #[On('open-izin-modal')]
    public function openModal(): void
    {
        $this->resetValidation();

        if ($this->step === 'success') {
            $this->resetForm();
        }

        $this->step = 'form';
        $this->open = true;
    }

    public function closeModal(): void
    {
        $this->open = false;

        if ($this->step === 'success') {
            $this->resetForm();
        }
    }

    public function updatedTanggalMulai(string $value): void
    {
        $this->resetValidation('tanggalMulai');

        if ($value === '') {
            $this->tanggalSelesai = '';

            return;
        }

        if ($this->tanggalSelesai !== '' && $this->tanggalSelesai < $value) {
            $this->tanggalSelesai = $value;
        }
    }

    public function updatedTanggalSelesai(): void
    {
        $this->resetValidation('tanggalSelesai');
    }

    public function updatedJenisIzin(): void
    {
        $this->resetValidation('jenisIzin');
    }

    public function updatedAlasan(): void
    {
        $this->resetValidation('alasan');
    }

    public function updatedLampiran(): void
    {
        $this->resetValidation('lampiran');
    }

    public function hapusLampiran(): void
    {
        $this->lampiran = null;
        $this->resetValidation('lampiran');
    }

    public function submit(): void
    {
        $this->validate();
        $this->step = 'confirm';
    }

    public function kembaliKeForm(): void
    {
        $this->step = 'form';
    }

    public function konfirmasiDanKirim(StoreIzinSubmission $store): void
    {
        $this->validate();

        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        try {
            $result = $store->handle($user, [
                'uuid_pengajuan' => $this->uuidPengajuan,
                'jenis_izin' => $this->jenisIzin,
                'tanggal_mulai' => $this->tanggalMulai,
                'tanggal_selesai' => $this->tanggalSelesai,
                'keterangan' => $this->alasan,
            ], $this->lampiran);
        } catch (MobileSubmissionException $exception) {
            $this->addError('tanggalMulai', $exception->getMessage());
            $this->step = 'form';

            return;
        }

        $this->successMessage = $result->duplikat
            ? 'Pengajuan izin ini sudah tercatat sebelumnya.'
            : 'Pengajuan izin berhasil dikirim dan menunggu persetujuan Admin.';
        $this->step = 'success';
    }

    public function getTotalHariProperty(): int
    {
        if ($this->tanggalMulai === '' || $this->tanggalSelesai === '') {
            return 0;
        }

        $mulai = CarbonImmutable::parse($this->tanggalMulai)->startOfDay();
        $selesai = CarbonImmutable::parse($this->tanggalSelesai)->startOfDay();

        if ($selesai->lt($mulai)) {
            return 0;
        }

        return (int) $mulai->diffInDays($selesai) + 1;
    }

    public function formatTanggalIndo(string $date): string
    {
        return CarbonImmutable::parse($date)
            ->locale('id')
            ->translatedFormat('d F Y');
    }

    public function formatHariIndo(string $date): string
    {
        return CarbonImmutable::parse($date)
            ->locale('id')
            ->translatedFormat('l');
    }

    public function render(): View
    {
        return view('livewire.karyawan.pengajuan.form-modal', [
            'jenisPengajuan' => 'izin',
            'minimumStartDate' => CarbonImmutable::now(
                config('attendance.mobile.timezone'),
            )->subDays((int) config('submission.izin_back_days'))->toDateString(),
            'maxTextLength' => (int) config('submission.text_max_length'),
            'maxAttachmentKb' => (int) config('submission.attachment_max_kb'),
        ]);
    }

    protected function rules(): array
    {
        return [
            'jenisIzin' => [
                'required',
                'string',
                'max:30',
            ],
            'tanggalMulai' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.$this->minimumStartDate(),
            ],
            'tanggalSelesai' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:tanggalMulai',
            ],
            'alasan' => [
                'required',
                'string',
                'max:'.(int) config('submission.text_max_length'),
            ],
            'lampiran' => [
                'required',
                'file',
                'mimes:'.implode(',', config('submission.attachment_mimes')),
                'max:'.(int) config('submission.attachment_max_kb'),
            ],
        ];
    }

    protected function messages(): array
    {
        return [
            'jenisIzin.required' => 'Tujuan izin wajib diisi.',
            'jenisIzin.max' => 'Maksimal 30 karakter.',
            'tanggalMulai.required' => 'Tanggal mulai izin wajib dipilih.',
            'tanggalMulai.date_format' => 'Format tanggal mulai tidak valid.',
            'tanggalMulai.after_or_equal' => 'Tanggal mulai izin tidak boleh lebih awal dari batas pengajuan.',
            'tanggalSelesai.required' => 'Tanggal selesai izin wajib dipilih.',
            'tanggalSelesai.date_format' => 'Format tanggal selesai tidak valid.',
            'tanggalSelesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'alasan.required' => 'Alasan izin wajib diisi.',
            'alasan.max' => 'Alasan izin terlalu panjang.',
            'lampiran.required' => 'Lampiran bukti izin wajib diunggah.',
            'lampiran.file' => 'Lampiran harus berupa file.',
            'lampiran.mimes' => 'Lampiran harus berupa JPG, PNG, atau PDF.',
            'lampiran.max' => 'Ukuran lampiran maksimal '.(int) config('submission.attachment_max_kb').' KB.',
        ];
    }

    private function minimumStartDate(): string
    {
        return CarbonImmutable::now(config('attendance.mobile.timezone'))
            ->subDays((int) config('submission.izin_back_days'))
            ->toDateString();
    }

    private function resetForm(): void
    {
        $this->reset('jenisIzin', 'tanggalMulai', 'tanggalSelesai', 'alasan', 'lampiran');
        $this->uuidPengajuan = (string) Str::uuid();
        $this->step = 'form';
        $this->successMessage = null;
        $this->resetValidation();
    }
}
