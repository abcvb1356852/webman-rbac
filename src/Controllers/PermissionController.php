<?php

declare(strict_types=1);

namespace Webman\Rbac\Controllers;

use support\Request;
use support\Response;
use Webman\Rbac\Models\Permission;
use Webman\Rbac\Services\PermissionService;

/**
 * 权限管理控制器
 */
class PermissionController extends AdminController
{
    /**
     * 权限列表页
     */
    public function index(Request $request): Response
    {
        if ($request->isAjax()) {
            return $this->getPermissionList($request);
        }
        
        $data = [
            'title' => '权限管理',
            'categories' => Permission::select('category')
                ->distinct()
                ->whereNotNull('category')
                ->where('category', '!=', '')
                ->pluck('category')
        ];
        
        return $this->render('permission/index', $data);
    }
    
    /**
     * 获取权限列表数据
     */
    public function getPermissionList(Request $request): Response
    {
        $page = (int) $request->get('page', 1);
        $limit = (int) $request->get('limit', 15);
        $keyword = $request->get('keyword', '');
        $category = $request->get('category', '');
        
        $query = Permission::query();
        
        if ($keyword) {
            $query->where(function($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                  ->orWhere('code', 'like', "%{$keyword}%")
                  ->orWhere('path', 'like', "%{$keyword}%");
            });
        }
        
        if ($category) {
            $query->where('category', $category);
        }
        
        $total = $query->count();
        $permissions = $query->orderBy('category', 'asc')
                            ->orderBy('sort', 'asc')
                            ->orderBy('id', 'asc')
                            ->offset(($page - 1) * $limit)
                            ->limit($limit)
                            ->get();
        
        return $this->json([
            'list' => $permissions,
            'total' => $total,
            'page' => $page,
            'limit' => $limit
        ]);
    }
    
    /**
     * 权限树结构
     */
    public function tree(Request $request): Response
    {
        $tree = PermissionService::getPermissionTree();
        return $this->json($tree);
    }
    
    /**
     * 创建权限
     */
    public function store(Request $request): Response
    {
        $data = $request->post();
        
        // 验证必填字段
        if (empty($data['title'])) {
            return $this->json([], 1, '权限标题不能为空');
        }
        
        // 检查权限代码是否已存在
        if (!empty($data['code']) && Permission::where('code', $data['code'])->exists()) {
            return $this->json([], 1, '权限代码已存在');
        }
        
        try {
            $permission = Permission::create([
                'title' => $data['title'],
                'method' => $data['method'] ?? '',
                'path' => $data['path'] ?? '',
                'code' => $data['code'] ?? '',
                'description' => $data['description'] ?? '',
                'category' => $data['category'] ?? '',
                'type' => (int) ($data['type'] ?? 0),
                'sort' => (int) ($data['sort'] ?? 0),
                'status' => (int) ($data['status'] ?? 1)
            ]);
            
            return $this->json(['id' => $permission->id], 0, '权限创建成功');
            
        } catch (\Exception $e) {
            return $this->json([], 1, '创建失败：' . $e->getMessage());
        }
    }
    
    /**
     * 更新权限
     */
    public function update(Request $request): Response
    {
        $id = (int) $request->get('id');
        $data = $request->post();
        
        $permission = Permission::find($id);
        if (!$permission) {
            return $this->json([], 1, '权限不存在');
        }
        
        // 检查权限代码是否被其他权限使用
        if (!empty($data['code']) && 
            Permission::where('code', $data['code'])->where('id', '!=', $id)->exists()) {
            return $this->json([], 1, '权限代码已被使用');
        }
        
        try {
            $updateData = [];
            
            if (!empty($data['title'])) $updateData['title'] = $data['title'];
            if (isset($data['method'])) $updateData['method'] = $data['method'];
            if (isset($data['path'])) $updateData['path'] = $data['path'];
            if (isset($data['code'])) $updateData['code'] = $data['code'];
            if (isset($data['description'])) $updateData['description'] = $data['description'];
            if (isset($data['category'])) $updateData['category'] = $data['category'];
            if (isset($data['type'])) $updateData['type'] = (int) $data['type'];
            if (isset($data['sort'])) $updateData['sort'] = (int) $data['sort'];
            if (isset($data['status'])) $updateData['status'] = (int) $data['status'];
            
            $permission->update($updateData);
            
            // 清理权限缓存
            PermissionService::clearPermissionCache();
            
            return $this->json([], 0, '更新成功');
            
        } catch (\Exception $e) {
            return $this->json([], 1, '更新失败：' . $e->getMessage());
        }
    }
    
    /**
     * 删除权限
     */
    public function destroy(Request $request): Response
    {
        $id = (int) $request->get('id');
        
        $permission = Permission::find($id);
        if (!$permission) {
            return $this->json([], 1, '权限不存在');
        }
        
        try {
            // 删除用户组权限关联
            $permission->groups()->detach();
            
            // 删除权限
            $permission->delete();
            
            // 清理权限缓存
            PermissionService::clearPermissionCache();
            
            return $this->json([], 0, '删除成功');
            
        } catch (\Exception $e) {
            return $this->json([], 1, '删除失败：' . $e->getMessage());
        }
    }
    
    /**
     * 同步路由权限
     */
    public function syncRoutes(Request $request): Response
    {
        $routes = $request->post('routes', []);
        
        if (empty($routes)) {
            return $this->json([], 1, '路由数据不能为空');
        }
        
        try {
            $result = PermissionService::syncRoutePermissions($routes);
            
            return $this->json($result, 0, '路由权限同步成功');
            
        } catch (\Exception $e) {
            return $this->json([], 1, '同步失败：' . $e->getMessage());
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
            return $this->json([], 1, '请选择要操作的权限');
        }
        
        try {
            switch ($action) {
                case 'enable':
                    Permission::whereIn('id', $ids)->update(['status' => 1]);
                    PermissionService::clearPermissionCache();
                    return $this->json([], 0, '批量启用成功');
                    
                case 'disable':
                    Permission::whereIn('id', $ids)->update(['status' => 0]);
                    PermissionService::clearPermissionCache();
                    return $this->json([], 0, '批量禁用成功');
                    
                case 'delete':
                    Permission::whereIn('id', $ids)->delete();
                    PermissionService::clearPermissionCache();
                    return $this->json([], 0, '批量删除成功');
                    
                default:
                    return $this->json([], 1, '不支持的操作');
            }
            
        } catch (\Exception $e) {
            return $this->json([], 1, '操作失败：' . $e->getMessage());
        }
    }
} 