{{--
    Panel "Bagian formulir" (redesign Figma 04/06): daftar section, centang bila sudah terisi, klik untuk lompat.
    Status terisi dibaca langsung dari state Livewire ($wire.data) sehingga ikut berubah saat mengetik, tanpa request.
--}}
@php
    $counted = collect($sections)->where('counted', true)->count();
@endphp

<nav
    class="pa-progress"
    aria-label="Bagian formulir"
    x-data="{
        sections: @js($sections),
        lockUntil: 0,
        current: null,
        filled(value) {
            if (value === null || value === undefined) return false
            if (Array.isArray(value)) return value.length > 0
            // Isi rich editor bisa berupa dokumen JSON: terisi bila ada teks.
            if (typeof value === 'object' && value.type === 'doc') return this.docText(value).trim() !== ''
            if (typeof value === 'object') return Object.keys(value).length > 0
            if (typeof value === 'boolean') return value
            return String(value).replace(/<[^>]*>/g, '').replace(/&nbsp;/g, ' ').trim() !== ''
        },
        docText(node) {
            return (node.text || '') + (node.content || []).map((child) => this.docText(child)).join('')
        },
        isDone(section) {
            const values = section.fields.map((field) => this.filled($wire.get('data.' + field)))
            return section.mode === 'some' ? values.some(Boolean) : values.every(Boolean)
        },
        get doneCount() {
            return this.sections.filter((s) => s.counted && this.isDone(s)).length
        },
        go(section) {
            const el = document.getElementById(section.id)
            if (! el) return
            // Sorot item yang diklik walau bagian itu tidak bisa digulir sampai atas (dekat akhir halaman).
            this.lockUntil = Date.now() + 1200
            el.scrollIntoView({ behavior: 'smooth', block: 'start' })
            // Section terlipat (Video, SEO, English) dibuka saat dituju.
            el.querySelector('.fi-section.fi-collapsed > .fi-section-header')?.click()
            this.current = section.id
        },
        init() {
            const observer = new IntersectionObserver((entries) => {
                const visible = entries.filter((e) => e.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top)
                if (visible.length && Date.now() > this.lockUntil) this.current = visible[0].target.id
            }, { rootMargin: '-96px 0px -55% 0px' })
            this.sections.forEach((s) => { const el = document.getElementById(s.id); if (el) observer.observe(el) })
            this.current = this.sections[0]?.id
        },
    }"
>
    <p class="pa-progress-title">Bagian formulir</p>
    <p class="pa-progress-count"><span x-text="doneCount">0</span> dari {{ $counted }} bagian terisi</p>

    <ol class="pa-progress-list">
        @foreach ($sections as $section)
            <li>
                <button
                    type="button"
                    class="pa-progress-item"
                    x-on:click="go(@js($section))"
                    x-bind:class="{ 'is-done': isDone(@js($section)), 'is-current': current === @js($section['id']) }"
                >
                    <span class="pa-progress-mark" aria-hidden="true"></span>
                    <span>{{ $section['label'] }}</span>
                </button>
            </li>
        @endforeach
    </ol>
</nav>
