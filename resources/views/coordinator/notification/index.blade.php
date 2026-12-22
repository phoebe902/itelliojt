@php
    $icons = [
        'bell'     => 'M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0',
        'document' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
        'clock'    => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
        'check'    => 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'alert'    => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-4.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z',
        'building' => 'M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21',
        'chart'    => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z',
        'chevron'  => 'M8.25 4.5l7.5 7.5-7.5 7.5',
    ];

    $filters = [
        'all'          => 'All',
        'unread'       => 'Unread',
        'placements'   => 'Placements',
        'requirements' => 'Requirements',
        'monitoring'   => 'Monitoring',
        'evaluations'  => 'Evaluations',
    ];

    $categories = [
        ['key' => 'placements',   'label' => 'Placements',   'dot' => 'bg-blue-500'],
        ['key' => 'requirements', 'label' => 'Requirements', 'dot' => 'bg-sky-400'],
        ['key' => 'monitoring',   'label' => 'Monitoring',   'dot' => 'bg-rose-500'],
        ['key' => 'evaluations',  'label' => 'Evaluations',  'dot' => 'bg-emerald-500'],
    ];
@endphp

<x-layouts.app title="Notifications">

    <div x-data="coordinatorInbox">

        {{-- Header --}}
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-blue-600">Inbox</p>
                <h1 class="mt-2 text-2xl font-medium tracking-tight text-slate-900">Notifications</h1>
            </div>

            <button type="button" @click="markAll()" :disabled="unreadCount() === 0"
                    class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                Mark all as read
            </button>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-[1fr_340px]">

            {{-- Notification list --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-6">
                    <div>
                        <h2 class="text-lg text-slate-900">Recent activity</h2>
                        <p class="mt-1 text-xs text-slate-400">
                            <span x-text="unreadCount()"></span> unread &middot;
                            <span x-text="urgentCount()"></span> need action
                        </p>
                    </div>

                    <div class="inline-flex flex-wrap gap-1 rounded-xl bg-slate-100 p-1">
                        @foreach ($filters as $key => $label)
                            <button type="button" @click="filter = '{{ $key }}'"
                                    :class="filter === '{{ $key }}' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                                    class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition">
                                {{ $label }}
                                @if ($key === 'unread')
                                    <span class="rounded-full bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-600" x-text="unreadCount()"></span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </header>

                <ul class="divide-y divide-slate-100">
                    <template x-for="n in visible()" :key="n.id">
                        <li @click="read(n)"
                            :class="n.unread ? 'bg-blue-50/30' : ''"
                            class="flex cursor-pointer items-start gap-4 px-6 py-5 transition hover:bg-slate-50/70">

                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl" :class="n.tone">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                    <path :d="icons[n.icon]" />
                                </svg>
                            </span>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-semibold text-slate-900" x-text="n.title"></p>
                                    <span x-show="n.urgent" class="rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-semibold text-rose-600">Action needed</span>
                                </div>
                                <p class="mt-1 text-xs leading-relaxed text-slate-500" x-text="n.body"></p>

                                <div class="mt-2.5 flex items-center gap-4">
                                    <span class="text-[11px] text-slate-400" x-text="n.time"></span>
                                    <template x-if="n.action">
                                        <a :href="n.href" @click.stop="read(n)"
                                           class="inline-flex items-center gap-1 text-[11px] font-semibold text-blue-600 transition hover:text-blue-800">
                                            <span x-text="n.action"></span>
                                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['chevron'] }}" /></svg>
                                        </a>
                                    </template>
                                </div>
                            </div>

                            <span x-show="n.unread" class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full bg-blue-600"></span>
                        </li>
                    </template>
                </ul>

                <p x-show="visible().length === 0" x-cloak class="px-6 py-16 text-center text-sm text-slate-400">
                    Nothing here. You're all caught up.
                </p>
            </section>

            {{-- Side panels --}}
            <aside class="space-y-6 self-start">

                <x-due-calendar :dues="$dues" />

                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg text-slate-900">Needs your attention</h2>

                    <ul class="mt-4 space-y-3">
                        @foreach ($quickActions as $q)
                            <li>
                                <a href="{{ $q['href'] }}" class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-4 transition hover:bg-slate-50">
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-slate-900">{{ $q['label'] }}</p>
                                        <p class="mt-0.5 text-xs text-slate-400">{{ $q['detail'] }}</p>
                                    </div>
                                    <svg class="h-4 w-4 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['chevron'] }}" /></svg>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg text-slate-900">Summary</h2>
                    <p class="mt-1 text-xs text-slate-400">By category</p>

                    <ul class="mt-5 space-y-3">
                        @foreach ($categories as $c)
                            <li class="flex items-center justify-between text-xs">
                                <span class="flex items-center gap-2 text-slate-500">
                                    <span class="h-2 w-2 rounded-full {{ $c['dot'] }}"></span>{{ $c['label'] }}
                                </span>
                                <span class="font-semibold text-slate-800" x-text="countType('{{ $c['key'] }}')"></span>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <x-email-reminder-switch />
            </aside>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('coordinatorInbox', () => ({
                storeKey: @js($userKey),
                items: @json($notifications),
                icons: @json($icons),
                filter: 'all',

                autoSaved: false,
                init() {
                    let seen = [];
                    try { seen = JSON.parse(localStorage.getItem(this.storeKey) || '[]'); } catch (e) {}
                    this.items.forEach(n => { n.unread = ! seen.includes(n.key); });

                    // Everything on screen counts as read once the coordinator has had a look (the dots stay for this visit)
                    if (this.items.some(n => n.unread)) {
                        setTimeout(() => {
                            this.autoSaved = true;
                            this.save();
                            window.dispatchEvent(new CustomEvent('notifications-read'));
                        }, 2500);
                    }
                },
                save() {
                    const keys = this.autoSaved ? this.items.map(n => n.key) : this.items.filter(n => ! n.unread).map(n => n.key);
                    try { localStorage.setItem(this.storeKey, JSON.stringify(keys)); } catch (e) {}
                },

                visible() {
                    return this.items.filter(n => {
                        if (this.filter === 'all') return true;
                        if (this.filter === 'unread') return n.unread;
                        return n.type === this.filter;
                    });
                },
                unreadCount() {
                    return this.items.filter(n => n.unread).length;
                },
                urgentCount() {
                    return this.items.filter(n => n.urgent && n.unread).length;
                },
                countType(type) {
                    return this.items.filter(n => n.type === type).length;
                },
                read(n) {
                    n.unread = false;
                    this.save();
                },
                markAll() {
                    this.items.forEach(n => { n.unread = false; });
                    this.save();
                },
            }));
        });
    </script>
</x-layouts.app>