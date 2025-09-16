<?php

namespace Webman\Rbac\Models;

use think\Model;

/**
 * 用户模型
 * 
 * @property int $id
 * @property string $username 用户名
 * @property string $email 邮箱
 * @property string $password 密码
 * @property string $nickname 昵称
 * @property string $avatar 头像
 * @property int $status 状态 0=禁用,1=启用
 * @property string $created_at 创建时间
 * @property string $updated_at 更新时间
 */
class User extends Model
{
    protected $pk = 'id';
    protected $name = 'user';
    
    // 状态常量
    const STATUS_DISABLED = 0;
    const STATUS_ENABLED = 1;
    
    // 隐藏字段
    protected $hidden = ['password'];
    
    // 自动时间戳
    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    /**
     * 关联用户组
     */
    public function groups()
    {
        return $this->belongsToMany(Group::class, 'user_group', 'user_id', 'group_id');
    }

    /**
     * 获取用户权限（通过用户组）
     */
    public function permissions()
    {
        return $this->hasManyThrough(
            Permission::class,
            Group::class,
            'user_id',
            'permission_id',
            'id',
            'id'
        )->through('user_group', 'group_permission');
    }

    /**
     * 检查用户是否有指定权限
     */
    public function hasPermission(string $permCode): bool
    {
        return \Webman\Rbac\Services\PermissionService::checkUserPermission($this->id, $permCode);
    }

    /**
     * 检查用户是否有指定权限组
     */
    public function hasGroup(string $groupCode): bool
    {
        return $this->groups()->where('group_code', $groupCode)->exists();
    }

    /**
     * 获取用户所有权限编码
     */
    public function getPermissionCodes(): array
    {
        return \Webman\Rbac\Services\PermissionService::getUserPermissions($this->id);
    }

    /**
     * 密码加密
     */
    public function setPasswordAttr($value)
    {
        return password_hash($value, PASSWORD_DEFAULT);
    }

    /**
     * 验证密码
     */
    public function verifyPassword(string $password): bool
    {
        return password_verify($password, $this->password);
    }

    /**
     * 获取用户完整信息（包含权限）
     */
    public function getFullInfo(): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'email' => $this->email,
            'nickname' => $this->nickname,
            'avatar' => $this->avatar,
            'status' => $this->status,
            'groups' => $this->groups()->select(),
            'permissions' => $this->getPermissionCodes(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
} 