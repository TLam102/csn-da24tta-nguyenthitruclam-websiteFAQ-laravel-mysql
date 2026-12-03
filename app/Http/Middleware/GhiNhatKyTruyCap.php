<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ghi nhật ký truy cập của người dùng đã đăng nhập:
 * tài khoản, thời gian, địa chỉ IP, thiết bị, trình duyệt, hệ điều hành, trang vào.
 * Mỗi tài khoản chỉ ghi 1 dòng / 30 phút / phiên làm việc để bảng không phình to.
 */
class GhiNhatKyTruyCap
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            $user = $request->user();

            if ($user
                && $request->isMethod('GET')
                && ! $request->expectsJson()
                && ! $request->ajax()
                && $response->getStatusCode() < 400
                && (time() - (int) $request->session()->get('nk_lan_cuoi', 0)) > 1800
            ) {
                $ua = (string) $request->userAgent();

                DB::table('nhat_ky_truy_cap')->insert([
                    'user_id'      => $user->id,
                    'ip'           => $request->ip(),
                    'thiet_bi'     => self::thietBi($ua),
                    'trinh_duyet'  => self::trinhDuyet($ua),
                    'he_dieu_hanh' => self::heDieuHanh($ua),
                    'user_agent'   => mb_substr($ua, 0, 500),
                    'duong_dan'    => mb_substr('/' . ltrim($request->path(), '/'), 0, 255),
                    'created_at'   => now(),
                ]);

                $request->session()->put('nk_lan_cuoi', time());
            }
        } catch (\Throwable $e) {
            // Không để lỗi ghi nhật ký làm hỏng trang web
        }

        return $response;
    }

    private static function thietBi(string $ua): string
    {
        if (preg_match('/iPad|Tablet|Android(?!.*Mobile)/i', $ua)) return 'Máy tính bảng';
        if (preg_match('/Mobile|iPhone|Android/i', $ua)) return 'Điện thoại';
        return 'Máy tính';
    }

    private static function trinhDuyet(string $ua): string
    {
        return match (true) {
            (bool) preg_match('/Edg/i', $ua)             => 'Edge',
            (bool) preg_match('/OPR|Opera/i', $ua)       => 'Opera',
            (bool) preg_match('/Firefox/i', $ua)         => 'Firefox',
            (bool) preg_match('/Chrome|CriOS/i', $ua)    => 'Chrome',
            (bool) preg_match('/Safari/i', $ua)          => 'Safari',
            default                                      => 'Khác',
        };
    }

    private static function heDieuHanh(string $ua): string
    {
        return match (true) {
            (bool) preg_match('/Windows/i', $ua)         => 'Windows',
            (bool) preg_match('/iPhone|iPad|iOS/i', $ua) => 'iOS',
            (bool) preg_match('/Android/i', $ua)         => 'Android',
            (bool) preg_match('/Mac OS X/i', $ua)        => 'macOS',
            (bool) preg_match('/Linux/i', $ua)           => 'Linux',
            default                                      => 'Khác',
        };
    }
}
