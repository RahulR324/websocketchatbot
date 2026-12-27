@php
    $defaultStatus = $defaultStatus ?? 500;
    $status = (int) (isset($exception) && method_exists($exception, 'getStatusCode')
        ? $exception->getStatusCode()
        : $defaultStatus);

    if ($status < 400 || $status > 599) {
        $status = $defaultStatus;
    }

    $isServerError = $status >= 500;

    $messages = [
        400 => [
            'heading' => 'Bad request',
            'description' => 'The request could not be understood. Please check the URL or your input and try again.',
        ],
        401 => [
            'heading' => 'Authentication required',
            'description' => 'You need to sign in before accessing this page.',
        ],
        403 => [
            'heading' => 'Access denied',
            'description' => 'You do not have permission to view this page.',
        ],
        404 => [
            'heading' => 'Page not found',
            'description' => 'The page you are looking for does not exist or may have been moved.',
        ],
        419 => [
            'heading' => 'Session expired',
            'description' => 'Your session has timed out. Refresh the page or return home to continue chatting.',
        ],
        429 => [
            'heading' => 'Too many requests',
            'description' => 'You have sent too many requests in a short time. Please wait a moment and try again.',
        ],
        500 => [
            'heading' => 'Something went wrong',
            'description' => 'An unexpected error occurred on our side. Please try again in a moment.',
        ],
        502 => [
            'heading' => 'Bad gateway',
            'description' => 'We received an invalid response from an upstream service. Please try again shortly.',
        ],
        503 => [
            'heading' => 'Service unavailable',
            'description' => 'Knowledge Assistant is temporarily unavailable. Please check back in a few moments.',
        ],
        504 => [
            'heading' => 'Gateway timeout',
            'description' => 'The server took too long to respond. Please try again shortly.',
        ],
    ];

    $fallback = $isServerError
        ? [
            'heading' => 'Server error',
            'description' => 'Something went wrong while processing your request. Please try again later.',
        ]
        : [
            'heading' => 'Request error',
            'description' => 'Your request could not be completed. Please return home and try again.',
        ];

    $error = $messages[$status] ?? $fallback;
    $homeUrl = url('/');
    $appName = config('app.name', 'Knowledge Assistant');
    if ($appName === 'Laravel') {
        $appName = 'Knowledge Assistant';
    }
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $status }} — {{ $error['heading'] }} | {{ $appName }}</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%232563EB'/%3E%3Cpath d='M46 39a4 4 0 0 1-4 4H25l-7 7V21a4 4 0 0 1 4-4h20a4 4 0 0 1 4 4z' fill='none' stroke='%23FFFFFF' stroke-width='4' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
    <style>
        *,
        *::before,
        *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --bg: #FAFAFA;
            --surface: #FFFFFF;
            --border: #E5E7EB;
            --text: #111827;
            --text-muted: #6B7280;
            --primary: #2563EB;
            --primary-hover: #1D4ED8;
            --primary-soft: #EFF6FF;
            --danger: #DC2626;
            --danger-soft: #FEF2F2;
            --danger-border: #FECACA;
            --shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        html,
        body {
            height: 100%;
        }

        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
            display: flex;
            flex-direction: column;
            min-height: 100dvh;
            -webkit-font-smoothing: antialiased;
        }

        .site-header {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: 16px 24px;
        }

        .site-header-inner {
            max-width: 1100px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-link {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: inherit;
            border-radius: 12px;
        }

        .brand-link:focus-visible {
            outline: 2px solid var(--primary);
            outline-offset: 4px;
        }

        .logo {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: var(--primary);
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .brand-name {
            font-size: 16px;
            font-weight: 600;
            color: var(--text);
            letter-spacing: -0.01em;
        }

        .main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 20px;
        }

        .card {
            width: 100%;
            max-width: 520px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            box-shadow: var(--shadow);
            padding: 40px 32px;
            text-align: center;
        }

        .illustration {
            width: 72px;
            height: 72px;
            margin: 0 auto 20px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: {{ $isServerError ? 'var(--danger-soft)' : 'var(--primary-soft)' }};
            border: 1px solid {{ $isServerError ? 'var(--danger-border)' : '#BFDBFE' }};
            color: {{ $isServerError ? 'var(--danger)' : 'var(--primary)' }};
        }

        .status-badge {
            display: inline-block;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            padding: 4px 12px;
            border-radius: 999px;
            margin-bottom: 12px;
            background: {{ $isServerError ? 'var(--danger-soft)' : 'var(--primary-soft)' }};
            color: {{ $isServerError ? 'var(--danger)' : 'var(--primary)' }};
            border: 1px solid {{ $isServerError ? 'var(--danger-border)' : '#DBEAFE' }};
        }

        .error-code {
            font-size: clamp(3.25rem, 10vw, 4.5rem);
            font-weight: 700;
            line-height: 1;
            letter-spacing: -0.04em;
            color: var(--text);
            margin-bottom: 12px;
        }

        .error-heading {
            font-size: clamp(1.25rem, 3vw, 1.5rem);
            font-weight: 600;
            color: var(--text);
            margin-bottom: 10px;
            letter-spacing: -0.015em;
        }

        .error-description {
            font-size: 15px;
            color: var(--text-muted);
            max-width: 400px;
            margin: 0 auto 28px;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 44px;
            padding: 0 22px;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease;
            font-family: inherit;
        }

        .btn:focus-visible {
            outline: 2px solid var(--primary);
            outline-offset: 2px;
        }

        .btn-primary {
            background: var(--primary);
            color: #FFFFFF;
            border: 1px solid var(--primary);
        }

        .btn-primary:hover {
            background: var(--primary-hover);
            border-color: var(--primary-hover);
        }

        .btn-secondary {
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border);
        }

        .btn-secondary:hover {
            background: #F3F4F6;
            border-color: #D1D5DB;
        }

        .site-footer {
            text-align: center;
            padding: 18px 20px;
            font-size: 13px;
            color: var(--text-muted);
        }

        @media (max-width: 480px) {
            .card {
                padding: 32px 22px;
                border-radius: 16px;
            }

            .actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="site-header-inner">
            <a href="{{ $homeUrl }}" class="brand-link" aria-label="{{ $appName }} home">
                <span class="logo" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                </span>
                <span class="brand-name">{{ $appName }}</span>
            </a>
        </div>
    </header>

    <main class="main">
        <section class="card" aria-labelledby="error-heading">
            <div class="illustration" aria-hidden="true">
                @if ($isServerError)
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                        <line x1="12" y1="9" x2="12" y2="13"></line>
                        <line x1="12" y1="17" x2="12.01" y2="17"></line>
                    </svg>
                @else
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                @endif
            </div>

            <span class="status-badge">HTTP {{ $status }}</span>
            <p class="error-code" aria-hidden="true">{{ $status }}</p>
            <h1 id="error-heading" class="error-heading">{{ $error['heading'] }}</h1>
            <p class="error-description">{{ $error['description'] }}</p>

            <div class="actions">
                <a href="{{ $homeUrl }}" class="btn btn-primary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                    Back to home
                </a>
                <button type="button" class="btn btn-secondary" id="goBackBtn" data-home-url="{{ $homeUrl }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                    Go back
                </button>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        &copy; {{ date('Y') }} {{ $appName }}
    </footer>

    <script>
        (function () {
            var btn = document.getElementById('goBackBtn');
            if (!btn) return;
            btn.addEventListener('click', function () {
                var homeUrl = btn.getAttribute('data-home-url') || '/';
                var hasSameOriginReferrer = false;
                if (document.referrer) {
                    try {
                        hasSameOriginReferrer = new URL(document.referrer).origin === window.location.origin;
                    } catch (e) {
                        hasSameOriginReferrer = false;
                    }
                }
                if (window.history.length > 1 && hasSameOriginReferrer) {
                    window.history.back();
                } else {
                    window.location.href = homeUrl;
                }
            });
        })();
    </script>
</body>
</html>
