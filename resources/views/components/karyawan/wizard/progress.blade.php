@props(['progress'])

<nav aria-label="Progres pendaftaran karyawan">
    <div class="relative rounded-2xl bg-white px-5 py-6 shadow-sm">
        <div class="absolute left-[12.5%] right-[12.5%] top-[44px] h-[3px] bg-blue-100"></div>
        <div class="absolute left-[12.5%] top-[44px] h-[3px] bg-blue-700 transition-all duration-300"
            style="width: {{ $progress['width'] }}%"></div>

        <ol class="relative grid grid-cols-4 gap-2">
            @foreach ($progress['steps'] as $step)
                <li class="flex flex-col items-center text-center"
                    @if ($step['active']) aria-current="step" @endif>
                    <div @class([
                        'flex h-10 w-10 items-center justify-center rounded-full text-sm font-semibold transition-all duration-200',
                        'bg-blue-700 text-white shadow-md' => $step['active'],
                        'bg-blue-600 text-white' => $step['done'],
                        'bg-blue-100 text-slate-500' => ! $step['active'] && ! $step['done'],
                    ])>
                        @if ($step['done'])
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2.5" aria-hidden="true">
                                <path d="m5 12 4 4L19 6" />
                            </svg>
                        @else
                            {{ $step['number'] }}
                        @endif
                    </div>
                    <p @class([
                        'mt-3 text-xs font-semibold',
                        'text-blue-700' => $step['active'],
                        'text-slate-800' => $step['done'],
                        'text-slate-400' => ! $step['active'] && ! $step['done'],
                    ])>{{ $step['title'] }}</p>
                    <p @class([
                        'mt-1 text-[11px]',
                        'text-blue-600' => $step['active'] || $step['done'],
                        'text-slate-400' => ! $step['active'] && ! $step['done'],
                    ])>{{ $step['status'] }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</nav>
