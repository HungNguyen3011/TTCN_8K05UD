<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($recipe) ? 'Chỉnh sửa công thức' : 'Chia sẻ công thức' }} | Bếp Nhà</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @include('partials.header')
    <main class="container recipe-section">
        @php
            $ingredientRows = old('ingredients', $ingredientRows);
            $stepRows = old('steps', $stepRows);
        @endphp
        <p><a href="{{ route('home') }}">← Khám phá công thức</a></p>
        <div class="page-heading">
            <p class="eyebrow">GÓC BẾP CỘNG ĐỒNG</p>
            <h1>{{ isset($recipe) ? 'Chỉnh sửa công thức' : 'Chia sẻ công thức' }}</h1>
            </div>

        @if (isset($version) && $version->HINHANH)
            <p>Ảnh hiện tại</p>
            <img class="recipe-image current-recipe-image" src="{{ str_starts_with($version->HINHANH, 'storage/') ? route('recipes.owned-image', $recipe, false) : asset($version->HINHANH) }}" alt="Ảnh {{ $version->TENCONGTHUC }}">
        @endif
        @if ($errors->any())
            <div class="form-alert" role="alert"><strong>Hãy kiểm tra lại thông tin:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <form class="recipe-form" method="POST" action="{{ isset($recipe) ? route('recipes.update', $recipe) : route('recipes.store') }}" enctype="multipart/form-data">
            @csrf
            @if (isset($recipe)) @method('PUT') @endif

            <section class="form-section">
                <h2>Thông tin công thức</h2>
                <label>Tên công thức<input name="TENCONGTHUC" value="{{ old('TENCONGTHUC', $version->TENCONGTHUC ?? '') }}" required maxlength="200"></label>
                <label>Danh mục<select name="MADANHMUC" required><option value="">Chọn danh mục</option>@foreach($categories as $category)<option value="{{ $category->MADANHMUC }}" @selected(old('MADANHMUC', $version->MADANHMUC ?? '') == $category->MADANHMUC)>{{ $category->TENDANHMUC }}</option>@endforeach</select></label>
                <label>Mô tả<textarea name="MOTA" rows="4">{{ old('MOTA', $version->MOTA ?? '') }}</textarea></label>
                <div class="form-two-columns">
                    <label>Thời gian nấu (phút)<input type="number" name="THOIGIANAU" min="1" value="{{ old('THOIGIANAU', $version->THOIGIANAU ?? '') }}"></label>
                    <label>Độ khó<select name="DOKHO"><option value="">Chọn độ khó</option>@foreach(['Dễ', 'Trung bình', 'Khó'] as $difficulty)<option value="{{ $difficulty }}" @selected(old('DOKHO', $version->DOKHO ?? '') === $difficulty)>{{ $difficulty }}</option>@endforeach</select></label>
                </div>
            <label>Ảnh món ăn<input type="file" name="HINHANH" accept="image/jpeg,image/png,image/webp"><small>Không bắt buộc · Tối đa 8 MB.</small></label>
            </section>

            <section class="form-section">
                <div class="form-section-heading"><div><h2>Nguyên liệu</h2><p>Liệt kê các nguyên liệu cần dùng.</p></div><button class="button-secondary" type="button" data-add-row="ingredient-rows">+ Thêm nguyên liệu</button></div>
                <div class="dynamic-list" id="ingredient-rows" data-dynamic-list>
                    @foreach($ingredientRows as $i => $row)
                        <fieldset class="dynamic-row" data-dynamic-row>
                            <legend>Nguyên liệu <span data-row-number>{{ $i + 1 }}</span></legend>
                            <div class="ingredient-fields">
                                <label>Tên nguyên liệu<input name="ingredients[{{ $i }}][name]" placeholder="Ví dụ: Trứng gà" value="{{ old("ingredients.$i.name", $row['name'] ?? '') }}"></label>
                                <label>Số lượng<input name="ingredients[{{ $i }}][quantity]" placeholder="Ví dụ: 2" value="{{ old("ingredients.$i.quantity", $row['quantity'] ?? '') }}"></label>
                                <label>Đơn vị<input name="ingredients[{{ $i }}][unit]" placeholder="Ví dụ: quả" value="{{ old("ingredients.$i.unit", $row['unit'] ?? '') }}"></label>
                                <label>Ghi chú<input name="ingredients[{{ $i }}][note]" placeholder="Không bắt buộc" value="{{ old("ingredients.$i.note", $row['note'] ?? '') }}"></label>
                            </div>
                            <button class="button-quiet" type="button" data-remove-row>Xóa</button>
                        </fieldset>
                    @endforeach
                </div>
            </section>

            <section class="form-section">
                <div class="form-section-heading"><div><h2>Các bước chế biến</h2><p>Nhập tiêu đề và hướng dẫn cho từng bước. Bạn có thể thêm ảnh tối đa 8 MB mỗi bước.</p></div><button class="button-secondary" type="button" data-add-row="step-rows">+ Thêm bước</button></div>
                <div class="dynamic-list" id="step-rows" data-dynamic-list>
                    @foreach($stepRows as $i => $step)
                        <fieldset class="dynamic-row" data-dynamic-row>
                            <legend>Bước <span data-row-number>{{ $i + 1 }}</span></legend>
                            @if (!empty($step['source_id']))<input type="hidden" name="steps[{{ $i }}][source_id]" value="{{ $step['source_id'] }}">@endif
                            <label>Tiêu đề<input name="steps[{{ $i }}][title]" value="{{ old("steps.$i.title", $step['title'] ?? '') }}" placeholder="Ví dụ: Sơ chế nguyên liệu" required maxlength="150"></label>
                            <label>Nội dung<textarea name="steps[{{ $i }}][content]" rows="4" placeholder="Mô tả cách thực hiện" required>{{ old("steps.$i.content", $step['content'] ?? '') }}</textarea></label>
                            <label>Ảnh minh họa<input type="file" name="steps[{{ $i }}][image]" accept="image/jpeg,image/png,image/webp">@if (!empty($step['image']))<small>Đã có ảnh. Chọn ảnh mới nếu muốn thay.</small><img class="recipe-step-preview" data-existing-step-image src="{{ str_starts_with($step['image'], 'storage/') ? route('recipes.owned-image', [$recipe, $step['source_id']], false) : asset($step['image']) }}" alt="Ảnh minh họa bước {{ $i + 1 }}">@endif</label>
                            <button class="button-quiet" type="button" data-remove-row>Xóa</button>
                        </fieldset>
                    @endforeach
                </div>
            </section>

            <div class="form-actions"><button type="submit">Gửi</button><a class="button-link" href="{{ route('home') }}">Hủy</a></div>
        </form>
    </main>
</body>
</html>
