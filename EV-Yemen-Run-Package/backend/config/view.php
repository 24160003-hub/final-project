<?php

$defaultCompiledPath = realpath(storage_path('framework/views')) ?: storage_path('framework/views');

// PHP on Windows may treat non-ASCII project paths as unwritable when Blade
// creates its atomic temporary files. Keep compiled views in an ASCII temp
// directory in that case; deployments can override this with VIEW_COMPILED_PATH.
if (preg_match('/[^\x20-\x7E]/', $defaultCompiledPath) || ! is_writable($defaultCompiledPath)) {
    $defaultCompiledPath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
        .DIRECTORY_SEPARATOR.'ev-yemen-views-'.substr(hash('sha256', base_path()), 0, 12);
}

return [
    'paths' => [resource_path('views')],
    'compiled' => env('VIEW_COMPILED_PATH', $defaultCompiledPath),
];
