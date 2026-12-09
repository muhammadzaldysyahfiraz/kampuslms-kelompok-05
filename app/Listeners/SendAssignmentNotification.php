<?php

namespace App\Listeners;

use App\Events\AssignmentPublished;
use App\Notifications\NewAssignmentNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class SendAssignmentNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public bool $deleteWhenMissingModels = true;

    public int $tries = 3;

    public int $backoff = 10;

    public function handle(AssignmentPublished $event): void
    {
        $assignment = $event->assignment;
        $assignment->loadMissing('course');

        $assignment->course->students()
            ->where('role', 'mahasiswa')
            ->chunkById(100, function ($students) use ($assignment) {
                Notification::send($students, new NewAssignmentNotification($assignment));
            }, 'users.id', 'id');
    }

    public function failed(AssignmentPublished $event, Throwable $exception): void
    {
        Log::error('Notifikasi tugas baru gagal dikirim.', [
            'assignment_id' => $event->assignment->id,
            'exception' => $exception->getMessage(),
        ]);
    }
}
