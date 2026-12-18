<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
foreach(['users','customers','bookings','payments','customer_wallets','wallet_transactions','booking_payment_otps'] as $table){
    echo $table.': '.(Illuminate\Support\Facades\Schema::hasTable($table)?Illuminate\Support\Facades\DB::table($table)->count():'missing').PHP_EOL;
}
foreach(['bookings','payments'] as $table){echo $table.' columns: '.implode(',',array_column(Illuminate\Support\Facades\Schema::getColumns($table),'name')).PHP_EOL;}
