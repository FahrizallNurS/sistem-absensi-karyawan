<section
    class="rounded-2xl border border-slate-200
           bg-white p-6 shadow-sm"
    aria-labelledby="office-map-title"
>
    <h2
        id="office-map-title"
        class="text-base font-bold text-slate-900"
    >
        Tentukan Titik Lokasi
    </h2>

    <div class="mt-5 border-t border-slate-100 pt-4">
        <div
            class="rounded-xl border border-blue-100
                   bg-blue-50/70 p-3"
        >
            <p
                class="flex items-center gap-2 rounded-full
                       border border-slate-200 bg-white
                       px-3 py-2 text-xs font-medium
                       text-slate-700 shadow-sm"
            >
                <x-ui.icon
                    name="map-pin"
                    class="h-4 w-4 text-blue-600"
                />

                Pratinjau peta (dummy).
                Pemilihan titik belum tersedia.
            </p>
        </div>
    </div>

    <div
        class="relative mt-4 aspect-[5/4] overflow-hidden
               rounded-xl border border-slate-200
               bg-[#edf1f6]"
        aria-label="Ilustrasi peta, belum interaktif"
    >
        <svg
            viewBox="0 0 600 480"
            xmlns="http://www.w3.org/2000/svg"
            role="img"
            aria-label="Ilustrasi jalan dan gedung"
            class="h-full w-full"
        >
            <rect
                width="600"
                height="480"
                fill="#f2f4f7"
            />

            {{-- Blok bangunan --}}
            <g
                fill="#e4e8ed"
                stroke="#d0d7df"
                stroke-width="2"
            >
                <path d="M4 5h145l-19 87-68 19-58-32z" />
                <path d="M187 4h132l-18 92-120-36z" />
                <path d="M361 0h124l-24 109-120-28z" />
                <path d="M512 0h88v157l-87-23z" />
                <path d="M6 147l128-38 74 51-49 105L3 243z" />
                <path d="M240 141l120 31-46 119-114-43z" />
                <path d="M402 167l95 46-56 105-92-42z" />
                <path d="M4 299l157-4-21 175H1z" />
                <path d="M185 324l124-20 33 166H163z" />
                <path d="M392 350l141-26 67 146H376z" />
            </g>

            {{-- Jalan utama horizontal --}}
            <path
                d="M-55 283 210 318 421 176 666 247"
                fill="none"
                stroke="#a8b9c9"
                stroke-width="89"
            />
            <path
                d="M-55 283 210 318 421 176 666 247"
                fill="none"
                stroke="#ffffff"
                stroke-width="64"
            />

            {{-- Jalan bagian atas --}}
            <path
                d="M-40 82 195 122 425 43 650 94"
                fill="none"
                stroke="#adbecf"
                stroke-width="65"
            />
            <path
                d="M-40 82 195 122 425 43 650 94"
                fill="none"
                stroke="#ffffff"
                stroke-width="46"
            />

            {{-- Jalan vertikal --}}
            <path
                d="M449 -30 478 171 570 330 516 535"
                fill="none"
                stroke="#a8b9c9"
                stroke-width="74"
            />
            <path
                d="M449 -30 478 171 570 330 516 535"
                fill="none"
                stroke="#ffffff"
                stroke-width="52"
            />

            {{-- Label ilustrasi --}}
            <g
                fill="#64748b"
                font-family="Arial, sans-serif"
                font-size="17"
            >
                <text x="40" y="208">Area Kantor</text>
                <text x="218" y="392">Taman Kota</text>
                <text
                    x="520"
                    y="177"
                    transform="rotate(67 520 177)"
                >
                    Jalan Utama
                </text>
            </g>

            {{-- Pin dekoratif --}}
            <g transform="translate(280 212)">
                <circle
                    r="22"
                    fill="#dbeafe"
                    stroke="#60a5fa"
                    stroke-width="3"
                />
                <path
                    d="M0-13a10 10 0 0 0-10 10
                       c0 7 10 17 10 17s10-10 10-17
                       A10 10 0 0 0 0-13Z"
                    fill="#2563eb"
                />
                <circle
                    cy="-3"
                    r="3.5"
                    fill="white"
                />
            </g>
        </svg>

        <span
            class="absolute bottom-3 left-3
                   rounded-lg bg-white/95 px-3 py-2
                   text-xs font-medium text-slate-600
                   shadow-sm"
        >
            Ilustrasi peta · bukan titik GPS nyata
        </span>
    </div>
</section>
