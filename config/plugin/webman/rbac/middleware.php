<?php

/**
 * Webman RBAC 权限管理系统中间件配置
 * 
 * @author Webman Team
 * @link https://github.com/webman-php/rbac
 */
return [
    // 全局中间件
    '' => [
        \Webman\Rbac\Middleware\PermissionMiddleware::class,
    ],
    
    // API路由中间件
    'api' => [
        \Webman\Rbac\Middleware\PermissionMiddleware::class,
    ],
    
    // 管理后台中间件
    'admin' => [
        \Webman\Rbac\Middleware\PermissionMiddleware::class,
    ],
]; 