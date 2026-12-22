@php
    $currentUser = auth()->user();
    $modules = \App\Support\PermissionDefinition::modulesForUser($currentUser);
    $allPermissionKeys = \App\Support\PermissionDefinition::permissionNamesForUser($currentUser);
@endphp

<div
    x-data="{
        state: $wire.entangle('{{ $getStatePath() }}'),
        search: '',
        allKeys: @js($allPermissionKeys),
        modules: @js($modules),

        init() {
            if (!Array.isArray(this.state)) {
                this.state = this.state ? Object.values(this.state) : [];
            }
        },

        isSelected(name) {
            return Array.isArray(this.state) && this.state.includes(name);
        },

        toggle(name) {
            if (!Array.isArray(this.state)) this.state = [];
            const idx = this.state.indexOf(name);
            if (idx > -1) {
                this.state.splice(idx, 1);
            } else {
                this.state.push(name);
            }
        },

        isModuleAllSelected(moduleKey) {
            const mod = this.modules[moduleKey];
            if (!mod || !mod.permissions) return false;
            const keys = Object.keys(mod.permissions);
            return keys.length > 0 && keys.every(k => this.isSelected(k));
        },

        toggleModule(moduleKey) {
            if (!Array.isArray(this.state)) this.state = [];
            const mod = this.modules[moduleKey];
            if (!mod || !mod.permissions) return;
            const keys = Object.keys(mod.permissions);
            const allSelected = keys.every(k => this.isSelected(k));

            if (allSelected) {
                // Deselect all in module
                this.state = this.state.filter(k => !keys.includes(k));
            } else {
                // Select all in module
                keys.forEach(k => {
                    if (!this.state.includes(k)) this.state.push(k);
                });
            }
        },

        selectAll() {
            this.state = [...this.allKeys];
        },

        deselectAll() {
            this.state = [];
        },

        getSelectedCountInModule(moduleKey) {
            const mod = this.modules[moduleKey];
            if (!mod || !mod.permissions) return 0;
            return Object.keys(mod.permissions).filter(k => this.isSelected(k)).length;
        },

        get totalSelected() {
            return Array.isArray(this.state) ? this.state.length : 0;
        }
    }"
    class="perm-matrix-wrapper"
>
    <!-- Top Action Bar -->
    <div class="perm-top-bar">
        <div class="perm-counter-badge">
            <span class="perm-counter-label">{{ __('Total Izin Terpilih:') }}</span>
            <span class="perm-counter-val">
                <strong x-text="totalSelected"></strong> / {{ count($allPermissionKeys) }}
            </span>
        </div>

        <div class="perm-top-actions">
            <!-- Search Filter -->
            <div class="perm-search-box">
                <svg class="perm-search-icon" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
                </svg>
                <input
                    type="text"
                    x-model="search"
                    placeholder="{{ __('Cari hak akses...') }}"
                    class="perm-search-input"
                />
            </div>

            <button
                type="button"
                @click="selectAll()"
                class="perm-btn-toggle"
            >
                <svg style="width: 14px; height: 14px;" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                </svg>
                {{ __('Pilih Semua') }}
            </button>

            <button
                type="button"
                @click="deselectAll()"
                class="perm-btn-toggle perm-btn-danger"
            >
                {{ __('Kosongkan') }}
            </button>
        </div>
    </div>

    <!-- Grid Modules -->
    <div class="perm-modules-grid">
        @foreach ($modules as $modKey => $mod)
            <div
                class="perm-module-card"
                x-show="search === '' || '{{ strtolower($mod['label'] . ' ' . implode(' ', array_values($mod['permissions'])) . ' ' . implode(' ', array_keys($mod['permissions']))) }}'.includes(search.toLowerCase())"
            >
                <!-- Module Header -->
                <div class="perm-card-header">
                    <div>
                        <h4 class="perm-module-title">{{ __($mod['label']) }}</h4>
                        <p class="perm-module-desc">{{ __($mod['description']) }}</p>
                    </div>

                    <button
                        type="button"
                        @click="toggleModule('{{ $modKey }}')"
                        class="perm-module-toggle-btn"
                        :class="isModuleAllSelected('{{ $modKey }}') ? 'perm-toggle-active' : ''"
                    >
                        <span x-text="isModuleAllSelected('{{ $modKey }}') ? '{{ __('Batal Semua') }}' : '{{ __('Pilih Semua') }}'"></span>
                        (<span x-text="getSelectedCountInModule('{{ $modKey }}')"></span>/{{ count($mod['permissions']) }})
                    </button>
                </div>

                <!-- Module Permissions List -->
                <div class="perm-items-list">
                    @foreach ($mod['permissions'] as $permKey => $permLabel)
                        <label
                            class="perm-item-label"
                            :class="isSelected('{{ $permKey }}') ? 'perm-item-selected' : ''"
                            x-show="search === '' || '{{ strtolower($permLabel . ' ' . $permKey) }}'.includes(search.toLowerCase())"
                        >
                            <input
                                type="checkbox"
                                :checked="isSelected('{{ $permKey }}')"
                                @change="toggle('{{ $permKey }}')"
                                class="perm-checkbox"
                            />
                            <div class="perm-item-content">
                                <span class="perm-item-title">{{ __($permLabel) }}</span>
                                <span class="perm-item-key"><code>{{ $permKey }}</code></span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
