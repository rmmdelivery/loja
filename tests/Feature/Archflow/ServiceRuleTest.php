<?php

use Illuminate\Support\Facades\File;

it('customer order service uses tenant context in public methods', function () {
    $content = File::get(base_path('app/Services/CustomerOrderService.php'));

    expect($content)->toContain('TenantContext $tenantContext')
        ->and($content)->toContain('resolveTenantUserId');
});

it('checkout and payment services use tenant context in public methods', function () {
    $checkoutService = File::get(base_path('app/Services/CheckoutService.php'));
    $paymentService = File::get(base_path('app/Services/PaymentService.php'));

    expect($checkoutService)->toContain('TenantContext $tenantContext')
        ->and($paymentService)->toContain('TenantContext $tenantContext');
});
