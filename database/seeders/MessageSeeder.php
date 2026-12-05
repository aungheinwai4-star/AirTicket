<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MessageSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $messages = [
            ['name' => 'created_successfully', 'message' => 'Created successfully'],
            ['name' => 'updated_successfully', 'message' => 'Updated successfully'],
            ['name' => 'deleted_successfully', 'message' => 'Deleted successfully'],
            ['name' => 'action_failed', 'message' => 'An error occurred while performing the action'],
        ];

        foreach ($messages as &$message) {
            $message['created_at'] = $now;
            $message['updated_at'] = $now;
        }
        unset($message);

        DB::table('messages')->upsert($messages, ['name'], ['message', 'updated_at']);
    }
}
