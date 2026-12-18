<?php

namespace App\Http\Requests\Reporting\ReportEvidence;

use App\Enums\Permission;
use App\Models\ReportDiscussion;

class UpdateReportDiscussionRequest extends StoreReportDiscussionRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Hanya penulis pesan diskusi atau pengguna dengan izin manage-all yang dapat mengubah pesan.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null || ! $user->is_active) {
            return false;
        }

        $discussion = $this->route('report_discussion') ?? $this->route('discussion');

        if (! $discussion instanceof ReportDiscussion) {
            return false;
        }

        return $user->hasPermission(Permission::ReportingReportsManageAll)
            || (int) $discussion->user_id === (int) $user->id;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return parent::rules();
    }
}
