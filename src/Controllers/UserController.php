<?php

declare(strict_types=1);

namespace Webman\Rbac\Controllers;

use support\Request;
use support\Response;
use Webman\Rbac\Models\User;
use Webman\Rbac\Models\Group;
use Webman\Rbac\Services\PermissionService;

/**
 * 用户管理控制器
 */
class UserController extends AdminController
{
    /**
     * 用户列表页
     */
    public function index(Request $request): Response
    {
        if ($request->isAjax()) {
            return $this->getUserList($request);
        }
        
        $data = [
            'title' => '用户管理',
            'groups' => Group::where('status', 1)->get(['id', 'name', 'title'])
        ];
        
        return $this->render('user/index', $data);
    }
    
    /**
     * 获取用户列表数据
     */
    public function getUserList(Request $request): Response
    {
        $page = (int) $request->get('page', 1);
        $limit = (int) $request->get('limit', 15);
        $keyword = $request->get('keyword', '');
        
        $query = User::query();
        
        if ($keyword) {
            $query->where(function($q) use ($keyword) {
                $q->where('username', 'like', "%{$keyword}%")
                  ->orWhere('email', 'like', "%{$keyword}%")
                  ->orWhere('real_name', 'like', "%{$keyword}%");
            });
        }
        
        $total = $query->count();
        $users = $query->orderBy('id', 'desc')
                      ->offset(($page - 1) * $limit)
                      ->limit($limit)
                      ->get();
        
        // 加载用户组信息
        foreach ($users as $user) {
            $user->groups_info = $user->groups()->get(['id', 'name', 'title']);
        }
        
        return $this->json([
            'list' => $users,
            'total' => $total,
            'page' => $page,
            'limit' => $limit
        ]);
    }
    
    /**
     * 创建用户
     */
    public function store(Request $request): Response
    {
        $data = $request->post();
        
        // 验证必填字段
        if (empty($data['username']) || empty($data['password'])) {
            return $this->json([], 1, '用户名和密码不能为空');
        }
        
        // 检查用户名是否已存在
        if (User::where('username', $data['username'])->exists()) {
            return $this->json([], 1, '用户名已存在');
        }
        
        // 检查邮箱是否已存在
        if (!empty($data['email']) && User::where('email', $data['email'])->exists()) {
            return $this->json([], 1, '邮箱已存在');
        }
        
        try {
            $user = User::create([
                'username' => $data['username'],
                'email' => $data['email'] ?? '',
                'password' => password_hash($data['password'], PASSWORD_DEFAULT),
                'real_name' => $data['real_name'] ?? '',
                'phone' => $data['phone'] ?? '',
                'status' => (int) ($data['status'] ?? 1)
            ]);
            
            // 分配用户组
            if (!empty($data['group_ids'])) {
                $groupIds = is_array($data['group_ids']) ? $data['group_ids'] : explode(',', $data['group_ids']);
                PermissionService::assignUserGroups($user->id, $groupIds);
            }
            
            return $this->json(['id' => $user->id], 0, '用户创建成功');
            
        } catch (\Exception $e) {
            return $this->json([], 1, '创建失败：' . $e->getMessage());
        }
    }
    
    /**
     * 更新用户
     */
    public function update(Request $request): Response
    {
        $id = (int) $request->get('id');
        $data = $request->post();
        
        $user = User::find($id);
        if (!$user) {
            return $this->json([], 1, '用户不存在');
        }
        
        // 检查用户名是否被其他用户使用
        if (!empty($data['username']) && 
            User::where('username', $data['username'])->where('id', '!=', $id)->exists()) {
            return $this->json([], 1, '用户名已被使用');
        }
        
        // 检查邮箱是否被其他用户使用
        if (!empty($data['email']) && 
            User::where('email', $data['email'])->where('id', '!=', $id)->exists()) {
            return $this->json([], 1, '邮箱已被使用');
        }
        
        try {
            $updateData = [];
            
            if (!empty($data['username'])) $updateData['username'] = $data['username'];
            if (!empty($data['email'])) $updateData['email'] = $data['email'];
            if (!empty($data['real_name'])) $updateData['real_name'] = $data['real_name'];
            if (!empty($data['phone'])) $updateData['phone'] = $data['phone'];
            if (isset($data['status'])) $updateData['status'] = (int) $data['status'];
            
            // 更新密码
            if (!empty($data['password'])) {
                $updateData['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }
            
            $user->update($updateData);
            
            // 更新用户组
            if (isset($data['group_ids'])) {
                $groupIds = is_array($data['group_ids']) ? $data['group_ids'] : explode(',', $data['group_ids']);
                PermissionService::assignUserGroups($user->id, $groupIds);
            }
            
            return $this->json([], 0, '更新成功');
            
        } catch (\Exception $e) {
            return $this->json([], 1, '更新失败：' . $e->getMessage());
        }
    }
    
    /**
     * 删除用户
     */
    public function destroy(Request $request): Response
    {
        $id = (int) $request->get('id');
        
        $user = User::find($id);
        if (!$user) {
            return $this->json([], 1, '用户不存在');
        }
        
        try {
            // 删除用户组关联
            $user->groups()->detach();
            
            // 删除用户
            $user->delete();
            
            return $this->json([], 0, '删除成功');
            
        } catch (\Exception $e) {
            return $this->json([], 1, '删除失败：' . $e->getMessage());
        }
    }
    
    /**
     * 获取用户详情
     */
    public function show(Request $request): Response
    {
        $id = (int) $request->get('id');
        
        $user = User::find($id);
        if (!$user) {
            return $this->json([], 1, '用户不存在');
        }
        
        // 获取用户组信息
        $user->groups_info = $user->groups()->get(['id', 'name', 'title']);
        
        // 获取用户权限
        $user->permissions = PermissionService::getUserPermissions($id);
        
        return $this->json($user);
    }
    
    /**
     * 批量操作
     */
    public function batch(Request $request): Response
    {
        $action = $request->post('action');
        $ids = $request->post('ids', []);
        
        if (empty($ids) || !is_array($ids)) {
            return $this->json([], 1, '请选择要操作的用户');
        }
        
        try {
            switch ($action) {
                case 'enable':
                    User::whereIn('id', $ids)->update(['status' => 1]);
                    return $this->json([], 0, '批量启用成功');
                    
                case 'disable':
                    User::whereIn('id', $ids)->update(['status' => 0]);
                    return $this->json([], 0, '批量禁用成功');
                    
                case 'delete':
                    User::whereIn('id', $ids)->delete();
                    return $this->json([], 0, '批量删除成功');
                    
                default:
                    return $this->json([], 1, '不支持的操作');
            }
            
        } catch (\Exception $e) {
            return $this->json([], 1, '操作失败：' . $e->getMessage());
        }
    }
} 