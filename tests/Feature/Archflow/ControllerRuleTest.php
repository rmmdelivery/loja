<?php

use Illuminate\Support\Facades\File;

it('business controllers do not use inline validate', function () {
    $controllers = [
        'app/Http/Controllers/AddressController.php',
        'app/Http/Controllers/Admin/ProductController.php',
        'app/Http/Controllers/Customer/OrderController.php',
        'app/Http/Controllers/Customer/SupportTicketController.php',
        'app/Http/Controllers/Gerente/OrderController.php',
        'app/Http/Controllers/Gerente/ReportController.php',
        'app/Http/Controllers/Manager/UserController.php',
        'app/Http/Controllers/Store/CartController.php',
        'app/Http/Controllers/Store/CheckoutController.php',
        'app/Http/Controllers/Store/PaymentController.php',
    ];

    foreach ($controllers as $path) {
        $content = File::get(base_path($path));
        expect($content)->not->toContain('->validate(');
    }
});

it('support ticket controller does not use abort_unless for authorization', function () {
    $content = File::get(base_path('app/Http/Controllers/Customer/SupportTicketController.php'));

    expect($content)->not->toContain('abort_unless(');
});

it('business controllers do not use db facade directly', function () {
    $controllers = [
        'app/Http/Controllers/AddressController.php',
        'app/Http/Controllers/Admin/ProductController.php',
        'app/Http/Controllers/Customer/OrderController.php',
        'app/Http/Controllers/Customer/SupportTicketController.php',
        'app/Http/Controllers/Gerente/OrderController.php',
        'app/Http/Controllers/Gerente/ReportController.php',
        'app/Http/Controllers/Manager/UserController.php',
        'app/Http/Controllers/Store/CartController.php',
        'app/Http/Controllers/Store/CheckoutController.php',
        'app/Http/Controllers/Store/PaymentController.php',
    ];

    foreach ($controllers as $path) {
        $content = File::get(base_path($path));
        expect($content)->not->toContain('DB::')
            ->and($content)->not->toContain('Illuminate\\Support\\Facades\\DB');
    }
});
