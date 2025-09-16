<?php

declare(strict_types=1);

namespace Webman\Rbac\Services;

/**
 * 配置服务类
 * 
 * @author Webman Team
 * @link https://github.com/webman-php/rbac
 */
class ConfigService
{
    /**
     * 配置缓存
     */
    private static array $config = [];
    
    /**
     * 初始化配置
     */
    public static function init(): void
    {
        static::$config = config('plugin.webman.rbac.app', []);
    }
    
    /**
     * 获取配置值
     * 
     * @param string $key 配置键
     * @param mixed $default 默认值
     * @return mixed
     */
    public static function get(string $key, $default = null)
    {
        $keys = explode('.', $key);
        $config = static::$config;
        
        foreach ($keys as $k) {
            if (isset($config[$k])) {
                $config = $config[$k];
            } else {
                return $default;
            }
        }
        
        return $config;
    }
    
    /**
     * 检查插件是否启用
     */
    public static function isEnabled(): bool
    {
        return static::get('enable', true);
    }
    
    /**
     * 检查权限验证是否启用
     */
    public static function isPermissionEnabled(): bool
    {
        return static::get('permission.enable', true);
    }
    
    /**
     * 获取超级管理员ID列表
     */
    public static function getSuperAdminIds(): array
    {
        return static::get('permission.super_admin_ids', [1]);
    }
    
    /**
     * 获取跳过的路径
     */
    public static function getSkipPaths(): array
    {
        return static::get('permission.skip_paths', []);
    }
    
    /**
     * 获取跳过的路径模式
     */
    public static function getSkipPatterns(): array
    {
        return static::get('permission.skip_patterns', []);
    }
    
    /**
     * 获取权限验证失败响应配置
     */
    public static function getPermissionResponse(): array
    {
        return static::get('permission.response', [
            'code' => 403,
            'message' => '没有权限访问该资源',
        ]);
    }
    
    /**
     * 获取缓存配置
     */
    public static function getCacheConfig(): array
    {
        return static::get('cache', [
            'driver' => 'redis',
            'prefix' => 'rbac:',
            'user_permission_ttl' => 3600,
            'global_permission_ttl' => 3600,
            'user_group_ttl' => 1800,
        ]);
    }
    
    /**
     * 获取认证配置
     */
    public static function getAuthConfig(): array
    {
        return static::get('auth', [
            'user_field' => 'user_id',
            'session_key' => 'user_id',
            'cookie_key' => 'user_token',
            'jwt' => [
                'secret' => 'your-jwt-secret-key',
                'algorithms' => ['HS256'],
                'header_name' => 'Authorization',
                'header_prefix' => 'Bearer ',
            ],
        ]);
    }
    
    /**
     * 获取数据库表配置
     */
    public static function getDatabaseConfig(): array
    {
        return static::get('database', [
            'prefix' => '',
            'tables' => [
                'user' => 'user',
                'group' => 'group',
                'permission' => 'permission',
                'user_group' => 'user_group',
                'group_permission' => 'group_permission',
            ],
        ]);
    }
    
    /**
     * 获取表名
     * 
     * @param string $table 表名
     * @return string
     */
    public static function getTableName(string $table): string
    {
        $config = static::getDatabaseConfig();
        $prefix = $config['prefix'] ?? '';
        $tableName = $config['tables'][$table] ?? $table;
        
        return $prefix . $tableName;
    }
    
    /**
     * 是否开启调试模式
     */
    public static function isDebugMode(): bool
    {
        return static::get('debug', false);
    }
    
    /**
     * 获取缓存前缀
     */
    public static function getCachePrefix(): string
    {
        return static::get('cache.prefix', 'rbac:');
    }
    
    /**
     * 获取用户权限缓存TTL
     */
    public static function getUserPermissionTtl(): int
    {
        return static::get('cache.user_permission_ttl', 3600);
    }
    
    /**
     * 获取全局权限缓存TTL
     */
    public static function getGlobalPermissionTtl(): int
    {
        return static::get('cache.global_permission_ttl', 3600);
    }
} 