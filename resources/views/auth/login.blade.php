<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - HotelPro</title>
    <link href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #1a4b8c 0%, #2563a8 100%);
            min-height: 80vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .login-container {
            max-width: 380px;
            width: 100%;
            padding: 12px;
        }

        .login-card {
            background: white;
            border-radius: 14px;
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.24);
            overflow: hidden;
        }

        .login-header {
            background: linear-gradient(135deg, #1a4b8c 0%, #2563a8 100%);
            color: white;
            padding: 22px 20px;
            text-align: center;
        }

        .login-header h1 {
            font-size: 22px;
            font-weight: 700;
            margin: 0;
        }

        .login-header p {
            margin: 6px 0 0;
            opacity: 0.9;
            font-size: 13px;
        }

        .login-body {
            padding: 22px 20px;
        }

        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 6px;
            font-size: 14px;
        }

        .form-control {
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 9px 12px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: #1a4b8c;
            box-shadow: 0 0 0 0.2rem rgba(26, 75, 140, 0.15);
        }

        .input-group {
            position: relative;
        }

        .input-group .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            z-index: 10;
        }

        .input-group .form-control {
            padding-left: 45px;
        }

        .btn-login {
            background: linear-gradient(135deg, #1a4b8c 0%, #2563a8 100%);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px;
            font-size: 14px;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s;
            margin-top: 14px;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(26, 75, 140, 0.3);
        }

        .form-check-input:checked {
            background-color: #1a4b8c;
            border-color: #1a4b8c;
        }

        .forgot-password {
            color: #1a4b8c;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }

        .forgot-password:hover {
            text-decoration: underline;
        }

        .alert {
            border-radius: 10px;
            border: none;
        }

        .logo-icon {
            width: 62px;
            height: 62px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.18);
            border: 3px solid rgba(255, 255, 255, 0.25);
        }

        .logo-icon i {
            font-size: 40px;
            color: #1a4b8c;
        }

        .brand-name {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: 0.6px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .brand-tagline {
            font-size: 12px;
            opacity: 0.95;
            font-weight: 400;
        }

        @media (max-width: 576px) {
            .login-container {
                max-width: 350px;
                padding: 10px;
            }

            .login-header {
                padding: 18px 16px;
            }

            .login-body {
                padding: 18px 16px;
            }

            .logo-icon {
                width: 56px;
                height: 56px;
            }

            .brand-name {
                font-size: 20px;
            }
        }
    </style>
</head>

<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="logo-icon">
                    <img src="{{ asset('images/logo.jpg') }}" alt="HotelPro Logo" class="logo-img"
                        style="max-width: 80px; width: 90px; height: 80px; border-radius: 30%; object-fit: cover; display: inline-block; box-shadow: 0 4px 12px rgba(0,0,0,0.15); border: 3px solid rgba(255,255,255,0.2); transition: all 0.3s ease;" />

                </div>
                <h1 class="brand-name">HOTELPRO</h1>
                <p class="brand-tagline">Système de Gestion Hôtelière Professionnel</p>
            </div>

            <div class="login-body">
                <!-- Messages session expirée -->
                @if(session('warning') || $errors->has('session'))
                    <div style="background:#fff3cd; border:1px solid #ffc107; padding:10px 15px; border-radius:10px; margin-bottom:15px; color:#856404;">
                        ⚠️ {{ $errors->first('session') ?? session('warning') ?? 'Votre session a expiré.' }}
                    </div>
                @endif

                @if(request('expired'))
                    <div style="background:#f8d7da; border:1px solid #f5c6cb; padding:10px 15px; border-radius:10px; margin-bottom:15px; color:#721c24;">
                        🔒 Session expirée pour inactivité. Veuillez vous reconnecter.
                    </div>
                @endif

                <!-- Session Status -->
                @if (session('status'))
                    <div class="alert alert-success mb-4">
                        <i class="bi bi-check-circle me-2"></i>{{ session('status') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <!-- Email Address -->
                    <div class="mb-2">
                        <label for="email" class="form-label">Adresse email</label>
                        <div class="input-group">
                            <i class="bi bi-envelope input-icon"></i>
                            <input id="email" type="email"
                                class="form-control @error('email') is-invalid @enderror" name="email"
                                value="{{ old('email') }}" required autofocus autocomplete="username"
                                placeholder="votre email@exemple.com">
                        </div>
                        @error('email')
                            <div class="text-danger mt-2 small">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Password -->
                    <div class="mb-2">
                        <label for="password" class="form-label">Mot de passe</label>
                        <div class="input-group">
                            <i class="bi bi-lock input-icon"></i>
                            <input id="password" type="password"
                                class="form-control @error('password') is-invalid @enderror" name="password" required
                                autocomplete="current-password" placeholder="Entrez votre mot de passe">
                        </div>
                        @error('password')
                            <div class="text-danger mt-2 small">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Remember Me -->
                    <div class="mb-2">
                        <div class="form-check">
                            <input id="remember_device" type="checkbox" class="form-check-input" name="remember_device">
                            <label class="form-check-label" for="remember_device">
                                <i class="bi bi-shield-check me-1"></i>Se souvenir de cet appareil
                            </label>
                            <small class="d-block text-muted ms-4" style="font-size: 0.85rem;">
                                Cet appareil sera marqué comme de confiance et vous recevrez moins d'alertes de sécurité
                            </small>
                        </div>
                    </div>

                    @if (Route::has('password.request'))
                        <div class="mb-2 text-end">
                            <a class="forgot-password" href="{{ route('password.request') }}">
                                Mot de passe oublié ?
                            </a>
                        </div>
                    @endif

                    <button type="submit" class="btn btn-login">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Se connecter
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
</body>

</html>
