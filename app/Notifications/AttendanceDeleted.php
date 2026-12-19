<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Dikirim ke Engineer saat Admin/HR menghapus absensinya (mis. lokasi tidak sesuai) */
class AttendanceDeleted extends Notification
{
    public function __construct(
        public string $date,      // Y-m-d
        public string $reason,
        public string $adminName,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['date' => $this->date, 'reason' => $this->reason, 'admin' => $this->adminName];
    }
}