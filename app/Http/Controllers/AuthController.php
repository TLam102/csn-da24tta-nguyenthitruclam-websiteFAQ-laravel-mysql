<?php

namespace App\Http\Controllers;

use App\Http\Middleware\QuanTriVien;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin() { return view('auth.login'); }

    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required']);

        if (Auth::attempt($data, $r->boolean('remember'))) {
            $r->session()->regenerate();
            return $this->chuyenHuongTheoVaiTro();
        }

        return back()->withErrors(['email' => 'Email hoặc mật khẩu không đúng.'])->onlyInput('email');
    }

    /** Phân quyền theo vai trò: quản trị -> /admin, giảng viên -> /giang-vien, còn lại -> Danh sách FAQ */
    private function chuyenHuongTheoVaiTro()
    {
        $vaiTro = Auth::user()->vai_tro ?? '';

        if (in_array($vaiTro, QuanTriVien::VAI_TRO, true)) {
            return redirect()->route('admin.dashboard');
        }
        if ($vaiTro === 'giang_vien') {
            return redirect()->route('giangvien.dashboard');
        }
        return redirect()->route('faqs.index');
    }

    public function showRegister() { return view('auth.register'); }

    public function register(Request $r)
    {
        $data = $r->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|min:6|confirmed',
        ]);
        $user = User::create($data + ['vai_tro' => User::VAI_TRO_NGUOI_DUNG]);
        Auth::login($user);
        return redirect()->route('faqs.index')->with('ok', 'Đăng ký tài khoản thành công!');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('faqs.index');
    }
}