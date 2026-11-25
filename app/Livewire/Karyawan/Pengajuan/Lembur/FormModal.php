<?php

namespace App\Livewire\Karyawan\Pengajuan\Lembur;

use App\Actions\Submissions\Mobile\StoreLemburSubmission;
use App\Exceptions\Mobile\MobileSubmissionException;
use App\Models\User;
use App\Support\Attendance\OvertimeDuration;
use App\Support\Attendance\OverTimeWindow;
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

    public string $tanggalLembur = '';

    public string $jamMulai = '';

    public string $jamSelesai = '';

    public string $alasanLembur = '';

    public ?string $successMessage = null;

    public function mount(): void
    {
        $this->uuidPengajuan = (string) Str::uuid();
    }

    #[On('open-lembur-modal')]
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

    public function updatedTanggalLembur(): void
    {
        $this->resetValidation('tanggalLembur');
    }

    public function updatedJamMulai(): void
    {
        $this->resetValidation('jamMulai');
        $this->resetValidation('jamSelesai');
    }

    public function updatedJamSelesai(): void
    {
        $this->resetValidation('jamSelesai');
    }

    public function updatedAlasanLembur(): void
    {
        $this->resetValidation('alasanLembur');
    }

    public function submit(): void
    {
        $this->validate();
        if (! $this->validateDuration()) {
            return;
        }

        $this->step = 'confirm';
    }

    public function kembaliKeForm(): void
    {
        $this->step = 'form';
    }

    public function konfirmasiDanKirim(StoreLemburSubmission $store): void
    {
        $this->validate();
        if (! $this->validateDuration()) {
            return;
        }

        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        try {
            $result = $store->handle($user, [
                'uuid_pengajuan' => $this->uuidPengajuan,
                'tanggal_lembur' => $this->tanggalLembur,
                'jam_mulai' => $this->jamMulai,
                'jam_selesai' => $this->jamSelesai,
                'alasan_lembur' => $this->alasanLembur,
            ]);
        } catch (MobileSubmissionException $exception) {
            $this->addError('tanggalLembur', $exception->getMessage());
            $this->step = 'form';

            return;
        }

        $this->successMessage = $result->duplikat
            ? 'Pengajuan lembur ini sudah tercatat sebelumnya.'
            : 'Pengajuan lembur berhasil dikirim dan menunggu persetujuan Admin.';
        $this->step = 'success';
    }

    public function getDurasiLemburProperty(): string
    {
        if ($this->jamMulai === '' || $this->jamSelesai === '') {
            return '0 menit';
        }

        $durationLabel = OverTimeWindow::make(
            $this->tanggalLembur ?: CarbonImmutable::today()->toDateString(),
            $this->jamMulai,
            $this->jamSelesai,
        )->durationLabel();

        return str_replace([' jam', ' menit'], [' Jam', ' Menit'], $durationLabel);
    }

    public function formatTanggalIndo(string $date): string
    {
        return CarbonImmutable::parse($date)
            ->locale('id')
            ->translatedFormat('d M Y');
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
            'jenisPengajuan' => 'lembur',
            'minimumDate' => CarbonImmutable::now(config('attendance.mobile.timezone'))
                ->subDays((int) config('submission.lembur_back_days'))
                ->toDateString(),
        ]);
    }

    protected function rules(): array
    {
        return [
            'tanggalLembur' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.$this->minimumDate(),
            ],
            'jamMulai' => [
                'required',
                'date_format:H:i',
            ],
            'jamSelesai' => [
                'required',
                'date_format:H:i',
                'different:jamMulai',
            ],
            'alasanLembur' => [
                'required',
                'string',
                'max:30',
            ],
        ];
    }

    protected function messages(): array
    {
        return [
            'tanggalLembur.required' => 'Tanggal lembur wajib dipilih.',
            'tanggalLembur.date_format' => 'Format tanggal lembur tidak valid.',
            'tanggalLembur.after_or_equal' => 'Tanggal lembur tidak boleh lebih awal dari batas pengajuan.',
            'jamMulai.required' => 'Jam mulai lembur wajib dipilih.',
            'jamMulai.date_format' => 'Format jam mulai tidak valid.',
            'jamSelesai.required' => 'Jam selesai lembur wajib dipilih.',
            'jamSelesai.date_format' => 'Format jam selesai tidak valid.',
            'jamSelesai.different' => 'Jam selesai harus berbeda dari jam mulai.',
            'alasanLembur.required' => 'Alasan lembur wajib diisi.',
            'alasanLembur.max' => 'Alasan lembur maksimal 30 karakter.',
        ];
    }

    private function minimumDate(): string
    {
        return CarbonImmutable::now(config('attendance.mobile.timezone'))
            ->subDays((int) config('submission.lembur_back_days'))
            ->toDateString();
    }

    private function validateDuration(): bool
    {
        $duration = OvertimeDuration::minutes($this->jamMulai, $this->jamSelesai);

        if ($duration > (int) config('submission.lembur_max_minutes')) {
            $this->addError(
                'jamSelesai',
                'Durasi lembur maksimal '.(int) config('submission.lembur_max_minutes').' menit.',
            );

            $this->step = 'form';

            return false;
        }

        return true;
    }

    private function resetForm(): void
    {
        $this->reset('tanggalLembur', 'jamMulai', 'jamSelesai', 'alasanLembur');
        $this->uuidPengajuan = (string) Str::uuid();
        $this->step = 'form';
        $this->successMessage = null;
        $this->resetValidation();
    }
}
