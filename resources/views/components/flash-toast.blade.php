{{-- ===== POPUP TOAST BERHASIL (HIJAU) ===== --}}
@if(session('success'))
<div x-data="{ show: true }"
     x-show="show"
     x-cloak
     x-init="setTimeout(() => show = false, 4000)"
     x-transition:enter="transform ease-out duration-300 transition"
     x-transition:enter-start="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-4"
     x-transition:enter-end="translate-y-0 opacity-100 sm:translate-x-0"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed top-5 right-5 z-50 flex items-center w-full max-w-md p-4 space-x-3 text-white bg-emerald-600 rounded-2xl shadow-xl ring-1 ring-black/5"
     role="alert">
    <div class="inline-flex items-center justify-center flex-shrink-0 w-9 h-9 bg-white/20 rounded-xl">
        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
        </svg>
    </div>
    <div class="flex-1 text-sm font-medium">
        <p class="font-bold text-emerald-100 text-xs uppercase tracking-wider">Berhasil Disimpan</p>
        <p class="mt-0.5 leading-snug">{{ session('success') }}</p>
    </div>
    <button @click="show = false" type="button" class="text-white/80 hover:text-white rounded-lg p-1.5 inline-flex h-8 w-8 items-center justify-center">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
        </svg>
    </button>
</div>
@endif

{{-- ===== POPUP TOAST GAGAL / ERROR (MERAH) ===== --}}
@if(session('error') || (isset($errors) && $errors->any()))
<div x-data="{ show: true }"
     x-show="show"
     x-cloak
     x-init="setTimeout(() => show = false, 5000)"
     x-transition:enter="transform ease-out duration-300 transition"
     x-transition:enter-start="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-4"
     x-transition:enter-end="translate-y-0 opacity-100 sm:translate-x-0"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed top-5 right-5 z-50 flex items-center w-full max-w-md p-4 space-x-3 text-white bg-rose-600 rounded-2xl shadow-xl ring-1 ring-black/5"
     role="alert">
    <div class="inline-flex items-center justify-center flex-shrink-0 w-9 h-9 bg-white/20 rounded-xl">
        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>
        </svg>
    </div>
    <div class="flex-1 text-sm font-medium">
        <p class="font-bold text-rose-100 text-xs uppercase tracking-wider">Gagal / Terjadi Kesalahan</p>
        <p class="mt-0.5 leading-snug">
            {{ session('error') ?? $errors->first() }}
        </p>
    </div>
    <button @click="show = false" type="button" class="text-white/80 hover:text-white rounded-lg p-1.5 inline-flex h-8 w-8 items-center justify-center">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
        </svg>
    </button>
</div>
@endif

