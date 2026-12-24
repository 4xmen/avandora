{{-- Error page frame: no database, session or compiled CSS needed, so it still renders when those fail --}}
@php
    $code = (string) ($code ?? (isset($exception) && method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : 500));
    $locale = app()->getLocale();
    $rtl = function_exists('langIsRTL') && langIsRTL($locale);
    $inPanel = request()->is('dashboard', 'dashboard/*');
    $homeUrl = $inPanel && \Illuminate\Support\Facades\Route::has('admin.home') ? route('admin.home') : url('/');
    $homeLabel = $inPanel ? __('Back to dashboard') : __('Back to home');
    $logo = null;
    foreach (['upload/images/logo.png', 'upload/images/logo.svg'] as $candidate) {
        if (file_exists(public_path($candidate))) {
            $logo = asset($candidate);
            break;
        }
    }
    $fonts = [];
    try {
        foreach (['Regular' => 400, 'Medium' => 500, 'Bold' => 700] as $file => $weight) {
            $fonts[$weight] = \Illuminate\Support\Facades\Vite::asset("node_modules/vazirmatn/fonts/webfonts/Vazirmatn-{$file}.woff2");
        }
    } catch (\Throwable $e) {
        $fonts = [];
    }
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $code }} · @yield('title') · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <style>
        /* Fonts */
        @foreach($fonts as $weight => $src)
        @font-face { font-family: 'Vazirmatn'; src: url('{{ $src }}') format('woff2'); font-weight: {{ $weight }}; font-display: swap; }
        @endforeach

        /* Tokens */
        :root {
            color-scheme: light dark;
            --bg: #ffffff;
            --surface: #ffffff;
            --text: #272729;
            --muted: #6b6c71;
            --border: #e0e0e0;
            --primary: #098259;
            --primary-hover: #046c4e;
            --primary-text: #046c4e;
            --tint: #ebf8f1;
            --glow: rgb(14 159 110 / 14%);
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #0f1f1e;
                --surface: #0f1f1e;
                --text: #eaf4f1;
                --muted: #a3bdb8;
                --border: #2a4542;
                --primary: #098259;
                --primary-hover: #07704d;
                --primary-text: #31c48d;
                --tint: #0f332b;
                --glow: rgb(14 159 110 / 22%);
            }
        }

        /* Page */
        *, *::before, *::after { box-sizing: border-box; margin: 0; }

        body {
            min-block-size: 100vh;
            display: flex;
            flex-direction: column;
            background:
                radial-gradient(48rem 30rem at 50% -8rem, var(--glow), transparent 70%),
                url('{{ asset('panel/images/brand/pattern.svg') }}') center / 120px repeat,
                var(--bg);
            color: var(--text);
            font-family: 'Vazirmatn', system-ui, -apple-system, 'Segoe UI', tahoma, roboto, arial, sans-serif;
            font-size: 15px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        a { color: inherit; text-decoration: none; }

        /* Brand row */
        .err-top { padding: 20px 24px; }

        .err-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
        }

        .err-brand img { block-size: 36px; inline-size: auto; max-inline-size: 140px; object-fit: contain; }

        /* Main */
        .err {
            flex: 1;
            display: grid;
            place-items: center;
            padding: 24px 20px 48px;
        }

        .err-card {
            inline-size: 100%;
            max-inline-size: 34rem;
            text-align: center;
        }

        /* Status code: every zero is a leaf disc */
        .err-code {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.06em;
            margin-block-end: 24px;
            color: var(--primary-text);
            font-size: clamp(5rem, 22vw, 9rem);
            font-weight: 700;
            line-height: 1;
            letter-spacing: -0.02em;
            direction: ltr;
        }

        .err-code img { display: block; inline-size: 1.04em; block-size: 1.04em; }

        h1 {
            margin-block-end: 10px;
            font-size: clamp(1.375rem, 1.1rem + 1.2vw, 1.875rem);
            font-weight: 700;
            line-height: 1.3;
        }

        .err-message {
            max-inline-size: 28rem;
            margin-inline: auto;
            color: var(--muted);
        }

        /* Actions */
        .err-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
            margin-block-start: 32px;
        }

        .err-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-block-size: 48px;
            padding-inline: 24px;
            border: 1px solid transparent;
            border-radius: 8px;
            font: inherit;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 200ms, border-color 200ms, color 200ms;
        }

        .err-btn--primary { background: var(--primary); color: #ffffff; }
        .err-btn--primary:hover { background: var(--primary-hover); }
        .err-btn--ghost { border-color: var(--border); background: var(--surface); color: var(--text); }
        .err-btn--ghost:hover { background: var(--tint); color: var(--primary-text); }
        .err-btn:focus-visible { outline: 2px solid var(--primary-text); outline-offset: 2px; }

        .err-btn svg { inline-size: 20px; block-size: 20px; }
        [dir='rtl'] .err-btn svg { transform: scaleX(-1); }

        /* Footer */
        .err-foot {
            padding: 20px 24px;
            color: var(--muted);
            font-size: 13px;
            text-align: center;
        }

        @media (prefers-reduced-motion: reduce) {
            .err-btn { transition: none; }
        }
    </style>
</head>
<body>
    {{-- Brand --}}
    <header class="err-top">
        <a href="{{ url('/') }}" class="err-brand">
            @if($logo)
                <img src="{{ $logo }}" alt="">
            @endif
            <span>{{ config('app.name') }}</span>
        </a>
    </header>

    {{-- Message --}}
    <main class="err">
        <section class="err-card">
            <div class="err-code" aria-hidden="true">
                @foreach(str_split($code) as $digit)
                    @if($digit === '0')
                        <img src="{{ asset('panel/images/brand/leaf-disc.svg') }}" alt="">
                    @else
                        <span>{{ $digit }}</span>
                    @endif
                @endforeach
            </div>
            <h1>@yield('title')</h1>
            <p class="err-message">@yield('message')</p>

            {{-- Actions --}}
            <div class="err-actions">
                @hasSection('actions')
                    @yield('actions')
                @else
                    <a class="err-btn err-btn--primary" href="{{ $homeUrl }}">{{ $homeLabel }}</a>
                    <button type="button" class="err-btn err-btn--ghost" onclick="history.length > 1 ? history.back() : location.assign('{{ $homeUrl }}')">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6s-6 4.419-6 6s6 6 6 6"/></svg>
                        {{ __('Go back') }}
                    </button>
                @endif
            </div>
        </section>
    </main>

    {{-- Footer --}}
    <footer class="err-foot">{{ __('Error :code', ['code' => $code]) }} · {{ config('app.name') }}</footer>
</body>
</html>
