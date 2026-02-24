<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>You're Invited to {{ $orgName }}</title>
    <style>
        body { margin: 0; padding: 0; background: #f4f6fa; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        .wrapper { max-width: 600px; margin: 0 auto; padding: 40px 20px; }
        .card { background: #fff; border-radius: 12px; padding: 40px; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
        .logo { text-align: center; margin-bottom: 24px; font-size: 22px; font-weight: 700; color: #f59e0b; }
        h1 { font-size: 22px; color: #0f172a; margin: 0 0 8px; }
        p { font-size: 15px; color: #475569; line-height: 1.6; margin: 0 0 16px; }
        .creds { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px 20px; margin: 20px 0; }
        .creds p { margin: 4px 0; font-size: 14px; }
        .creds strong { color: #0f172a; }
        .btn { display: inline-block; background: #f59e0b; color: #fff; text-decoration: none; padding: 12px 28px; border-radius: 8px; font-weight: 600; font-size: 15px; margin-top: 8px; }
        .warning { font-size: 13px; color: #dc2626; margin-top: 20px; }
        .footer { text-align: center; margin-top: 32px; font-size: 13px; color: #94a3b8; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="card">
            <div class="logo">GoSevia</div>
            <h1>Welcome to {{ $orgName }}!</h1>
            <p>Hi {{ $user->name }},</p>
            <p>You've been invited to join <strong>{{ $orgName }}</strong> on GoSevia as a <strong>{{ ucfirst($user->role) }}</strong>. Here are your login credentials:</p>

            <div class="creds">
                <p><strong>Email:</strong> {{ $user->email }}</p>
                <p><strong>Temporary Password:</strong> {{ $temporaryPassword }}</p>
            </div>

            <a href="{{ $loginUrl }}" class="btn">Log In Now</a>

            <p class="warning">⚠️ Please change your password after your first login for security.</p>
        </div>
        <div class="footer">
            <p>This email was sent by GoSevia on behalf of {{ $orgName }}.</p>
        </div>
    </div>
</body>
</html>
