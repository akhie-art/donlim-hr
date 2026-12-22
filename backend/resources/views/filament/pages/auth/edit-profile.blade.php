<x-filament-panels::page>
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/admin-profile/index.jsx'])

    <script id="admin-profile-props" type="application/json">
        @json($this->getProfileProps())
    </script>

    <div id="admin-profile-root" wire:ignore>
        <div class="flex items-center justify-center rounded-2xl border border-slate-200 bg-white py-16 text-sm text-slate-500 dark:border-white/10 dark:bg-gray-900">
            Memuat Profil Akun...
        </div>
    </div>
</x-filament-panels::page>
