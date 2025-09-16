<?php
/**
 * Webman RBAC 插件数据库安装脚本
 * 
 * 使用方法：
 * php install.php
 */

require_once __DIR__ . '/../../vendor/autoload.php';

use Illuminate\Database\Capsule\Manager as DB;

echo "===========================================\n";
echo "     Webman RBAC 插件数据库安装工具\n";
echo "===========================================\n\n";

// 检查是否在webman项目根目录
if (!file_exists(__DIR__ . '/../../config/database.php')) {
    echo "❌ 错误：请在webman项目根目录下运行此脚本\n";
    echo "   正确路径：vendor/webman/rbac/install.php\n\n";
    exit(1);
}

try {
    // 读取数据库配置
    $config = require __DIR__ . '/../../config/database.php';
    $connection = $config['connections'][$config['default']];
    
    echo "📡 连接数据库...\n";
    echo "   主机: {$connection['host']}\n";
    echo "   数据库: {$connection['database']}\n\n";
    
    // 初始化数据库连接
    $capsule = new DB;
    $capsule->addConnection($connection);
    $capsule->setAsGlobal();
    $capsule->bootEloquent();
    
    // 读取SQL文件
    $sqlFile = __DIR__ . '/database/migrations/001_create_rbac_tables.sql';
    if (!file_exists($sqlFile)) {
        throw new Exception("SQL文件不存在: {$sqlFile}");
    }
    
    $sql = file_get_contents($sqlFile);
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    echo "🚀 开始安装数据库表...\n\n";
    
    foreach ($statements as $statement) {
        if (empty($statement)) continue;
        
        // 提取表名用于显示
        if (preg_match('/CREATE TABLE\s+`?(\w+)`?/i', $statement, $matches)) {
            $tableName = $matches[1];
            echo "   ✅ 创建表: {$tableName}\n";
        }
        
        DB::statement($statement);
    }
    
    echo "\n🎉 数据库安装完成！\n\n";
    
    // 插入默认数据
    echo "📊 插入默认数据...\n";
    
    // 默认用户组
    DB::table('rbac_groups')->insertOrIgnore([
        [
            'id' => 1,
            'name' => '超级管理员',
            'description' => '系统超级管理员组，拥有所有权限',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ],
        [
            'id' => 2,
            'name' => '普通管理员',
            'description' => '普通管理员组，拥有基本管理权限',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ]
    ]);
    
    // 默认权限
    $permissions = [
        ['path' => '/admin/rbac', 'title' => 'RBAC控制台', 'method' => 'GET'],
        ['path' => '/admin/rbac/users', 'title' => '用户管理', 'method' => 'GET'],
        ['path' => '/admin/rbac/users/create', 'title' => '创建用户', 'method' => 'POST'],
        ['path' => '/admin/rbac/users/update', 'title' => '更新用户', 'method' => 'PUT'],
        ['path' => '/admin/rbac/users/delete', 'title' => '删除用户', 'method' => 'DELETE'],
        ['path' => '/admin/rbac/groups', 'title' => '用户组管理', 'method' => 'GET'],
        ['path' => '/admin/rbac/groups/create', 'title' => '创建用户组', 'method' => 'POST'],
        ['path' => '/admin/rbac/groups/update', 'title' => '更新用户组', 'method' => 'PUT'],
        ['path' => '/admin/rbac/groups/delete', 'title' => '删除用户组', 'method' => 'DELETE'],
        ['path' => '/admin/rbac/permissions', 'title' => '权限管理', 'method' => 'GET'],
        ['path' => '/admin/rbac/permissions/create', 'title' => '创建权限', 'method' => 'POST'],
        ['path' => '/admin/rbac/permissions/update', 'title' => '更新权限', 'method' => 'PUT'],
        ['path' => '/admin/rbac/permissions/delete', 'title' => '删除权限', 'method' => 'DELETE'],
    ];
    
    foreach ($permissions as $perm) {
        DB::table('rbac_permissions')->insertOrIgnore([
            'path' => $perm['path'],
            'title' => $perm['title'],
            'method' => $perm['method'],
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    echo "   ✅ 插入用户组数据\n";
    echo "   ✅ 插入权限数据\n\n";
    
    echo "✨ 安装完成！您现在可以：\n\n";
    echo "1. 访问管理界面：http://your-domain.com/admin/rbac\n";
    echo "2. 在用户管理中创建管理员账户\n";
    echo "3. 为用户分配用户组和权限\n\n";
    echo "📚 更多文档：https://github.com/your-username/webman-rbac\n\n";
    
} catch (Exception $e) {
    echo "❌ 安装失败：" . $e->getMessage() . "\n\n";
    echo "💡 请检查：\n";
    echo "   1. 数据库连接配置是否正确\n";
    echo "   2. 数据库用户是否有创建表的权限\n";
    echo "   3. SQL文件是否存在且完整\n\n";
    exit(1);
} 