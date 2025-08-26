<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        \Webkul\ElasticSearch\Console\Command\ProductIndexer::class,
        \App\Console\Commands\ShopifyProductIndex::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('unopim:product:index')->dailyAt('00:01');
        $schedule->command('unopim:product:index')->dailyAt('12:01');
        $schedule->command('unopim:category:index')->dailyAt('00:01');
        $schedule->command('unopim:category:index')->dailyAt('12:01');
        $schedule->command('sync:unopim-es')
            ->timezone('Asia/Bangkok')
            ->dailyAt('00:00')
            ->onOneServer()            // nếu nhiều instance
            ->withoutOverlapping()
            ->runInBackground()
            ->appendOutputTo(storage_path('logs/unopim-es.log'));
        $schedule->command('sync:products-odoo')->timezone('Asia/Bangkok')->dailyAt('00:00');
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');
        $this->load(__DIR__ . '/../../packages/Webkul/Core/src/Console/Commands');
        $this->load(base_path('packages/Webkul/ElasticSearch/src/Console/Command'));

        require base_path('routes/console.php');
    }
}
