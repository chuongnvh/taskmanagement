<?php

use Illuminate\Support\Str;
use Livewire\Component;

/*
| Hàm public của component Livewire không được trùng tên hàm có sẵn của $wire trên trình duyệt.
| Ví dụ wire:submit="upload" gọi nhầm $wire.upload() (hàm tải tệp tạm của Livewire) nên nút không chạy,
| mà kiểm thử Livewire::test()->call() vẫn qua vì không chạy JavaScript.
*/

it('không component nào có hàm public trùng tên hàm có sẵn của Livewire trên trình duyệt', function () {
    $reserved = [
        'upload', 'uploadMultiple', 'removeUpload', 'cancelUpload', 'refresh', 'commit', 'set', 'get', 'call',
        'on', 'dispatch', 'dispatchTo', 'dispatchSelf', 'watch', 'entangle', 'js', 'el', 'id', 'parent', 'toggle',
        'intercept', 'island', 'hook', 'errors',
    ];

    $clashes = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path('Livewire'), FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        $relative = Str::after(str_replace('\\', '/', $file->getPathname()), 'app/Livewire/');
        $class = 'App\\Livewire\\'.str_replace(['/', '.php'], ['\\', ''], $relative);
        if (! is_subclass_of($class, Component::class)) {
            continue;
        }
        foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->class === $class && in_array($method->name, $reserved, true)) {
                $clashes[] = $class.'::'.$method->name;
            }
        }
    }

    expect($clashes)->toBe([]);
});
