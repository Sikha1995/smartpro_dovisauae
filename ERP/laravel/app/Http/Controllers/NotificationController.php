<?php

namespace App\Http\Controllers;

use App\Models\CustomNotification;
use App\Models\Dms\CustomerRelationships;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function getNotifications(Request $request)
    {
        $user = auth()->user();
        $entityId = $user->entity_id;

        $query = CustomNotification::where('type', 'App\Notifications\SmartProNotification');

        if ($entityId !== null) {
            $query->where('notifiable_id', $entityId);
        }
        if ($request->has('notification_status')) {
            if ($request->notification_status === 'read') {
                $query->whereNotNull('read_at');
            } elseif ($request->notification_status === 'unread') {
                $query->whereNull('read_at');
            }
        }

        $notifications = $query->orderByDesc('created_at')->paginate($request->input('per_page', 15));

        return response()->json($notifications);
    }

    public function markAllAsRead(Request $request)
    {
        $entityId = auth()->user()->entity_id;
        if ($entityId) {
            DB::table('0_notifications')
                ->whereNull('read_at')
                ->where('type', 'App\Notifications\SmartProNotification')
                ->where('notifiable_id', $entityId)
                ->update(['read_at' => Carbon::now()]);
        }

        return response()->json(['message' => 'Notifications marked as read.']);
    }

    public function deleteNotification(Request $request)
    {
        $deleted = DB::table('0_notifications')
            ->where('id', $request->id)
            ->delete();

        if ($deleted) {
            return response()->json(['message' => 'Notification deleted successfully.']);
        }

        return response()->json(['message' => 'Notification not found.'], 404);
    }

    public function markReadingStatus(Request $request)
    {
        $request->validate([
            'id' => 'required|string',
            'type' => 'required|in:read,unread',
        ]);

        $readAtValue = $request->type === 'read' ? Carbon::now() : null;

        $updated = DB::table('0_notifications')
            ->where('id', $request->id)
            ->update(['read_at' => $readAtValue]);

        if ($updated) {
            return response()->json([
                'message' => $request->type === 'read'
                    ? 'Notification marked as read.'
                    : 'Notification marked as unread.',
            ]);
        }

        return response()->json(['message' => 'Notification not found.'], 404);
    }
}
