# Hướng dẫn sử dụng Supervisor cho Laravel

Nếu bạn sử dụng Laravel, hãy copy các file cấu hình sau từ `laravel.conf.d` sang `conf.d` để Supervisor quản lý các tiến trình liên quan đến Laravel:

```bash
cp ./laravel.conf.d/queue.conf ./conf.d/
cp ./laravel.conf.d/scheduler.conf ./conf.d/
```

- `queue.conf`: Quản lý Laravel queue worker
- `scheduler.conf`: Quản lý Laravel scheduler

Bạn có thể chỉnh sửa các file này trong `laravel.conf.d` trước khi copy sang `conf.d`. 