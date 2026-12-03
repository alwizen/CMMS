<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Atur Ulang Password — {{ config('app.name', 'Rumat') }}</title>
    <meta name="robots" content="noindex">
    <link rel="icon" href="{{ asset('img/logo.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --ink: #004236;
            --mid: #618764;
            --rule: #d5dae0;
            --text: #1f3a24;
            --muted: #5c6b60;
            --paper: #f1f3f5;
            --danger: #b42318;
        }

        * { box-sizing: border-box; }
        html, body { min-height: 100%; }
        body {
            margin: 0;
            font-family: 'Inter', system-ui, sans-serif;
            color: var(--text);
            background:
                linear-gradient(150deg, rgba(0, 66, 54, .94), rgba(0, 33, 27, .88)),
                url('{{ asset('img/ft.webp') }}') center / cover no-repeat fixed;
            display: grid;
            place-items: center;
            padding: 1.5rem;
        }

        .card {
            width: 100%;
            max-width: 26rem;
            background: #fff;
            border: 1px solid var(--rule);
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 24px 60px rgba(0, 33, 27, .28);
        }

        .logo { height: 2.5rem; width: auto; margin-bottom: 1.4rem; }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            padding: .3rem .7rem;
            border-radius: 999px;
            border: 1px solid var(--rule);
            background: #fff;
            font-size: .62rem;
            letter-spacing: .16em;
            text-transform: uppercase;
            color: var(--mid);
        }

        h1 { margin: 1rem 0 .4rem; font-size: 1.45rem; letter-spacing: -.02em; }
        p.sub { margin: 0; font-size: .875rem; line-height: 1.6; color: var(--muted); }

        .alert {
            margin-top: 1.25rem;
            padding: .8rem .95rem;
            border-radius: .65rem;
            border: 1px solid #f2c4bf;
            background: #fdf3f2;
            color: var(--danger);
            font-size: .82rem;
            line-height: 1.5;
        }

        form { margin-top: 1.5rem; }

        .field { margin-bottom: 1.05rem; }

        label {
            display: block;
            margin-bottom: .45rem;
            font-size: .78rem;
            font-weight: 600;
            color: var(--text);
        }

        input {
            width: 100%;
            height: 2.9rem;
            padding: 0 .95rem;
            border: 1px solid var(--rule);
            border-radius: .65rem;
            background: #fff;
            color: var(--text);
            font-size: .9rem;
            font-family: inherit;
        }

        input:focus {
            outline: none;
            border-color: var(--mid);
            box-shadow: 0 0 0 3px rgba(97, 135, 100, .18);
        }

        .control { position: relative; }
        .control.has-toggle input { padding-right: 3rem; }

        .toggle {
            position: absolute;
            top: 50%;
            right: .45rem;
            transform: translateY(-50%);
            display: grid;
            place-items: center;
            width: 2rem;
            height: 2rem;
            border: 0;
            border-radius: .45rem;
            background: transparent;
            color: var(--muted);
            cursor: pointer;
        }

        .toggle:hover { background: var(--paper); color: var(--text); }
        .toggle svg { width: 1.05rem; height: 1.05rem; }

        .error { margin: .4rem 0 0; font-size: .75rem; color: var(--danger); }

        .submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 2.95rem;
            margin-top: .35rem;
            border: 0;
            border-radius: .65rem;
            background: var(--ink);
            color: #fff;
            font-family: inherit;
            font-size: .88rem;
            font-weight: 600;
            cursor: pointer;
        }

        .submit:hover { background: #003128; }

        .back {
            display: inline-block;
            margin-top: 1.35rem;
            font-size: .8rem;
            font-weight: 600;
            color: var(--ink);
            text-decoration: none;
        }

        .back:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <main class="card">
        <img src="{{ asset('img/logo.png') }}" alt="{{ config('app.name', 'Rumat') }}" class="logo">

        <span class="badge">Atur Ulang</span>
        <h1>Buat password baru</h1>
        <p class="sub">Masukkan password baru untuk akun Anda. Minimal 8 karakter.</p>

        @if ($errors->any())
            <div class="alert" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="field">
                <label for="email">Email</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email', $email) }}"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="field">
                <label for="password">Password Baru</label>
                <div class="control has-toggle">
                    <input
                        id="password"
                        type="password"
                        name="password"
                        placeholder="Minimal 8 karakter"
                        autocomplete="new-password"
                        required
                    >
                    <button
                        type="button"
                        class="toggle"
                        data-password-toggle
                        data-target="password"
                        aria-label="Tampilkan password"
                        aria-controls="password"
                    >
                        <svg class="eye-open" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <svg class="eye-closed" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8" style="display:none">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.243 4.243L9.88 9.88"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="field">
                <label for="password_confirmation">Konfirmasi Password</label>
                <div class="control has-toggle">
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        placeholder="Ulangi password baru"
                        autocomplete="new-password"
                        required
                    >
                    <button
                        type="button"
                        class="toggle"
                        data-password-toggle
                        data-target="password_confirmation"
                        aria-label="Tampilkan password"
                        aria-controls="password_confirmation"
                    >
                        <svg class="eye-open" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <svg class="eye-closed" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8" style="display:none">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.243 4.243L9.88 9.88"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="submit">Simpan Password Baru</button>
        </form>

        <a href="{{ route('login') }}" class="back">&larr; Kembali ke halaman masuk</a>
    </main>

    <script>
        document.querySelectorAll('[data-password-toggle]').forEach(function (toggle) {
            var input = document.getElementById(toggle.dataset.target);

            if (!input) return;

            var open = toggle.querySelector('.eye-open');
            var closed = toggle.querySelector('.eye-closed');

            toggle.addEventListener('click', function () {
                var hidden = input.type === 'password';

                input.type = hidden ? 'text' : 'password';
                open.style.display = hidden ? 'none' : 'block';
                closed.style.display = hidden ? 'block' : 'none';
                toggle.setAttribute('aria-label', hidden ? 'Sembunyikan password' : 'Tampilkan password');
            });
        });
    </script>
</body>
</html>
