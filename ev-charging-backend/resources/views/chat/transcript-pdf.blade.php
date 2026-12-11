<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Chat Transcript - Session #{{ $session->id }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.6;
            color: #333;
        }
        .header {
            border-bottom: 2px solid #4CAF50;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header h1 {
            color: #4CAF50;
            margin: 0;
            font-size: 24px;
        }
        .info-section {
            background-color: #f5f5f5;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .info-row {
            margin-bottom: 8px;
        }
        .info-label {
            font-weight: bold;
            display: inline-block;
            width: 150px;
        }
        .message {
            margin-bottom: 15px;
            padding: 10px;
            border-left: 3px solid #ddd;
        }
        .message.admin {
            background-color: #e3f2fd;
            border-left-color: #2196F3;
        }
        .message.member {
            background-color: #f1f8e9;
            border-left-color: #8BC34A;
        }
        .message-header {
            font-weight: bold;
            margin-bottom: 5px;
            font-size: 11px;
            color: #666;
        }
        .message-content {
            margin-top: 5px;
        }
        .timestamp {
            font-size: 10px;
            color: #999;
        }
        .footer {
            margin-top: 30px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            text-align: center;
            font-size: 10px;
            color: #999;
        }
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
        }
        .status-open { background-color: #FFF3CD; color: #856404; }
        .status-resolved { background-color: #D4EDDA; color: #155724; }
        .status-escalated { background-color: #F8D7DA; color: #721C24; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Chat Transcript</h1>
        <p>Session ID: #{{ $session->id }}</p>
    </div>

    <div class="info-section">
        <div class="info-row">
            <span class="info-label">Member Name:</span>
            <span>{{ $session->member->full_name }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Member Email:</span>
            <span>{{ $session->member->email }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Member Phone:</span>
            <span>{{ $session->member->phone_no ?? 'N/A' }}</span>
        </div>
        @if($session->admin)
        <div class="info-row">
            <span class="info-label">Assigned Admin:</span>
            <span>{{ $session->admin->full_name }}</span>
        </div>
        @endif
        <div class="info-row">
            <span class="info-label">Status:</span>
            <span class="status-badge status-{{ $session->status }}">{{ strtoupper($session->status) }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Created At:</span>
            <span>{{ $session->created_at->format('Y-m-d H:i:s') }}</span>
        </div>
        @if($session->resolved_at)
        <div class="info-row">
            <span class="info-label">Resolved At:</span>
            <span>{{ $session->resolved_at->format('Y-m-d H:i:s') }}</span>
        </div>
        @endif
    </div>

    <h2 style="color: #4CAF50; font-size: 18px; margin-bottom: 15px;">Conversation</h2>

    @forelse($session->messages as $message)
        <div class="message {{ $message->sender_type }}">
            <div class="message-header">
                <span>{{ ucfirst($message->sender_type) }}</span>
                <span class="timestamp">{{ $message->created_at->format('Y-m-d H:i:s') }}</span>
            </div>
            <div class="message-content">
                {{ $message->message }}
            </div>
        </div>
    @empty
        <p style="text-align: center; color: #999;">No messages in this conversation.</p>
    @endforelse

    <div class="footer">
        <p>Generated on {{ now()->format('Y-m-d H:i:s') }}</p>
        <p>EV Charging Management System - Chat Transcript</p>
    </div>
</body>
</html>
