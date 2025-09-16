<?php

/**
 * Webman RBAC 权限管理系统启动文件
 * 
 * @author Webman Team
 * @link https://github.com/webman-php/rbac
 */

use Webman\Rbac\Services\PermissionService;
use Webman\Rbac\Services\ConfigService;

// 初始化配置服务
ConfigService::init();

// 检查插件是否启用
if (!config('plugin.webman.rbac.app.enable', true)) {
    return;
}

// 注册全局函数
if (!function_exists('check_permission')) {
    /**
     * 检查用户权限的全局函数
     * 
     * @param int $userId 用户ID
     * @param string $permission 权限代码
     * @return bool
     */
    function check_permission(int $userId, string $permission): bool
    {
        return PermissionService::checkUserPermission($userId, $permission);
    }
}

if (!function_exists('check_path_permission')) {
    /**
     * 检查用户路径权限的全局函数
     * 
     * @param int $userId 用户ID
     * @param string $method HTTP方法
     * @param string $path 路径
     * @return bool
     */
    function check_path_permission(int $userId, string $method, string $path): bool
    {
        return PermissionService::checkUserPathPermission($userId, $method, $path);
    }
}

// 注册事件监听器
\Webman\Event\Event::on('user.login', function ($userId) {
    // 用户登录时清理权限缓存
    PermissionService::clearUserPermissionCache($userId);
});

\Webman\Event\Event::on('user.logout', function ($userId) {
    // 用户登出时清理权限缓存
    PermissionService::clearUserPermissionCache($userId);
});

\Webman\Event\Event::on('permission.changed', function ($data) {
    // 权限变更时清理相关缓存
    PermissionService::clearPermissionCache();
});

// 如果开启调试模式，输出启动信息
if (config('plugin.webman.rbac.app.debug', false)) {
    echo "Webman RBAC Plugin loaded successfully\n";
} 