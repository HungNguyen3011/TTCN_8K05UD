<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RecipeDemoSeeder extends Seeder
{
    public function run(): void
    {
        $userId = DB::table('nguoidung')->where('TRANGTHAI', 'active')->orderBy('MANGUOIDUNG')->value('MANGUOIDUNG');
        if (! $userId) {
            $this->command?->warn('Không tìm thấy tài khoản đang hoạt động; bỏ qua dữ liệu công thức mẫu.');

            return;
        }

        $now = now();
        $imageMap = [
            'Trứng chiên hành lá' => 'images/recipes/trung-chien-hanh-la.png',
            'Canh cà chua trứng' => 'images/recipes/canh-ca-chua-trung.png',
            'Sữa chua trái cây' => 'images/recipes/sua-chua-trai-cay.png',
        ];
        foreach ($imageMap as $name => $path) {
            DB::table('phienban_congthuc')->where('TENCONGTHUC', $name)->whereNull('HINHANH')
                ->update(['HINHANH' => $path, 'NGAYCAPNHAT' => $now]);
        }

        $recipes = [
            [
                'name' => 'Mì xào bò rau cải', 'category' => 'Món chính', 'time' => 20, 'difficulty' => 'Dễ',
                'description' => 'Mì trứng xào nhanh với thịt bò mềm và rau cải giòn, phù hợp cho bữa ăn gọn nhẹ.',
                'image' => 'images/recipes/mi-xao-bo.png',
                'ingredients' => [['Mì trứng', '2', 'vắt'], ['Thịt bò', '200', 'g'], ['Cải thìa', '150', 'g'], ['Cà rốt', '1/2', 'củ'], ['Tỏi', '2', 'tép'], ['Dầu ăn', null, null], ['Nước tương', null, null]],
                'steps' => [['Sơ chế nguyên liệu', 'Luộc mì vừa chín, xả nhanh qua nước mát. Thái thịt bò mỏng, cắt rau cải và cà rốt vừa ăn.'], ['Xào thịt bò', 'Phi thơm tỏi, cho thịt bò vào xào nhanh trên lửa lớn rồi trút ra đĩa.'], ['Xào rau', 'Cho cà rốt và cải thìa vào chảo, nêm nhẹ và đảo đến khi rau vừa chín.'], ['Hoàn thành món mì', 'Cho mì và thịt bò trở lại chảo, thêm nước tương, đảo đều rồi dùng nóng.']],
            ],
            [
                'name' => 'Gỏi cuốn tôm thịt', 'category' => 'Món khai vị', 'time' => 35, 'difficulty' => 'Trung bình',
                'description' => 'Gỏi cuốn tươi với tôm, thịt, bún và rau thơm, dùng kèm nước chấm đậm vị.',
                'image' => 'images/recipes/goi-cuon-tom-thit.png',
                'ingredients' => [['Tôm tươi', '200', 'g'], ['Thịt ba chỉ', '200', 'g'], ['Bánh tráng', '10', 'cái'], ['Bún tươi', '200', 'g'], ['Xà lách', '1', 'bó nhỏ'], ['Rau thơm', '1', 'bó nhỏ'], ['Tương đậu phộng', null, null]],
                'steps' => [['Luộc tôm và thịt', 'Luộc tôm với chút muối đến khi vừa chín. Luộc thịt ba chỉ chín mềm, để nguội rồi thái lát mỏng.'], ['Chuẩn bị rau và bún', 'Rửa sạch rau, để ráo. Trụng bún nếu cần và chuẩn bị bánh tráng cùng nước ấm.'], ['Cuốn gỏi', 'Làm mềm bánh tráng, lần lượt xếp rau, bún, thịt và tôm rồi cuốn chặt tay.'], ['Pha nước chấm', 'Khuấy tương đậu phộng với một ít nước ấm đến độ sánh vừa, dùng cùng gỏi cuốn.']],
            ],
            [
                'name' => 'Chè bắp nước cốt dừa', 'category' => 'Tráng miệng', 'time' => 30, 'difficulty' => 'Dễ',
                'description' => 'Chè bắp dẻo thơm, vị ngọt dịu, dùng ấm hoặc để lạnh đều ngon.',
                'image' => 'images/recipes/che-bap.png',
                'ingredients' => [['Bắp nếp', '2', 'trái'], ['Nước cốt dừa', '200', 'ml'], ['Bột năng', '2', 'muỗng canh'], ['Đường', '60', 'g'], ['Muối', '1/4', 'muỗng cà phê'], ['Mè rang', null, null]],
                'steps' => [['Tách hạt bắp', 'Lột vỏ, rửa sạch bắp rồi dùng dao tách hạt. Giữ lại cùi để nấu lấy vị ngọt.'], ['Nấu bắp', 'Nấu cùi bắp với nước khoảng 10 phút, vớt cùi rồi cho hạt bắp vào nấu mềm.'], ['Tạo độ sánh', 'Thêm đường và muối. Hòa bột năng với nước lạnh, rót từ từ vào nồi và khuấy đều.'], ['Hoàn thiện', 'Nấu nước cốt dừa riêng đến khi nóng, chan lên chè và rắc mè rang trước khi dùng.']],
            ],
        ];

        foreach ($recipes as $data) {
            if (DB::table('phienban_congthuc')->where('TENCONGTHUC', $data['name'])->exists()) {
                continue;
            }

            $categoryId = DB::table('danhmuc')->where('TENDANHMUC', $data['category'])->value('MADANHMUC');
            if (! $categoryId) {
                $this->command?->warn('Không tìm thấy danh mục '.$data['category'].'; bỏ qua '.$data['name'].'.');

                continue;
            }

            DB::transaction(function () use ($data, $userId, $categoryId, $now): void {
                $recipeId = DB::table('congthuc')->insertGetId([
                    'MANGUOIDUNG' => $userId,
                    'MAPHIENBANCONGKHAI' => null,
                    'NGAYTAO' => $now,
                    'NGAYCAPNHAT' => $now,
                ], 'MACONGTHUC');
                $versionId = DB::table('phienban_congthuc')->insertGetId([
                    'MACONGTHUC' => $recipeId,
                    'NGUOISUADOI' => $userId,
                    'SOVERSION' => 1,
                    'TENCONGTHUC' => $data['name'],
                    'MADANHMUC' => $categoryId,
                    'MOTA' => $data['description'],
                    'THOIGIANAU' => $data['time'],
                    'DOKHO' => $data['difficulty'],
                    'HINHANH' => $data['image'],
                    'TRANGTHAI' => 'DA_DUYET',
                    'NGAYGUI' => $now,
                    'NGAYQUYETDINH' => $now,
                    'NGAYTAO' => $now,
                    'NGAYCAPNHAT' => $now,
                ], 'MAPHIENBAN');

                foreach ($data['ingredients'] as $index => [$name, $quantity, $unit]) {
                    $ingredientId = DB::table('nguyenlieu')->where('TENNGUYENLIEU', $name)->value('MANGUYENLIEU');
                    if (! $ingredientId) {
                        $ingredientId = DB::table('nguyenlieu')->insertGetId(['TENNGUYENLIEU' => $name], 'MANGUYENLIEU');
                    }
                    DB::table('phienban_nguyenlieu')->insert([
                        'MAPHIENBAN' => $versionId,
                        'MANGUYENLIEU' => $ingredientId,
                        'TENNGUYENLIEU' => $name,
                        'THUTU' => $index + 1,
                        'SOLUONG' => $quantity,
                        'DONVI' => $unit,
                    ]);
                }

                foreach ($data['steps'] as $index => [$title, $content]) {
                    DB::table('phienban_buoc')->insert([
                        'MAPHIENBAN' => $versionId,
                        'THUTU' => $index + 1,
                        'TIEUDE' => $title,
                        'NOIDUNG' => $content,
                        'HINHANH' => null,
                    ]);
                }

                DB::table('congthuc')->where('MACONGTHUC', $recipeId)->update(['MAPHIENBANCONGKHAI' => $versionId]);
            });
        }
    }
}
