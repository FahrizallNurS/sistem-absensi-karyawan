@props(['summary'])

<section aria-labelledby="registration-success-title"
    class="rounded-3xl bg-white p-7 text-center shadow-sm xl:p-10">
    <div class="mx-auto max-w-[320px]" aria-hidden="true">
        <svg viewBox="0 0 320 215" class="w-full" xmlns="http://www.w3.org/2000/svg" fill="none">
            <ellipse cx="160" cy="189" rx="105" ry="13" fill="#EAF1FF" />
            <circle cx="160" cy="103" r="75" fill="#EFF6FF" />
            <circle cx="160" cy="103" r="58" fill="#DBEAFE" />
            <rect x="115" y="50" width="90" height="118" rx="16" fill="white" stroke="#BFD5FA" stroke-width="3" />
            <circle cx="160" cy="88" r="18" fill="#BFDBFE" />
            <path d="M132 129c0-15 12-26 28-26s28 11 28 26" fill="#BFDBFE" />
            <rect x="135" y="143" width="50" height="6" rx="3" fill="#DBEAFE" />
            <circle cx="207" cy="140" r="32" fill="#16A34A" stroke="white" stroke-width="7" />
            <path d="m192 140 10 10 20-22" stroke="white" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" />
            <path d="m62 71 6 6 10-12" stroke="#60A5FA" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" />
            <path d="m238 54 9-12M248 69l15-4M77 135l-11 7" stroke="#93C5FD" stroke-width="5" stroke-linecap="round" />
            <circle cx="93" cy="31" r="5" fill="#F59E0B" />
            <circle cx="256" cy="107" r="5" fill="#F59E0B" />
            <circle cx="58" cy="112" r="4" fill="#60A5FA" />
        </svg>
    </div>

    <span class="mt-1 inline-flex items-center rounded-full bg-green-50 px-4 py-1.5 text-xs font-semibold text-green-700">
        Akun Tersimpan
    </span>
    <h2 id="registration-success-title" class="mt-4 text-2xl font-bold text-slate-900">Pendaftaran Berhasil!</h2>
    <p class="mx-auto mt-3 max-w-lg text-sm leading-6 text-slate-600">
        Alur pendaftaran <span class="font-semibold text-slate-800">{{ $summary['name'] }}</span>
        berhasil dibuat dan seluruh data telah tersimpan di database.
    </p>

    <div class="mx-auto mt-7 max-w-xl text-left">
        <h3 class="mb-4 text-sm font-bold text-slate-900">Ringkasan Pendaftaran</h3>
        <x-karyawan.wizard.identity-card :summary="$summary" />
    </div>

    {{-- TEKS CATATAN DIUBAH DI SINI --}}
    <div class="mx-auto mt-5 max-w-xl rounded-xl border border-green-200 bg-green-50 p-4 text-left">
        <p class="text-xs leading-6 text-green-900">
            <strong>Catatan:</strong> Akun karyawan, biodata, dokumen pendukung yang diunggah, serta ID-Slot fingerprint sudah berhasil tersimpan. Silakan minta karyawan untuk melakukan rekam sidik jari di mesin presensi menggunakan ID-Slot yang telah didaftarkan.
        </p>
    </div>

    <x-ui.button :href="route('admin.karyawan.index')" variant="primary" class="mt-8">
        Kembali ke Daftar Karyawan
        <x-ui.icon name="arrow-right" class="h-5 w-5" />
    </x-ui.button>
</section>