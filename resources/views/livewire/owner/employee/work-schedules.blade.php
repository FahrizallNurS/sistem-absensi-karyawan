<div class="mx-auto flex w-full min-w-0 max-w-[1600px] flex-col gap-4 font-sans text-[#172033]">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="mt-0 mb-1 text-[25px] font-bold leading-tight">Pengaturan Jam Kerja</h1>
            <p class="m-0 text-[13px] text-[#71819b]">Kelola jadwal default dan jam kerja kustom untuk admin dan karyawan.</p>
        </div>
    </div>

    @include('livewire.owner.employee.partials.tabs', ['active' => 'schedules'])

    @if (session('schedule_notice'))
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('schedule_notice') }}</div>
    @endif

    @foreach ($sections as $section)
        @include('livewire.owner.employee.partials.schedule-section', [...$section, 'effectiveDateLabel' => $effectiveDateLabel])
    @endforeach
</div>