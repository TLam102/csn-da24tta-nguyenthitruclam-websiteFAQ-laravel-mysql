@php
    // Danh mục cho menu: lấy trực tiếp từ bảng danh_muc (thêm / sửa trong CSDL là menu tự cập nhật)
    try {
        $menuCategories = \Illuminate\Support\Facades\DB::table('danh_muc')
            ->where('trang_thai', 1)
            ->where('slug', '!=', 'khac')
            ->orderBy('danh_muc_id')
            ->select('ten_danh_muc', 'slug')
            ->get();
    } catch (\Throwable $e) {
        $menuCategories = collect();
    }

    // Người dùng hiện tại, vai trò và ảnh đại diện (helper file_url)
    $hdUser      = auth()->user();
    $hdAnh       = $hdUser ? file_url($hdUser->anh_dai_dien) : null;
    $hdVaiTro    = $hdUser->vai_tro ?? '';
    $hdQuanTri   = $hdUser && in_array($hdVaiTro, \App\Http\Middleware\QuanTriVien::VAI_TRO, true);
    $hdGiangVien = $hdUser && $hdVaiTro === 'giang_vien';
@endphp

{{-- Giữ khối tài khoản luôn nằm trong màn hình, tên dài thì cắt "..." --}}
<style>
    .site-header .header-inner { flex-wrap: nowrap; gap: 14px; min-width: 0; }
    .site-header .brand, .site-header .main-nav { flex-shrink: 0; }
    .site-header .header-search { flex: 0 1 220px; min-width: 90px; }
    .site-header .header-search input { width: 100%; box-sizing: border-box; }

    .site-header .header-auth { display: flex; align-items: center; gap: 10px; flex-shrink: 0; margin-left: auto; }
    .site-header .btn-auth { white-space: nowrap; flex-shrink: 0; }

    /* ===== Menu tài khoản xổ xuống ===== */
    .um { position: relative; flex-shrink: 0; }
    .um-btn { display: flex; align-items: center; gap: 10px; background: transparent; border: 0; cursor: pointer;
        padding: 4px 10px 4px 4px; border-radius: 999px; font: inherit; color: #0F2A30; }
    .um-btn:hover, .um.open .um-btn { background: #EAF9CF; }
    .um-avatar { width: 38px; height: 38px; border-radius: 50%; flex-shrink: 0; overflow: hidden;
        display: inline-flex; align-items: center; justify-content: center; font-weight: 700; color: #1b2a1b;
        background: linear-gradient(90deg, #a6e22e, #f1d62a); }
    .um-avatar img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: block; }
    .um-name { max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 600; }
    .um-caret { font-size: 12px; transition: transform .2s; }
    .um.open .um-caret { transform: rotate(180deg); }

    .um-panel { display: none; position: absolute; right: 0; top: calc(100% + 10px); min-width: 250px;
        background: #fff; border: 1px solid #e3ecd5; border-radius: 14px; padding: 8px; z-index: 2000;
        box-shadow: 0 14px 34px rgba(15, 42, 48, .16); }
    .um.open .um-panel { display: block; }
    .um-head { padding: 10px 12px 12px; border-bottom: 1px solid #eef3e6; margin-bottom: 6px; }
    .um-head strong { display: block; color: #2C8419; }
    .um-head span { display: block; font-size: 13px; color: #6b7a76; word-break: break-all; }
    .um-panel a, .um-panel .um-logout { display: flex; align-items: center; gap: 10px; width: 100%; box-sizing: border-box;
        padding: 10px 12px; border: 0; border-radius: 10px; background: transparent; color: #0F2A30;
        font: inherit; text-decoration: none; text-align: left; cursor: pointer; }
    .um-panel a i, .um-panel .um-logout i { width: 18px; text-align: center; color: #2C8419; }
    .um-panel a:hover, .um-panel .um-logout:hover { background: #EAF9CF; }
    .um-panel form { margin: 6px 0 0; padding-top: 6px; border-top: 1px solid #eef3e6; }

    @media (max-width: 1350px) {
        .site-header .header-search { display: none; }
    }
    @media (max-width: 1200px) {
        .um-name { max-width: 110px; }
    }
    @media (max-width: 1050px) {
        .um-name { display: none; }
        .um-btn { padding-right: 6px; }
    }
</style>

{{-- ===== THANH TRÊN CÙNG ===== --}}
<div class="topbar">
    <div class="container topbar-inner">
        <div class="topbar-social">
            <a href="https://www.facebook.com/tvuCET" target="_blank" rel="noopener" aria-label="Facebook"><i class="fa-brands fa-facebook"></i></a>
            <a href="https://youtube.com/@TruongKythuatCongnghe_TVU_CET" target="_blank" rel="noopener" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a>
            <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
        </div>
        <div class="topbar-contact">
            <span><i class="fa-solid fa-phone"></i> +84 2943 855 246 (135)</span>
            <span><i class="fa-solid fa-mobile-screen"></i> +84 2943 855 246 (203)</span>
            <a href="mailto:ktcn@tvu.edu.vn"><i class="fa-regular fa-envelope"></i> ktcn@tvu.edu.vn</a>
        </div>
    </div>
</div>

{{-- ===== THANH MENU ===== --}}
<header class="site-header">
    <div class="container header-inner">
        <button type="button" id="btnMenu" class="hamburger" aria-label="Mở menu">
            <span></span><span></span><span></span>
        </button>

        <a href="{{ url('/') }}" class="brand">
            <img src="{{ asset('images/logo.png') }}" alt="Logo" onerror="this.style.display='none'">
            <span>FAQ Khoa CNTT</span>
        </a>

        <nav class="main-nav" id="mainNav">
            <ul>
                <li><a href="{{ url('/') }}" class="{{ request()->is('/') ? 'active' : '' }}">Trang chủ</a></li>

                <li class="has-sub">
                    <a href="{{ route('faqs.index') }}">Danh mục <i class="fa-solid fa-chevron-down"></i></a>
                    <ul class="sub-menu">
                        @forelse ($menuCategories as $dm)
                            <li>
                                <a href="{{ route('faqs.index', ['danh_muc' => $dm->slug]) }}"
                                   class="{{ request('danh_muc') === $dm->slug ? 'active' : '' }}">{{ $dm->ten_danh_muc }}</a>
                            </li>
                        @empty
                            <li><a href="{{ route('faqs.index') }}">Tất cả câu hỏi</a></li>
                        @endforelse
                    </ul>
                </li>

                <li><a href="{{ url('/faqs') }}" class="{{ request()->is('faqs*') ? 'active' : '' }}">Danh sách FAQ</a></li>
                <li><a href="{{ url('/gui-cau-hoi') }}" class="{{ request()->is('gui-cau-hoi*') ? 'active' : '' }}">Gửi câu hỏi</a></li>
            </ul>
        </nav>

        {{-- Ô tìm kiếm --}}
        <form class="header-search" action="{{ url('/faqs') }}" method="GET">
            <input type="text" name="q" placeholder="Search ..." value="{{ request('q') }}">
        </form>

        {{-- Đăng nhập / tài khoản: luôn ở góc phải --}}
        <div class="header-auth">
            @auth
                {{-- Chuông dùng chung mọi vai trò: câu hỏi được duyệt, có người trả lời, câu hỏi gửi đến --}}
                @include('partials.chuong-thong-bao')

                {{-- Menu tài khoản xổ xuống --}}
                <div class="um" id="userMenu">
                    <button type="button" class="um-btn" id="userMenuBtn" aria-haspopup="true" aria-expanded="false"
                            title="{{ $hdUser->name }}">
                        <span class="um-avatar">
                            @if ($hdAnh)
                                <img src="{{ $hdAnh }}" alt="" onerror="this.remove()">
                            @else
                                {{ mb_strtoupper(mb_substr($hdUser->name, 0, 1)) }}
                            @endif
                        </span>
                        <span class="um-name">{{ $hdUser->name }}</span>
                        <i class="fa-solid fa-chevron-down um-caret"></i>
                    </button>

                    <div class="um-panel" id="userMenuPanel">
                        <div class="um-head">
                            <strong>{{ $hdUser->name }}</strong>
                            <span>{{ $hdUser->email }}</span>
                        </div>

                        @if ($hdGiangVien)
                            <a href="{{ route('giangvien.dashboard') }}"><i class="fa-solid fa-chalkboard-user"></i> Dashboard giảng viên</a>
                            <a href="{{ route('giangvien.cauhoi.index') }}"><i class="fa-solid fa-circle-question"></i> Câu hỏi của sinh viên</a>
                        @endif

                        @if ($hdQuanTri)
                            <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-gauge"></i> Trang quản trị</a>
                        @endif

                        <a href="{{ route('cauhoi.index') }}"><i class="fa-regular fa-comments"></i> Câu hỏi của tôi</a>
                        <a href="{{ route('profile.edit') }}"><i class="fa-regular fa-user"></i> Hồ sơ cá nhân</a>
                        <a href="{{ route('profile.password.edit') }}"><i class="fa-solid fa-key"></i> Đổi mật khẩu</a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="um-logout"><i class="fa-solid fa-right-from-bracket"></i> Đăng xuất</button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn-auth">Đăng nhập</a>
            @endauth
        </div>
    </div>
</header>

<script>
    document.getElementById('btnMenu').addEventListener('click', function () {
        document.getElementById('mainNav').classList.toggle('open');
    });

    /* Menu tài khoản: bấm để mở/đóng, bấm ra ngoài hoặc nhấn Esc để đóng */
    (function () {
        var box = document.getElementById('userMenu');
        var btn = document.getElementById('userMenuBtn');
        if (!box || !btn) return;
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            btn.setAttribute('aria-expanded', box.classList.toggle('open'));
        });
        document.addEventListener('click', function (e) {
            if (!box.contains(e.target)) { box.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { box.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); }
        });
    })();
</script>