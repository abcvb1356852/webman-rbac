<?php

namespace Webman\Rbac\Services;

use Webman\Rbac\Models\Permission;
use Webman\Rbac\Models\User;
use Webman\Rbac\Models\Group;
use support\Cache;

/**
 * 权限服务类
 */
class PermissionService
{
    // 缓存键前缀
    const CACHE_PREFIX = 'rbac:';
    const USER_PERMS_KEY = 'user_perms:';
    const ALL_PERMS_KEY = 'all_perms';
    
    // 缓存时间（秒）
    const CACHE_TTL = 3600; // 1小时

    /**
     * 检查用户权限
     */
    public static function checkUserPermission(int $userId, string $permCode): bool
    {
        $userPerms = self::getUserPermissions($userId);
        return in_array($permCode, $userPerms);
    }

    /**
     * 检查用户是否有路径权限
     */
    public static function checkUserPathPermission(int $userId, string $method, string $path): bool
    {
        $permCode = Permission::generatePermCode($method, $path);
        return self::checkUserPermission($userId, $permCode);
    }

    /**
     * 获取用户所有权限编码
     */
    public static function getUserPermissions(int $userId): array
    {
        $cacheKey = self::CACHE_PREFIX . self::USER_PERMS_KEY . $userId;
        
        // 尝试从缓存获取
        $permissions = Cache::get($cacheKey);
        if ($permissions !== null) {
            return $permissions;
        }

        // 从数据库查询
        $permissions = \think\facade\Db::table('user_permissions_view')
            ->where('user_id', $userId)
            ->column('perm_code');

        // 缓存结果
        Cache::set($cacheKey, $permissions, self::CACHE_TTL);
        
        return $permissions ?: [];
    }

    /**
     * 获取所有权限（用于管理界面）
     */
    public static function getAllPermissions(): array
    {
        $cacheKey = self::CACHE_PREFIX . self::ALL_PERMS_KEY;
        
        $permissions = Cache::get($cacheKey);
        if ($permissions !== null) {
            return $permissions;
        }

        $permissions = Permission::select()->toArray();
        Cache::set($cacheKey, $permissions, self::CACHE_TTL);
        
        return $permissions;
    }

    /**
     * 获取权限树形结构
     */
    public static function getPermissionTree(): array
    {
        return Permission::getTree();
    }

    /**
     * 批量同步路由权限
     */
    public static function syncRoutePermissions(array $routes): array
    {
        $result = Permission::syncFromRoutes($routes);
        
        // 清除缓存
        self::clearPermissionCache();
        
        return $result;
    }

    /**
     * 为用户组分配权限
     */
    public static function assignGroupPermissions(int $groupId, array $permissionIds): bool
    {
        $group = Group::find($groupId);
        if (!$group) {
            return false;
        }

        $result = $group->assignPermissions($permissionIds);
        
        if ($result) {
            // 清除相关用户的权限缓存
            self::clearGroupUsersCache($groupId);
        }
        
        return $result;
    }

    /**
     * 为用户分配用户组
     */
    public static function assignUserGroups(int $userId, array $groupIds): bool
    {
        $user = User::find($userId);
        if (!$user) {
            return false;
        }

        try {
            // 先清除现有关联
            $user->groups()->detach();
            
            // 分配新的用户组
            if (!empty($groupIds)) {
                $user->groups()->attach($groupIds);
            }
            
            // 清除用户权限缓存
            self::clearUserPermissionCache($userId);
            
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * 创建权限
     */
    public static function createPermission(array $data): ?Permission
    {
        try {
            $permission = Permission::create($data);
            self::clearPermissionCache();
            return $permission;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * 更新权限
     */
    public static function updatePermission(int $id, array $data): bool
    {
        try {
            $permission = Permission::find($id);
            if (!$permission) {
                return false;
            }
            
            $permission->save($data);
            self::clearPermissionCache();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * 删除权限
     */
    public static function deletePermission(int $id): bool
    {
        try {
            $permission = Permission::find($id);
            if (!$permission) {
                return false;
            }
            
            $permission->delete();
            self::clearPermissionCache();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * 获取用户详细权限信息
     */
    public static function getUserDetailPermissions(int $userId): array
    {
        $sql = "
            SELECT 
                g.group_name,
                g.group_code,
                p.id as permission_id,
                p.title,
                p.perm_code,
                p.method,
                p.path,
                p.module,
                p.resource,
                p.category
            FROM user_permissions_view upv
            JOIN `group` g ON upv.group_id = g.id
            JOIN permission p ON upv.permission_id = p.id
            WHERE upv.user_id = ?
            ORDER BY g.group_code, p.module, p.resource, p.method
        ";

        return \think\facade\Db::query($sql, [$userId]);
    }

    /**
     * 检查权限编码是否存在
     */
    public static function permissionExists(string $permCode): bool
    {
        return Permission::where('perm_code', $permCode)->exists();
    }

    /**
     * 根据模块获取权限
     */
    public static function getPermissionsByModule(string $module): array
    {
        return Permission::where('module', $module)
            ->order('resource', 'method')
            ->select()
            ->toArray();
    }

    /**
     * 清除所有权限相关缓存
     */
    public static function clearPermissionCache(): void
    {
        // 清除所有权限缓存
        Cache::delete(self::CACHE_PREFIX . self::ALL_PERMS_KEY);
        
        // 清除所有用户权限缓存
        $pattern = self::CACHE_PREFIX . self::USER_PERMS_KEY . '*';
        $keys = Cache::keys($pattern);
        if ($keys) {
            Cache::delete($keys);
        }
    }

    /**
     * 清除用户权限缓存
     */
    public static function clearUserPermissionCache(int $userId): void
    {
        $cacheKey = self::CACHE_PREFIX . self::USER_PERMS_KEY . $userId;
        Cache::delete($cacheKey);
    }

    /**
     * 清除用户组下所有用户的权限缓存
     */
    public static function clearGroupUsersCache(int $groupId): void
    {
        $userIds = \think\facade\Db::table('user_group')
            ->where('group_id', $groupId)
            ->column('user_id');
            
        foreach ($userIds as $userId) {
            self::clearUserPermissionCache($userId);
        }
    }

    /**
     * 获取权限统计信息
     */
    public static function getPermissionStats(): array
    {
        return [
            'total_users' => User::count(),
            'active_users' => User::where('status', User::STATUS_ENABLED)->count(),
            'total_groups' => Group::count(),
            'active_groups' => Group::where('status', Group::STATUS_ENABLED)->count(),
            'total_permissions' => Permission::count(),
            'api_permissions' => Permission::where('category', Permission::CATEGORY_API)->count(),
            'page_permissions' => Permission::where('category', Permission::CATEGORY_PAGE)->count(),
        ];
    }

    /**
     * 验证权限数据
     */
    public static function validatePermissionData(array $data): array
    {
        $errors = [];

        if (empty($data['method'])) {
            $errors[] = 'HTTP方法不能为空';
        }

        if (empty($data['path'])) {
            $errors[] = '路径不能为空';
        }

        if (!empty($data['method']) && !empty($data['path'])) {
            $permCode = Permission::generatePermCode($data['method'], $data['path']);
            if (self::permissionExists($permCode)) {
                $errors[] = '权限编码已存在: ' . $permCode;
            }
        }

        return $errors;
    }
} 