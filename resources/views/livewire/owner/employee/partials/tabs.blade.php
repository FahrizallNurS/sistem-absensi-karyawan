<nav class="flex items-center gap-8 border-b border-[#dce4f0]" aria-label="Navigasi Data Karyawan">
    <a href="{{ route('owner.karyawan') }}"
       @class([
           'inline-flex min-h-11 min-w-[170px] items-center justify-center border-b-2 px-2 text-sm font-medium no-underline transition-colors',
           'border-[#2864ed] text-[#1458f5]' => $active === 'employees',
           'border-transparent text-[#647b9e] hover:text-[#2864ed]' => $active !== 'employees',
       ])
       @if ($active === 'employees') aria-current="page" @endif>
        Daftar Karyawan
    </a>
    <a href="{{ route('owner.karyawan.work-schedules.index') }}"
       @class([
           'inline-flex min-h-11 min-w-[210px] items-center justify-center border-b-2 px-2 text-sm font-medium no-underline transition-colors',
           'border-[#2864ed] text-[#1458f5]' => $active === 'schedules',
           'border-transparent text-[#647b9e] hover:text-[#2864ed]' => $active !== 'schedules',
       ])
       @if ($active === 'schedules') aria-current="page" @endif>
        Pengaturan Jam Kerja
    </a>
</nav>
