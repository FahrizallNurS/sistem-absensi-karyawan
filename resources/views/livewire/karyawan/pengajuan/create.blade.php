<div
    x-init="
        $nextTick(() => {
            if ('{{ $jenis }}' === 'cuti') {
                cutiModalOpen = true;
            } else {
                pengajuanModalOpen = true;
            }
        });
    "
    class="bg-white rounded-2xl border border-slate-100 p-6 shadow-xs"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-[#EBF2FE] text-[#5584E5] text-xs font-semibold uppercase tracking-wide">
                Jenis: {{ $jenis }}
            </span>
            <h2 class="mt-2 text-lg font-bold text-[#1E293B]">
                Formulir Pengajuan {{ ucfirst($jenis) }}
            </h2>
            <p class="mt-1 text-sm text-slate-400">
                Gunakan popup atau bottom sheet untuk melengkapi dan mengirim pengajuan.
            </p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
            <button
                type="button"
                @click="pengajuanModalOpen = true"
                class="px-4 py-2.5 rounded-xl border border-slate-200 text-sm font-medium text-slate-600 hover:bg-slate-50 transition-colors"
            >
                Pilih Jenis
            </button>

            @if ($jenis === 'cuti')
                <button
                    type="button"
                    @click="cutiModalOpen = true"
                    class="px-4 py-2.5 rounded-xl bg-[#5887D9] hover:bg-[#4976C7] text-sm font-semibold text-white transition-colors"
                >
                    Buka Form Cuti
                </button>
            @endif
        </div>
    </div>
</div>