@php
    $user = auth()->user();
    $unreadCount = $user ? $user->notifications()->where('is_read', false)->count() : 0;
    $recentNotifications = $user ? $user->notifications()->latest('id')->take(5)->get() : collect();
@endphp

<div
    class="relative"
    x-data="{
        notifOpen: false,
        unreadCount: {{ $unreadCount }},
        readIds: [],
        isLoading: false,
        errorMessage: '',
        get csrfToken() {
            return document.querySelector('meta[name=&quot;csrf-token&quot;]')?.getAttribute('content') || '';
        },
        isRead(id, initialRead) {
            return initialRead || this.readIds.includes(id);
        },
        syncUnread(count) {
            this.unreadCount = Math.max(0, Number(count) || 0);
            window.dispatchEvent(new CustomEvent('notifications-updated', {
                detail: { unreadCount: this.unreadCount, source: 'dropdown' },
            }));
        },
        closeDropdown() {
            if (this.notifOpen) {
                this.notifOpen = false;
                this.$nextTick(() => this.$refs.bellButton?.focus());
            }
        },
        async markOne(id, actionUrl = null, initialRead = false) {
            this.errorMessage = '';
            if (!this.isRead(id, initialRead)) {
                this.isLoading = true;
                this.readIds.push(id);
                this.syncUnread(this.unreadCount - 1);
                try {
                    const response = await fetch(`/dashboard/users-and-access/notifications/${id}/read`, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                    });
                    if (!response.ok) {
                        throw new Error('Gagal memperbarui status notifikasi.');
                    }
                    const data = await response.json();
                    if (typeof data.unreadCount === 'number') {
                        this.syncUnread(data.unreadCount);
                    }
                } catch (e) {
                    this.readIds = this.readIds.filter((itemId) => itemId !== id);
                    this.syncUnread(this.unreadCount + 1);
                    this.errorMessage = 'Gagal menandai notifikasi sebagai dibaca. Silakan coba lagi.';
                    this.isLoading = false;
                    return;
                } finally {
                    this.isLoading = false;
                }
            }
            if (actionUrl) {
                window.location.href = actionUrl;
            }
        },
        async markAll() {
            if (this.unreadCount === 0 || this.isLoading) return;
            this.errorMessage = '';
            this.isLoading = true;
            const prevUnread = this.unreadCount;
            const prevReadIds = [...this.readIds];
            this.readIds = @js($recentNotifications->pluck('id')->all());
            this.syncUnread(0);
            try {
                const response = await fetch('{{ route('users-and-access.notifications.mark-all-read') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                });
                if (!response.ok) {
                    throw new Error('Gagal menandai semua notifikasi.');
                }
            } catch (e) {
                this.readIds = prevReadIds;
                this.syncUnread(prevUnread);
                this.errorMessage = 'Gagal menandai semua notifikasi. Silakan coba lagi.';
            } finally {
                this.isLoading = false;
            }
        }
    }"
    @keydown.escape.window="closeDropdown()"
    @notifications-updated.window="if ($event.detail?.source !== 'dropdown' && typeof $event.detail?.unreadCount === 'number') { unreadCount = Math.max(0, $event.detail.unreadCount); }"
>
    <!-- Bell Button -->
    <button
        type="button"
        dusk="notification-bell-button"
        x-ref="bellButton"
        @click="notifOpen = !notifOpen"
        class="relative inline-flex min-h-11 min-w-11 sm:min-h-9 sm:min-w-9 items-center justify-center rounded-md p-2 text-muted-foreground hover:bg-secondary hover:text-foreground transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
        aria-label="Pusat Notifikasi"
        aria-haspopup="true"
        :aria-expanded="notifOpen"
    >
        <x-lucide-bell class="h-4 w-4" aria-hidden="true" />
        <span
            x-show="unreadCount > 0"
            x-cloak
            x-text="unreadCount > 9 ? '9+' : unreadCount"
            data-testid="notification-bell-badge"
            dusk="notification-bell-badge"
            class="absolute top-0.5 right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-primary-hover px-1 text-[10px] font-bold text-primary-foreground"
        >
            {{ $unreadCount > 9 ? '9+' : $unreadCount }}
        </span>
    </button>

    <!-- Dropdown Panel -->
    <div
        x-show="notifOpen"
        x-cloak
        dusk="notification-dropdown-panel"
        @click.away="notifOpen = false"
        role="region"
        aria-label="Daftar Notifikasi Sistem"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute right-0 top-12 z-50 w-80 sm:w-96 rounded-lg border border-border bg-surface shadow-lg overflow-hidden"
    >
        <!-- Header -->
        <div class="flex items-center justify-between border-b border-border px-4 py-3 bg-muted/40">
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-foreground">Notifikasi Sistem</span>
                <span
                    x-show="unreadCount > 0"
                    x-cloak
                    x-text="`${unreadCount} Baru`"
                    class="rounded-full bg-primary/10 px-2 py-0.5 text-[10px] font-semibold text-primary-hover"
                >
                    {{ $unreadCount }} Baru
                </span>
            </div>

            <button
                type="button"
                dusk="notification-dropdown-mark-all"
                x-show="unreadCount > 0"
                x-cloak
                :disabled="isLoading"
                @click="markAll()"
                class="inline-flex min-h-11 sm:min-h-7 items-center rounded-md px-2 text-xs font-medium text-primary-hover hover:bg-secondary hover:underline cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
            >
                Tandai dibaca
            </button>
        </div>

        <!-- Error Banner -->
        <div
            x-show="errorMessage !== ''"
            x-cloak
            role="alert"
            class="flex items-center justify-between gap-2 border-b border-error/20 bg-error/10 px-4 py-2 text-xs text-foreground"
        >
            <span x-text="errorMessage"></span>
            <button
                type="button"
                @click="errorMessage = ''"
                aria-label="Tutup pesan kesalahan"
                class="rounded-md p-1 text-muted-foreground hover:text-foreground cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
            >
                <x-lucide-x class="h-3.5 w-3.5" aria-hidden="true" />
            </button>
        </div>

        <!-- Notification List -->
        <div class="max-h-80 overflow-y-auto divide-y divide-border" :aria-busy="isLoading">
            @forelse ($recentNotifications as $notification)
                <div
                    class="p-3 transition-colors hover:bg-muted/40"
                    :class="!isRead({{ $notification->id }}, {{ $notification->is_read ? 'true' : 'false' }}) ? 'bg-primary/5' : ''"
                >
                    <div class="flex items-start gap-3">
                        <!-- Icon -->
                        <div class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-md border {{ $notification->type->badgeClasses() }}" aria-hidden="true">
                            @if ($notification->type->value === 'report_status_changed')
                                <x-lucide-file-text class="h-3.5 w-3.5" aria-hidden="true" />
                            @elseif ($notification->type->value === 'new_assignment')
                                <x-lucide-user-check class="h-3.5 w-3.5" aria-hidden="true" />
                            @elseif ($notification->type->value === 'sla_warning')
                                <x-lucide-clock-alert class="h-3.5 w-3.5" aria-hidden="true" />
                            @else
                                <x-lucide-alert-triangle class="h-3.5 w-3.5" aria-hidden="true" />
                            @endif
                        </div>

                        <!-- Content -->
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-xs font-semibold text-foreground truncate">
                                    {{ $notification->title }}
                                </span>
                                <span
                                    x-show="!isRead({{ $notification->id }}, {{ $notification->is_read ? 'true' : 'false' }})"
                                    aria-hidden="true"
                                    class="h-2 w-2 shrink-0 rounded-full bg-primary-hover"
                                ></span>
                            </div>
                            <p class="mt-0.5 text-xs text-muted-foreground line-clamp-2">
                                {{ $notification->message }}
                            </p>
                            <div class="mt-1.5 flex items-center justify-between text-[11px] text-muted-foreground">
                                <span>{{ $notification->created_at->diffForHumans() }}</span>
                                <div class="flex items-center gap-1">
                                    @if ($notification->action_url)
                                        <a
                                            href="{{ $notification->action_url }}"
                                            dusk="notification-dropdown-detail-{{ $notification->id }}"
                                            @click.prevent="markOne({{ $notification->id }}, @js($notification->action_url), {{ $notification->is_read ? 'true' : 'false' }})"
                                            class="inline-flex min-h-11 sm:min-h-7 items-center rounded-md px-2 font-medium text-primary-hover hover:bg-secondary hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                        >
                                            Rincian
                                        </a>
                                    @endif
                                    <button
                                        type="button"
                                        dusk="notification-dropdown-mark-{{ $notification->id }}"
                                        x-show="!isRead({{ $notification->id }}, {{ $notification->is_read ? 'true' : 'false' }})"
                                        :disabled="isLoading"
                                        @click="markOne({{ $notification->id }}, null, {{ $notification->is_read ? 'true' : 'false' }})"
                                        class="inline-flex min-h-11 sm:min-h-7 items-center rounded-md px-2 font-medium text-foreground hover:bg-secondary cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    >
                                        Tandai
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center px-4">
                    <x-lucide-bell-off class="mx-auto h-8 w-8 text-muted-foreground" aria-hidden="true" />
                    <p class="mt-2 text-xs font-medium text-foreground">Tidak Ada Notifikasi</p>
                    <p class="text-xs text-muted-foreground mt-0.5">Semua peringatan dan tugas telah diperbarui.</p>
                </div>
            @endforelse
        </div>

        <!-- Footer -->
        <div class="border-t border-border p-2 bg-muted/20 text-center">
            <a
                href="{{ route('users-and-access.notifications.index') }}"
                dusk="notification-view-all-link"
                class="inline-flex min-h-11 sm:min-h-9 items-center justify-center gap-1.5 rounded-md text-xs font-medium text-primary-hover hover:bg-secondary hover:underline px-3 w-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
            >
                <span>Lihat Semua Notifikasi</span>
                <x-lucide-arrow-right class="h-3.5 w-3.5" aria-hidden="true" />
            </a>
        </div>
    </div>
</div>
