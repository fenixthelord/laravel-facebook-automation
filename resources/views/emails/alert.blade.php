<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; background: #f3f4f6; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .header { background: #dc2626; color: white; padding: 20px; text-align: center; }
        .header h1 { margin: 0; font-size: 20px; }
        .content { padding: 30px; }
        .alert-box { background: #fef2f2; border-left: 4px solid #dc2626; padding: 15px; margin-bottom: 15px; border-radius: 4px; }
        .alert-box h3 { margin: 0 0 8px; color: #991b1b; font-size: 14px; }
        .alert-box p { margin: 0; color: #7f1d1d; }
        .footer { background: #f9fafb; padding: 20px; text-align: center; font-size: 12px; color: #6b7280; }
        .btn { display: inline-block; background: #3b82f6; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header"><h1>⚠️ Performance Alert</h1><p>{{ $page->name }}</p></div>
        <div class="content">
            <p style="color: #374151; font-size: 16px;">We've detected performance issues on your Facebook page:</p>
            @foreach($alerts as $alert)
            <div class="alert-box"><h3>{{ $alert['type'] === 'low_engagement' ? 'Low Engagement Rate' : 'Reach Drop Detected' }}</h3><p>{{ $alert['message'] }}</p></div>
            @endforeach
            <div style="text-align: center; margin-top: 30px;"><a href="{{ url('/admin/facebook-analytics') }}" class="btn">View Dashboard</a></div>
        </div>
        <div class="footer"><p>Laravel Facebook Automation</p><p>This is an automated alert. Please review your content strategy.</p></div>
    </div>
</body>
</html>
