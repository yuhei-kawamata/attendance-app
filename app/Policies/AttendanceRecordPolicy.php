<?php

namespace App\Policies;

use App\Models\AttendanceRecord;
use App\Models\User;

class AttendanceRecordPolicy
{
    /**
     * 管理者であれば全アクションを許可する。
     */
    public function before(User $user, string $ability): ?bool
    {
        if ((bool) ($user->admin_status ?? false)) {
            return true;
        }

        return null;
    }

    /**
     * 本人のみ勤怠レコードを更新できる。
     */
    public function update(User $user, AttendanceRecord $attendanceRecord): bool
    {
        return $user->id === $attendanceRecord->user_id;
    }

    /**
     * 本人のみ勤怠レコードを削除できる。
     */
    public function delete(User $user, AttendanceRecord $attendanceRecord): bool
    {
        return $user->id === $attendanceRecord->user_id;
    }
}
