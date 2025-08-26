# Sync History API Documentation

## Tổng quan
API đơn giản để quản lý lịch sử đồng bộ dữ liệu giữa các hệ thống (Odoo, UnoPim, Shopify).

## Base URL
```
/api/sync-history
```

## Endpoints

### 1. Lấy danh sách lịch sử đồng bộ (GET /)

**URL:** `GET /api/sync-history`

**Query Parameters:**
- `sync_type` (optional): Loại đồng bộ (`odoo_to_unopim`, `unopim_to_odoo`, `unopim_to_shopify`)
- `status` (optional): Trạng thái (`pending`, `running`, `success`, `failed`)
- `actor` (optional): Người thực hiện
- `search` (optional): Tìm kiếm theo tên sản phẩm
- `date_from` (optional): Ngày bắt đầu (format: Y-m-d)
- `date_to` (optional): Ngày kết thúc (format: Y-m-d)
- `per_page` (optional): Số bản ghi mỗi trang (default: 20, max: 100)
- `page` (optional): Trang hiện tại

**Ví dụ:**
```bash
GET /api/sync-history?sync_type=odoo_to_unopim&status=success&per_page=10
```

**Response:**
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "sync_type": "odoo_to_unopim",
            "sync_type_formatted": "Odoo to UnoPim",
            "actor": "admin@example.com",
            "product_name": "Product ABC",
            "status": "success",
            "status_formatted": "Success",
            "status_badge_class": "bg-green-100 text-green-800",
            "message": "Sync completed successfully",
            "created_at": "2024-01-01 10:00:00",
            "updated_at": "2024-01-01 10:05:00"
        }
    ],
    "pagination": {
        "current_page": 1,
        "last_page": 5,
        "per_page": 20,
        "total": 100,
        "from": 1,
        "to": 20
    },
    "filters": {
        "sync_types": {
            "odoo_to_unopim": "Odoo to UnoPim",
            "unopim_to_odoo": "UnoPim to Odoo",
            "unopim_to_shopify": "UnoPim to Shopify"
        },
        "statuses": {
            "pending": "Pending",
            "running": "Running",
            "success": "Success",
            "failed": "Failed"
        }
    }
}
```

### 2. Tạo bản ghi lịch sử mới (POST /)

**URL:** `POST /api/sync-history`

**Request Body:**
```json
{
    "sync_type": "odoo_to_unopim",
    "actor": "admin@example.com",
    "product_name": "Product ABC",
    "status": "pending",
    "message": "Starting sync process"
}
```

**Response:**
```json
{
    "success": true,
    "message": "Sync history created successfully",
    "data": {
        "id": 1,
        "sync_type": "odoo_to_unopim",
        "sync_type_formatted": "Odoo to UnoPim",
        "actor": "admin@example.com",
        "product_name": "Product ABC",
        "status": "pending",
        "status_formatted": "Pending",
        "message": "Starting sync process",
        "created_at": "2024-01-01 10:00:00"
    }
}
```

## Sử dụng Service Helper

### Tạo lịch sử đồng bộ
```php
use App\Services\SyncHistoryService;

// Tạo lịch sử Odoo to UnoPim
$history = SyncHistoryService::createOdooToUnopim(
    actor: 'admin@example.com',
    productName: 'Product ABC',
    status: 'pending',
    message: 'Starting sync'
);

// Tạo lịch sử UnoPim to Odoo
$history = SyncHistoryService::createUnopimToOdoo(
    actor: 'cron',
    productName: 'Product XYZ',
    status: 'success',
    message: 'Sync completed'
);

// Tạo lịch sử UnoPim to Shopify
$history = SyncHistoryService::createUnopimToShopify(
    actor: 'webhook',
    productName: 'Product DEF',
    status: 'failed',
    message: 'API timeout'
);
```

### Lấy dữ liệu
```php
// Lấy lịch sử gần đây
$recent = SyncHistoryService::getRecent(20, 'odoo_to_unopim');
```

## Validation Rules

### Sync Type
- `odoo_to_unopim`: Đồng bộ từ Odoo sang UnoPim
- `unopim_to_odoo`: Đồng bộ từ UnoPim sang Odoo
- `unopim_to_shopify`: Đồng bộ từ UnoPim sang Shopify

### Status
- `pending`: Chờ xử lý
- `running`: Đang chạy
- `success`: Thành công
- `failed`: Thất bại

## Database Schema

```sql
CREATE TABLE sync_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sync_type ENUM('odoo_to_unopim', 'unopim_to_odoo', 'unopim_to_shopify') NOT NULL,
    actor VARCHAR(255) NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    status ENUM('pending', 'running', 'success', 'failed') NOT NULL,
    message TEXT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    INDEX idx_sync_type (sync_type),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
);
```

## Chạy Migration

```bash
php artisan migrate
```
