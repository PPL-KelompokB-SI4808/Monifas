export default function usersNotifications(config = {}) {
    return {
        tab: config.initialTab || 'all',
        type: config.initialType || '',
        totalCount: config.totalCount ?? (config.notifications ? config.notifications.length : 0),
        unreadCount: config.unreadCount || 0,
        indexUrl: config.indexUrl || '/dashboard/users-and-access/notifications',
        notifications: config.notifications || [],
        isLoading: false,
        errorMessage: '',

        init() {
            window.addEventListener('notifications-updated', (event) => {
                if (event.detail?.source === 'dropdown' && typeof event.detail?.unreadCount === 'number') {
                    this.unreadCount = Math.max(0, event.detail.unreadCount);
                    if (this.unreadCount === 0) {
                        this.notifications.forEach((item) => {
                            item.is_read = true;
                            item.read_at = item.read_at || new Date().toISOString();
                        });
                    }
                }
            });
        },

        get csrfToken() {
            return (
                document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                config.csrfToken ||
                ''
            );
        },

        get filteredNotifications() {
            return this.notifications.filter((item) => {
                if (this.tab === 'unread' && item.is_read) {
                    return false;
                }
                if (this.tab === 'read' && !item.is_read) {
                    return false;
                }
                if (this.type && item.type !== this.type) {
                    return false;
                }
                return true;
            });
        },

        syncBell() {
            window.dispatchEvent(new CustomEvent('notifications-updated', {
                detail: {
                    unreadCount: this.unreadCount,
                    totalCount: this.totalCount,
                    source: 'page',
                },
            }));
        },

        applyFilters() {
            const url = new URL(this.indexUrl, window.location.origin);
            if (this.tab && this.tab !== 'all') {
                url.searchParams.set('filter', this.tab);
            }
            if (this.type) {
                url.searchParams.set('type', this.type);
            }
            window.location.href = url.toString();
        },

        setTab(newTab) {
            if (this.tab === newTab) return;
            this.tab = newTab;
            this.applyFilters();
        },

        setType(newType) {
            this.type = newType || '';
            this.applyFilters();
        },

        getTypeLabel(type) {
            const map = {
                ReportStatusChanged: 'Status Laporan Berubah',
                report_status_changed: 'Status Laporan Berubah',
                NewAssignment: 'Penugasan Baru',
                new_assignment: 'Penugasan Baru',
                SlaWarning: 'Peringatan SLA',
                sla_warning: 'Peringatan SLA',
                SystemAlert: 'Peringatan Sistem',
                system_alert: 'Peringatan Sistem',
            };
            return map[type] || 'Notifikasi';
        },

        getTypeBadgeClasses(type) {
            const map = {
                ReportStatusChanged: 'bg-primary/10 text-primary-hover border-primary/20',
                report_status_changed: 'bg-primary/10 text-primary-hover border-primary/20',
                NewAssignment: 'bg-secondary text-foreground border-border',
                new_assignment: 'bg-secondary text-foreground border-border',
                SlaWarning: 'bg-warning/10 text-foreground border-warning/30',
                sla_warning: 'bg-warning/10 text-foreground border-warning/30',
                SystemAlert: 'bg-error/10 text-error border-error/25',
                system_alert: 'bg-error/10 text-error border-error/25',
            };
            return map[type] || 'bg-secondary text-foreground border-border';
        },

        formatDate(dateString) {
            if (!dateString) return '';
            try {
                const date = new Date(dateString);
                return date.toLocaleDateString('id-ID', {
                    day: 'numeric',
                    month: 'short',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                });
            } catch (e) {
                return dateString;
            }
        },

        async markAsRead(id, actionUrl = null) {
            const index = this.notifications.findIndex((n) => n.id === id);
            if (index === -1 || this.isLoading) return;

            this.errorMessage = '';
            this.isLoading = true;

            const wasUnread = !this.notifications[index].is_read;
            if (wasUnread) {
                this.notifications[index].is_read = true;
                this.notifications[index].read_at = new Date().toISOString();
                this.unreadCount = Math.max(0, this.unreadCount - 1);
                this.syncBell();
            }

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
                    throw new Error('Gagal menandai notifikasi');
                }

                const data = await response.json();
                if (typeof data.unreadCount === 'number') {
                    this.unreadCount = data.unreadCount;
                    this.syncBell();
                }

                if (actionUrl) {
                    window.location.href = actionUrl;
                }
            } catch (error) {
                console.error('Gagal memperbarui status notifikasi:', error);
                if (wasUnread) {
                    this.notifications[index].is_read = false;
                    this.notifications[index].read_at = null;
                    this.unreadCount++;
                    this.syncBell();
                }
                this.errorMessage = 'Gagal menandai notifikasi sebagai dibaca. Silakan coba lagi.';
            } finally {
                this.isLoading = false;
            }
        },

        async markAllAsRead() {
            if (this.unreadCount === 0 || this.isLoading) return;

            this.errorMessage = '';
            this.isLoading = true;

            const prevNotifications = JSON.parse(JSON.stringify(this.notifications));
            const prevCount = this.unreadCount;

            this.notifications.forEach((item) => {
                item.is_read = true;
                item.read_at = new Date().toISOString();
            });
            this.unreadCount = 0;
            this.syncBell();

            try {
                const response = await fetch('/dashboard/users-and-access/notifications/mark-all-read', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                });

                if (!response.ok) {
                    throw new Error('Gagal menandai semua notifikasi');
                }

                const data = await response.json();
                if (typeof data.unreadCount === 'number') {
                    this.unreadCount = data.unreadCount;
                    this.syncBell();
                }
            } catch (error) {
                console.error('Gagal menandai semua notifikasi:', error);
                this.notifications = prevNotifications;
                this.unreadCount = prevCount;
                this.syncBell();
                this.errorMessage = 'Gagal menandai semua notifikasi sebagai dibaca. Silakan coba lagi.';
            } finally {
                this.isLoading = false;
            }
        },

        async deleteNotification(id) {
            const item = this.notifications.find((n) => n.id === id);
            if (!item || this.isLoading) return;

            this.errorMessage = '';
            this.isLoading = true;

            const prevNotifications = [...this.notifications];
            const prevTotal = this.totalCount;
            const wasUnread = !item.is_read;

            this.notifications = this.notifications.filter((n) => n.id !== id);
            this.totalCount = Math.max(0, this.totalCount - 1);
            if (wasUnread) {
                this.unreadCount = Math.max(0, this.unreadCount - 1);
            }
            this.syncBell();

            try {
                const response = await fetch(`/dashboard/users-and-access/notifications/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                });

                if (!response.ok) {
                    throw new Error('Gagal menghapus notifikasi');
                }

                const data = await response.json();
                if (typeof data.unreadCount === 'number') {
                    this.unreadCount = data.unreadCount;
                }
                if (typeof data.totalCount === 'number') {
                    this.totalCount = data.totalCount;
                }
                this.syncBell();
            } catch (error) {
                console.error('Gagal menghapus notifikasi:', error);
                this.notifications = prevNotifications;
                this.totalCount = prevTotal;
                if (wasUnread) {
                    this.unreadCount++;
                }
                this.syncBell();
                this.errorMessage = 'Gagal menghapus notifikasi. Silakan coba lagi.';
            } finally {
                this.isLoading = false;
            }
        },

        async clearAll() {
            if (this.notifications.length === 0 || this.isLoading) return;

            this.errorMessage = '';
            this.isLoading = true;

            const prevNotifications = [...this.notifications];
            const prevCount = this.unreadCount;
            const prevTotal = this.totalCount;

            this.notifications = [];
            this.unreadCount = 0;
            this.totalCount = 0;
            this.syncBell();

            try {
                const response = await fetch('/dashboard/users-and-access/notifications/clear-all', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                });

                if (!response.ok) {
                    throw new Error('Gagal membersihkan notifikasi');
                }
            } catch (error) {
                console.error('Gagal membersihkan notifikasi:', error);
                this.notifications = prevNotifications;
                this.unreadCount = prevCount;
                this.totalCount = prevTotal;
                this.syncBell();
                this.errorMessage = 'Gagal membersihkan semua notifikasi. Silakan coba lagi.';
            } finally {
                this.isLoading = false;
            }
        },
    };
}

