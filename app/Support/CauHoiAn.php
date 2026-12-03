<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class CauHoiAn
{
    /** Loại bỏ các câu hỏi mà giảng viên hiện tại đã ẩn. $cot = cột khoá chính của câu hỏi trong query (kèm alias). */
    public static function loc($query, string $cot = 'cau_hoi.cau_hoi_pk')
    {
        $gvId = auth()->id();

        return $query->whereNotExists(function ($q) use ($cot, $gvId) {
            $q->select(DB::raw(1))
              ->from('cau_hoi_an as an')
              ->whereColumn('an.cau_hoi_id', $cot)
              ->where('an.giang_vien_id', $gvId);
        });
    }
}
