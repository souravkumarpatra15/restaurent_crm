
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= lang('Errors.badRequest') ?></title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            font-family: Inter, -apple-system, BlinkMacSystemFont,
                "Segoe UI", sans-serif;
            color: #172033;
            background:
                radial-gradient(circle at 15% 20%, #fff0e5 0, transparent 32%),
                radial-gradient(circle at 85% 80%, #ffe8e8 0, transparent 32%),
                #fffafa;
            overflow-x: hidden;
        }

        .error-wrapper {
            width: 100%;
            max-width: 720px;
            text-align: center;
            position: relative;
            z-index: 1;
        }

        .error-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.9);
            border-radius: 28px;
            padding: 65px 45px;
            box-shadow:
                0 25px 80px rgba(160, 60, 40, 0.07),
                0 4px 15px rgba(160, 60, 40, 0.04);
            animation: appear 0.7s ease both;
        }

        .error-icon {
            width: 76px;
            height: 76px;
            margin: 0 auto 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fff0e8;
            border-radius: 24px;
            color: #ea580c;
        }

        .error-icon svg {
            width: 38px;
            height: 38px;
        }

        .error-code {
            font-size: clamp(100px, 20vw, 165px);
            font-weight: 850;
            line-height: 0.95;
            letter-spacing: -12px;
            background: linear-gradient(135deg, #f97316, #ef4444, #dc2626);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 20px;
            user-select: none;
        }

        .error-title {
            font-size: clamp(25px, 5vw, 36px);
            font-weight: 750;
            letter-spacing: -1px;
            color: #172033;
            margin-bottom: 14px;
        }

        .error-description {
            max-width: 450px;
            margin: 0 auto;
            color: #748096;
            font-size: 15px;
            line-height: 1.8;
        }

        .error-details {
            margin-top: 24px;
            padding: 13px 16px;
            background: #fff8f5;
            border: 1px solid #ffeadf;
            border-radius: 12px;
            color: #9a4c2b;
            font-size: 13px;
            line-height: 1.7;
            overflow-wrap: anywhere;
        }

        .error-actions {
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 32px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            min-height: 48px;
            padding: 0 24px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 650;
            transition: all 0.25s ease;
        }

        .btn-primary {
            color: #fff !important;
            background: linear-gradient(135deg, #f97316, #ea580c);
            box-shadow: 0 7px 18px rgba(234, 88, 12, 0.22);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(234, 88, 12, 0.3);
        }

        .btn-secondary {
            color: #334155 !important;
            background: #fff;
            border: 1px solid #e5eaf2;
        }

        .btn-secondary:hover {
            background: #fff8f5;
            border-color: #fed7aa;
            transform: translateY(-2px);
        }

        .btn svg {
            width: 17px;
            height: 17px;
        }

        .footer {
            margin-top: 28px;
            font-size: 12px;
            color: #9aa5b5;
        }

        .footer span {
            color: #64748b;
            font-weight: 650;
        }

        .decoration {
            position: fixed;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            animation: float 7s ease-in-out infinite;
        }

        .decoration-one {
            width: 100px;
            height: 100px;
            top: 10%;
            left: 9%;
            background: rgba(251, 146, 60, 0.12);
        }

        .decoration-two {
            width: 150px;
            height: 150px;
            bottom: 8%;
            right: 8%;
            background: rgba(248, 113, 113, 0.10);
            animation-delay: -3s;
        }

        @keyframes appear {
            from {
                opacity: 0;
                transform: translateY(25px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }

        @media (max-width: 600px) {
            body {
                padding: 16px;
            }

            .error-card {
                padding: 48px 22px;
                border-radius: 22px;
            }

            .error-code {
                letter-spacing: -7px;
            }

            .error-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation: none !important;
                transition: none !important;
            }
        }
    </style>
</head>

<body>

    <div class="decoration decoration-one"></div>
    <div class="decoration decoration-two"></div>

    <main class="error-wrapper">
        <section class="error-card">

            <div class="error-icon">
                <svg viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.7"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 9v4"></path>
                    <path d="M12 17h.01"></path>
                    <path d="M10.3 3.9 2.5 17.4A2 2 0 0 0 4.2 20.5h15.6a2 2 0 0 0 1.7-3.1L13.7 3.9a2 2 0 0 0-3.4 0Z"></path>
                </svg>
            </div>

            <div class="error-code">400</div>

            <h1 class="error-title">Bad Request</h1>

            <p class="error-description">
                <?php if (ENVIRONMENT !== 'production') : ?>
                    The server couldn't process your request.
                    Please check the details below.
                <?php else : ?>
                    <?= lang('Errors.sorryBadRequest') ?>
                <?php endif; ?>
            </p>

            <?php if (ENVIRONMENT !== 'production') : ?>
                <div class="error-details">
                    <strong>Debug Information:</strong><br>
                    <?= nl2br(esc($message)) ?>
                </div>
            <?php endif; ?>

            <div class="error-actions">

                <a href="<?= site_url('/') ?>" class="btn btn-primary">
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="m3 10 9-7 9 7"></path>
                        <path d="M5 9v12h14V9"></path>
                        <path d="M9 21v-7h6v7"></path>
                    </svg>
                    Back to Homepage
                </a>

                <a href="javascript:history.back()" class="btn btn-secondary">
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 12H5"></path>
                        <path d="m12 19-7-7 7-7"></path>
                    </svg>
                    Go Back
                </a>

            </div>

        </section>

        <div class="footer">
            © <?= date('Y') ?>
            <span><?= esc(config('App')->appName ?? 'Your Website') ?></span>.
            All rights reserved.
        </div>
    </main>

</body>
</html>
