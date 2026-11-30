<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | CSIRT</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Inter',ui-sans-serif,system-ui,sans-serif;background:#fff;color:#1e293b;min-height:100vh;display:grid;place-items:center;padding:16px;-webkit-font-smoothing:antialiased}
        .card{width:100%;max-width:34rem;background:#fff;border:1px solid #e2e8f0;border-radius:24px;padding:44px;box-shadow:0 20px 50px -20px rgba(15,23,42,.2)}
        h1{text-align:center;font-size:36px;font-weight:700;letter-spacing:-.02em;color:#0f172a}
        .sub{text-align:center;margin-top:8px;font-size:16px;color:#64748b}
        .status{margin-top:24px;background:#f0fdf4;color:#15803d;border-radius:8px;padding:12px 16px;font-size:14px}
        form{margin-top:32px;display:flex;flex-direction:column;gap:24px}
        label{display:block;font-size:14px;font-weight:600;color:#334155;margin-bottom:8px}
        .row{display:flex;align-items:center;justify-content:space-between;margin-bottom:8px}
        .row label{margin-bottom:0}
        input{width:100%;border:1px solid #e2e8f0;border-radius:12px;padding:14px 16px;font-size:15px;font-family:inherit;color:#1e293b;outline:none;background:#fff;transition:border-color .15s,box-shadow .15s}
        input::placeholder{color:#94a3b8}
        input:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.2)}
        .has-error input{border-color:#f87171}
        .has-error input:focus{border-color:#ef4444;box-shadow:0 0 0 3px rgba(239,68,68,.15)}
        .pw{position:relative}
        .pw input{padding-right:48px}
        .eye{position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:0;padding:6px;color:#94a3b8;cursor:pointer;display:flex}
        .eye:hover{color:#475569}
        .eye svg{width:20px;height:20px}
        .is-hidden{display:none}
        .forgot{background:none;border:0;font-family:inherit;font-size:14px;font-weight:600;color:#4f46e5;cursor:pointer}
        .forgot:hover{color:#4338ca}
        .error{margin-top:8px;font-size:14px;color:#dc2626}
        .hint{display:none;margin-top:8px;background:#eef2ff;color:#4338ca;border-radius:8px;padding:8px 12px;font-size:14px}
        .hint.show{display:block}
        .submit{width:100%;background:#5b5cf0;color:#fff;border:0;border-radius:12px;padding:14px;font-size:16px;font-weight:600;font-family:inherit;cursor:pointer;box-shadow:0 10px 15px -3px rgba(99,102,241,.3);transition:background .15s}
        .submit:hover{background:#4f46e5}
        .submit:focus-visible{outline:3px solid rgba(99,102,241,.4);outline-offset:2px}
        @media(max-width:480px){.card{padding:28px}}
    </style>
</head>
<body>

<main class="card">
    <h1>Login</h1>
    <p class="sub">Selamat datang</p>

    @if (session('status'))
        <div class="status" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf

        <div class="{{ $errors->has('name') ? 'has-error' : '' }}">
            <label for="name">Nama</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus
                   autocomplete="username" placeholder="Masukkan nama">
            @error('name')
                <p class="error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="{{ $errors->has('password') ? 'has-error' : '' }}">
            <div class="row">
                <label for="password">Password</label>
                <button type="button" id="forgotBtn" class="forgot">Forgot?</button>
            </div>
            <div class="pw">
                <input id="password" name="password" type="password" required
                       autocomplete="current-password" placeholder="Masukkan password">
                <button type="button" id="togglePw" class="eye" aria-label="Tampilkan password">
                    <svg id="eyeOn" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg id="eyeOff" class="is-hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6A17 17 0 0 0 2 12s3.6 7 10 7a9.7 9.7 0 0 0 4.4-1M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
            </div>
            @error('password')
                <p class="error" role="alert">{{ $message }}</p>
            @enderror
            <p id="forgotHint" class="hint">Untuk mengatur ulang password, hubungi admin CSIRT.</p>
        </div>

        <button type="submit" class="submit">Login</button>
    </form>
</main>

<script>
    const pw = document.getElementById('password');
    document.getElementById('togglePw').addEventListener('click', () => {
        const show = pw.type === 'password';
        pw.type = show ? 'text' : 'password';
        document.getElementById('eyeOn').classList.toggle('is-hidden', show);
        document.getElementById('eyeOff').classList.toggle('is-hidden', !show);
    });
    document.getElementById('forgotBtn').addEventListener('click', () => {
        document.getElementById('forgotHint').classList.toggle('show');
    });
</script>
</body>
</html>