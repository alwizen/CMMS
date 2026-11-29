<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aktivasi Akun — {{ config('app.name', 'Rumat') }}</title>
    <meta name="robots" content="noindex">
    <link rel="icon" href="{{ asset('img/logo.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
        :root {
            --ink: #004236;
            --mid: #618764;
            --paper: #f1f3f5;
            --rule: #d5dae0;
            --text: #1f3a24;
            --muted: #5c6b60;
            --danger: #b42318;
        }

        * { box-sizing: border-box; }

        html, body { height: 100%; }

        body {
            margin: 0;
            font-family: 'Inter', system-ui, sans-serif;
            color: var(--text);
            background: var(--paper);
            -webkit-font-smoothing: antialiased;
        }

        .shell {
            display: grid;
            place-items: center;
            min-height: 100vh;
            padding: clamp(1.5rem, 5vw, 3.5rem);
        }

        .card {
            width: 100%;
            max-width: 25rem;
            padding: clamp(1.5rem, 4vw, 2.25rem);
            border: 1px solid var(--rule);
            border-radius: 1rem;
            background: #fff;
            box-shadow: 0 18px 40px -28px rgba(0, 66, 54, .45);
        }

        .card-logo {
            height: 2.5rem;
            width: auto;
            margin-bottom: 1.5rem;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            padding: .3rem .7rem;
            border-radius: 999px;
            border: 1px solid var(--rule);
            background: var(--paper);
            font-family: 'JetBrains Mono', monospace;
            font-size: .62rem;
            letter-spacing: .16em;
            text-transform: uppercase;
            color: var(--mid);
        }

        .badge::before {
            content: '';
            width: .4rem;
            height: .4rem;
            border-radius: 999px;
            background: var(--mid);
        }

        h1 {
            margin: 1.1rem 0 .4rem;
            font-size: 1.5rem;
            letter-spacing: -.02em;
        }

        p.lead {
            margin: 0;
            font-size: .875rem;
            line-height: 1.6;
            color: var(--muted);
        }

        .alert {
            display: flex;
            gap: .6rem;
            align-items: flex-start;
            margin-top: 1.4rem;
            padding: .8rem .95rem;
            border-radius: .65rem;
            border: 1px solid #f2c4bf;
            background: #fdf3f2;
            color: var(--danger);
            font-size: .82rem;
            line-height: 1.5;
        }

        form { margin-top: 1.6rem; }

        .field { margin-bottom: 1.05rem; }

        .field label {
            display: block;
            margin-bottom: .45rem;
            font-size: .78rem;
            font-weight: 600;
            color: var(--text);
        }

        .control input {
            width: 100%;
            height: 2.9rem;
            padding: 0 .95rem;
            border: 1px solid var(--rule);
            border-radius: .65rem;
            background: #fff;
            color: var(--text);
            font-size: .9rem;
            font-family: inherit;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .control input:focus {
            outline: none;
            border-color: var(--mid);
            box-shadow: 0 0 0 3px rgba(97, 135, 100, .18);
        }

        .control input[readonly] {
            background: var(--paper);
            color: var(--muted);
        }

        .control.has-error input { border-color: #e0a39c; }

        .control--password { position: relative; }

        .control--password input { padding-right: 3rem; }

        .toggle-visibility {
            position: absolute;
            top: 50%;
            right: .45rem;
            transform: translateY(-50%);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2rem;
            height: 2rem;
            padding: 0;
            border: 0;
            border-radius: .45rem;
            background: transparent;
            color: var(--muted);
            cursor: pointer;
            transition: background .15s ease, color .15s ease;
        }

        .toggle-visibility:hover { background: var(--paper); color: var(--ink); }

        .toggle-visibility:focus-visible {
            outline: none;
            box-shadow: 0 0 0 3px rgba(97, 135, 100, .25);
        }

        .toggle-visibility svg { width: 1.15rem; height: 1.15rem; }

        .toggle-visibility .icon-hide { display: none; }

        .toggle-visibility[aria-pressed="true"] .icon-show { display: none; }

        .toggle-visibility[aria-pressed="true"] .icon-hide { display: block; }

        .error {
            margin: .4rem 0 0;
            font-size: .75rem;
            color: var(--danger);
        }

        .submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 2.95rem;
            margin-top: .5rem;
            border: 0;
            border-radius: .65rem;
            background: var(--ink);
            color: #fff;
            font-family: inherit;
            font-size: .88rem;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s ease;
        }

        .submit:hover { background: #003128; }
    </style>
</head>
<body>
    <main class="shell">
        <div class="card">
            <img src="{{ asset('img/logo.png') }}" alt="{{ config('app.name', 'Rumat') }}" class="card-logo">

            <span class="badge">Aktivasi Akun</span>
            <h1>Buat password Anda</h1>
            <p class="lead">
                Anda diundang bergabung ke {{ config('app.name', 'Rumat') }}.
                Lengkapi data di bawah untuk mengaktifkan akun.
            </p>

            @if ($errors->any())
                <div class="alert" role="alert">
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ $action }}">
                @csrf

                <div class="field">
                    <label for="email">Email</label>
                    <div class="control">
                        <input id="email" type="email" value="{{ $user->email }}" readonly>
                    </div>
                </div>

                <div class="field">
                    <label for="name">Nama Lengkap</label>
                    <div class="control @error('name') has-error @enderror">
                        <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required autofocus>
                    </div>
                    @error('name')
                        <p class="error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="control control--password @error('password') has-error @enderror">
                        <input id="password" type="password" name="password" required autocomplete="new-password">
                        <button type="button" class="toggle-visibility" data-toggle-password="password"
                                aria-pressed="false" aria-label="Tampilkan password" title="Tampilkan password">
                            <svg class="icon-show" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2.5 12s3.5-6.5 9.5-6.5S21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg class="icon-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 3l18 18"/>
                                <path d="M10.6 5.7A9.9 9.9 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17.6 17.6 0 0 1-3.2 4"/>
                                <path d="M6.3 6.9A17.3 17.3 0 0 0 2.5 12S6 18.5 12 18.5a9.7 9.7 0 0 0 4.3-1"/>
                                <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <p class="error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="password_confirmation">Ulangi Password</label>
                    <div class="control control--password">
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                        <button type="button" class="toggle-visibility" data-toggle-password="password_confirmation"
                                aria-pressed="false" aria-label="Tampilkan password" title="Tampilkan password">
                            <svg class="icon-show" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2.5 12s3.5-6.5 9.5-6.5S21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg class="icon-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 3l18 18"/>
                                <path d="M10.6 5.7A9.9 9.9 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17.6 17.6 0 0 1-3.2 4"/>
                                <path d="M6.3 6.9A17.3 17.3 0 0 0 2.5 12S6 18.5 12 18.5a9.7 9.7 0 0 0 4.3-1"/>
                                <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="submit">Aktifkan Akun</button>
            </form>
        </div>
    </main>

    <script>
        (function () {
            document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
                var input = document.getElementById(button.getAttribute('data-toggle-password'));

                if (! input) {
                    return;
                }

                button.addEventListener('click', function () {
                    var show = input.type === 'password';
                    var label = show ? 'Sembunyikan password' : 'Tampilkan password';

                    input.type = show ? 'text' : 'password';
                    button.setAttribute('aria-pressed', show ? 'true' : 'false');
                    button.setAttribute('aria-label', label);
                    button.setAttribute('title', label);
                });
            });
        })();
    </script>
</body>
</html>
