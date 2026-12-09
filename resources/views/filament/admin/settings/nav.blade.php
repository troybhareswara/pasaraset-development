{{-- Menu bagian Pengaturan Situs (redesign Figma 07): klik untuk lompat, bagian yang sedang terlihat disorot. --}}
<nav
    class="pa-settings-nav"
    aria-label="Bagian pengaturan"
    x-data="{
        lockUntil: 0,
        current: @js(array_key_first($items)),
        go(id) {
            const el = document.getElementById(id)
            if (! el) return
            // Sorot item yang diklik walau bagian itu tidak bisa digulir sampai atas (dekat akhir halaman).
            this.lockUntil = Date.now() + 1200
            el.scrollIntoView({ behavior: 'smooth', block: 'start' })
            el.querySelector('.fi-section.fi-collapsed > .fi-section-header')?.click()
            this.current = id
        },
        init() {
            const observer = new IntersectionObserver((entries) => {
                const visible = entries.filter((e) => e.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top)
                if (visible.length && Date.now() > this.lockUntil) this.current = visible[0].target.id
            }, { rootMargin: '-96px 0px -60% 0px' })
            Object.keys(@js($items)).forEach((id) => { const el = document.getElementById(id); if (el) observer.observe(el) })
        },
    }"
>
    @foreach ($items as $id => $label)
        <button
            type="button"
            class="pa-settings-nav-item"
            x-on:click="go(@js($id))"
            x-bind:class="{ 'is-active': current === @js($id) }"
        >{{ $label }}</button>
    @endforeach
</nav>
