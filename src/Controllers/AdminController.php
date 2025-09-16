<?php

declare(strict_types=1);

namespace Webman\Rbac\Controllers;

use support\Request;
use support\Response;
use Webman\Rbac\Services\PermissionService;

/**
 * RBAC管理界面基础控制器
 */
class AdminController
{
    /**
     * 管理首页
     */
    public function index(Request $request): Response
    {
        $data = [
            'title' => 'RBAC权限管理',
            'stats' => [
                'users' => \Webman\Rbac\Models\User::count(),
                'groups' => \Webman\Rbac\Models\Group::count(),
                'permissions' => \Webman\Rbac\Models\Permission::count(),
            ]
        ];
        
        return $this->render('index', $data);
    }

    /**
     * 渲染模板
     */
    protected function render(string $template, array $data = []): Response
    {
        $viewPath = __DIR__ . '/../Views/' . $template . '.html';
        
        if (!file_exists($viewPath)) {
            return response('Template not found: ' . $template, 404);
        }
        
        $content = file_get_contents($viewPath);
        
        // 简单的模板变量替换
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE);
            }
            $content = str_replace('{{' . $key . '}}', $value, $content);
        }
        
        return response($content)->withHeader('Content-Type', 'text/html; charset=utf-8');
    }
    
    /**
     * 返回JSON响应
     */
    protected function json(array $data, int $code = 0, string $message = 'success'): Response
    {
        return json([
            'code' => $code,
            'message' => $message,
            'data' => $data
        ]);
    }
    
    /**
     * 获取当前用户ID
     */
    protected function getCurrentUserId(Request $request): ?int
    {
        // 从session获取用户ID
        $userId = $request->session()->get('user_id');
        return $userId ? (int) $userId : null;
    }
    
    /**
     * 检查权限
     */
    protected function checkPermission(Request $request, string $permission): bool
    {
        $userId = $this->getCurrentUserId($request);
        if (!$userId) {
            return false;
        }
        
        return PermissionService::checkUserPermission($userId, $permission);
    }
} 