<?php

declare(strict_types=1);

namespace Webman\Rbac\Controllers;

use support\Request;
use support\Response;
use Webman\Rbac\Models\Group;
use Webman\Rbac\Models\Permission;
use Webman\Rbac\Services\PermissionService;

/**
 * 用户组管理控制器
 */
class GroupController extends AdminController
{
    /**
     * 用户组列表页
     */
    public function index(Request $request): Response
    {
        if ($request->isAjax()) {
            return $this->getGroupList($request);
        }
        
        $data = [
            'title' => '用户组管理'
        ];
        
        return $this->render('group/index', $data);
    }
    
    /**
     * 获取用户组列表数据
     */
    public function getGroupList(Request $request): Response
    {
        $page = (int) $request->get('page', 1);
        $limit = (int) $request->get('limit', 15);
        $keyword = $request->get('keyword', '');
        
        $query = Group::query();
        
        if ($keyword) {
            $query->where(function($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('title', 'like', "%{$keyword}%")
                  ->orWhere('description', 'like', "%{$keyword}%");
            });
        }
        
        $total = $query->count();
        $groups = $query->orderBy('id', 'desc')
                       ->offset(($page - 1) * $limit)
                       ->limit($limit)
                       ->get();
        
        // 加载用户数量
        foreach ($groups as $group) {
            $group->user_count = $group->users()->count();
            $group->permission_count = $group->permissions()->count();
        }
        
        return $this->json([
            'list' => $groups,
            'total' => $total,
            'page' => $page,
            'limit' => $limit
        ]);
    }
    
    /**
     * 创建用户组
     */
    public function store(Request $request): Response
    {
        $data = $request->post();
        
        // 验证必填字段
        if (empty($data['name']) || empty($data['title'])) {
            return $this->json([], 1, '用户组名称和标题不能为空');
        }
        
        // 检查用户组名称是否已存在
        if (Group::where('name', $data['name'])->exists()) {
            return $this->json([], 1, '用户组名称已存在');
        }
        
        try {
            $group = Group::create([
                'name' => $data['name'],
                'title' => $data['title'],
                'description' => $data['description'] ?? '',
                'status' => (int) ($data['status'] ?? 1)
            ]);
            
            return $this->json(['id' => $group->id], 0, '用户组创建成功');
            
        } catch (\Exception $e) {
            return $this->json([], 1, '创建失败：' . $e->getMessage());
        }
    }
    
    /**
     * 更新用户组
     */
    public function update(Request $request): Response
    {
        $id = (int) $request->get('id');
        $data = $request->post();
        
        $group = Group::find($id);
        if (!$group) {
            return $this->json([], 1, '用户组不存在');
        }
        
        // 检查用户组名称是否被其他组使用
        if (!empty($data['name']) && 
            Group::where('name', $data['name'])->where('id', '!=', $id)->exists()) {
            return $this->json([], 1, '用户组名称已被使用');
        }
        
        try {
            $updateData = [];
            
            if (!empty($data['name'])) $updateData['name'] = $data['name'];
            if (!empty($data['title'])) $updateData['title'] = $data['title'];
            if (isset($data['description'])) $updateData['description'] = $data['description'];
            if (isset($data['status'])) $updateData['status'] = (int) $data['status'];
            
            $group->update($updateData);
            
            return $this->json([], 0, '更新成功');
            
        } catch (\Exception $e) {
            return $this->json([], 1, '更新失败：' . $e->getMessage());
        }
    }
    
    /**
     * 删除用户组
     */
    public function destroy(Request $request): Response
    {
        $id = (int) $request->get('id');
        
        $group = Group::find($id);
        if (!$group) {
            return $this->json([], 1, '用户组不存在');
        }
        
        // 检查是否有用户
        if ($group->users()->count() > 0) {
            return $this->json([], 1, '该用户组下还有用户，无法删除');
        }
        
        try {
            // 删除权限关联
            $group->permissions()->detach();
            
            // 删除用户组
            $group->delete();
            
            return $this->json([], 0, '删除成功');
            
        } catch (\Exception $e) {
            return $this->json([], 1, '删除失败：' . $e->getMessage());
        }
    }
    
    /**
     * 获取用户组详情
     */
    public function show(Request $request): Response
    {
        $id = (int) $request->get('id');
        
        $group = Group::find($id);
        if (!$group) {
            return $this->json([], 1, '用户组不存在');
        }
        
        // 获取用户组权限
        $group->permissions_info = $group->permissions()->get(['id', 'title', 'code', 'category']);
        
        // 获取用户组成员
        $group->users_info = $group->users()->get(['id', 'username', 'real_name', 'email']);
        
        return $this->json($group);
    }
    
    /**
     * 权限分配页面
     */
    public function permissions(Request $request): Response
    {
        $id = (int) $request->get('id');
        
        if ($request->isAjax()) {
            return $this->getGroupPermissions($request);
        }
        
        $group = Group::find($id);
        if (!$group) {
            return response('用户组不存在', 404);
        }
        
        $data = [
            'title' => '权限分配 - ' . $group->title,
            'group' => $group,
            'permissions' => PermissionService::getPermissionTree()
        ];
        
        return $this->render('group/permissions', $data);
    }
    
    /**
     * 获取用户组权限数据
     */
    public function getGroupPermissions(Request $request): Response
    {
        $groupId = (int) $request->get('id');
        
        $group = Group::find($groupId);
        if (!$group) {
            return $this->json([], 1, '用户组不存在');
        }
        
        // 获取权限树
        $tree = PermissionService::getPermissionTree();
        
        // 获取用户组已有权限ID
        $groupPermissionIds = $group->permissions()->pluck('permission_id')->toArray();
        
        return $this->json([
            'tree' => $tree,
            'checked' => $groupPermissionIds
        ]);
    }
    
    /**
     * 分配权限
     */
    public function assignPermissions(Request $request): Response
    {
        $groupId = (int) $request->post('group_id');
        $permissionIds = $request->post('permission_ids', []);
        
        $group = Group::find($groupId);
        if (!$group) {
            return $this->json([], 1, '用户组不存在');
        }
        
        try {
            $success = PermissionService::assignGroupPermissions($groupId, $permissionIds);
            
            if ($success) {
                return $this->json([], 0, '权限分配成功');
            } else {
                return $this->json([], 1, '权限分配失败');
            }
            
        } catch (\Exception $e) {
            return $this->json([], 1, '分配失败：' . $e->getMessage());
        }
    }
    
    /**
     * 批量操作
     */
    public function batch(Request $request): Response
    {
        $action = $request->post('action');
        $ids = $request->post('ids', []);
        
        if (empty($ids) || !is_array($ids)) {
            return $this->json([], 1, '请选择要操作的用户组');
        }
        
        try {
            switch ($action) {
                case 'enable':
                    Group::whereIn('id', $ids)->update(['status' => 1]);
                    return $this->json([], 0, '批量启用成功');
                    
                case 'disable':
                    Group::whereIn('id', $ids)->update(['status' => 0]);
                    return $this->json([], 0, '批量禁用成功');
                    
                case 'delete':
                    // 检查是否有用户
                    $hasUsers = Group::whereIn('id', $ids)
                        ->whereExists(function($query) {
                            $query->select(\DB::raw(1))
                                  ->from('rbac_user_groups')
                                  ->whereRaw('rbac_user_groups.group_id = rbac_groups.id');
                        })
                        ->exists();
                    
                    if ($hasUsers) {
                        return $this->json([], 1, '选中的用户组中存在有用户的组，无法删除');
                    }
                    
                    Group::whereIn('id', $ids)->delete();
                    return $this->json([], 0, '批量删除成功');
                    
                default:
                    return $this->json([], 1, '不支持的操作');
            }
            
        } catch (\Exception $e) {
            return $this->json([], 1, '操作失败：' . $e->getMessage());
        }
    }
} 