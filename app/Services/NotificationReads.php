<?php

namespace App\Services;

use App\Exceptions\AccountException;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Database;
use Throwable;

class NotificationReads
{
    public function __construct(private Database $database) {}

    public function forKeys(string $uid, array $keys): array
    {
        if ($keys === []) {
            return [];
        }
        try {
            $stored = $this->database->getReference('notification_reads/'.$uid)->getValue();
            $stored = is_array($stored) ? $stored : [];

            return array_combine($keys, array_map(fn ($key) => ($stored[hash('sha256', $key)] ?? false) === true, $keys));
        } catch (Throwable $exception) {
            $this->unavailable($exception);
        }
    }

    public function mark(string $uid, array $keys): void
    {
        if ($keys === []) {
            return;
        }
        try {
            // Merge independent receipts atomically; concurrent devices cannot undo another read.
            $updates = [];
            foreach ($keys as $key) {
                $updates[hash('sha256', $key)] = true;
            }
            $this->database->getReference('notification_reads/'.$uid)->update($updates);
        } catch (Throwable $exception) {
            $this->unavailable($exception);
        }
    }

    private function unavailable(Throwable $exception): never
    {
        Log::warning('Notification read status unavailable.', ['exception_type' => $exception::class]);
        throw new AccountException('Notification read status is temporarily unavailable. Please try again.', status: 503);
    }
}
