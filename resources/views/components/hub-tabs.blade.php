@php
    $hub = \App\Support\NavHubs::current(auth()->user()?->role);
@endphp

@if ($hub && count($hub['items'] ?? []) > 1)
    <nav aria-label="{{ $hub['name'] }}" class="-mt-1 mb-6 overflow-x-auto border-b border-slate-200">
        <ul class="flex min-w-max gap-1">
            @foreach ($hub['items'] as $tab)
                @php $on = collect($tab['match'] ?? [$tab['route']])->contains(fn ($r) => request()->routeIs($r . '*')); @endphp
                <li>
                    <a href="{{ route($tab['route']) }}" @if ($on) aria-current="page" @endif
                       @class([
                           '-mb-px block border-b-2 px-4 py-3 text-sm font-medium transition',
                           'border-blue-600 text-blue-700' => $on,
                           'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800' => ! $on,
                       ])>{{ $tab['label'] }}</a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif
