<header class="sticky top-0 z-10 flex h-[86px] items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 sm:gap-6 sm:px-8">
    {{-- Menu button (small screens only) --}}
    <button type="button" @click="navOpen = true" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 lg:hidden" aria-label="Open menu">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16" /></svg>
    </button>

    {{-- No global search here: pages that need one have their own search box --}}
    <div class="flex-1"></div>

    {{-- Right side --}}
    <div class="flex items-center gap-6">
        
         
        <a href="#" class="text-sm text-slate-500 hover:text-slate-800">Help &amp; support</a>

        @php
            $bellRoute = match (auth()->user()?->role) {
                \App\Enums\UserRole::Student => 'student.notifications.index',
                \App\Enums\UserRole::Coordinator => 'coordinator.notifications.index',
                default => 'inbox.index',
            };
        @endphp
        @php $bellUrl = \Illuminate\Support\Facades\Route::has($bellRoute) ? route($bellRoute) : null; @endphp
        @if ($bellUrl)
        <div class="relative" x-data="notificationBell(@js($bellUrl))" x-init="load(); setInterval(() => load(), 60000)" @notifications-read.window="refreshRead()" @click.outside="open = false" @keydown.escape.window="open = false">
            <button type="button" @click="open = !open; if (open) load()" class="relative text-slate-500 hover:text-slate-800" aria-label="Notifications" :aria-expanded="open">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                </svg>
                <span x-cloak x-show="unread > 0" x-text="unread > 9 ? '9+' : unread"
                      class="absolute -right-2 -top-2 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white ring-2 ring-white"></span>
            </button>

            <div x-cloak x-show="open" x-transition.opacity class="absolute right-0 z-30 mt-3 w-96 max-w-[90vw] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg">
                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                    <p class="text-sm font-semibold text-slate-800">Notifications</p>
                    <button type="button" @click="markAll()" x-show="unread > 0" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Mark all as read</button>
                </div>
                <p x-show="loading && !items.length" class="px-4 py-6 text-center text-xs text-slate-400">Loading…</p>
                <p x-show="!loading && !items.length" class="px-4 py-6 text-center text-xs text-slate-400">You are all caught up.</p>
                <ul class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                    <template x-for="n in items.slice(0, 8)" :key="n.title + n.time">
                        <li>
                            <a :href="n.href || pageUrl" class="flex gap-3 px-4 py-3 hover:bg-slate-50" :class="n.unread ? 'bg-blue-50/40' : ''">
                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full" :class="n.unread ? 'bg-blue-600' : 'bg-transparent'"></span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-medium text-slate-800" x-text="n.title"></span>
                                    <span class="mt-0.5 block text-xs text-slate-500" x-text="n.body"></span>
                                    <span class="mt-1 block text-[11px] text-slate-400" x-text="n.time"></span>
                                </span>
                            </a>
                        </li>
                    </template>
                </ul>
                <a :href="pageUrl" class="block border-t border-slate-100 px-4 py-3 text-center text-xs font-semibold text-blue-600 hover:bg-slate-50">View all notifications</a>
            </div>
        </div>

        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('notificationBell', (pageUrl) => ({
                    pageUrl, open: false, loading: true, items: [], serverUnread: 0, readUrl: null, userKey: null, seen: [],
                    get unread() { return this.userKey ? this.items.filter(n => !this.seen.includes(n.key)).length : this.serverUnread; },
                    async load() {
                        try {
                            const r = await fetch(this.pageUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
                            if (!r.ok) throw new Error();
                            const j = await r.json();
                            this.userKey = j.userKey || null;
                            this.readUrl = j.readUrl || null;
                            this.serverUnread = j.unread || 0;
                            this.readSeen();
                            this.items = (j.items || []).map(n => ({ ...n, unread: this.userKey ? !this.seen.includes(n.key) : n.unread }));
                        } catch (e) { /* keep what we have */ }
                        this.loading = false;
                    },
                    // the notifications page was viewed: everything it showed is now read
                    refreshRead() {
                        if (this.userKey) {
                            this.readSeen();
                            this.items = this.items.map(n => ({ ...n, unread: !this.seen.includes(n.key) }));
                        } else {
                            this.serverUnread = 0;
                            this.items = this.items.map(n => ({ ...n, unread: false }));
                        }
                    },
                    readSeen() {
                        if (!this.userKey) return;
                        try { this.seen = JSON.parse(localStorage.getItem(this.userKey) || '[]'); } catch (e) { this.seen = []; }
                    },
                    async markAll() {
                        if (this.userKey) {
                            this.seen = Array.from(new Set([...this.seen, ...this.items.map(n => n.key)]));
                            try { localStorage.setItem(this.userKey, JSON.stringify(this.seen)); } catch (e) {}
                        } else if (this.readUrl) {
                            fetch(this.readUrl, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? '' } });
                            this.serverUnread = 0;
                        }
                        this.items = this.items.map(n => ({ ...n, unread: false }));
                    },
                }));
            });
        </script>
        @endif

        <div x-data="{ open: false, confirmOut: false }" class="relative" @keydown.escape.window="confirmOut = false">
    <button type="button" @click="open = !open"
            class="flex h-11 w-11 items-center justify-center rounded-full bg-gradient-to-br from-blue-600 to-indigo-600 text-sm font-semibold text-white">
        {{ auth()->user()?->initials ?? 'ME' }}
    </button>

    <div x-cloak x-show="open" x-transition.opacity @click.outside="open = false"
         class="absolute right-0 z-20 mt-2 w-60 rounded-xl border border-slate-200 bg-white py-2 shadow-lg">
        <div class="border-b border-slate-100 px-4 pb-3">
            <p class="text-sm font-semibold text-slate-800">{{ auth()->user()?->full_name ?? 'Profile' }}</p>
            <p class="text-xs text-slate-400">{{ auth()->user()?->role?->label() ?? 'Not signed in' }}</p>
        </div>
        <button type="button" @click="open = false; confirmOut = true" class="block w-full px-4 py-2 text-left text-sm text-slate-600 hover:bg-slate-50">Sign out</button>
    </div>

    {{-- Sign-out confirmation --}}
    <div x-cloak x-show="confirmOut" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4" role="dialog" aria-modal="true" aria-labelledby="signout-title" @click.self="confirmOut = false">
        <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
            <h2 id="signout-title" class="text-lg font-semibold text-slate-900">Sign out?</h2>
            <p class="mt-1 text-sm text-slate-500">You will need to sign in again to use IntelliOJT.</p>
            <form method="POST" action="{{ route('logout') }}" data-no-confirm class="mt-6 flex justify-end gap-3">
                @csrf
                <button type="button" @click="confirmOut = false" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancel</button>
                <button class="rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Sign out</button>
            </form>
        </div>
    </div>
</div>
    </div>
</header>