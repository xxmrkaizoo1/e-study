<?php
// Shared UI for the E-Belajar theme: <head> assets, animations, icons, navbar, toasts.
// Include with: include __DIR__ . '/../resource/ui.php'; (adjust depth per page)

require_once __DIR__ . '/auth.php';

function ui_head($title)
{ ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="view-transition" content="same-origin">
    <script>
        try {
            const saved = localStorage.getItem('theme');
            if (saved === 'dark' || (!saved && matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark');
        } catch (e) {}
    </script>
    <title><?= htmlspecialchars($title) ?> · E-Belajar</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>📚</text></svg>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>document.documentElement.classList.add('js');</script>
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif']
                    },
                    colors: {
                        brand: {
                            50: '#eef2ff', 100: '#e0e7ff', 200: '#c7d2fe', 300: '#a5b4fc', 400: '#818cf8',
                            500: '#6366f1', 600: '#4f46e5', 700: '#4338ca', 800: '#3730a3', 900: '#312e81', 950: '#1e1b4b'
                        },
                        accent: {
                            50: '#fffbeb', 100: '#fef3c7', 200: '#fde68a', 300: '#fcd34d', 400: '#fbbf24',
                            500: '#f59e0b', 600: '#d97706', 700: '#b45309'
                        }
                    },
                    boxShadow: {
                        soft: '0 1px 2px rgba(15,23,42,.04), 0 8px 24px -12px rgba(15,23,42,.12)'
                    }
                }
            }
        }
    </script>
    <style type="text/tailwindcss">
        @layer base {
            body { @apply bg-slate-50 font-sans text-slate-700 antialiased; }
            h1, h2, h3, h4 { @apply text-slate-900 tracking-tight; }
        }
        @layer components {
            .btn { @apply inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition duration-150 focus:outline-none focus-visible:ring-4 active:scale-[.97] disabled:cursor-not-allowed disabled:opacity-60; }
            .btn-primary { @apply bg-brand-600 text-white shadow-lg shadow-brand-600/25 hover:bg-brand-700 hover:shadow-brand-600/40 focus-visible:ring-brand-200; }
            .btn-accent { @apply bg-accent-400 text-slate-900 shadow-lg shadow-accent-500/25 hover:bg-accent-300 focus-visible:ring-accent-200; }
            .btn-outline { @apply border border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50 focus-visible:ring-slate-200; }
            .btn-ghost { @apply text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-slate-200; }
            .btn-danger { @apply bg-rose-50 text-rose-600 hover:bg-rose-100 focus-visible:ring-rose-200; }
            .card { @apply rounded-2xl border border-slate-200/80 bg-white shadow-soft; }
            .card-hover { @apply transition duration-300 hover:-translate-y-1 hover:border-brand-200 hover:shadow-xl hover:shadow-brand-900/5; }
            .field { @apply block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-4 focus:ring-brand-100; }
            .label { @apply mb-1.5 block text-sm font-medium text-slate-700; }
            .badge { @apply inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold; }
            .nav-link { @apply relative inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900; }
            .nav-link.active { @apply bg-brand-50 text-brand-700; }
            .menu-item { @apply flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900; }
        }
    </style>
    <style>
        /* Smooth cross-page transitions (Chrome/Edge 126+) */
        @view-transition { navigation: auto; }
        ::view-transition-old(root) { animation: vt-out .18s ease both; }
        ::view-transition-new(root) { animation: vt-in .35s cubic-bezier(.2, .8, .2, 1) both; }
        @keyframes vt-out { to { opacity: 0; transform: translateY(-6px); } }
        @keyframes vt-in { from { opacity: 0; transform: translateY(12px); } }

        /* Scroll reveal: add .reveal or put data-stagger on a parent */
        .js .reveal { opacity: 0; transform: translateY(18px); transition: opacity .6s cubic-bezier(.2, .8, .2, 1), transform .6s cubic-bezier(.2, .8, .2, 1); transition-delay: var(--d, 0ms); }
        .js .reveal.in { opacity: 1; transform: none; }

        @keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-12px); } }
        .animate-float { animation: float 6s ease-in-out infinite; }
        @keyframes blob { 0%, 100% { transform: translate(0, 0) scale(1); } 33% { transform: translate(30px, -20px) scale(1.1); } 66% { transform: translate(-20px, 20px) scale(.95); } }
        .animate-blob { animation: blob 12s ease-in-out infinite; }
        @keyframes pop { 0% { transform: scale(1); } 40% { transform: scale(1.4); } 100% { transform: scale(1); } }
        .pop { animation: pop .35s ease; }
        @keyframes shake { 10%, 90% { transform: translateX(-1px); } 20%, 80% { transform: translateX(2px); } 30%, 50%, 70% { transform: translateX(-5px); } 40%, 60% { transform: translateX(5px); } }
        .shake { animation: shake .45s; }
        @keyframes shimmer { to { background-position: 200% center; } }
        .text-shimmer { background-size: 200% auto; animation: shimmer 5s linear infinite; }
        @keyframes slide-down { from { opacity: 0; transform: translateY(-8px); } }
        .animate-slide-down { animation: slide-down .3s cubic-bezier(.2, .8, .2, 1); }

        .modal { position: fixed; inset: 0; z-index: 60; display: flex; align-items: center; justify-content: center; padding: 1rem; background: rgba(15, 23, 42, .55); backdrop-filter: blur(4px); opacity: 0; visibility: hidden; transition: opacity .2s, visibility .2s; }
        .modal.open { opacity: 1; visibility: visible; }
        .modal-panel { transform: translateY(16px) scale(.96); transition: transform .3s cubic-bezier(.2, .8, .2, 1); max-height: calc(100vh - 2rem); overflow-y: auto; }
        .modal.open .modal-panel { transform: none; }

        .dropdown { opacity: 0; visibility: hidden; transform: translateY(-6px) scale(.98); transform-origin: top right; transition: opacity .16s, transform .16s, visibility .16s; }
        .dropdown.open { opacity: 1; visibility: visible; transform: none; }

        .toast { transition: opacity .3s, transform .3s cubic-bezier(.2, .8, .2, 1); }
        .toast.hide { opacity: 0; transform: translateY(12px) scale(.96); }

        /* ---------- Dark mode ----------
           Pages use plain Tailwind colour classes; in dark mode the neutral and
           tinted ones are remapped here, so every page gets dark mode for free. */
        html.dark { color-scheme: dark; }
        html.dark body { background-color: #0b1120; color: #a8b3c7; }
        html.dark h1, html.dark h2, html.dark h3, html.dark h4 { color: #f1f5f9; }

        html.dark .card { background-color: #121a2e; border-color: #1f2a40; box-shadow: 0 1px 2px rgba(0, 0, 0, .3), 0 8px 24px -12px rgba(0, 0, 0, .6); }
        html.dark .bg-white { background-color: #121a2e; }
        html.dark .bg-white\/80 { background-color: rgba(11, 17, 32, .8); }
        html.dark .bg-white\/50 { background-color: rgba(18, 26, 46, .5); }
        html.dark .bg-white\/90 { background-color: rgba(15, 23, 42, .8); }
        html.dark .bg-slate-50 { background-color: #0f1729; }
        html.dark .bg-slate-50\/60 { background-color: rgba(11, 17, 32, .6); }
        html.dark .bg-slate-100 { background-color: #1b2539; }
        html.dark .bg-slate-200 { background-color: #26324a; }

        html.dark .border-slate-100, html.dark .divide-slate-100 > :not([hidden]) ~ :not([hidden]) { border-color: #1c263b; }
        html.dark .border-slate-200, html.dark .border-slate-200\/70, html.dark .border-slate-200\/80 { border-color: #243049; }
        html.dark .border-slate-300 { border-color: #334155; }
        html.dark .border-white { border-color: #121a2e; }
        html.dark .ring-white { --tw-ring-color: #121a2e; }

        html.dark .text-slate-900 { color: #f1f5f9; }
        html.dark .text-slate-800 { color: #e2e8f0; }
        html.dark .text-slate-700 { color: #cbd5e1; }
        html.dark .text-slate-600 { color: #a8b3c7; }
        html.dark .text-slate-500 { color: #8b97ab; }
        html.dark .text-slate-400 { color: #64748b; }

        html.dark .bg-brand-50 { background-color: rgba(99, 102, 241, .14); }
        html.dark .bg-brand-100 { background-color: rgba(99, 102, 241, .24); }
        html.dark .text-brand-600 { color: #818cf8; }
        html.dark .text-brand-700 { color: #a5b4fc; }
        html.dark .border-brand-200 { border-color: rgba(99, 102, 241, .35); }
        html.dark .bg-accent-50 { background-color: rgba(245, 158, 11, .12); }
        html.dark .bg-accent-100 { background-color: rgba(245, 158, 11, .2); }
        html.dark .text-accent-600, html.dark .text-accent-700 { color: #fbbf24; }
        html.dark .border-accent-200 { border-color: rgba(245, 158, 11, .3); }
        html.dark .bg-emerald-50 { background-color: rgba(16, 185, 129, .12); }
        html.dark .text-emerald-600, html.dark .text-emerald-700 { color: #34d399; }
        html.dark .border-emerald-200 { border-color: rgba(16, 185, 129, .3); }
        html.dark .bg-rose-50 { background-color: rgba(244, 63, 94, .12); }
        html.dark .text-rose-600, html.dark .text-rose-700 { color: #fb7185; }
        html.dark .border-rose-100, html.dark .border-rose-200 { border-color: rgba(244, 63, 94, .3); }
        html.dark .bg-sky-50 { background-color: rgba(14, 165, 233, .12); }
        html.dark .text-sky-600 { color: #38bdf8; }
        html.dark .border-sky-200 { border-color: rgba(14, 165, 233, .3); }
        html.dark .bg-violet-50 { background-color: rgba(139, 92, 246, .14); }
        html.dark .text-violet-600 { color: #a78bfa; }
        html.dark .bg-orange-50 { background-color: rgba(249, 115, 22, .12); }
        html.dark .text-orange-600 { color: #fb923c; }

        /* White elements on photos/gradients (slideshow dots) stay white */
        html.dark .dots .bg-white { background-color: #fff; }

        /* Dark text that sits on a bright fill stays dark */
        html.dark .bg-accent-400.text-slate-900, html.dark .bg-accent-400 .text-slate-900 { color: #0f172a; }

        /* Light gradients */
        html.dark .from-brand-50.to-white { background-image: linear-gradient(to right, rgba(99, 102, 241, .14), transparent); }
        html.dark .from-brand-100.to-accent-100 { background-image: linear-gradient(to bottom right, rgba(99, 102, 241, .25), rgba(245, 158, 11, .18)); }
        html.dark .hero-glow { opacity: .12; }

        /* Components */
        html.dark .field { background-color: #0f1729; border-color: #26324a; color: #f1f5f9; }
        html.dark .field:focus { border-color: #6366f1; --tw-ring-color: rgba(99, 102, 241, .25); }
        html.dark .focus\:ring-brand-100:focus { --tw-ring-color: rgba(99, 102, 241, .3); }
        html.dark .label { color: #cbd5e1; }
        html.dark .btn-outline { background-color: #121a2e; border-color: #26324a; color: #cbd5e1; }
        html.dark .btn-outline:hover { background-color: #1b2539; border-color: #334155; }
        html.dark .btn-ghost, html.dark .nav-link, html.dark .menu-item { color: #a8b3c7; }
        html.dark .btn-ghost:hover, html.dark .nav-link:hover, html.dark .menu-item:hover { background-color: #1b2539; color: #f1f5f9; }
        html.dark .nav-link.active { background-color: rgba(99, 102, 241, .16); color: #a5b4fc; }
        html.dark .btn-danger { background-color: rgba(244, 63, 94, .12); color: #fb7185; }
        html.dark .btn-danger:hover { background-color: rgba(244, 63, 94, .2); }
        html.dark .card-hover:hover { border-color: rgba(99, 102, 241, .4); }

        /* Hover / state variants, redeclared so they still beat the overrides above */
        html.dark .hover\:bg-white:hover, html.dark .hover\:bg-slate-50:hover { background-color: #172036; }
        html.dark .hover\:bg-slate-100:hover { background-color: #1b2539; }
        html.dark .hover\:bg-slate-200:hover { background-color: #26324a; }
        html.dark .hover\:bg-brand-50\/40:hover, html.dark .hover\:bg-brand-50\/50:hover { background-color: rgba(99, 102, 241, .1); }
        html.dark .hover\:bg-rose-50:hover { background-color: rgba(244, 63, 94, .12); }
        html.dark .hover\:bg-rose-100:hover { background-color: rgba(244, 63, 94, .2); }
        html.dark .hover\:text-slate-900:hover, html.dark .hover\:text-white:hover, html.dark .group:hover .group-hover\:text-white { color: #fff; }
        html.dark .hover\:text-slate-600:hover { color: #cbd5e1; }
        html.dark .hover\:text-brand-700:hover { color: #c7d2fe; }
        html.dark .hover\:text-rose-600:hover, html.dark .hover\:text-rose-700:hover { color: #fb7185; }
        html.dark .group:hover .group-hover\:text-brand-600 { color: #818cf8; }
        html.dark .group:hover .group-hover\:bg-brand-600 { background-color: #4f46e5; }
        html.dark .hover\:border-slate-300:hover { border-color: #334155; }
        html.dark .hover\:border-brand-200:hover, html.dark .hover\:border-brand-300:hover, html.dark .hover\:border-brand-400:hover { border-color: rgba(99, 102, 241, .5); }
        html.dark .peer:checked ~ .peer-checked\:bg-brand-50 { background-color: rgba(99, 102, 241, .16); }
        html.dark .peer:checked ~ .peer-checked\:text-brand-600 { color: #818cf8; }
        html.dark .peer:checked ~ .peer-checked\:border-brand-500 { border-color: #6366f1; }

        /* Theme toggle: sun in dark mode, moon in light mode; circular reveal while switching */
        .theme-sun { display: none; }
        html.dark .theme-sun { display: block; }
        html.dark .theme-moon { display: none; }
        @keyframes theme-spin { from { transform: rotate(-90deg) scale(.5); opacity: 0; } }
        .theme-toggled .theme-sun, .theme-toggled .theme-moon { animation: theme-spin .5s cubic-bezier(.2, .8, .2, 1); }
        html.theme-vt::view-transition-old(root), html.theme-vt::view-transition-new(root) { animation: none; mix-blend-mode: normal; }
        html.theme-vt header { view-transition-name: none !important; }

        @media (prefers-reduced-motion: reduce) {
            *, ::before, ::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
            .js .reveal { opacity: 1; transform: none; }
            @view-transition { navigation: none; }
        }
    </style>
    <script>
        window.UI = {
            openModal(id) {
                const m = document.getElementById(id);
                m.classList.add('open');
                setTimeout(() => m.querySelector('input:not([type=hidden]),textarea')?.focus(), 50);
            },
            closeModal(id) {
                document.getElementById(id).classList.remove('open');
            },
            // mode: 'light' | 'dark' | 'system'. e: click event, used as the centre of the reveal.
            setTheme(mode, e) {
                const root = document.documentElement;
                const dark = mode === 'dark' || (mode === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
                const apply = () => {
                    root.classList.toggle('dark', dark);
                    try {
                        mode === 'system' ? localStorage.removeItem('theme') : localStorage.setItem('theme', mode);
                    } catch (_) {}
                    document.dispatchEvent(new CustomEvent('themechange', { detail: { mode, dark } }));
                };
                if (dark === root.classList.contains('dark') || !document.startViewTransition || matchMedia('(prefers-reduced-motion: reduce)').matches) return apply();

                const x = e?.clientX ?? innerWidth / 2, y = e?.clientY ?? 0;
                const r = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
                root.classList.add('theme-vt');
                const t = document.startViewTransition(apply);
                t.ready.then(() => root.animate(
                    { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${r}px at ${x}px ${y}px)`] },
                    { duration: 600, easing: 'cubic-bezier(.4, 0, .2, 1)', pseudoElement: '::view-transition-new(root)' }
                ));
                t.finished.finally(() => root.classList.remove('theme-vt'));
            },
            themeMode() {
                try {
                    return localStorage.getItem('theme') || 'system';
                } catch (_) {
                    return 'system';
                }
            },
            toggleTheme(e) {
                e?.currentTarget?.classList.remove('theme-toggled');
                void e?.currentTarget?.offsetWidth;
                e?.currentTarget?.classList.add('theme-toggled');
                this.setTheme(document.documentElement.classList.contains('dark') ? 'light' : 'dark', e);
            },
            toast(message, type = 'info') {
                let stack = document.getElementById('toast-stack');
                if (!stack) {
                    stack = document.createElement('div');
                    stack.id = 'toast-stack';
                    stack.className = 'fixed bottom-6 left-1/2 z-[70] flex -translate-x-1/2 flex-col items-center gap-2';
                    document.body.appendChild(stack);
                }
                const tone = { success: 'bg-emerald-600', error: 'bg-rose-600', info: 'bg-slate-900' } [type] || 'bg-slate-900';
                const el = document.createElement('div');
                el.className = `toast hide rounded-xl ${tone} px-4 py-3 text-sm font-medium text-white shadow-xl`;
                el.textContent = message;
                stack.appendChild(el);
                requestAnimationFrame(() => requestAnimationFrame(() => el.classList.remove('hide')));
                setTimeout(() => {
                    el.classList.add('hide');
                    setTimeout(() => el.remove(), 300);
                }, 2800);
            }
        };

        // Follow the system theme while the user hasn't picked one
        matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => {
            if (UI.themeMode() === 'system') document.documentElement.classList.toggle('dark', e.matches);
        });

        document.addEventListener('DOMContentLoaded', () => {
            // Stagger children of [data-stagger]
            document.querySelectorAll('[data-stagger]').forEach(parent => {
                [...parent.children].forEach((child, i) => {
                    child.classList.add('reveal');
                    child.style.setProperty('--d', Math.min(i * 70, 560) + 'ms');
                });
            });
            // Reveal on scroll
            const io = new IntersectionObserver(entries => entries.forEach(e => {
                if (e.isIntersecting) {
                    e.target.classList.add('in');
                    io.unobserve(e.target);
                }
            }), { threshold: 0.08 });
            document.querySelectorAll('.reveal').forEach(el => io.observe(el));

            // Count-up numbers: <span data-count="42">0</span>
            document.querySelectorAll('[data-count]').forEach(el => {
                const target = +el.dataset.count, start = performance.now();
                const tick = now => {
                    const p = Math.min((now - start) / 900, 1);
                    el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
                    if (p < 1) requestAnimationFrame(tick);
                };
                requestAnimationFrame(tick);
            });

            // Dropdowns: <button data-dropdown="menuId">
            document.querySelectorAll('[data-dropdown]').forEach(btn => {
                const menu = document.getElementById(btn.dataset.dropdown);
                btn.addEventListener('click', e => {
                    e.stopPropagation();
                    menu.classList.toggle('open');
                });
                document.addEventListener('click', () => menu.classList.remove('open'));
            });

            // Modals: [data-open="id"], [data-close], backdrop click, Escape
            document.querySelectorAll('[data-open]').forEach(b => b.addEventListener('click', () => UI.openModal(b.dataset.open)));
            document.querySelectorAll('.modal').forEach(m => {
                m.addEventListener('click', e => {
                    if (e.target === m || e.target.closest('[data-close]')) m.classList.remove('open');
                });
            });
            document.addEventListener('keydown', e => {
                if (e.key === 'Escape') document.querySelectorAll('.modal.open, .dropdown.open').forEach(m => m.classList.remove('open'));
            });
        });
    </script>
<?php }

// Shows the session flash message (if any) as a toast.
function ui_flash_toast()
{
    $flash = take_flash();
    if (!$flash) return;
    echo '<script>document.addEventListener("DOMContentLoaded",()=>UI.toast(' . json_encode($flash['message']) . ',' . json_encode($flash['type']) . '));</script>';
}

function icon($name, $class = 'h-5 w-5')
{
    $paths = [
        'arrow-right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        'book' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
        'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
        'eye' => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'file' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/>',
        'flame' => '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>',
        'folder' => '<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/>',
        'grad' => '<path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/>',
        'heart' => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
        'home' => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
        'image' => '<rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>',
        'key' => '<circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3L22 7l-3-3"/>',
        'lightbulb' => '<path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/>',
        'lock' => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'moon' => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>',
        'mail' => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'megaphone' => '<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
        'message' => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
        'monitor' => '<rect width="20" height="14" x="2" y="3" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/>',
        'note' => '<path d="M16 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8Z"/><path d="M15 3v4a2 2 0 0 0 2 2h4"/>',
        'pencil' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
        'rocket' => '<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'send' => '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
        'settings' => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'sparkles' => '<path d="m12 3-1.9 5.8a2 2 0 0 1-1.287 1.288L3 12l5.8 1.9a2 2 0 0 1 1.288 1.287L12 21l1.9-5.8a2 2 0 0 1 1.287-1.288L21 12l-5.8-1.9a2 2 0 0 1-1.288-1.287Z"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>',
        'trash' => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
        'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/>',
        'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'wrench' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
        'layers' => '<path d="M12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/>',
        'link' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
        'more' => '<circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/>',
        'play' => '<path d="M6 3l14 9-14 9V3z"/>',
        'grid' => '<rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>',
        'rows' => '<rect width="18" height="7" x="3" y="3" rx="1"/><rect width="18" height="7" x="3" y="14" rx="1"/>',
        'volume' => '<path d="M11 4.702a.705.705 0 0 0-1.203-.498L6.413 7.587A1.4 1.4 0 0 1 5.416 8H3a1 1 0 0 0-1 1v6a1 1 0 0 0 1 1h2.416a1.4 1.4 0 0 1 .997.413l3.383 3.384A.705.705 0 0 0 11 19.298z"/><path d="M16 9a5 5 0 0 1 0 6"/><path d="M19.364 18.364a9 9 0 0 0 0-12.728"/>',
        'volume-x' => '<path d="M11 4.702a.705.705 0 0 0-1.203-.498L6.413 7.587A1.4 1.4 0 0 1 5.416 8H3a1 1 0 0 0-1 1v6a1 1 0 0 0 1 1h2.416a1.4 1.4 0 0 1 .997.413l3.383 3.384A.705.705 0 0 0 11 19.298z"/><path d="m22 9-6 6"/><path d="m16 9 6 6"/>',
        'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        'zap' => '<path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/>',
    ];
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="' . $class . '" aria-hidden="true">' . $paths[$name] . '</svg>';
}

function ui_theme_toggle($class = '')
{
    return '<button type="button" onclick="UI.toggleTheme(event)" class="btn btn-ghost h-10 w-10 shrink-0 p-0 ' . $class . '" aria-label="Toggle dark mode" title="Toggle dark mode">'
        . icon('moon', 'theme-moon h-5 w-5') . icon('sun', 'theme-sun h-5 w-5 text-accent-400') . '</button>';
}

function ui_logo($href, $light = false)
{ ?>
    <a href="<?= $href ?>" class="group flex items-center gap-2.5 text-lg font-extrabold <?= $light ? 'text-white' : 'text-slate-900' ?>">
        <span class="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-lg shadow-brand-600/30 transition duration-300 group-hover:-rotate-6 group-hover:scale-110">
            <?= icon('book', 'h-5 w-5') ?>
        </span>
        E-Belajar
    </a>
<?php }

// Signed-in navbar. $base is the path back to the project root ('', '../', '../../').
function ui_nav($base, $account, $isAdmin, $active = '')
{
    $pic = $base . 'uploads/' . ($isAdmin ? 'admin/' : '') . htmlspecialchars($account['profile_pic'] ?: 'default.png');
    $profileUrl = $base . ($isAdmin ? 'admin/profileAdmin.php' : 'content/profile.php');
    $links = [
        'home' => ['Home', $base . 'content/home.php', 'home'],
        'courses' => ['Courses', $base . 'content/courses.php', 'grad'],
        'chat' => ['Chat', $base . 'content/chat.php', 'message'],
        'notes' => ['Notes', $base . 'content/notes.php', 'note'],
        'files' => ['Files', $base . 'content/files.php', 'folder'],
    ];
?>
    <header class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/80 backdrop-blur-lg" style="view-transition-name: navbar">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
            <?php ui_logo($base . 'content/home.php'); ?>

            <nav class="hidden items-center gap-1 md:flex">
                <?php foreach ($links as $key => [$label, $url, $ic]): ?>
                    <a href="<?= $url ?>" class="nav-link <?= $active === $key ? 'active' : '' ?>"><?= icon($ic, 'h-4 w-4') ?><?= $label ?></a>
                <?php endforeach; ?>
            </nav>

            <div class="flex items-center gap-1">
            <?= ui_theme_toggle() ?>
            <div class="relative">
                <button type="button" data-dropdown="accountMenu" class="flex items-center gap-2.5 rounded-full py-1 pl-1 pr-2 transition hover:bg-slate-100 sm:pr-3">
                    <img src="<?= $pic ?>" alt="" class="h-9 w-9 rounded-full bg-slate-200 object-cover ring-2 ring-white shadow">
                    <span class="hidden text-left leading-tight sm:block">
                        <span class="block text-sm font-semibold text-slate-900"><?= htmlspecialchars($account['username']) ?></span>
                        <span class="block text-xs text-slate-500"><?= $isAdmin ? 'Administrator' : 'Student' ?></span>
                    </span>
                    <?= icon('chevron-down', 'h-4 w-4 text-slate-400') ?>
                </button>
                <div id="accountMenu" class="dropdown card absolute right-0 mt-2 w-56 p-2 shadow-xl">
                    <div class="border-b border-slate-100 px-3 pb-2 pt-1">
                        <p class="truncate text-sm font-semibold text-slate-900"><?= htmlspecialchars($account['username']) ?></p>
                        <p class="truncate text-xs text-slate-500"><?= htmlspecialchars($account['email']) ?></p>
                    </div>
                    <div class="py-1">
                        <a href="<?= $profileUrl ?>" class="menu-item <?= $active === 'profile' ? 'bg-brand-50 text-brand-700' : '' ?>"><?= icon('user', 'h-4 w-4') ?>My profile</a>
                        <a href="<?= $base ?>content/settings.php" class="menu-item <?= $active === 'settings' ? 'bg-brand-50 text-brand-700' : '' ?>"><?= icon('settings', 'h-4 w-4') ?>Settings</a>
                    </div>
                    <form action="<?= $base ?>logout.php" method="POST" class="border-t border-slate-100 pt-1">
                        <button type="submit" class="menu-item text-rose-600 hover:bg-rose-50 hover:text-rose-700"><?= icon('logout', 'h-4 w-4') ?>Log out</button>
                    </form>
                </div>
            </div>
            </div>
        </div>

        <!-- Mobile tabs -->
        <nav class="flex gap-1 overflow-x-auto border-t border-slate-100 px-4 py-2 md:hidden">
            <?php foreach ($links as $key => [$label, $url, $ic]): ?>
                <a href="<?= $url ?>" class="nav-link shrink-0 <?= $active === $key ? 'active' : '' ?>"><?= icon($ic, 'h-4 w-4') ?><?= $label ?></a>
            <?php endforeach; ?>
        </nav>
    </header>
<?php
    ui_flash_toast();
}

function ui_alert($message, $type = 'error')
{
    $styles = [
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
        'info' => 'border-brand-200 bg-brand-50 text-brand-700',
        'error' => 'border-rose-200 bg-rose-50 text-rose-700',
    ][$type] ?? 'border-rose-200 bg-rose-50 text-rose-700';
    echo '<div role="alert" class="animate-slide-down mb-5 rounded-xl border px-4 py-3 text-sm font-medium ' . $styles . '">' . htmlspecialchars($message) . '</div>';
}

// Left brand panel used by the auth pages (sign in / sign up / verify / reset / admin).
function ui_auth_aside($title, $text, $base = '')
{ ?>
    <div class="fixed right-4 top-4 z-50"><?= ui_theme_toggle('bg-white/80 backdrop-blur') ?></div>
    <aside class="relative hidden overflow-hidden bg-brand-950 p-12 text-white lg:flex lg:flex-col lg:justify-between">
        <div class="animate-blob pointer-events-none absolute -left-24 -top-24 h-96 w-96 rounded-full bg-brand-600/40 blur-3xl"></div>
        <div class="animate-blob pointer-events-none absolute -bottom-32 right-0 h-96 w-96 rounded-full bg-accent-500/20 blur-3xl" style="animation-delay:-6s"></div>
        <div class="relative"><?php ui_logo($base . 'index.php', true); ?></div>
        <div class="relative max-w-md">
            <h2 class="reveal text-4xl font-extrabold leading-tight text-white"><?= $title ?></h2>
            <p class="reveal mt-4 text-lg text-brand-200" style="--d:100ms"><?= $text ?></p>
            <ul class="mt-10 space-y-4 text-brand-100" data-stagger>
                <li class="flex items-center gap-3"><span class="grid h-9 w-9 place-items-center rounded-lg bg-white/10"><?= icon('users', 'h-4 w-4') ?></span>Join course communities</li>
                <li class="flex items-center gap-3"><span class="grid h-9 w-9 place-items-center rounded-lg bg-white/10"><?= icon('image', 'h-4 w-4') ?></span>Share notes, photos &amp; videos</li>
                <li class="flex items-center gap-3"><span class="grid h-9 w-9 place-items-center rounded-lg bg-white/10"><?= icon('shield', 'h-4 w-4') ?></span>Secure email verification</li>
            </ul>
        </div>
        <p class="relative text-sm text-brand-300">© <?= date('Y') ?> E-Belajar · Learn together, grow faster.</p>
    </aside>
<?php }

// Six-box OTP input that submits as a single "code" field.
function ui_otp_input($autoSubmit = true)
{ ?>
    <div class="flex justify-between gap-2" id="otpBoxes">
        <?php for ($i = 0; $i < 6; $i++): ?>
            <input type="text" inputmode="numeric" maxlength="1" autocomplete="<?= $i === 0 ? 'one-time-code' : 'off' ?>" aria-label="Digit <?= $i + 1 ?>"
                class="otp-box h-14 w-full rounded-xl border border-slate-200 bg-white text-center text-2xl font-bold text-slate-900 shadow-sm transition focus:-translate-y-0.5 focus:border-brand-500 focus:outline-none focus:ring-4 focus:ring-brand-100">
        <?php endfor; ?>
    </div>
    <input type="hidden" name="code" id="otpCode">
    <script>
        (() => {
            const boxes = [...document.querySelectorAll('.otp-box')];
            const hidden = document.getElementById('otpCode');
            const sync = () => {
                hidden.value = boxes.map(b => b.value).join('');
                boxes.forEach(b => b.classList.toggle('border-brand-400', b.value !== ''));
            };
            boxes.forEach((box, i) => {
                box.addEventListener('input', () => {
                    box.value = box.value.replace(/\D/g, '').slice(-1);
                    if (box.value && boxes[i + 1]) boxes[i + 1].focus();
                    sync();
                    if (<?= $autoSubmit ? 'true' : 'false' ?> && hidden.value.length === 6) box.form.requestSubmit();
                });
                box.addEventListener('keydown', e => {
                    if (e.key === 'Backspace' && !box.value && boxes[i - 1]) boxes[i - 1].focus();
                    if (e.key === 'ArrowLeft' && boxes[i - 1]) boxes[i - 1].focus();
                    if (e.key === 'ArrowRight' && boxes[i + 1]) boxes[i + 1].focus();
                });
                box.addEventListener('paste', e => {
                    const digits = (e.clipboardData.getData('text').match(/\d/g) || []).slice(0, 6);
                    if (!digits.length) return;
                    e.preventDefault();
                    digits.forEach((d, j) => boxes[j] && (boxes[j].value = d));
                    boxes[Math.min(digits.length, 5)].focus();
                    sync();
                    if (<?= $autoSubmit ? 'true' : 'false' ?> && hidden.value.length === 6) box.form.requestSubmit();
                });
            });
            boxes[0].focus();
        })();
    </script>
<?php }

// "Resend code" button with a live countdown. $wait = seconds until allowed.
function ui_resend_button($wait)
{ ?>
    <button type="submit" name="action" value="resend" formnovalidate id="resendBtn" class="font-semibold text-brand-600 transition hover:text-brand-700 disabled:cursor-not-allowed disabled:text-slate-400" <?= $wait > 0 ? 'disabled' : '' ?>>
        Resend code<span id="resendTimer"><?= $wait > 0 ? " in {$wait}s" : '' ?></span>
    </button>
    <script>
        (() => {
            let left = <?= (int) $wait ?>;
            const btn = document.getElementById('resendBtn'), label = document.getElementById('resendTimer');
            if (left <= 0) return;
            const timer = setInterval(() => {
                left--;
                label.textContent = left > 0 ? ` in ${left}s` : '';
                if (left <= 0) {
                    btn.disabled = false;
                    clearInterval(timer);
                }
            }, 1000);
        })();
    </script>
<?php }
