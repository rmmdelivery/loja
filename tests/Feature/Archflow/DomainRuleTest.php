<?php

use Illuminate\Support\Facades\File;

it('domain classes do not depend on framework facades', function () {
    $domainFiles = File::allFiles(base_path('app/Domain'));

    foreach ($domainFiles as $file) {
        $content = File::get($file->getPathname());

        expect($content)->not->toContain('Illuminate\\Support\\Facades')
            ->and($content)->not->toContain(' DB::')
            ->and($content)->not->toContain('Schema::');
    }
});
