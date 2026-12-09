{{-- Status di bar simpan: berubah saat ada isian yang diubah, kembali setelah disimpan. --}}
<p
    class="pa-savebar-status"
    x-data="{ initial: null, dirty: false }"
    x-init="$nextTick(() => { initial = JSON.stringify($wire.data) })"
    x-effect="if (initial !== null) dirty = JSON.stringify($wire.data) !== initial"
    x-on:pa-settings-saved.window="initial = JSON.stringify($wire.data); dirty = false"
    x-bind:class="{ 'is-dirty': dirty }"
>
    <span class="pa-savebar-dot" aria-hidden="true"></span>
    <span x-text="dirty ? 'Ada perubahan yang belum disimpan' : 'Semua perubahan tersimpan'">Semua perubahan tersimpan</span>
</p>
