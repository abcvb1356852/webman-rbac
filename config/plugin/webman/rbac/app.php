<?php

/**
 * Webman RBAC 权限管理系统插件配置
 * 
 * @author Webman Team
 * @link https://github.com/webman-php/rbac
 */
return [
    'enable' => true,
    
    // 权限配置
    'permission' => [
        'enable' => true,
        'super_admin_ids' => [1],
        'skip_paths' => [
            '/login',
            '/logout',
            '/admin/rbac',  // RBAC管理界面
        ],
        'skip_patterns' => [
            '#^/static/#',
            '#^/assets/#',
            '#^/admin/rbac/#', // RBAC管理界面路径
        ],
    ],
    
    // 缓存配置
    'cache' => [
        'enable' => true,
        'driver' => 'redis', // redis, file
        'prefix' => 'rbac:',
        'ttl' => 3600,
    ],
    
    // 数据库表配置
    'tables' => [
        'users' => 'rbac_users',
        'groups' => 'rbac_groups',
        'permissions' => 'rbac_permissions',
        'user_groups' => 'rbac_user_groups',
        'group_permissions' => 'rbac_group_permissions',
    ],
    
    // 管理界面配置
    'admin' => [
        'enable' => true,
        'route_prefix' => '/admin/rbac',
        'title' => 'RBAC权限管理',
        'auth_check' => false, // 是否检查管理员登录
    ],
]; 