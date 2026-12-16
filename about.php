<?php
$tenNhom = "Nhóm 5 - Lập trình Web";
$tenDeTai = "Đề tài dự kiến của Nhóm 5";
$moTaDeTai = "Mô tả ngắn gọn mục tiêu và các chức năng chính của đề tài dự kiến.";

$thanhVien = [
    [
        "hoTen" => "Bùi Thị Bích Trà",
        "vaiTro" => "Thành viên Nhóm 5",
        "nhiemVu" => "Thiết kế giao diện & lập trình PHP"
    ],
    [
        "hoTen" => "Ngô Thị Như Quỳnh",
        "vaiTro" => "Thành viên Nhóm 5",
        "nhiemVu" => "Thiết kế cơ sở dữ liệu & xử lý chức năng"
    ],
    [
        "hoTen" => "Nguyễn Thu Thủy",
        "vaiTro" => "Thành viên Nhóm 5",
        "nhiemVu" => "Giao diện & kiểm thử"
    ],
    [
        "hoTen" => "Mai Hà Thu",
        "vaiTro" => "Thành viên Nhóm 5",
        "nhiemVu" => "Tài liệu & tổng hợp"
    ]
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Giới thiệu - <?= htmlspecialchars($tenNhom) ?></title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 820px; margin: 40px auto; line-height: 1.6; color: #333; }
        h1, h2 { color: #b8326a; }
        .card { background: #fff5f8; border-left: 4px solid #e05288; padding: 16px 20px; border-radius: 6px; margin-bottom: 24px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background: #fce4ec; }
    </style>
</head>
<body>
    <h1><?= htmlspecialchars($tenNhom) ?></h1>

    <div class="card">
        <h2>Đề tài dự kiến: <?= htmlspecialchars($tenDeTai) ?></h2>
        <p><?= htmlspecialchars($moTaDeTai) ?></p>
    </div>

    <h2>Thành viên nhóm</h2>
    <table>
        <thead>
            <tr>
                <th>STT</th>
                <th>Họ và tên</th>
                <th>Vai trò</th>
                <th>Nhiệm vụ dự kiến</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($thanhVien as $i => $tv): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><strong><?= htmlspecialchars($tv["hoTen"]) ?></strong></td>
                    <td><?= htmlspecialchars($tv["vaiTro"]) ?></td>
                    <td><?= htmlspecialchars($tv["nhiemVu"]) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
