
{{-- TISH-AUTH-BRANDING-V29127303 --}}
@php
    $tishAuthName = \App\Models\SystemSetting::get(
        'system_name', config('app.name', 'TISH')
    );

    $tishAuthLogo = \App\Models\SystemSetting::assetUrl('brand_logo')
        ?: \App\Models\SystemSetting::assetUrl('brand_report_logo');

    $tishAuthFavicon = \App\Models\SystemSetting::assetUrl('brand_favicon');

    $tishAuthBackground = \App\Models\SystemSetting::assetUrl(
        'brand_login_background'
    );

    $tishAuthColor = static function ($key, $default) {
        $value = (string) \App\Models\SystemSetting::get($key, $default);

        return preg_match('/^#[0-9a-fA-F]{6}$/', $value)
            ? $value : $default;
    };

    $tishAuthPrimary = $tishAuthColor('theme_primary', '#0A2948');
    $tishAuthAccent = $tishAuthColor('theme_accent', '#C98516');
    $tishAuthText = $tishAuthColor('theme_text', '#172435');

    $tishAuthFooter = \App\Models\SystemSetting::get(
        'brand_footer_text', $tishAuthName
    );
@endphp

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تغيير كلمة المرور — {{ $tishAuthName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800&family=Amiri:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">

@if($tishAuthFavicon)
    <link rel="icon" href="{{ $tishAuthFavicon }}">
    <link rel="apple-touch-icon" href="{{ $tishAuthFavicon }}">
@endif

<style>
    :root {
        --primary: {{ $tishAuthPrimary }};
        --accent: {{ $tishAuthAccent }};
        --gold: {{ $tishAuthAccent }};
        --gold-accent: {{ $tishAuthAccent }};
        --navy: {{ $tishAuthPrimary }};
    }

    body {
        @if($tishAuthBackground)
        background:
            linear-gradient(
                135deg,
                rgba(0,0,0,.74),
                rgba(0,0,0,.48)
            ),
            url('{{ $tishAuthBackground }}')
            center / cover no-repeat fixed !important;
        @else
        background:
            linear-gradient(
                135deg,
                {{ $tishAuthPrimary }},
                #101010
            ) !important;
        @endif
    }

    .auth-card {
        border-top-color: {{ $tishAuthAccent }} !important;
    }

    .auth-logo-wrap {
        background: transparent !important;
        border-color: transparent !important;
        box-shadow: none !important;
    }

    .auth-logo {
        object-fit: contain !important;
        width: 100% !important;
        height: 100% !important;
    }

    button[type="submit"],
    .auth-btn,
    .btn-auth {
        background: {{ $tishAuthAccent }} !important;
        border-color: {{ $tishAuthAccent }} !important;
        color: #fff !important;
    }

    input:focus {
        border-color: {{ $tishAuthAccent }} !important;
        box-shadow: 0 0 0 3px
            color-mix(
                in srgb,
                {{ $tishAuthAccent }} 18%,
                transparent
            ) !important;
    }
</style>

</head>
<body class="auth-body">

<div class="auth-wrap">
    <div class="auth-card">

        <!-- Brand -->
        <div class="auth-brand">
            <div class="auth-logo-wrap">
                
@if($tishAuthLogo)
    <img src="{{ $tishAuthLogo }}"
         alt="{{ $tishAuthName }}"
         class="auth-logo">
@else
    <div class="auth-logo-text">TISH</div>
@endif

            </div>
            <h1 class="auth-title">تغيير كلمة المرور</h1>
            @if(auth()->user()?->must_change_password)
                <p class="auth-subtitle" style="color:var(--gold);font-weight:700;">مطلوب قبل المتابعة</p>
            @else
                <p class="auth-subtitle">TISH British Burger</p>
            @endif
        </div>

        @if($errors->any())
            <div class="alert alert-danger" style="margin-bottom:1rem">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        @if(session('warning'))
            <div class="alert alert-warning" style="margin-bottom:1rem">{{ session('warning') }}</div>
        @endif

        @if(session('success'))
            <div class="alert alert-success" style="margin-bottom:1rem">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('auth.change-password.post') }}" class="auth-form">
            @csrf

            @if(!auth()->user()?->must_change_password)
            <div class="form-group">
                <label class="form-label">كلمة المرور الحالية</label>
                <div class="input-with-toggle">
                    <input type="password" name="current_password"
                        class="form-input {{ $errors->has('current_password') ? 'is-invalid' : '' }}"
                        placeholder="••••••••••" autocomplete="current-password">
                    <button type="button" class="input-toggle-btn" onclick="togglePwd(this)" tabindex="-1">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
                @error('current_password')<span class="form-error">{{ $message }}</span>@enderror
            </div>
            @endif

            <div class="form-group">
                <label class="form-label">كلمة المرور الجديدة</label>
                <div class="input-with-toggle">
                    <input type="password" name="password"
                        class="form-input {{ $errors->has('password') ? 'is-invalid' : '' }}"
                        placeholder="••••••••••" autocomplete="new-password">
                    <button type="button" class="input-toggle-btn" onclick="togglePwd(this)" tabindex="-1">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
                <div class="password-rules">10 أحرف على الأقل · حرف كبير وصغير · رقم · رمز خاص</div>
                @error('password')<span class="form-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-group">
                <label class="form-label">تأكيد كلمة المرور</label>
                <input type="password" name="password_confirmation"
                    class="form-input" placeholder="••••••••••" autocomplete="new-password">
            </div>

            <button type="submit" class="btn btn-gold btn-full btn-lg">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
                حفظ كلمة المرور الجديدة
            </button>
        </form>

        <div class="auth-footer">
            TISH &copy; {{ date('Y') }}
        </div>
    </div>
</div>

<script>
function togglePwd(btn) {
    const input = btn.closest('.input-with-toggle').querySelector('input');
    input.type = input.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>
