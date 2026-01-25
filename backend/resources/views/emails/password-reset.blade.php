<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Your Password</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background-color: #ffffff;
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo h1 {
            color: #1e3a8a;
            font-size: 28px;
            margin: 0;
        }
        .logo span {
            color: #ffc107;
        }
        h2 {
            color: #1e3a8a;
            font-size: 24px;
            margin-bottom: 20px;
        }
        p {
            color: #555;
            margin-bottom: 15px;
        }
        .button {
            display: inline-block;
            background-color: #ffc107;
            color: #1e3a8a !important;
            text-decoration: none;
            padding: 14px 32px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 16px;
            margin: 25px 0;
        }
        .button:hover {
            background-color: #e0a800;
        }
        .button-container {
            text-align: center;
        }
        .link-fallback {
            background-color: #f8f9fa;
            border-radius: 6px;
            padding: 15px;
            margin: 20px 0;
            word-break: break-all;
            font-size: 13px;
            color: #666;
        }
        .link-fallback a {
            color: #1e3a8a;
        }
        .warning {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin: 20px 0;
            border-radius: 0 6px 6px 0;
        }
        .warning strong {
            color: #856404;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            color: #888;
            font-size: 13px;
        }
        .security-note {
            color: #666;
            font-size: 13px;
            margin-top: 25px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <h1>Go<span>Sevia</span></h1>
        </div>
        
        <h2>Reset Your Password</h2>
        
        <p>Hello {{ $userName }},</p>
        
        <p>We received a request to reset the password for your GoSevia account. Click the button below to create a new password:</p>
        
        <div class="button-container">
            <a href="{{ $resetUrl }}" class="button">Reset Password</a>
        </div>
        
        <div class="link-fallback">
            <strong>Can't click the button?</strong> Copy and paste this link into your browser:<br><br>
            <a href="{{ $resetUrl }}">{{ $resetUrl }}</a>
        </div>
        
        <div class="warning">
            <strong>⏰ This link expires in {{ $expiresIn }} minutes.</strong><br>
            If you didn't request a password reset, you can safely ignore this email. Your password will remain unchanged.
        </div>
        
        <p class="security-note">
            <strong>Security tip:</strong> Never share this link with anyone. GoSevia support will never ask for your password or this reset link.
        </p>
        
        <div class="footer">
            <p>© {{ date('Y') }} GoSevia. All rights reserved.</p>
            <p>This is an automated message. Please do not reply to this email.</p>
        </div>
    </div>
</body>
</html>
