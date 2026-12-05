<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminNotificationSettings
{
    public static function enabled(int $admin, string $category): bool
    {
        if (! in_array($category, ['incoming_message', 'assistance_request'], true)) {
            return false;
        }
        if (! Schema::hasTable('admin_notification_preferences')) {
            return true;
        }
        $value = DB::table('admin_notification_preferences')->where('user_id', $admin)->value($category);

        return $value === null || (bool) $value;
    }
}
