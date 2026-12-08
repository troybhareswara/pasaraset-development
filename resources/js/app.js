import Alpine from 'alpinejs';

/**
 * Galeri detail + lightbox.
 * Lightbox memakai <dialog> native: showModal() sudah mengunci fokus di dalam dialog,
 * Esc menutup, dan fokus kembali ke tombol pembuka saat ditutup.
 */
Alpine.data('gallery', (items) => ({
    items, // [{id, type: 'photo'|'video', ...}], video (bila ada) selalu pertama
    filter: 'all', // 'all' | 'photo' | 'video'
    index: 0, // item aktif di lightbox (indeks dalam `visible`)
    slide: 0, // posisi carousel mobile
    touchX: null,
    opener: null,

    init() {
        // Ganti tab: hentikan video, carousel kembali ke awal.
        this.$watch('filter', () => {
            this.pauseAll();
            this.slide = 0;
            this.$refs.scroller.scrollLeft = 0;
        });
    },
    get visible() {
        return this.filter === 'all' ? this.items : this.items.filter((item) => item.type === this.filter);
    },
    get current() {
        return this.visible[this.index] ?? this.visible[0];
    },
    show(type) {
        return this.filter === 'all' || this.filter === type;
    },
    pauseAll() {
        this.$root.querySelectorAll('video').forEach((video) => video.pause());
    },
    /** Buka lightbox pada item `id` (indeks foto, atau 'video'); `play`: mulai putar (hanya dari klik tombol play). */
    open(id, play = false) {
        this.pauseAll();
        this.index = Math.max(0, this.visible.findIndex((item) => item.id === id));
        this.$refs.dialog.showModal();
        document.documentElement.classList.add('overflow-hidden');
        if (play) this.$nextTick(() => this.$refs.lbVideo?.play().catch(() => {})); // gagal putar: pengunjung bisa menekan play sendiri
    },
    onClose() {
        this.pauseAll(); // video berhenti saat lightbox ditutup
        document.documentElement.classList.remove('overflow-hidden');
        this.opener?.focus(); // kembalikan fokus ke tombol yang membuka
    },
    next() {
        this.index = (this.index + 1) % this.visible.length;
    },
    prev() {
        this.index = (this.index - 1 + this.visible.length) % this.visible.length;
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
