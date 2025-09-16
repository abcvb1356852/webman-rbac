<?php

/**
 * Webman RBAC 权限管理系统进程配置
 * 
 * @author Webman Team
 * @link https://github.com/webman-php/rbac
 */
return [
    // 权限缓存清理进程
    'rbac-cache-cleaner' => [
        'handler' => \Webman\Rbac\Process\CacheCleanerProcess::class,
        'listen' => '',
        'count' => 1,
        'user' => '',
        'group' => '',
        'reloadable' => false,
        'reusePort' => false,
        'transport' => 'tcp',
        'context' => [],
        'constructor' => [
            // 清理间隔（秒）
            'interval' => 3600,
            // 是否启用
            'enable' => false,
        ],
    ],
    
    // 权限统计进程
    'rbac-statistics' => [
        'handler' => \Webman\Rbac\Process\StatisticsProcess::class,
        'listen' => '',
        'count' => 1,
        'user' => '',
        'group' => '',
        'reloadable' => false,
        'reusePort' => false,
        'transport' => 'tcp',
        'context' => [],
        'constructor' => [
            // 统计间隔（秒）
            'interval' => 300,
            // 是否启用
            'enable' => false,
        ],
    ],
]; 