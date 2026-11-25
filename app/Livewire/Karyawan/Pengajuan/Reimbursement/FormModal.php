<?php

namespace App\Livewire\Karyawan\Pengajuan\Reimbursement;

use App\Actions\Submissions\Mobile\StoreReimbursementSubmission;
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

    public string $keperluanPengeluaran = '';

    public string $tanggalTransaksi = '';

    public string $nominal = '';

    public ?TemporaryUploadedFile $lampiran = null;

    public ?string $successMessage = null;

    public function mount(): void
    {
        $this->uuidPengajuan = (string) Str::uuid();
    }

    #[On('open-reimbursement-modal')]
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

    public function updatedKeperluanPengeluaran(): void
    {
        $this->resetValidation('keperluanPengeluaran');
    }

    public function updatedTanggalTransaksi(): void
    {
        $this->resetValidation('tanggalTransaksi');
    }

    public function updatedNominal(): void
    {
        $this->resetValidation('nominal');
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
        $this->nominal = preg_replace('/\D/', '', $this->nominal) ?? '';
        $this->validate();
        $this->step = 'confirm';
    }

    public function kembaliKeForm(): void
    {
        $this->nominal = $this->nominal !== ''
            ? number_format((int) $this->nominal, 0, ',', '.')
            : '';
        $this->step = 'form';
    }

    public function konfirmasiDanKirim(StoreReimbursementSubmission $store): void
    {
        $this->nominal = preg_replace('/\D/', '', $this->nominal) ?? '';
        $this->validate();

        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        try {
            $result = $store->handle($user, [
                'uuid_pengajuan' => $this->uuidPengajuan,
                'tanggal_transaksi' => $this->tanggalTransaksi,
                'keperluan_pengeluaran' => $this->keperluanPengeluaran,
                'nominal' => $this->nominal,
            ], $this->lampiran);
        } catch (MobileSubmissionException $exception) {
            $this->addError('lampiran', $exception->getMessage());
            $this->step = 'form';

            return;
        }

        $this->successMessage = $result->duplikat
            ? 'Pengajuan reimbursement ini sudah tercatat sebelumnya.'
            : 'Pengajuan reimbursement berhasil dikirim dan menunggu persetujuan Admin.';
        $this->step = 'success';
    }

    public function formatTanggalIndo(string $date): string
    {
        return CarbonImmutable::parse($date)
            ->locale('id')
            ->translatedFormat('d M Y');
    }

    public function formatRupiah(string $amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }

    public function render(): View
    {
        return view('livewire.karyawan.pengajuan.form-modal', [
            'jenisPengajuan' => 'reimbursement',
            'today' => CarbonImmutable::now(config('attendance.mobile.timezone'))
                ->toDateString(),
            'maxTextLength' => 30,
            'maxAttachmentKb' => (int) config('submission.attachment_max_kb'),
            'maxAmount' => (int) config('submission.reimbursement_max_amount'),
        ]);
    }

    protected function rules(): array
    {
        return [
            'keperluanPengeluaran' => [
                'required',
                'string',
                'max:30',
            ],
            'tanggalTransaksi' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:'.$this->today(),
            ],
            'nominal' => [
                'required',
                'numeric',
                'gt:0',
                'max:'.(int) config('submission.reimbursement_max_amount'),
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
            'keperluanPengeluaran.required' => 'Keperluan pengeluaran wajib diisi.',
            'keperluanPengeluaran.max' => 'Keperluan pengeluaran maksimal 30 karakter.',
            'tanggalTransaksi.required' => 'Tanggal transaksi wajib dipilih.',
            'tanggalTransaksi.date_format' => 'Format tanggal transaksi tidak valid.',
            'tanggalTransaksi.before_or_equal' => 'Tanggal transaksi tidak boleh melewati hari ini.',
            'nominal.required' => 'Nominal reimbursement wajib diisi.',
            'nominal.numeric' => 'Nominal reimbursement harus berupa angka.',
            'nominal.gt' => 'Nominal reimbursement harus lebih dari 0.',
            'nominal.max' => 'Nominal reimbursement maksimal Rp'.number_format((float) config('submission.reimbursement_max_amount'), 0, ',', '.').'.',
            'lampiran.required' => 'Bukti transaksi wajib diunggah.',
            'lampiran.file' => 'Lampiran harus berupa file.',
            'lampiran.mimes' => 'Lampiran harus berupa JPG, PNG, atau PDF.',
            'lampiran.max' => 'Ukuran lampiran maksimal '.(int) config('submission.attachment_max_kb').' KB.',
        ];
    }

    private function today(): string
    {
        return CarbonImmutable::now(config('attendance.mobile.timezone'))
            ->toDateString();
    }

    private function resetForm(): void
    {
        $this->reset('keperluanPengeluaran', 'tanggalTransaksi', 'nominal', 'lampiran');
        $this->uuidPengajuan = (string) Str::uuid();
        $this->step = 'form';
        $this->successMessage = null;
        $this->resetValidation();
    }
}
