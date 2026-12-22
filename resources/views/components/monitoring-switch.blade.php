@props(['active' => 'students'])
{{-- Monitoring is one place: the live student picture and the faculty visit reports, one click apart --}}
<div class="mt-6 inline-flex rounded-xl bg-slate-100 p-1 text-sm font-semibold">
    @foreach (['students' => ['Students', 'monitoring.index'], 'reports' => ['Visit reports', 'monitoring-reports.index']] as $key => [$label, $route])
        <a href="{{ route($route) }}" @if ($active === $key) aria-current="page" @endif
           @class([
               'rounded-lg px-4 py-2 transition',
               'bg-white text-blue-700 shadow-sm' => $active === $key,
               'text-slate-500 hover:text-slate-800' => $active !== $key,
           ])>{{ $label }}</a>
    @endforeach
</div>
