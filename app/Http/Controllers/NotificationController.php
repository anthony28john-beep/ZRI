<?php

namespace App\Http\Controllers;

use App\Exceptions\AccountException;
use App\Exceptions\ClassroomUnavailable;
use App\Services\BlockMemberships;
use App\Services\NotificationReads;
use App\Services\StudentNotifications;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __invoke(Request $request)
    {
        return $this->response($request, $this->feed($request));
    }

    public function markRead(Request $request)
    {
        $input = $request->validate(['all' => ['required', 'boolean'], 'key' => ['required_if:all,false', 'nullable', 'string', 'max:2048']]);
        $feed = $this->feed($request);
        $keys = $feed['keys'];
        if (! $request->boolean('all')) {
            abort_unless(in_array($input['key'], $keys, true), 404);
            $keys = [$input['key']];
        }
        try {
            if ($keys !== []) {
                app(NotificationReads::class)->mark($request->user()->uid, $keys);
            }
        } catch (AccountException) {
            return response()->json(['message' => 'Could not mark as read. Please try again.'], 503)->header('Cache-Control', 'private, no-store');
        }

        return $this->response($request, $feed);
    }

    private function feed(Request $request): array
    {
        $role = $request->user()->role;
        $data = ['role' => $role, 'loading' => false];
        if ($role === 'teacher') {
            try {
                $notifications = app(BlockMemberships::class)->pendingNotificationsForTeacher($request->user()->uid);
            } catch (AccountException|ClassroomUnavailable) {
                $notifications = ['count' => null, 'items' => []];
            }
            $data += ['pendingApplicationCount' => $notifications['count'], 'applicationNotifications' => $notifications['items']];
            $keys = $notifications['keys'] ?? array_map(fn ($item) => 'application-'.$item['id'], $notifications['items']);
        } else {
            try {
                $notifications = app(StudentNotifications::class)->forStudent($request->user()->uid);
            } catch (AccountException) {
                $notifications = ['count' => 0, 'items' => [], 'unavailable' => ['Notifications are temporarily unavailable.']];
            }
            $data['studentNotifications'] = $notifications;
            $keys = $notifications['keys'] ?? array_column($notifications['items'], 'id');
        }

        return ['data' => $data, 'keys' => array_values(array_unique($keys)), 'count' => $notifications['count'], 'role' => $role];
    }

    private function response(Request $request, array $feed)
    {
        $data = $feed['data'];
        try {
            $states = $feed['keys'] === [] ? [] : app(NotificationReads::class)->forKeys($request->user()->uid, $feed['keys']);
            $unread = $feed['count'] === null ? null : count(array_filter($states, fn ($read) => ! $read));
            $data += ['notificationReadAvailable' => true, 'notificationReadKeys' => array_keys(array_filter($states))];
        } catch (AccountException) {
            $unread = null;
            $data += ['notificationReadAvailable' => false, 'notificationReadKeys' => []];
        }
        $data['notificationUnreadCount'] = $unread;

        return response()->json([
            'html' => view('partials.notification-content', $data)->render(),
            'count' => $feed['count'], 'role' => $feed['role'], 'unread_count' => $unread,
        ])->header('Cache-Control', 'private, no-store');
    }
}
