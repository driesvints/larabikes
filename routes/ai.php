<?php

use App\Http\Controllers\OAuth\MetadataController;
use App\Http\Controllers\OAuth\RegisterClientController;
use App\Http\Controllers\OAuth\RevokeAccessController;
use App\Http\Middleware\CheckAccessToken;
use App\Http\Middleware\RequireVerifiedEmail;
use App\Mcp\Servers\LarabikesServer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Server\Middleware\ValidateOrigin;

// Laravel MCP's built-in metadata only advertises mcp:use, not the required read scope.
Route::get('/.well-known/oauth-protected-resource/{path?}', [MetadataController::class, 'resource'])
    ->whereIn('path', ['api', 'mcp'])->name('mcp.oauth.protected-resource.nested');

Route::get('/.well-known/oauth-authorization-server', [MetadataController::class, 'server'])
    ->name('mcp.oauth.authorization-server');

Route::post('/oauth/register', RegisterClientController::class)
    ->middleware('throttle:10,1')->name('mcp.oauth.register');

Route::delete('/developers/connections/{client}', RevokeAccessController::class)
    ->middleware(['web', 'auth:web'])->whereUuid('client')->name('developers.revoke');

Mcp::web('/mcp', LarabikesServer::class)
    ->middleware(['auth:api', RequireVerifiedEmail::class, CheckAccessToken::using('read', 'mcp:use'), 'throttle:mcp']);

// Keep the transport's 405 response for clients probing for an SSE stream.
Route::get('/mcp', function (Request $request): Response|View {
    if (! in_array('text/html', $request->getAcceptableContentTypes(), true)) {
        return response('', 405)->header('Allow', 'POST');
    }

    return view('mcp');
})->middleware([ValidateOrigin::class, 'web'])->name('mcp');
