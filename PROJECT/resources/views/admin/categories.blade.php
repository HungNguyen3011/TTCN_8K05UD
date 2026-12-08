<!DOCTYPE html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Quản lý danh mục | Bếp Nhà</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body>@include('partials.header')<main class="container recipe-section admin-page"><div class="page-heading"><p class="eyebrow">QUẢN TRỊ</p><h1>Quản lý danh mục</h1><p class="admin-page-description">Tạo và cập nhật danh mục dùng để phân loại công thức.</p></div>
@if (session('status'))<p role="status">{{ session('status') }}</p>@endif
@if ($errors->any())<div role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<section class="admin-form-card"><h2>Thêm danh mục</h2><form method="POST" action="{{ route('admin.categories.store') }}">@csrf<label>Tên danh mục<input name="TENDANHMUC" maxlength="100" required></label><label>Mô tả<textarea name="MOTA" rows="3"></textarea></label><button type="submit">Thêm danh mục</button></form></section>
@foreach ($categories as $category)
    <article class="admin-category-card"><form method="POST" action="{{ route('admin.categories.update', $category->MADANHMUC) }}">@csrf @method('PUT')<label>Tên danh mục<input name="TENDANHMUC" value="{{ $category->TENDANHMUC }}" maxlength="100" required></label><label>Mô tả<textarea name="MOTA" rows="3">{{ $category->MOTA }}</textarea></label><p class="admin-page-description">Đang được dùng trong {{ $category->versions_count }} phiên bản công thức.</p><button type="submit">Lưu thay đổi</button></form><form class="admin-delete-form" method="POST" action="{{ route('admin.categories.destroy', $category->MADANHMUC) }}">@csrf @method('DELETE')<button class="button-quiet" type="submit">Xóa danh mục</button></form></article>
@endforeach
{{ $categories->links() }}</main></body></html>
