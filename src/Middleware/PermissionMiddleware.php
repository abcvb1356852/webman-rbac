<?php

namespace Webman\Rbac\Middleware;

use Webman\MiddlewareInterface;
use Webman\Http\Response;
use Webman\Http\Request;
use Webman\Rbac\Services\PermissionService;
use Webman\Rbac\Services\ConfigService;

/**
 * 权限验证中间件
 */
class PermissionMiddleware implements MiddlewareInterface
{
    /**
     * 需要跳过权限检查的路径
     */
    protected $skipPaths = [];

    /**
     * 需要跳过权限检查的路径模式（正则）
     */
    protected $skipPatterns = [];

    public function process(Request $request, callable $next): Response
    {
        // 检查插件是否启用
        if (!ConfigService::isEnabled() || !ConfigService::isPermissionEnabled()) {
            return $next($request);
        }

        $path = $request->path();
        $method = $request->method();

        // 检查是否需要跳过权限验证
        if ($this->shouldSkip($path)) {
            return $next($request);
        }

        // 获取当前用户ID
        $userId = $this->getCurrentUserId($request);
        
        if (!$userId) {
            return $this->unauthorizedResponse('用户未登录');
        }

        // 检查是否是超级管理员
        if (in_array($userId, ConfigService::getSuperAdminIds())) {
            return $next($request);
        }

        // 检查用户权限
        if (!PermissionService::checkUserPathPermission($userId, $method, $path)) {
            $response = ConfigService::getPermissionResponse();
            return $this->forbiddenResponse($response['message']);
        }

        return $next($request);
    }

    /**
     * 检查是否应该跳过权限验证
     */
    protected function shouldSkip(string $path): bool
    {
        // 合并配置中的跳过路径
        $skipPaths = array_merge($this->skipPaths, ConfigService::getSkipPaths());
        $skipPatterns = array_merge($this->skipPatterns, ConfigService::getSkipPatterns());

        // 检查完全匹配的路径
        if (in_array($path, $skipPaths)) {
            return true;
        }

        // 检查正则模式
        foreach ($skipPatterns as $pattern) {
            if (preg_match($pattern, $path)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 获取当前用户ID
     * 这里需要根据实际的认证方式进行调整
     */
    protected function getCurrentUserId(Request $request): ?int
    {
        // 方式1: 从Session获取
        if ($request->session()->has('user_id')) {
            return (int) $request->session()->get('user_id');
        }

        // 方式2: 从JWT Token获取
        $token = $request->header('Authorization');
        if ($token && str_starts_with($token, 'Bearer ')) {
            $jwt = substr($token, 7);
            $userId = $this->parseJwtUserId($jwt);
            if ($userId) {
                return $userId;
            }
        }

        // 方式3: 从Cookie获取
        if ($request->cookie('user_id')) {
            return (int) $request->cookie('user_id');
        }

        return null;
    }

    /**
     * 解析JWT获取用户ID
     * 这里是示例实现，需要根据实际JWT库调整
     */
    protected function parseJwtUserId(string $jwt): ?int
    {
        try {
            // 这里应该使用实际的JWT解析库
            // 例如: firebase/php-jwt
            /*
            $decoded = \Firebase\JWT\JWT::decode($jwt, $key, ['HS256']);
            return $decoded->user_id ?? null;
            */
            
            // 临时实现：从JWT payload解析（不安全，仅用于演示）
            $parts = explode('.', $jwt);
            if (count($parts) !== 3) {
                return null;
            }
            
            $payload = json_decode(base64_decode($parts[1]), true);
            return $payload['user_id'] ?? null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * 返回未授权响应
     */
    protected function unauthorizedResponse(string $message = 'Unauthorized'): Response
    {
        return json([
            'code' => 401,
            'message' => $message,
            'data' => null
        ], 401);
    }

    /**
     * 返回禁止访问响应
     */
    protected function forbiddenResponse(string $message = 'Forbidden'): Response
    {
        return json([
            'code' => 403,
            'message' => $message,
            'data' => null
        ], 403);
    }

    /**
     * 添加跳过路径
     */
    public function addSkipPath(string $path): void
    {
        if (!in_array($path, $this->skipPaths)) {
            $this->skipPaths[] = $path;
        }
    }

    /**
     * 添加跳过路径模式
     */
    public function addSkipPattern(string $pattern): void
    {
        if (!in_array($pattern, $this->skipPatterns)) {
            $this->skipPatterns[] = $pattern;
        }
    }

    /**
     * 设置跳过路径
     */
    public function setSkipPaths(array $paths): void
    {
        $this->skipPaths = $paths;
    }

    /**
     * 设置跳过路径模式
     */
    public function setSkipPatterns(array $patterns): void
    {
        $this->skipPatterns = $patterns;
    }
} 