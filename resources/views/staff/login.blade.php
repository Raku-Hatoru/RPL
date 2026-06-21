<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Staf - Mie Ayam Dine-In</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>

    <div class="login-wrapper">
        <div class="login-card">
            <div class="login-header">
                <div class="login-logo">Mie Ayam Pak Raden</div>
                <h2 style="font-size: 1.125rem; font-weight: 600; color: var(--text-muted);">
                    Dashboard Internal Staf
                </h2>
            </div>

            @if ($errors->any())
                <div style="background: var(--danger-light); color: var(--danger); padding: 12px; border-radius: var(--radius-sm); font-size: 0.85rem; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2);">
                    <ul style="list-style: none;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('staff.login') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="email">Alamat Email</label>
                    <input type="email" class="form-control" id="email" name="email" required value="{{ old('email') }}" placeholder="staff@mieayam.com">
                </div>

                <div class="form-group" style="margin-bottom: 24px;">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required placeholder="••••••••">
                </div>

                <button type="submit" class="btn-checkout" style="width: 100%; justify-content: center;">
                    Masuk ke Sistem
                </button>
            </form>
        </div>
    </div>

</body>
</html>
