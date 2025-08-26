#!/bin/bash

# Function để dọn dẹp file tạm
cleanup_temp_files() {
    echo "Cleaning up temporary files..."
    
    # Dọn dẹp file tạm cũ (trên 1 ngày)
    find /tmp -type f -atime +1 -delete 2>/dev/null || true
    find /var/tmp -type f -atime +1 -delete 2>/dev/null || true
    
    # Dọn dẹp session PHP cũ nếu tồn tại
    if [ -d "/var/lib/php/sessions" ]; then
        find /var/lib/php/sessions -name 'sess_*' -type f -atime +1 -delete 2>/dev/null || true
    fi
    
    # Dọn dẹp file log cũ
    find /var/log -name "*.log" -type f -size +100M -delete 2>/dev/null || true
    
    # Dọn dẹp opcache nếu có
    if [ -d "/tmp/opcache" ]; then
        find /tmp/opcache -type f -atime +7 -delete 2>/dev/null || true
    fi
    
    echo "Cleanup completed."
}

# Function để tạo cron job dọn dẹp (tùy chọn)
setup_cleanup_cron() {
    # Tạo script dọn dẹp định kỳ
    cat > /usr/local/bin/periodic_cleanup.sh << 'EOF'
#!/bin/bash
# Dọn dẹp mỗi 6 tiếng
find /tmp -type f -atime +0.25 -delete 2>/dev/null || true
find /var/tmp -type f -atime +0.25 -delete 2>/dev/null || true
EOF
    chmod +x /usr/local/bin/periodic_cleanup.sh
}

# Chạy cleanup ban đầu
cleanup_temp_files

# Thiết lập cleanup định kỳ
setup_cleanup_cron

# Kill any running supervisord processes
killall supervisord 2>/dev/null || true

# Start Supervisor
exec /usr/bin/supervisord -n -c /etc/supervisor/supervisord.conf
