import Alpine from 'alpinejs';

/**
 * Galeri detail + lightbox.
 * Lightbox memakai <dialog> native: showModal() sudah mengunci fokus di dalam dialog,
 * Esc menutup, dan fokus kembali ke tombol pembuka saat ditutup.
 */
Alpine.data('gallery', (photos) => ({
    photos,
    index: 0, // foto aktif di lightbox
    slide: 0, // posisi carousel mobile
    touchX: null,
    opener: null,

    open(i) {
        this.index = i;
        this.$refs.dialog.showModal();
        document.documentElement.classList.add('overflow-hidden');
    },
    onClose() {
        document.documentElement.classList.remove('overflow-hidden');
        this.opener?.focus(); // kembalikan fokus ke tombol foto yang dibuka
    },
    next() {
        this.index = (this.index + 1) % this.photos.length;
    },
    prev() {
        this.index = (this.index - 1 + this.photos.length) % this.photos.length;
    },
    onCarouselScroll(el) {
        this.slide = Math.round(el.scrollLeft / el.clientWidth);
    },
    touchStart(e) {
        this.touchX = e.changedTouches[0].clientX;
    },
    touchEnd(e) {
        if (this.touchX === null) return;
        const dx = e.changedTouches[0].clientX - this.touchX;
        if (Math.abs(dx) > 50) dx < 0 ? this.next() : this.prev();
        this.touchX = null;
    },
}));

/** Tombol Bagikan: Web Share API, fallback salin link + toast. */
Alpine.data('share', (url, title) => ({
    async share() {
        if (navigator.share) {
            try {
                await navigator.share({ title, url });
            } catch {
                // dibatalkan pengguna
            }
            return;
        }
        try {
            await navigator.clipboard.writeText(url);
            this.$dispatch('toast', 'Link disalin');
        } catch {
            window.prompt('Salin link ini:', url);
        }
    },
}));

/** Toast global: kirim dengan $dispatch('toast', 'pesan'). */
Alpine.data('toast', () => ({
    message: '',
    visible: false,
    timer: null,
    show(message) {
        this.message = message;
        this.visible = true;
        clearTimeout(this.timer);
        this.timer = setTimeout(() => (this.visible = false), 3000);
    },
}));

/** Form filter: jangan kirim field kosong agar URL tetap bersih (?tipe=jual, bukan ?tipe=jual&jenis=&...). */
window.dropEmptyFields = (form) => {
    const emptied = [...form.elements].filter((el) => el.name && el.value === '');
    emptied.forEach((el) => (el.disabled = true));
    // Aktifkan lagi setelah data form terkirim, agar tombol Back tidak menampilkan field terkunci.
    setTimeout(() => emptied.forEach((el) => (el.disabled = false)));
};

window.Alpine = Alpine;
Alpine.start();
