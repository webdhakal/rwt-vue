<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\Ecommerce\Entities\GuestCart;

class HandleGuestCart extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'handle:guest-cart';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear guest cart items older than 30 days';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        GuestCart::where('created_at', '<', now()->subDays(30))->delete();
    }
}
