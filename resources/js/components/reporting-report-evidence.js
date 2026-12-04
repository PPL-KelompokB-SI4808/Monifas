export default function reportingReportEvidence(config = {}) {
    return {
        uploadUrl: config.uploadUrl || '',
        csrfToken: config.csrfToken || '',
        caption: '',
        isDragging: false,
        isUploading: false,
        queue: [],

        allowedExtensions: ['jpg', 'jpeg', 'png', 'webp', 'mp4', 'webm', 'mp3', 'wav', 'ogg', 'm4a'],
        maxBytesByType: {
            image: 5 * 1024 * 1024,
            audio: 10 * 1024 * 1024,
            video: 25 * 1024 * 1024,
        },

        handleDrop(event) {
            this.isDragging = false;
            const files = event.dataTransfer?.files;
            if (files && files.length > 0) {
                this.enqueueFiles(files);
            }
        },

        handleFileInput(event) {
            const files = event.target?.files;
            if (files && files.length > 0) {
                this.enqueueFiles(files);
                event.target.value = '';
            }
        },

        enqueueFiles(fileList) {
            Array.from(fileList).forEach((file) => {
                const validationError = this.validateFile(file);
                this.queue.push({
                    id: `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
                    file,
                    name: file.name,
                    sizeLabel: this.formatBytes(file.size),
                    mediaType: this.detectMediaType(file),
                    progress: 0,
                    status: validationError ? 'error' : 'pending',
                    error: validationError || '',
                });
            });
        },

        detectMediaType(file) {
            const mime = (file.type || '').toLowerCase();
            if (mime.startsWith('image/')) return 'image';
            if (mime.startsWith('video/')) return 'video';
            if (mime.startsWith('audio/')) return 'audio';

            const ext = (file.name.split('.').pop() || '').toLowerCase();
            if (['jpg', 'jpeg', 'png', 'webp'].includes(ext)) return 'image';
            if (['mp4', 'webm'].includes(ext)) return 'video';
            if (['mp3', 'wav', 'ogg', 'm4a'].includes(ext)) return 'audio';

            return 'unknown';
        },

        validateFile(file) {
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            if (!this.allowedExtensions.includes(ext)) {
                return 'Format tidak didukung. Gunakan jpg, png, webp, mp4, webm, mp3, wav, ogg, atau m4a.';
            }

            const mediaType = this.detectMediaType(file);
            const maxBytes = this.maxBytesByType[mediaType];
            if (maxBytes && file.size > maxBytes) {
                const maxMb = Math.round(maxBytes / (1024 * 1024));
                return `Ukuran file melebihi batas maksimal ${maxMb} MB untuk tipe ${mediaType}.`;
            }

            return null;
        },

        removeItem(id) {
            if (this.isUploading) return;
            this.queue = this.queue.filter((item) => item.id !== id);
        },

        clearCompleted() {
            this.queue = this.queue.filter((item) => item.status !== 'done');
        },

        get pendingCount() {
            return this.queue.filter((item) => item.status === 'pending').length;
        },

        get hasCompleted() {
            return this.queue.some((item) => item.status === 'done');
        },

        async uploadAll() {
            if (this.isUploading || this.pendingCount === 0 || !this.uploadUrl) {
                return;
            }

            this.isUploading = true;
            let anySuccess = false;

            for (const item of this.queue) {
                if (item.status !== 'pending') continue;

                try {
                    await this.uploadSingleItem(item);
                    anySuccess = true;
                } catch {
                    // Error already stored on item
                }
            }

            this.isUploading = false;

            if (anySuccess && this.queue.every((item) => item.status === 'done')) {
                window.location.reload();
            }
        },

        uploadSingleItem(item) {
            return new Promise((resolve, reject) => {
                item.status = 'uploading';
                item.progress = 0;
                item.error = '';

                const formData = new FormData();
                formData.append('file', item.file);
                if (this.caption && this.caption.trim() !== '') {
                    formData.append('caption', this.caption.trim());
                }

                const xhr = new XMLHttpRequest();
                xhr.open('POST', this.uploadUrl, true);
                xhr.setRequestHeader('Accept', 'application/json');
                if (this.csrfToken) {
                    xhr.setRequestHeader('X-CSRF-TOKEN', this.csrfToken);
                }

                xhr.upload.onprogress = (event) => {
                    if (event.lengthComputable) {
                        item.progress = Math.round((event.loaded / event.total) * 100);
                    }
                };

                xhr.onload = () => {
                    if (xhr.status >= 200 && xhr.status < 300) {
                        item.progress = 100;
                        item.status = 'done';
                        resolve();
                        return;
                    }

                    item.status = 'error';
                    try {
                        const payload = JSON.parse(xhr.responseText);
                        const firstValidationError = payload?.errors?.file?.[0] || payload?.message;
                        item.error = firstValidationError || 'Gagal mengunggah bukti.';
                    } catch {
                        item.error = `Gagal mengunggah (HTTP ${xhr.status}).`;
                    }
                    reject(new Error(item.error));
                };

                xhr.onerror = () => {
                    item.status = 'error';
                    item.error = 'Koneksi jaringan terputus saat mengunggah.';
                    reject(new Error(item.error));
                };

                xhr.send(formData);
            });
        },

        formatBytes(bytes) {
            if (!bytes) return '0 B';
            const units = ['B', 'KB', 'MB', 'GB'];
            const idx = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1);
            const val = bytes / Math.pow(1024, idx);
            return `${val.toFixed(idx === 0 ? 0 : 1)} ${units[idx]}`;
        },
    };
}
