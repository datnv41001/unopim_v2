# Supervisor usage guide for Laravel

If you are using Laravel, copy the following configuration files from `laravel.conf.d` to `conf.d` so Supervisor can manage Laravel-related processes:

```bash
cp ./laravel.conf.d/queue.conf ./conf.d/
cp ./laravel.conf.d/scheduler.conf ./conf.d/
```

- `queue.conf`: Manages the Laravel queue worker
- `scheduler.conf`: Manages the Laravel scheduler

You can edit these files in `laravel.conf.d` before copying them to `conf.d`. 