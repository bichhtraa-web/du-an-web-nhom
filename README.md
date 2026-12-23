# Dự án Lập trình Web - Nhóm 5

## Yêu cầu môi trường
- PHP 8.x
- MySQL / MariaDB
- XAMPP hoặc Laragon

## Cách chạy project local
1. Tải (clone hoặc Download ZIP) mã nguồn về máy và giải nén.
2. Đặt thư mục project vào `htdocs` (nếu dùng XAMPP) hoặc `www` (nếu dùng Laragon), sau đó bật **Apache** và **MySQL**.
3. Tạo database trong MySQL (qua phpMyAdmin) và import file `.sql` (nếu có); kiểm tra thông tin kết nối DB trong thư mục `config/`.
4. Mở trình duyệt và truy cập `http://localhost/du-an-web-nhom` (hoặc `http://localhost/du-an-web-nhom/public` nếu đặt file chạy chính trong `public`).


## Đề tài
Chủ đề 7: Hệ thống luyện tập trắc nghiệm trực tuyến, với 3 vai trò: Người học, Người biên soạn, Quản trị viên.

Buổi 3 tập trung vào form, validation và xử lý an toàn, **chưa yêu cầu lưu vào CSDL**.

## Phân công thành viên

| Thành viên | Phụ trách | Form |
|---|---|---|
| Bùi Thị Bích Trà | Người học | F1. Lọc/tìm kiếm bộ câu hỏi; F2. Làm bài và nộp bài; F3. Xem/lọc lịch sử luyện tập |
| Ngô Thị Như Quỳnh | Người biên soạn | F4. Tạo/sửa bộ câu hỏi; F5. Thêm/sửa câu hỏi và 4 phương án; F6. Công bố/đóng bộ |
| Nguyễn Thu Thủy | Thống kê, Quản trị viên | F7. Lọc thống kê bộ câu hỏi; F8. Quản lý tài khoản; F9. Quản lý chủ đề |
| Mai Hà Thu | Dùng chung, README | F10. Đăng nhập; F11. Đăng ký; cập nhật README |

Mỗi thành viên phải có commit thể hiện phần việc của mình.

## Quy tắc chung
- Lọc/tìm kiếm dùng `GET`; thao tác thay đổi dữ liệu dùng `POST` và có CSRF token.
- Chuẩn hóa (`trim`) và kiểm tra mọi dữ liệu phía server.
- Hiển thị lỗi tại trường tương ứng, giữ lại dữ liệu hợp lệ (không điền lại mật khẩu).
- Mã hóa bằng `htmlspecialchars()` trước khi hiển thị.
- Kiểm tra vai trò và quyền sở hữu phía server.

## Quy tắc validation và nghiệp vụ

| Form | Trường | Quy tắc |
|---|---|---|
| F1 | Chủ đề, từ khóa | Không bắt buộc; chủ đề phải tồn tại; từ khóa tối đa 100 ký tự; người học chỉ thấy bộ đã công bố |
| F2 | Đáp án từng câu | Chọn 1 trong 4 phương án; câu hỏi phải thuộc bộ đang làm; không gửi đáp án đúng về trình duyệt trước khi nộp; chấm điểm ở server |
| F3 | Bộ đề, từ ngày, đến ngày | Không bắt buộc; ngày đúng định dạng; từ ngày không sau đến ngày; chỉ xem lịch sử của mình |
| F4 | Tên bộ, chủ đề, mô tả | Tên bắt buộc, 3–150 ký tự; chủ đề bắt buộc; mô tả tối đa 500 ký tự; không sửa nội dung bộ đã công bố, chỉ tạo bản mới |
| F5 | Câu hỏi, 4 phương án, đáp án đúng | Bắt buộc nhập đủ; 4 phương án không trùng nhau; đúng 1 đáp án đúng |
| F6 | Bộ câu hỏi, hành động | Công bố khi bộ hợp lệ và có ít nhất 5 câu; chỉ đóng bộ đã công bố; có bước xác nhận |
| F7 | Chủ đề, bộ câu hỏi | Không bắt buộc; giá trị phải tồn tại; hiển thị số lượt làm và điểm trung bình |
| F8 | Họ tên, email, mật khẩu, vai trò, trạng thái | Email đúng định dạng và không trùng; mật khẩu từ 8 ký tự khi tạo mới; vai trò thuộc 3 vai trò |
| F9 | Tên chủ đề, mô tả | Tên bắt buộc, 2–100 ký tự, không trùng; chủ đề đang có bộ câu hỏi thì ẩn thay vì xóa |
| F10 | Email, mật khẩu | Bắt buộc; sai thì báo lỗi chung; tài khoản bị khóa không được đăng nhập |
| F11 | Họ tên, email, mật khẩu, nhập lại mật khẩu | Email không trùng; mật khẩu từ 8 ký tự và khớp nhau; vai trò luôn là Người học; lưu bằng `password_hash()` khi có CSDL |

## Wireframe

```
F1  Chủ đề [v]  Từ khóa [________]  [Tìm]
    Danh sách: Tên bộ | Chủ đề | Số câu | [Làm bài]

F2  Câu 1: ............
    ( ) A   ( ) B   ( ) C   ( ) D
    ...                              [Nộp bài]

F3  Bộ đề [v]  Từ [ngày]  Đến [ngày]  [Lọc]
    Ngày làm | Bộ đề | Điểm

F4  Tên bộ [______]  Chủ đề [v]
    Mô tả [______________]           [Lưu]

F5  Câu hỏi [______________]
    (o) A [____]   ( ) B [____]
    ( ) C [____]   ( ) D [____]      [Lưu câu hỏi]

F6  Bộ: ...  Số câu: 5  Trạng thái: Nháp
    [Công bố]  [Đóng bộ]  -> hỏi xác nhận

F7  Chủ đề [v]  Bộ [v]  [Lọc]
    Bộ | Số lượt | Điểm trung bình

F8  Họ tên [__]  Email [__]  Mật khẩu [__]  Vai trò [v]
    [Lưu]  [Khóa/Mở khóa]

F9  Tên chủ đề [__]  Mô tả [__]  [Lưu]
    Danh sách: [Sửa] [Ẩn] [Xóa]

F10 Email [__]  Mật khẩu [__]  [Đăng nhập]

F11 Họ tên [__]  Email [__]
    Mật khẩu [__]  Nhập lại [__]     [Đăng ký]
```

## Route dự kiến

| Form | Phương thức | Route |
|---|---|---|
| F1 | GET | `/quizzes` |
| F2 | GET, POST | `/quizzes/{id}/take`, `/quizzes/{id}/submit` |
| F3 | GET | `/history` |
| F4 | GET, POST | `/editor/quizzes/create`, `/editor/quizzes/{id}/edit`, `/editor/quizzes/{id}/copy` |
| F5 | GET, POST | `/editor/quizzes/{id}/questions`, `/editor/questions/{id}/edit` |
| F6 | POST | `/editor/quizzes/{id}/publish`, `/editor/quizzes/{id}/close` |
| F7 | GET | `/editor/statistics` |
| F8 | GET, POST | `/admin/users` |
| F9 | GET, POST | `/admin/topics` |
| F10 | GET, POST | `/login` |
| F11 | GET, POST | `/register` |

## Kiểm thử

| Trường hợp | Ví dụ | Kết quả mong đợi |
|---|---|---|
| Dữ liệu đúng | Nhập đủ và hợp lệ | Xử lý thành công |
| Dữ liệu thiếu | Bỏ trống tên bộ | Lỗi tại trường tên bộ |
| Sai định dạng | Email `abc@` | Lỗi tại trường email |
| HTML/JavaScript | `<script>alert(1)</script>` | Mã không chạy |

## Cấu trúc thư mục

```
du-an-web-nhom/
├── config/              # Cấu hình kết nối CSDL
├── database/            # File .sql
├── public/
│   ├── assets/css/style.css
│   ├── index.php        # Trang chủ
│   └── about.php        # Giới thiệu nhóm và đề tài
└── README.md
```
