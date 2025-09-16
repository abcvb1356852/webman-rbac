<?php

use Webman\Route;

// RBAC管理界面路由
Route::group('/admin/rbac', function () {
    
    // 控制台首页
    Route::get('', [\Webman\Rbac\Controllers\AdminController::class, 'index']);
    
    // 用户管理
    Route::group('/users', function () {
        Route::get('', [\Webman\Rbac\Controllers\UserController::class, 'index']);
        Route::get('/show', [\Webman\Rbac\Controllers\UserController::class, 'show']);
        Route::post('/store', [\Webman\Rbac\Controllers\UserController::class, 'store']);
        Route::post('/update', [\Webman\Rbac\Controllers\UserController::class, 'update']);
        Route::post('/destroy', [\Webman\Rbac\Controllers\UserController::class, 'destroy']);
        Route::post('/batch', [\Webman\Rbac\Controllers\UserController::class, 'batch']);
    });
    
    // 用户组管理
    Route::group('/groups', function () {
        Route::get('', [\Webman\Rbac\Controllers\GroupController::class, 'index']);
        Route::get('/show', [\Webman\Rbac\Controllers\GroupController::class, 'show']);
        Route::get('/permissions', [\Webman\Rbac\Controllers\GroupController::class, 'permissions']);
        Route::post('/store', [\Webman\Rbac\Controllers\GroupController::class, 'store']);
        Route::post('/update', [\Webman\Rbac\Controllers\GroupController::class, 'update']);
        Route::post('/destroy', [\Webman\Rbac\Controllers\GroupController::class, 'destroy']);
        Route::post('/batch', [\Webman\Rbac\Controllers\GroupController::class, 'batch']);
        Route::post('/assign-permissions', [\Webman\Rbac\Controllers\GroupController::class, 'assignPermissions']);
    });
    
    // 权限管理
    Route::group('/permissions', function () {
        Route::get('', [\Webman\Rbac\Controllers\PermissionController::class, 'index']);
        Route::get('/tree', [\Webman\Rbac\Controllers\PermissionController::class, 'tree']);
        Route::post('/store', [\Webman\Rbac\Controllers\PermissionController::class, 'store']);
        Route::post('/update', [\Webman\Rbac\Controllers\PermissionController::class, 'update']);
        Route::post('/destroy', [\Webman\Rbac\Controllers\PermissionController::class, 'destroy']);
        Route::post('/batch', [\Webman\Rbac\Controllers\PermissionController::class, 'batch']);
        Route::post('/sync-routes', [\Webman\Rbac\Controllers\PermissionController::class, 'syncRoutes']);
    });

}); 