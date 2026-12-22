@props(['confirm' => true])

{{-- Page-wide feedback: a loading indicator while pages and requests work, and (signed-in pages) a confirmation before any action --}}
<style>
    @keyframes ojt-spin { to { transform: rotate(360deg); } }
    @keyframes ojt-bar  { 0% { transform: translateX(-100%); } 100% { transform: translateX(350%); } }
    .ojt-spinner { display:inline-block; width:1em; height:1em; border:2px solid currentColor; border-right-color:transparent; border-radius:9999px; animation: ojt-spin .7s linear infinite; vertical-align:-0.15em; }
    #ojt-bar { position:fixed; left:0; top:0; z-index:90; height:3px; width:100%; overflow:hidden; opacity:0; pointer-events:none; transition:opacity .15s; }
    #ojt-bar.on { opacity:1; }
    #ojt-bar::after { content:''; display:block; height:100%; width:30%; background:#2563eb; animation: ojt-bar 1.1s ease-in-out infinite; }
</style>

<div id="ojt-bar" aria-hidden="true"></div>
@if ($confirm)
<div id="ojt-confirm" style="display:none" class="fixed inset-0 z-[70] items-center justify-center bg-slate-900/40 p-4" role="alertdialog" aria-modal="true" aria-labelledby="ojt-confirm-title" aria-describedby="ojt-confirm-text">
    <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
        <h2 id="ojt-confirm-title" class="text-lg font-semibold text-slate-900">Please confirm</h2>
        <p id="ojt-confirm-text" class="mt-1 text-sm text-slate-500"></p>
        <div class="mt-6 flex justify-end gap-3">
            <button type="button" id="ojt-confirm-no" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancel</button>
            <button type="button" id="ojt-confirm-yes" class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Yes, continue</button>
        </div>
    </div>
</div>
@endif

<script>
(function () {
    const bar = document.getElementById('ojt-bar');
    let pending = 0;
    const showBar = on => bar.classList.toggle('on', on);

    // ---- Loading while a page opens ---------------------------------------------------------
    document.addEventListener('click', e => {
        const a = e.target.closest && e.target.closest('a[href]');
        if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if (a.target && a.target !== '_self') return;
        if (a.hasAttribute('download') || a.hasAttribute('data-no-loading')) return;
        const href = a.getAttribute('href') || '';
        if (href === '' || href.startsWith('#') || /^(mailto|tel|javascript):/i.test(href)) return;
        let u; try { u = new URL(a.href, location.href); } catch (_) { return; }
        if (u.origin !== location.origin) return;
        if (u.pathname === location.pathname && u.search === location.search && u.hash) return;
        if (/\/(pdf|dtr|export|download|backup)/i.test(u.pathname) || /files\//.test(u.pathname)) { showBar(true); setTimeout(() => showBar(false), 2500); return; }
        showBar(true);
    });
    window.addEventListener('beforeunload', () => showBar(true));
    window.addEventListener('pageshow', () => { showBar(false); document.querySelectorAll('[data-ojt-busy]').forEach(restore); });

    // ---- Loading while a form is sent -------------------------------------------------------
    function restore(btn) {
        if (!btn.dataset.ojtBusy) return;
        btn.innerHTML = btn.dataset.ojtHtml; btn.disabled = false; btn.removeAttribute('data-ojt-busy');
    }
    function working(form, submitter) {
        showBar(true);
        if ((form.method || 'get').toLowerCase() === 'get') return;          // searching and filtering only show the bar
        const btn = submitter || form.querySelector('button:not([type="button"]), input[type="submit"]');
        const undo = () => { showBar(false); if (btn) { btn.disabled = false; restore(btn); } form.removeAttribute('data-ojt-working'); };
        form._ojtUndo = undo; form.setAttribute('data-ojt-working', '1');
        if (btn && btn.tagName === 'BUTTON') {
            btn.dataset.ojtBusy = '1'; btn.dataset.ojtHtml = btn.innerHTML;
            btn.style.minWidth = btn.offsetWidth + 'px';
            btn.innerHTML = '<span class="ojt-spinner"></span> <span>Working…</span>';
            setTimeout(() => { btn.disabled = true; }, 0);   // after the browser has read this button's name/value
        }
        // a download never unloads the page, so never leave the button stuck
        setTimeout(undo, 15000);
    }
    // A script that handles the submit itself (no page change) cancels the event: stop showing "working" then
    document.addEventListener('submit', e => { if (e.defaultPrevented && e.target._ojtUndo) e.target._ojtUndo(); });

    @if ($confirm)
    // ---- Confirmation -----------------------------------------------------------------------
    const dlg = document.getElementById('ojt-confirm'), txt = document.getElementById('ojt-confirm-text'),
          ttl = document.getElementById('ojt-confirm-title'), yes = document.getElementById('ojt-confirm-yes'), no = document.getElementById('ojt-confirm-no');
    const DANGER = /\b(delete|remove|reject|decline|cancel|abandon|reset|suspend|deactivate|revoke|close|discard|clear|destroy)\b/i;
    let lastTrigger = null, resolver = null;

    function ask(message, danger) {
        return new Promise(resolve => {
            resolver = resolve;
            txt.textContent = message;
            ttl.textContent = danger ? 'Are you sure?' : 'Please confirm';
            yes.className = 'rounded-xl px-4 py-2 text-sm font-semibold text-white ' + (danger ? 'bg-rose-600 hover:bg-rose-700' : 'bg-blue-600 hover:bg-blue-700');
            dlg.style.display = 'flex';
            yes.focus();
        });
    }
    function answer(v) { dlg.style.display = 'none'; const r = resolver; resolver = null; if (r) r(v); }
    yes.addEventListener('click', () => answer(true));
    no.addEventListener('click', () => answer(false));
    dlg.addEventListener('click', e => { if (e.target === dlg) answer(false); });
    document.addEventListener('keydown', e => { if (dlg.style.display === 'flex' && e.key === 'Escape') { e.stopPropagation(); answer(false); } }, true);
    window.ojtConfirm = ask;

    const label = el => ((el && (el.getAttribute('data-confirm-label') || el.getAttribute('aria-label') || el.textContent || el.value)) || '').replace(/\s+/g, ' ').trim();
    function messageFor(el, form) {
        const custom = (el && el.getAttribute('data-confirm')) || (form && form.getAttribute('data-confirm'));
        const text = label(el);
        const danger = DANGER.test(custom || text);
        if (custom) return [custom, danger];
        if (!text) return ['Do you want to continue with this action?', false];
        return [danger ? `Do you really want to ${text.toLowerCase()}? This may not be undoable.` : `Do you want to continue with “${text}”?`, danger];
    }

    // Old-style onsubmit="return confirm('…')" handlers become the same dialog (no double prompt)
    document.querySelectorAll('form[onsubmit*="confirm("]').forEach(f => {
        const m = /confirm\((['"])((?:\\.|(?!\1).)*)\1\)/.exec(f.getAttribute('onsubmit'));
        if (m) { f.setAttribute('data-confirm', m[2].replace(/\\(['"\\])/g, '$1')); f.removeAttribute('onsubmit'); }
    });

    document.addEventListener('click', e => { lastTrigger = e.target.closest ? e.target.closest('button, a, [role="button"], input[type="submit"]') : null; }, true);

    // Every form that changes something asks first (searching and filtering do not)
    document.addEventListener('submit', async e => {
        const f = e.target;
        if (f.dataset.ojtOk) { delete f.dataset.ojtOk; working(f, e.submitter); return; }
        if ((f.method || 'get').toLowerCase() === 'get' || f.hasAttribute('data-no-confirm') || (e.submitter && e.submitter.hasAttribute('data-no-confirm'))) { working(f, e.submitter); return; }
        e.preventDefault(); e.stopImmediatePropagation();
        const submitter = e.submitter;
        const [msg, danger] = messageFor(submitter, f);
        if (await ask(msg, danger)) { f.dataset.ojtOk = '1'; f.requestSubmit ? f.requestSubmit(submitter || undefined) : f.submit(); }
    }, true);

    // Requests sent by the page's own scripts (clock in, verify, apply, submit…) ask first too, and show the progress bar
    const quiet = /\/(notifications|inbox)\/read|\/search\b/i;
    const nativeFetch = window.fetch.bind(window);
    window.fetch = async (input, init = {}) => {
        const method = ((init && init.method) || (input && input.method) || 'GET').toUpperCase();
        const url = typeof input === 'string' ? input : (input && input.url) || '';
        if (method === 'GET' || quiet.test(url)) return nativeFetch(input, init);
        const trigger = lastTrigger;
        const [msg, danger] = messageFor(trigger, null);
        if (!(await ask(msg, danger))) { const err = new Error(''); err.cancelled = true; throw err; }
        pending++; showBar(true);
        try { return await nativeFetch(input, init); } finally { if (--pending <= 0) { pending = 0; showBar(false); } }
    };
    // A cancelled request is not an error worth shouting about
    const nativeAlert = window.alert.bind(window);
    window.alert = m => { if (m !== '' && m != null) nativeAlert(m); };
    @else
    document.addEventListener('submit', e => working(e.target, e.submitter), true);
    @endif
})();
</script>
