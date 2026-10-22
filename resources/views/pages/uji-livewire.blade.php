
<?php

use Livewire\Component;

new class extends Component {
    public int $count = 0;

    public function increment(): void
    {
        $this->count++;
    }
};
?>

<div class="min-h-screen bg-slate-100 p-8">
    <div class="mx-auto max-w-md rounded-xl bg-white p-6 shadow">

        <h1 class="text-2xl font-bold text-blue-600">
            Uji Livewire + Tailwind
        </h1>

        <p class="mt-4 text-slate-700">
            Jumlah klik: {{ $count }}
        </p>

        <button
            type="button"
            wire:click="increment"
            class="mt-4 rounded-lg bg-blue-600 px-4 py-2 font-semibold text-white hover:bg-blue-700"
        >
            Tambah +1
        </button>

    </div>
</div>
