<?php

namespace Webman\Rbac\Models;

use think\Model;

/**
 * 用户组模型
 * 
 * @property int $id
 * @property string $group_name 组名
 * @property string $group_code 组编码
 * @property string $description 描述
 * @property int $status 状态 0=禁用,1=启用
 * @property string $created_at 创建时间
 * @property string $updated_at 更新时间
 */
class Group extends Model
{
    protected $pk = 'id';
    protected $name = 'group';
    
    // 状态常量
    const STATUS_DISABLED = 0;
    const STATUS_ENABLED = 1;
    
    // 自动时间戳
    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    /**
     * 关联用户
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'user_group', 'group_id', 'user_id');
    }

    /**
     * 关联权限
     */
    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'group_permission', 'group_id', 'permission_id');
    }

    /**
     * 检查组是否有指定权限
     */
    public function hasPermission(string $permCode): bool
    {
        return $this->permissions()->where('perm_code', $permCode)->exists();
    }

    /**
     * 获取组的所有权限编码
     */
    public function getPermissionCodes(): array
    {
        return $this->permissions()->column('perm_code');
    }

    /**
     * 分配权限给组
     */
    public function assignPermissions(array $permissionIds): bool
    {
        try {
            // 先清除现有权限
            $this->permissions()->detach();
            
            // 分配新权限
            if (!empty($permissionIds)) {
                $this->permissions()->attach($permissionIds);
            }
            
            // 清除权限缓存
            \Webman\Rbac\Services\PermissionService::clearPermissionCache();
            
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * 添加权限到组
     */
    public function addPermissions(array $permissionIds): bool
    {
        try {
            $this->permissions()->attach($permissionIds);
            \Webman\Rbac\Services\PermissionService::clearPermissionCache();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * 从组中移除权限
     */
    public function removePermissions(array $permissionIds): bool
    {
        try {
            $this->permissions()->detach($permissionIds);
            \Webman\Rbac\Services\PermissionService::clearPermissionCache();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * 获取组的完整信息
     */
    public function getFullInfo(): array
    {
        return [
            'id' => $this->id,
            'group_name' => $this->group_name,
            'group_code' => $this->group_code,
            'description' => $this->description,
            'status' => $this->status,
            'users_count' => $this->users()->count(),
            'permissions_count' => $this->permissions()->count(),
            'permissions' => $this->getPermissionCodes(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }

    /**
     * 写入后清除权限缓存
     */
    public static function onAfterWrite($group)
    {
        \Webman\Rbac\Services\PermissionService::clearPermissionCache();
    }

    /**
     * 删除后清除权限缓存
     */
    public static function onAfterDelete($group)
    {
        \Webman\Rbac\Services\PermissionService::clearPermissionCache();
    }
} 