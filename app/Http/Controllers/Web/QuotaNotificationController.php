<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\OperationalAlerts;
use App\Support\QuotaReviewAlerts;
use App\Support\SupportInbox;
use Illuminate\Http\Request;

class QuotaNotificationController extends Controller
{
    public function refresh(Request $request, QuotaReviewAlerts $alerts): array
    {
        app(SupportInbox::class)->staff($request->user());
        foreach (OperationalAlerts::quotaUsers() as $row) {
            $alerts->syncForUser((int) $row->user_id);
        }
        $items = $alerts->forAdmin($request->user());

        return ['unread' => count($items), 'data' => array_slice($items, 0, 20)];
    }

    public function read(Request $request, QuotaReviewAlerts $alerts, int $notification): array
    {
        $alerts->read($request->user(), $notification);

        return ['status' => 'ok'];
    }
}
