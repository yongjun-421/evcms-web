<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ChatSession;
use App\Models\ChatMessage;
use App\Models\Member;
use App\Models\Admin;

class ChatTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get first member and admin (or create test ones)
        $member = Member::first();
        $admin = Admin::first();

        if (!$member) {
            $this->command->error('No members found. Please create a member first.');
            return;
        }

        // Create 3 test chat sessions
        $sessions = [
            [
                'status' => 'open',
                'messages' => [
                    ['sender' => 'member', 'text' => 'Hi, I need help with my reservation'],
                    ['sender' => 'admin', 'text' => 'Hello! I\'d be happy to help. What seems to be the issue?'],
                    ['sender' => 'member', 'text' => 'I can\'t find my booking confirmation'],
                ]
            ],
            [
                'status' => 'open',
                'messages' => [
                    ['sender' => 'member', 'text' => 'Is the charging station at Main Street available?'],
                    ['sender' => 'admin', 'text' => 'Let me check that for you...'],
                ]
            ],
            [
                'status' => 'resolved',
                'messages' => [
                    ['sender' => 'member', 'text' => 'Thank you for your help!'],
                    ['sender' => 'admin', 'text' => 'You\'re welcome! Have a great day!'],
                ]
            ],
        ];

        foreach ($sessions as $sessionData) {
            // Create session
            $session = ChatSession::create([
                'member_id' => $member->id,
                'admin_id' => $admin ? $admin->id : null,
                'status' => $sessionData['status'],
                'last_activity_at' => now(),
                'last_message_at' => now(),
                'unread_admin_count' => $sessionData['status'] === 'open' ? 1 : 0,
                'unread_member_count' => 0,
            ]);

            // Create messages
            foreach ($sessionData['messages'] as $messageData) {
                ChatMessage::create([
                    'chat_session_id' => $session->id,
                    'sender_type' => $messageData['sender'],
                    'sender_id' => $messageData['sender'] === 'member' ? $member->id : ($admin ? $admin->id : 1),
                    'message' => $messageData['text'],
                    'is_read' => $messageData['sender'] === 'admin',
                ]);
            }
        }

        $this->command->info('✅ Created 3 test chat sessions with messages!');
        $this->command->info('Refresh your chat page to see them.');
    }
}
