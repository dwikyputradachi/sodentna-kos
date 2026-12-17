@php
    $popupType = null;
    $popupTitle = '';
    $popupMessages = [];

    if (session('ok')) {
        $popupType = 'success';
        $popupTitle = session('popup_title', 'Berhasil');
        $popupMessages = [session('ok')];
    } elseif (session('status')) {
        $popupType = 'success';
        $popupTitle = session('popup_title', 'Informasi');
        $popupMessages = [session('status')];
    } elseif (session('warn')) {
        $popupType = 'warning';
        $popupTitle = session('popup_title', 'Perhatian');
        $popupMessages = [session('warn')];
    } elseif (session('err')) {
        $popupType = 'error';
        $popupTitle = session('popup_title', 'Gagal');
        $popupMessages = [session('err')];
    } elseif ($errors->any()) {
        $popupType = 'error';
        $popupTitle = 'Periksa Kembali Data Anda';
        $popupMessages = $errors->all();
    }
@endphp

@if ($popupType)
    <div
        x-data="{ show: true }"
        x-show="show"
        x-cloak
        @keydown.escape.window="show = false"
        class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-2xs"
    >
        <div
            @click.outside="show = false"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-2xl"
        >
            {{-- Ikon Status --}}
            @if ($popupType === 'success')
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                    <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                </div>
            @elseif ($popupType === 'warning')
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-100 text-amber-600">
                    <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                    </svg>
                </div>
            @else
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-red-100 text-red-600">
                    <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                </div>
            @endif

            <h3 class="mt-4 text-lg font-bold text-navy">{{ $popupTitle }}</h3>

            @if (count($popupMessages) === 1)
                <p class="mt-1.5 text-sm leading-relaxed text-slate-600">{{ $popupMessages[0] }}</p>
            @else
                <ul class="mt-2.5 space-y-1 rounded-xl bg-red-50/70 p-3 text-left text-xs text-red-700 list-disc pl-6">
                    @foreach ($popupMessages as $msg)
                        <li>{{ $msg }}</li>
                    @endforeach
                </ul>
            @endif

            <div class="mt-6">
                <button
                    type="button"
                    @click="show = false"
                    autofocus
                    class="w-full rounded-xl px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition {{ $popupType === 'success' ? 'bg-brand hover:bg-brand-700' : ($popupType === 'warning' ? 'bg-amber-500 hover:bg-amber-600' : 'bg-red-600 hover:bg-red-700') }}"
                >
                    Mengerti / Tutup
                </button>
            </div>
        </div>
    </div>
@endif