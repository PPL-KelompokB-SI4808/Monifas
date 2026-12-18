<x-layouts.dashboard title="Pusat Notifikasi">
    <div
        class="space-y-6"
        x-data="usersNotifications({
            initialTab: '{{ $currentFilter }}',
            initialType: '{{ $currentType ?? '' }}',
            totalCount: {{ $totalCount ?? $notifications->total() }},
            unreadCount: {{ $unreadCount }},
            indexUrl: '{{ route('users-and-access.notifications.index') }}',
            notifications: {{ \Illuminate\Support\Js::from($notifications->items()) }}
        })"
    >
        <!-- Page Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-foreground flex items-center gap-2">
                    <x-lucide-bell class="h-5 w-5 text-primary-hover" aria-hidden="true" />
                    <span>Pusat Notifikasi Sistem</span>
                </h1>
                <p class="text-xs text-muted-foreground mt-0.5">
                    Pantau peringatan sistem, pembaruan status laporan, dan penugasan operasional MONIFAS.
                </p>
            </div>

            <!-- Global Actions -->
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    dusk="notifications-mark-all-btn"
                    @click="markAllAsRead()"
                    :disabled="unreadCount === 0 || isLoading"
                    class="inline-flex min-h-11 sm:min-h-9 items-center gap-1.5 rounded-md border border-border bg-surface px-3 py-1.5 text-xs font-medium text-foreground hover:bg-secondary transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                >
                    <x-lucide-check-check class="h-3.5 w-3.5 text-primary-hover" aria-hidden="true" />
                    <span>Tandai Semua Dibaca</span>
                </button>

                <button
                    type="button"
                    dusk="notifications-clear-all-btn"
                    @click="clearAll()"
                    :disabled="notifications.length === 0 || isLoading"
                    class="inline-flex min-h-11 sm:min-h-9 items-center gap-1.5 rounded-md border border-error/30 bg-error/10 px-3 py-1.5 text-xs font-medium text-error hover:bg-error/15 transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                >
                    <x-lucide-trash-2 class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>Bersihkan Semua</span>
                </button>
            </div>
        </div>

        <!-- Flash Messages -->
        @if (session('status'))
            <div role="status" class="flex items-center gap-2 rounded-xl border border-success/30 bg-success/10 px-4 py-3 text-xs font-medium text-foreground">
                <x-lucide-check-circle-2 class="h-4 w-4 shrink-0 text-success" aria-hidden="true" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <!-- Error State -->
        <div
            x-show="errorMessage !== ''"
            x-cloak
            role="alert"
            class="flex items-center justify-between gap-3 rounded-xl border border-error/30 bg-error/10 px-4 py-3 text-xs font-medium text-foreground"
        >
            <div class="flex items-center gap-2">
                <x-lucide-alert-circle class="h-4 w-4 shrink-0 text-error" aria-hidden="true" />
                <span x-text="errorMessage"></span>
            </div>
            <button
                type="button"
                @click="errorMessage = ''"
                aria-label="Tutup pesan kesalahan"
                class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-md text-muted-foreground hover:bg-surface hover:text-foreground cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
            >
                <x-lucide-x class="h-4 w-4" aria-hidden="true" />
            </button>
        </div>

        <!-- Loading State -->
        <div
            x-show="isLoading"
            x-cloak
            role="status"
            aria-live="polite"
            class="flex items-center gap-2 rounded-xl border border-border bg-surface px-4 py-2.5 text-xs text-muted-foreground"
        >
            <x-lucide-loader-2 class="h-4 w-4 animate-spin text-primary-hover" aria-hidden="true" />
            <span>Memperbarui status notifikasi...</span>
        </div>

        <!-- Filter Tabs & Type Filter -->
        <div class="flex flex-col gap-3 border-b border-border sm:flex-row sm:items-center sm:justify-between">
            <nav class="-mb-px flex gap-4 sm:gap-6 overflow-x-auto" aria-label="Filter status notifikasi">
                <button
                    type="button"
                    dusk="notifications-tab-all"
                    @click="setTab('all')"
                    :disabled="isLoading"
                    class="inline-flex min-h-11 items-center gap-2 border-b-2 py-2.5 text-xs font-medium whitespace-nowrap transition-colors cursor-pointer disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    :class="tab === 'all' ? 'border-primary-hover text-primary-hover font-semibold' : 'border-transparent text-muted-foreground hover:border-border hover:text-foreground'"
                >
                    <span>Semua Notifikasi</span>
                    <span
                        class="rounded px-2 py-0.5 text-[10px] font-semibold"
                        :class="tab === 'all' ? 'bg-primary/10 text-primary-hover' : 'bg-muted text-muted-foreground'"
                        x-text="totalCount"
                    ></span>
                </button>

                <button
                    type="button"
                    dusk="notifications-tab-unread"
                    @click="setTab('unread')"
                    :disabled="isLoading"
                    class="inline-flex min-h-11 items-center gap-2 border-b-2 py-2.5 text-xs font-medium whitespace-nowrap transition-colors cursor-pointer disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    :class="tab === 'unread' ? 'border-primary-hover text-primary-hover font-semibold' : 'border-transparent text-muted-foreground hover:border-border hover:text-foreground'"
                >
                    <span>Belum Dibaca</span>
                    <span
                        class="rounded px-2 py-0.5 text-[10px] font-semibold"
                        :class="unreadCount > 0 ? 'bg-primary-hover text-primary-foreground' : 'bg-muted text-muted-foreground'"
                        x-text="unreadCount"
                    ></span>
                </button>

                <button
                    type="button"
                    dusk="notifications-tab-read"
                    @click="setTab('read')"
                    :disabled="isLoading"
                    class="inline-flex min-h-11 items-center gap-2 border-b-2 py-2.5 text-xs font-medium whitespace-nowrap transition-colors cursor-pointer disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    :class="tab === 'read' ? 'border-primary-hover text-primary-hover font-semibold' : 'border-transparent text-muted-foreground hover:border-border hover:text-foreground'"
                >
                    <span>Telah Dibaca</span>
                </button>
            </nav>

            <div class="pb-2 sm:pb-1">
                <label for="notification-type-filter" class="sr-only">Filter Tipe Notifikasi</label>
                <select
                    id="notification-type-filter"
                    x-model="type"
                    @change="setType(type)"
                    :disabled="isLoading"
                    class="min-h-11 sm:min-h-9 w-full sm:w-auto rounded-md border border-border bg-surface px-3 py-1.5 text-xs text-foreground cursor-pointer focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                >
                    <option value="">Semua Tipe Notifikasi</option>
                    @foreach ($notificationTypes ?? [] as $notifType)
                        <option value="{{ $notifType->value }}" @selected(($currentType ?? '') === $notifType->value)>
                            {{ $notifType->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Notification List Area -->
        <div class="space-y-3" :aria-busy="isLoading">
            <template x-for="item in filteredNotifications" :key="item.id">
                <div
                    :dusk="`notification-item-${item.id}`"
                    class="relative flex flex-col sm:flex-row sm:items-start justify-between gap-4 rounded-xl border border-border bg-surface p-4 transition-colors"
                    :class="!item.is_read ? 'bg-primary/5 border-primary/25' : ''"
                >
                    <div class="flex items-start gap-3.5 min-w-0 flex-1">
                        <!-- Type Icon -->
                        <div
                            class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-md border"
                            :class="getTypeBadgeClasses(item.type)"
                            aria-hidden="true"
                        >
                            <template x-if="item.type === 'report_status_changed' || item.type === 'ReportStatusChanged'">
                                <x-lucide-file-text class="h-4 w-4" aria-hidden="true" />
                            </template>
                            <template x-if="item.type === 'new_assignment' || item.type === 'NewAssignment'">
                                <x-lucide-user-check class="h-4 w-4" aria-hidden="true" />
                            </template>
                            <template x-if="item.type === 'sla_warning' || item.type === 'SlaWarning'">
                                <x-lucide-clock-alert class="h-4 w-4" aria-hidden="true" />
                            </template>
                            <template x-if="item.type === 'system_alert' || item.type === 'SystemAlert'">
                                <x-lucide-alert-triangle class="h-4 w-4" aria-hidden="true" />
                            </template>
                        </div>

                        <!-- Content Details -->
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                <span
                                    class="rounded px-2 py-0.5 text-[10px] font-semibold border"
                                    :class="getTypeBadgeClasses(item.type)"
                                    x-text="getTypeLabel(item.type)"
                                ></span>

                                <template x-if="!item.is_read">
                                    <span class="inline-flex items-center gap-1 rounded bg-primary/10 px-2 py-0.5 text-[10px] font-semibold text-primary-hover">
                                        <span class="h-1.5 w-1.5 rounded-full bg-primary-hover" aria-hidden="true"></span>
                                        <span>Baru</span>
                                    </span>
                                </template>

                                <span class="text-xs text-muted-foreground" x-text="formatDate(item.created_at)"></span>
                            </div>

                            <h3 class="text-sm font-semibold text-foreground leading-snug" x-text="item.title"></h3>
                            <p class="mt-1 text-xs text-muted-foreground whitespace-pre-line" x-text="item.message"></p>

                            <!-- Optional Action URL -->
                            <template x-if="item.action_url">
                                <div class="mt-2.5">
                                    <button
                                        type="button"
                                        :dusk="`notification-detail-${item.id}`"
                                        :disabled="isLoading"
                                        @click="markAsRead(item.id, item.action_url)"
                                        class="inline-flex min-h-11 sm:min-h-8 items-center gap-1.5 rounded-md text-xs font-semibold text-primary-hover hover:underline cursor-pointer disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    >
                                        <span>Buka Tautan Rincian</span>
                                        <x-lucide-arrow-right class="h-3.5 w-3.5" aria-hidden="true" />
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Individual Item Actions -->
                    <div class="flex items-center gap-2 self-end sm:self-start shrink-0 pt-2 sm:pt-0">
                        <template x-if="!item.is_read">
                            <button
                                type="button"
                                :dusk="`notification-mark-read-${item.id}`"
                                :disabled="isLoading"
                                @click="markAsRead(item.id)"
                                title="Tandai sebagai sudah dibaca"
                                class="inline-flex min-h-11 sm:min-h-9 items-center gap-1 rounded-md border border-border bg-surface px-3 py-1.5 text-xs font-medium text-foreground hover:bg-secondary transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            >
                                <x-lucide-check class="h-3.5 w-3.5 text-primary-hover" aria-hidden="true" />
                                <span>Tandai Dibaca</span>
                            </button>
                        </template>

                        <button
                            type="button"
                            :dusk="`notification-delete-${item.id}`"
                            :disabled="isLoading"
                            @click="deleteNotification(item.id)"
                            title="Hapus notifikasi"
                            aria-label="Hapus notifikasi"
                            class="inline-flex min-h-11 min-w-11 sm:min-h-9 sm:min-w-9 items-center justify-center rounded-md text-muted-foreground hover:bg-error/10 hover:text-error transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        >
                            <x-lucide-trash-2 class="h-4 w-4" aria-hidden="true" />
                        </button>
                    </div>
                </div>
            </template>

            <!-- Empty State -->
            <div
                x-show="filteredNotifications.length === 0"
                dusk="notifications-empty-state"
                class="rounded-xl border border-dashed border-border bg-surface py-12 px-4 text-center"
            >
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-muted">
                    <x-lucide-bell-off class="h-6 w-6 text-muted-foreground" aria-hidden="true" />
                </div>
                <h3 class="mt-3 text-sm font-semibold text-foreground">Tidak Ada Notifikasi</h3>
                <p class="mt-1 text-xs text-muted-foreground max-w-sm mx-auto">
                    <span x-show="tab === 'unread'">Tidak ada notifikasi yang belum dibaca. Semua tugas operasional Anda telah diperbarui.</span>
                    <span x-show="tab === 'read'">Belum ada notifikasi yang telah dibaca pada filter saat ini.</span>
                    <span x-show="tab === 'all'">Belum ada notifikasi atau peringatan operasional yang tercatat untuk akun Anda.</span>
                </p>
            </div>
        </div>

        <!-- Pagination -->
        @if ($notifications->hasPages())
            <div class="pt-4 border-t border-border">
                {{ $notifications->links() }}
            </div>
        @endif
    </div>
</x-layouts.dashboard>
