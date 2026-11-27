<main class="min-h-dvh bg-white font-sans text-slate-900 antialiased">
    <div class="grid min-h-dvh grid-cols-1 lg:grid-cols-12">

        {{-- LEFT: Login Form --}}
        <section
            class="flex min-h-dvh flex-col justify-between bg-white px-7 py-8 sm:px-12 lg:col-span-5 lg:px-12 lg:py-12 xl:px-16"
        >
            {{-- Branding --}}
            <header class="flex items-center justify-between gap-4">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="size-11 shrink-0 overflow-hidden rounded-full shadow-sm">
                        <img src="{{ asset('owner/images/logo-presensi.svg') }}" alt="" width="44" height="44" decoding="async" class="size-full rounded-full object-contain">
                    </span>

                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold tracking-tight text-slate-900">
                            Presensi Pintar
                        </p>

                        <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-400">
                            Workforce System
                        </p>
                    </div>
                </div>

                <span class="shrink-0 rounded-full bg-blue-50 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-blue-700">
                    {{ match ($loginAs) {
                        'owner' => 'Owner Panel',
                        'admin' => 'Admin Panel',
                        default => 'Karyawan Panel',
                    } }}
                </span>
            </header>

            {{-- Login Content --}}
            <div class="my-auto w-full max-w-md self-center py-14 lg:py-16">
                <h1 class="text-[28px] font-bold tracking-tight text-slate-950 sm:text-[30px]">
                    Masuk ke Akun
                </h1>

                <p class="mt-2 text-sm leading-6 text-slate-500">
                    Silakan masuk untuk melanjutkan ke sistem Presensi Pintar.
                </p>

                <div class="mt-6 grid grid-cols-3 rounded-xl bg-slate-100 p-1" role="group" aria-label="Pilih jenis akun">
                    <button type="button" wire:click="$set('loginAs', 'karyawan')"
                        @class(['rounded-lg px-3 py-2.5 text-sm font-semibold transition', 'bg-white text-blue-700 shadow-sm' => $loginAs === 'karyawan', 'text-slate-500 hover:text-slate-800' => $loginAs !== 'karyawan'])
                        aria-pressed="{{ $loginAs === 'karyawan' ? 'true' : 'false' }}">
                        Karyawan
                    </button>
                    <button type="button" wire:click="$set('loginAs', 'admin')"
                        @class(['rounded-lg px-3 py-2.5 text-sm font-semibold transition', 'bg-white text-blue-700 shadow-sm' => $loginAs === 'admin', 'text-slate-500 hover:text-slate-800' => $loginAs !== 'admin'])
                        aria-pressed="{{ $loginAs === 'admin' ? 'true' : 'false' }}">
                        Admin
                    </button>
                    <button type="button" wire:click="$set('loginAs', 'owner')"
                        @class(['rounded-lg px-3 py-2.5 text-sm font-semibold transition', 'bg-white text-blue-700 shadow-sm' => $loginAs === 'owner', 'text-slate-500 hover:text-slate-800' => $loginAs !== 'owner'])
                        aria-pressed="{{ $loginAs === 'owner' ? 'true' : 'false' }}">
                        Owner
                    </button>
                </div>

                {{-- Form autentikasi Livewire --}}
                <form
                    wire:submit="login"
                    class="mt-6 space-y-5"
                    novalidate
                >
                    {{-- Email --}}
                    <div>
                        <label
                            for="login-email"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Email
                        </label>

                        <div class="relative">
                            <x-ui.icon
                                name="mail"
                                class="pointer-events-none absolute left-3.5 top-1/2 size-5 -translate-y-1/2 text-slate-400"
                            />

                            <input
                                id="login-email"
                                name="email"
                                type="email"
                                inputmode="email"
                                autocomplete="username"
                                wire:model="email"
                                placeholder="Masukkan email"
                                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                                class="w-full rounded-xl border bg-slate-100 py-3 pl-11 pr-4 text-sm text-slate-900 outline-none transition-colors placeholder:text-slate-400 hover:bg-slate-50 focus:bg-white focus:ring-4
                                    {{ $errors->has('email')
                                        ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                                        : 'border-transparent focus:border-blue-400 focus:ring-blue-100' }}"
                            />
                        </div>

                        @error('email')
                            <p class="mt-2 text-xs text-red-600" role="alert">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    {{-- Password --}}
                    <div>
                        <label
                            for="login-password"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Password
                        </label>

                        <div
                            x-data="{ passwordVisible: false }"
                            class="relative"
                        >
                            <x-ui.icon
                                name="lock"
                                class="pointer-events-none absolute left-3.5 top-1/2 size-5 -translate-y-1/2 text-slate-400"
                            />

                            <input
                                id="login-password"
                                name="password"
                                x-bind:type="passwordVisible ? 'text' : 'password'"
                                autocomplete="current-password"
                                wire:model="password"
                                placeholder="Masukkan password"
                                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                class="w-full rounded-xl border bg-slate-100 py-3 pl-11 pr-12 text-sm text-slate-900 outline-none transition-colors placeholder:text-slate-400 hover:bg-slate-50 focus:bg-white focus:ring-4
                                    {{ $errors->has('password')
                                        ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                                        : 'border-transparent focus:border-blue-400 focus:ring-blue-100' }}"
                            />

                            <x-ui.password-toggle
                                visible="passwordVisible"
                                toggle="passwordVisible = !passwordVisible"
                                class="right-2.5 text-slate-500 hover:bg-slate-200"
                            />
                        </div>

                        @error('password')
                            <p class="mt-2 text-xs text-red-600" role="alert">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div class="flex min-h-6 items-center justify-between gap-4">
                        {{-- Remember Me --}}
                        <label class="inline-flex cursor-pointer select-none items-center gap-2.5 text-sm text-slate-600">
                            <input
                                type="checkbox"
                                wire:model="remember"
                                class="size-4 rounded border-slate-300 accent-blue-600 focus-visible:outline-blue-600"
                            />

                            <span>Ingat saya</span>
                        </label>

                        @if ($loginAs === 'owner')
                            <a href="{{ route('owner.password.request') }}" class="shrink-0 text-sm font-semibold text-blue-700 hover:text-blue-800">
                                Lupa password?
                            </a>
                        @endif
                    </div>

                    {{-- Login Button --}}
                    <div class="pt-1">
                        <x-ui.button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="login"
                            class="group w-full !py-3 disabled:cursor-wait disabled:opacity-70"
                        >
                            <span wire:loading.remove wire:target="login">
                                Masuk
                            </span>

                            <span wire:loading wire:target="login">
                                Memproses...
                            </span>

                            <x-ui.icon
                                name="log-in"
                                class="size-[18px] transition-transform duration-200 group-hover:translate-x-0.5"
                            />
                        </x-ui.button>

                        <p class="mt-4 text-center text-xs text-slate-400">
                            © {{ $copyrightYear }} Presensi Pintar.
                        </p>
                    </div>
                </form>
            </div>
        </section>

        {{-- RIGHT: Decorative Visual Panel --}}
        <aside
            class="relative hidden min-h-dvh select-none overflow-hidden bg-[#0b1329] px-12 py-12 text-white lg:col-span-7 lg:flex lg:flex-col lg:justify-between xl:px-16"
            aria-label="Identitas visual Presensi Pintar"
        >
            <div
                aria-hidden="true"
                class="pointer-events-none absolute inset-0 bg-gradient-to-br from-[#0a1128] via-[#102044] to-[#1e3a8a]"
            ></div>

            <div
                aria-hidden="true"
                class="pointer-events-none absolute -right-28 -top-24 size-[430px] rounded-full bg-blue-500/20 blur-[100px] motion-safe:animate-login-orb"
            ></div>

            <div
                aria-hidden="true"
                class="pointer-events-none absolute -left-32 top-1/2 size-[380px] rounded-full bg-blue-600/20 blur-[100px] motion-safe:animate-login-orb-reverse"
            ></div>

            <div
                aria-hidden="true"
                class="pointer-events-none absolute -bottom-24 right-1/4 size-[330px] rounded-full bg-blue-400/15 blur-[100px] motion-safe:animate-login-orb"
            ></div>

            <svg
                aria-hidden="true"
                class="pointer-events-none absolute inset-y-0 -left-1/4 h-full w-[155%] opacity-35 motion-safe:animate-login-wave"
                viewBox="0 0 1200 900"
                preserveAspectRatio="none"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
            >
                <path
                    d="M0 320C300 200 540 470 820 340C1060 240 1150 380 1200 320V900H0Z"
                    fill="#2563eb"
                    fill-opacity=".16"
                />

                <path
                    d="M0 470C290 550 580 370 860 480C1040 550 1160 440 1200 470"
                    stroke="#93c5fd"
                    stroke-opacity=".45"
                    stroke-dasharray="5 7"
                />

                <path
                    d="M0 580C310 480 580 650 870 550C1050 490 1150 590 1200 560"
                    stroke="#60a5fa"
                    stroke-opacity=".3"
                />
            </svg>

            <svg
                aria-hidden="true"
                class="pointer-events-none absolute -right-36 top-[12%] h-[690px] w-[690px] opacity-50 motion-safe:animate-login-breathe"
                viewBox="0 0 680 680"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
            >
                <circle cx="340" cy="340" r="320" stroke="#60a5fa" stroke-opacity=".25" />
                <circle cx="340" cy="340" r="260" stroke="#93c5fd" stroke-opacity=".3" stroke-dasharray="7 9" />
                <circle cx="340" cy="340" r="200" stroke="#60a5fa" stroke-opacity=".35" />
                <circle cx="340" cy="340" r="140" stroke="#bfdbfe" stroke-opacity=".45" stroke-dasharray="4 7" />
                <circle cx="340" cy="340" r="80" stroke="#93c5fd" stroke-opacity=".45" />
                <circle cx="340" cy="340" r="28" fill="#60a5fa" fill-opacity=".12" />
            </svg>

            <div class="relative z-10">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3.5 py-2 text-[11px] font-semibold uppercase tracking-[0.12em] text-blue-100 backdrop-blur-sm">
                    Portal Presensi & Administrasi Terpadu
                </span>
            </div>

            <div class="relative z-10 my-auto max-w-lg py-14">
                <div class="mb-8 inline-flex rounded-2xl border border-white/15 bg-white/10 p-3 backdrop-blur-sm">
                    <span class="size-14 overflow-hidden rounded-full">
                        <img src="{{ asset('owner/images/logo-presensi.svg') }}" alt="" width="56" height="56" decoding="async" class="size-full rounded-full object-contain">
                    </span>
                </div>

                <h2 class="text-4xl font-bold tracking-tight text-white xl:text-[42px]">
                    Presensi Pintar
                </h2>

                <p class="mt-4 max-w-lg text-base leading-7 text-blue-100/85">
                    Sistem presensi terintegrasi untuk pencatatan kehadiran,
                    pengaturan jam kerja, dan pengelolaan pengajuan karyawan.
                </p>

                <div aria-hidden="true" class="mt-8 flex items-center gap-2">
                    <span class="h-0.5 w-12 rounded-full bg-blue-400"></span>
                    <span class="h-0.5 w-4 rounded-full bg-blue-300/70"></span>
                    <span class="h-0.5 w-2 rounded-full bg-blue-200/40"></span>
                </div>
            </div>

            <div class="relative z-10 flex flex-wrap gap-2 text-xs text-blue-50/90">
                <span class="inline-flex items-center gap-2 rounded-lg border border-white/10 bg-white/10 px-3 py-2 backdrop-blur-sm">
                    <x-ui.icon name="fingerprint" class="size-4 text-blue-200" />
                    Fingerprint & Mobile
                </span>

                <span class="inline-flex items-center gap-2 rounded-lg border border-white/10 bg-white/10 px-3 py-2 backdrop-blur-sm">
                    <x-ui.icon name="clock" class="size-4 text-blue-200" />
                    Jam Kerja
                </span>

                <span class="inline-flex items-center gap-2 rounded-lg border border-white/10 bg-white/10 px-3 py-2 backdrop-blur-sm">
                    <x-ui.icon name="clipboard-check" class="size-4 text-blue-200" />
                    Pengajuan
                </span>
            </div>
        </aside>
    </div>
</main>
