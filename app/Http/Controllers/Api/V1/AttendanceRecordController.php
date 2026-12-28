<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexAttendanceRecordRequest;
use App\Http\Requests\Api\V1\StoreAttendanceRecordRequest;
use App\Http\Requests\Api\V1\UpdateAttendanceRecordRequest;
use App\Http\Resources\Api\V1\AttendanceRecordResource;
use App\Models\AttendanceRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class AttendanceRecordController extends Controller
{
    /**
     * 勤怠レコード一覧を取得する。
     *
     * クエリパラメータ（user_id / date / month / page / per_page）で絞り込みとページネーションを行い、
     * リソースコレクション形式で返却する。
     *
     * @param  IndexAttendanceRecordRequest  $indexAttendanceRecordRequest  バリデーション済みの検索・ページネーションリクエスト
     * @return AnonymousResourceCollection<int, AttendanceRecordResource> ページネーション付きの勤怠記録リソースコレクション
     */
    public function index(IndexAttendanceRecordRequest $indexAttendanceRecordRequest): AnonymousResourceCollection
    {
        $validated = $indexAttendanceRecordRequest->validated();

        $userId = $validated['user_id'] ?? null;
        $date = $validated['date'] ?? null;
        $month = $validated['month'] ?? null;
        $page = $validated['page'] ?? 1;
        $perPage = $validated['per_page'] ?? 20;

        $attendanceRecord_records = AttendanceRecord::with('user', 'breaks')
            ->when($userId, function ($query, $userId) {
                return $query->where('user_id', $userId);
            })
            ->when($date, function ($query, $date) {
                return $query->whereDate('date', $date);
            })
            ->when($month, function ($query, $month) {
                return $query->where('date', 'like', $month.'%');
            })
            ->latest('date')
            ->paginate($perPage, ['*'], 'page', $page);

        return AttendanceRecordResource::collection($attendanceRecord_records);

    }

    /**
     * 新しい勤怠レコードを登録する。
     *
     * バリデーション済みの入力値と認証ユーザーIDを紐づけて保存し、
     * 関連データを読み込んだうえでリソース形式（201）で返却する。
     *
     * @param  StoreAttendanceRecordRequest  $storeAttendanceRecordRequest  バリデーション済みの勤怠登録リクエスト
     * @return JsonResponse 作成された勤怠レコードのリソースを含む JSON レスポンス（HTTP 201）
     */
    public function store(StoreAttendanceRecordRequest $storeAttendanceRecordRequest): JsonResponse
    {
        $validated = $storeAttendanceRecordRequest->validated();

        $attendanceRecord = $storeAttendanceRecordRequest->user()->attendanceRecords()->create($validated);

        $attendanceRecord->load(['user', 'breaks']);

        return (new AttendanceRecordResource($attendanceRecord))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * 指定された勤怠レコードの詳細を取得する。
     *
     * 関連するユーザーと休憩レコードを読み込み、リソース形式で返却する。
     *
     * @param  AttendanceRecord  $attendanceRecord  取得対象の勤怠レコード
     * @return AttendanceRecordResource 関連リレーションを読み込み済みの勤怠記録リソース
     */
    public function show(AttendanceRecord $attendanceRecord): AttendanceRecordResource
    {
        $attendanceRecord->load(['user', 'breaks', 'applications']);

        return new AttendanceRecordResource($attendanceRecord);
    }

    /**
     * 指定された勤怠レコードを更新する。
     *
     * @param  UpdateAttendanceRecordRequest  $updateAttendanceRecordRequest  検証済みの勤怠更新リクエスト
     * @param  AttendanceRecord  $attendanceRecord  更新対象の勤怠レコード
     * @return AttendanceRecordResource 関連リレーションを読み込み済みの更新後リソース
     */
    public function update(
        UpdateAttendanceRecordRequest $updateAttendanceRecordRequest,
        AttendanceRecord $attendanceRecord
    ): AttendanceRecordResource {
        $this->authorize('update', $attendanceRecord);

        $validated = $updateAttendanceRecordRequest->validated();

        $attendanceRecord->update($validated);
        $attendanceRecord->load(['user', 'breaks']);

        return new AttendanceRecordResource($attendanceRecord);
    }

    /**
     * 指定された勤怠レコードを削除する。
     *
     * @param  AttendanceRecord  $attendanceRecord  削除対象の勤怠レコード
     * @return Response 削除完了レスポンス（HTTP 204）
     */
    public function destroy(AttendanceRecord $attendanceRecord): Response
    {
        $this->authorize('delete', $attendanceRecord);

        $attendanceRecord->delete();

        return response()->noContent();
    }
}
