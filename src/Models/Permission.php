<?php

namespace Webman\Rbac\Models;

use think\Model;

/**
 * 权限模型
 * 
 * @property int $id
 * @property string $title 权限标题
 * @property string $perm_code 权限编码
 * @property string $method HTTP方法
 * @property string $path 路径
 * @property string $description 描述
 * @property int $type 权限类型 0=API,1=页面,2=按钮
 * @property string $category 权限分类 api|page
 * @property string|null $module 模块
 * @property string|null $resource 资源
 */
class Permission extends Model
{
    protected $pk = 'id';
    protected $autoWriteTimestamp = false;
    protected $name = 'permission';
    
    // 权限类型常量
    const TYPE_API = 0;
    const TYPE_PAGE = 1;
    const TYPE_BUTTON = 2;
    
    // 权限分类常量
    const CATEGORY_API = 'api';
    const CATEGORY_PAGE = 'page';

    /**
     * 标准化API路径
     * 1. 去掉版本前缀 /api/v1/
     * 2. 将数字/UUID段替换为占位符
     */
    public static function normalizePath(string $path): string
    {
        // 去掉API版本前缀，保留前导斜杠
        $withoutPrefix = preg_replace('#^/api/v\d+/#', '/', strtolower($path));

        $segments = explode('/', ltrim($withoutPrefix, '/'));
        foreach ($segments as &$seg) {
            // 纯数字 => {id}
            if (preg_match('/^\d+$/', $seg)) {
                $seg = '{id}';
            }
            // 基本UUID v4模式 => {uuid}
            elseif (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $seg)) {
                $seg = '{uuid}';
            }
        }
        return '/' . implode('/', $segments);
    }

    /**
     * 生成权限编码
     */
    public static function generatePermCode(string $method, string $path): string
    {
        $normalizedPath = self::normalizePath($path);
        // 去掉前导斜杠构建编码
        return strtolower($method) . ':' . ltrim($normalizedPath, '/');
    }

    /**
     * 从路径提取模块和资源
     */
    public static function extractModuleResource(string $path): array
    {
        $normalizedPath = self::normalizePath($path);
        $segments = array_filter(explode('/', $normalizedPath));
        
        if (empty($segments)) {
            return [null, null];
        }
        
        // 跳过api前缀
        if (isset($segments[0]) && $segments[0] === 'api') {
            array_shift($segments);
        }
        
        $module = $segments[0] ?? null;
        $resource = $segments[1] ?? null;
        
        return [$module, $resource];
    }

    /**
     * 插入前自动生成权限编码和模块资源
     */
    protected static function onBeforeInsert($perm)
    {
        $perm->perm_code = self::generatePermCode($perm->method, $perm->path);
        [$perm->module, $perm->resource] = self::extractModuleResource($perm->path);
    }

    /**
     * 更新前自动生成权限编码和模块资源
     */
    protected static function onBeforeUpdate($perm)
    {
        $perm->perm_code = self::generatePermCode($perm->method, $perm->path);
        [$perm->module, $perm->resource] = self::extractModuleResource($perm->path);
    }

    /**
     * 写入后清除权限缓存
     */
    public static function onAfterWrite($perm)
    {
        \Webman\Rbac\Services\PermissionService::clearPermissionCache();
    }

    /**
     * 删除后清除权限缓存
     */
    public static function onAfterDelete($perm)
    {
        \Webman\Rbac\Services\PermissionService::clearPermissionCache();
    }

    /**
     * 关联用户组
     */
    public function groups()
    {
        return $this->belongsToMany(Group::class, 'group_permission', 'permission_id', 'group_id');
    }

    /**
     * 通过用户组关联用户
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'user_group', 'permission_id', 'user_id')
                    ->through('groups');
    }

    /**
     * 获取权限树形结构
     */
    public static function getTree(): array
    {
        $permissions = self::select()->toArray();
        
        $tree = [];
        foreach ($permissions as $permission) {
            $module = $permission['module'] ?: 'other';
            $resource = $permission['resource'] ?: 'misc';
            
            if (!isset($tree[$module])) {
                $tree[$module] = [
                    'label' => $module,
                    'value' => $module,
                    'children' => []
                ];
            }
            
            if (!isset($tree[$module]['children'][$resource])) {
                $tree[$module]['children'][$resource] = [
                    'label' => $resource,
                    'value' => $module . '/' . $resource,
                    'children' => []
                ];
            }
            
            $tree[$module]['children'][$resource]['children'][] = [
                'id' => $permission['id'],
                'label' => $permission['title'] ?: $permission['perm_code'],
                'value' => $permission['id'],
                'method' => $permission['method'],
                'path' => $permission['path']
            ];
        }
        
        // 转换为数组格式
        return array_values(array_map(function($module) {
            $module['children'] = array_values($module['children']);
            return $module;
        }, $tree));
    }

    /**
     * 批量创建权限
     */
    public static function createBatch(array $permissions): int
    {
        $count = 0;
        foreach ($permissions as $permData) {
            try {
                self::create($permData);
                $count++;
            } catch (\Exception $e) {
                // 忽略重复权限
                continue;
            }
        }
        return $count;
    }

    /**
     * 同步路由权限
     */
    public static function syncFromRoutes(array $routes): array
    {
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($routes as $route) {
            $method = strtoupper($route['method']);
            $path = $route['path'];
            $permCode = self::generatePermCode($method, $path);

            // 检查权限是否已存在
            $existing = self::where('perm_code', $permCode)->find();
            
            if ($existing) {
                // 更新现有权限
                if (empty($existing->title)) {
                    $existing->title = $route['title'] ?? '';
                    $existing->description = $route['description'] ?? '';
                    $existing->save();
                    $updated++;
                } else {
                    $skipped++;
                }
            } else {
                // 创建新权限
                self::create([
                    'title' => $route['title'] ?? '',
                    'method' => $method,
                    'path' => $path,
                    'description' => $route['description'] ?? '',
                    'category' => self::CATEGORY_API,
                    'type' => self::TYPE_API
                ]);
                $created++;
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped
        ];
    }
} 