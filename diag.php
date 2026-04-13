<?php
echo config('session.driver') . PHP_EOL;
echo config('database.default') . PHP_EOL;
try {
    DB::connection()->getPdo();
    echo 'DB_OK' . PHP_EOL;
} catch (Exception $ex) {
    echo 'DB_FAIL: ' . $ex->getMessage() . PHP_EOL;
}
