<?php

use App\Http\Controllers\OAuth\MetadataController;
use App\Http\Controllers\OAuth\RegisterClientController;
use App\Http\Controllers\OAuth\RevokeAccessController;
use App\Http\Middleware\CheckAccessToken;
use App\Mcp\Servers\LarabikesServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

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
    ->middleware(['auth:api', CheckAccessToken::using('read', 'mcp:use')]);
