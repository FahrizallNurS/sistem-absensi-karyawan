<?php

namespace App\Livewire\Karyawan\Pengajuan\Cuti;

use App\Actions\Submissions\Mobile\StoreCutiSubmission;
use App\Exceptions\Mobile\MobileSubmissionException;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class FormModal extends Component
{
    #[Locked]
    public bool $open = false;

    #[Locked]
    public string $step = 'form';

    #[Locked]
    public string $uuidPengajuan = '';

    public string $kategori_cuti = '';

    public string $tanggal_mulai = '';

    public string $tanggal_selesai = '';

    public string $alasan = '';

    public ?string $successMessage = null;

    public function mount(): void
    {
        $this->uuidPengajuan = (string) Str::uuid();
    }

    #[On('open-cuti-modal')]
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

    public function updatedKategoriCuti(): void
    {
        $this->resetValidation('kategori_cuti');
    }

    public function updatedTanggalMulai(string $value): void
    {
        $this->resetValidation('tanggal_mulai');

        if ($value === '') {
            $this->tanggal_selesai = '';
            $this->resetValidation('tanggal_selesai');

            return;
        }

        if ($this->tanggal_selesai !== '' && $this->tanggal_selesai < $value) {
            $this->tanggal_selesai = $value;
            $this->resetValidation('tanggal_selesai');
        }
    }

    public function updatedTanggalSelesai(): void
    {
        $this->resetValidation('tanggal_selesai');
    }

    public function updatedAlasan(): void
    {
        $this->resetValidation('alasan');
    }

    public function submit(): void
    {
        $this->kategori_cuti = trim($this->kategori_cuti);
        $this->alasan = trim($this->alasan);

        $this->validate();
        $this->step = 'confirm';
    }

    public function kembaliKeForm(): void
    {
        $this->step = 'form';
    }

    public function konfirmasiDanKirim(StoreCutiSubmission $store): void
    {
        $this->kategori_cuti = trim($this->kategori_cuti);
        $this->alasan = trim($this->alasan);

        $this->validate();

        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        try {
            $result = $store->handle($user, [
                'uuid_pengajuan' => $this->uuidPengajuan,
                'jenis_cuti' => $this->kategori_cuti,
                'tanggal_mulai' => $this->tanggal_mulai,
                'tanggal_selesai' => $this->tanggal_selesai,
                'keterangan' => $this->alasan,
            ]);
        } catch (MobileSubmissionException $exception) {
            $this->addError('tanggal_mulai', $this->formatSubmissionError($exception));
            $this->step = 'form';

            return;
        }

        if (! $result->duplikat) {
            $this->dispatch('submission-created', type: 'cuti', id: $result->submission->id);
        }

        $this->successMessage = $result->duplikat
            ? 'Pengajuan cuti ini sudah tercatat sebelumnya.'
            : 'Pengajuan cuti berhasil dikirim dan menunggu persetujuan Admin.';
        $this->step = 'success';
    }

    public function getTotalHariProperty(): int
    {
        if ($this->tanggal_mulai === '' || $this->tanggal_selesai === '') {
            return 0;
        }

        $mulai = CarbonImmutable::parse($this->tanggal_mulai)->startOfDay();
        $selesai = CarbonImmutable::parse($this->tanggal_selesai)->startOfDay();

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

        return CarbonImmutable::parse($date)
            ->locale('id')
            ->translatedFormat('d M Y');
    }

    public function formatHariIndo(?string $date): string
    {
        if (! $date) {
            return '';
        }

        return CarbonImmutable::parse($date)
            ->locale('id')
            ->translatedFormat('l');
    }

    public function render(): View
    {
        return view('livewire.karyawan.pengajuan.form-modal', [
            'jenisPengajuan' => 'cuti',
            'minimumDate' => $this->minimumDate(),
            'maxKategoriLength' => (int) config('submission.jenis_cuti_max_length', 100),
            'maxAlasanLength' => (int) config('submission.text_max_length', 1000),
        ]);
    }

    protected function rules(): array
    {
        return [
            'kategori_cuti' => [
                'required',
                'string',
                'max:'.(int) config('submission.jenis_cuti_max_length', 100),
            ],
            'tanggal_mulai' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.$this->minimumDate(),
            ],
            'tanggal_selesai' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:tanggal_mulai',
            ],
            'alasan' => [
                'required',
                'string',
                'max:'.(int) config('submission.text_max_length', 1000),
            ],
        ];
    }

    protected function messages(): array
    {
        return [
            'kategori_cuti.required' => 'Jenis cuti wajib diisi.',
            'kategori_cuti.max' => 'Jenis cuti maksimal '.(int) config('submission.jenis_cuti_max_length', 100).' karakter.',
            'tanggal_mulai.required' => 'Tanggal mulai cuti wajib dipilih terlebih dahulu.',
            'tanggal_mulai.after_or_equal' => 'Tanggal mulai cuti tidak boleh lebih awal dari hari ini.',
            'tanggal_selesai.required' => 'Tanggal selesai cuti wajib dipilih.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'alasan.required' => 'Alasan cuti wajib diisi.',
            'alasan.max' => 'Alasan maksimal '.(int) config('submission.text_max_length', 1000).' karakter.',
        ];
    }

    private function minimumDate(): string
    {
        return CarbonImmutable::now(config('attendance.mobile.timezone'))
            ->toDateString();
    }

    private function formatSubmissionError(MobileSubmissionException $exception): string
    {
        if (
            $exception->errorCode === 'SUBMISSION_OVERLAP'
            && isset($exception->context['tanggal_mulai'], $exception->context['tanggal_selesai'])
        ) {
            $jenis = $exception->context['jenis_pengajuan'] ?? 'pengajuan';
            $mulai = $this->formatTanggalIndo($exception->context['tanggal_mulai']);
            $selesai = $this->formatTanggalIndo($exception->context['tanggal_selesai']);

            return "Tanggal bentrok dengan pengajuan {$jenis} Anda pada {$mulai} – {$selesai} yang masih diproses.";
        }

        return $exception->getMessage();
    }

    private function resetForm(): void
    {
        $this->reset('kategori_cuti', 'tanggal_mulai', 'tanggal_selesai', 'alasan');
        $this->uuidPengajuan = (string) Str::uuid();
        $this->step = 'form';
        $this->successMessage = null;
        $this->resetValidation();
    }
}