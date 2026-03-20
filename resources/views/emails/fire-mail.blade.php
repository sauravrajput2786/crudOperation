<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $mailsubject }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 0;
        }
        .wrapper {
            max-width: 600px;
            margin: 40px auto;
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .header {
            background: #4f46e5;
            padding: 30px 40px;
            text-align: center;
        }
        .header h1 {
            color: #ffffff;
            font-size: 22px;
            margin: 0;
        }
        .body {
            padding: 32px 40px;
        }
        .greeting {
            font-size: 18px;
            font-weight: bold;
            color: #111;
            margin-bottom: 16px;
        }
        .message-box {
            background: #f9fafb;
            border-left: 4px solid #4f46e5;
            padding: 16px 20px;
            font-size: 15px;
            line-height: 1.7;
            color: #374151;
            white-space: pre-wrap;
        }
        .divider {
            border: none;
            border-top: 1px solid #e5e7eb;
            margin: 24px 0;
        }
        .sender-info {
            font-size: 13px;
            color: #6b7280;
        }
        .footer {
            background: #f9fafb;
            border-top: 1px solid #e5e7eb;
            padding: 16px 40px;
            text-align: center;
            font-size: 12px;
            color: #9ca3af;
        }
    </style>
</head>
<body>
    <div class="wrapper">

        {{-- Header --}}
        <div class="header">
            <h1>Important Message</h1>
        </div>

        {{-- Body --}}
        <div class="body">

            {{-- Personalised greeting — har student ka naam alag hoga --}}
            <p class="greeting">Dear {{ $recipient->name }},</p>

            {{-- Admin ka message --}}
            <div class="message-box">{{ $mailbody }}</div>

            <hr class="divider">

            {{-- Sender info --}}
            <p class="sender-info">
                This Mail Has been send By 
                <strong>{{ $sender->name }}</strong>
                ({{ $sender->email }})
                
            </p>

        </div>

        {{-- Footer --}}
        <div class="footer">
            <p>&copy; {{ date('Y') }} Admin Panel. All rights reserved.</p>
        </div>

    </div>
</body>
</html>