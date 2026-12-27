<?php

use App\Http\Middleware\ValidateAuthorizationRequest;

return [
    'middleware' => [ValidateAuthorizationRequest::class],
];
