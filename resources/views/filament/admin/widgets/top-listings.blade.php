{{-- "Paling banyak dilihat": dua kartu berdampingan (desktop), satu kartu bertab (HP). --}}
<x-filament-widgets::widget class="pa-top-widget">
    <div class="pa-top" x-data="{ tab: 'properti' }">
        {{-- Kepala kartu versi HP: satu judul + tab. --}}
        <div class="pa-top-mobile-head">
            <div class="pa-card-head">
                <h3 class="pa-card-title">Paling banyak dilihat</h3>
                <a
                    class="pa-card-link"
                    x-bind:href="tab === 'properti' ? @js($groups[0]['allUrl']) : @js($groups[1]['allUrl'])"
                    href="{{ $groups[0]['allUrl'] }}"
                >Lihat semua →</a>
            </div>
            <div class="pa-top-tabs" role="tablist">
                @foreach ($groups as $group)
                    <button
                        type="button"
                        role="tab"
                        class="pa-top-tab"
                        x-bind:class="{ 'is-active': tab === @js($group['key']) }"
                        x-bind:aria-selected="tab === @js($group['key'])"
                        x-on:click="tab = @js($group['key'])"
                    >{{ $group['tab'] }}</button>
                @endforeach
            </div>
        </div>

        @foreach ($groups as $group)
            <section
                class="pa-card pa-top-card"
                x-bind:class="{ 'is-hidden-mobile': tab !== @js($group['key']) }"
            >
                <div class="pa-card-head pa-top-desktop-head">
                    <h3 class="pa-card-title">{{ $group['heading'] }}</h3>
                    <a class="pa-card-link" href="{{ $group['allUrl'] }}">Lihat semua →</a>
                </div>

                <table class="pa-top-table">
                    <thead>
                        <tr>
                            <th scope="col">Listing</th>
                            <th scope="col" class="pa-num">Dilihat</th>
                            <th scope="col" class="pa-num">Klik WA</th>
                            <th scope="col" class="pa-num">Rasio</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($group['rows'] as $row)
                            <tr>
                                <td>
                                    <a href="{{ $row['url'] }}" class="pa-listing">
                                        @if ($row['thumb'])
                                            <img src="{{ $row['thumb'] }}" alt="" class="pa-thumb" loading="lazy" />
                                        @else
                                            <span class="pa-thumb pa-thumb-empty" aria-hidden="true"></span>
                                        @endif
                                        <span class="pa-listing-text">
                                            <span class="pa-listing-title" title="{{ $row['title'] }}">{{ $row['title'] }}</span>
                                            <span class="pa-listing-meta">{{ $row['meta'] }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td class="pa-num pa-strong">
                                    {{ $row['views'] }}<span class="pa-num-unit"> dilihat</span>
                                </td>
                                <td @class(['pa-num', 'pa-strong' => $row['hasClicks']])>{{ $row['clicks'] }}</td>
                                <td @class(['pa-num', 'pa-gold-strong' => $row['hasClicks']])>{{ $row['ratio'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="pa-empty">Belum ada listing.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        @endforeach
    </div>
</x-filament-widgets::widget>
