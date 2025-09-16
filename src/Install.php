<?php

declare(strict_types=1);

namespace Webman\Rbac;

/**
 * 安装脚本类
 * 
 * @author Webman Team
 * @link https://github.com/webman-php/rbac
 */
class Install
{
    const WEBMAN_PLUGIN = true;

    /**
     * 安装插件
     */
    public static function install()
    {
        echo "Webman RBAC Plugin 安装中...\n";
        
        // 复制配置文件
        static::copyConfig();
        
        // 注册路由
        static::registerRoutes();
        
        // 创建数据库表提示
        static::showDatabaseInstallTip();
        
        echo "✅ Webman RBAC Plugin 安装成功！\n";
        echo "\n";
        echo "📋 下一步操作：\n";
        echo "1. 执行数据库迁移：composer run install-db\n";
        echo "2. 配置中间件：在 config/middleware.php 中添加权限中间件\n";
        echo "3. 访问管理界面：http://your-domain.com/admin/rbac\n";
        echo "4. 查看文档：docs/README.md\n";
        echo "\n";
    }

    /**
     * 卸载插件
     */
    public static function uninstall()
    {
        echo "Webman RBAC Plugin 卸载中...\n";
        
        // 可选：提示备份数据
        echo "⚠️  卸载前请确保已备份相关数据\n";
        
        echo "✅ Webman RBAC Plugin 卸载完成\n";
    }

    /**
     * 复制配置文件
     */
    private static function copyConfig()
    {
        $sourceConfigDir = __DIR__ . '/../config/plugin/webman/rbac';
        $targetConfigDir = base_path() . '/config/plugin/webman/rbac';

        if (!is_dir($targetConfigDir)) {
            mkdir($targetConfigDir, 0755, true);
        }

        $configFiles = ['app.php', 'middleware.php', 'process.php', 'bootstrap.php', 'route.php'];
        
        foreach ($configFiles as $file) {
            $sourceFile = $sourceConfigDir . '/' . $file;
            $targetFile = $targetConfigDir . '/' . $file;
            
            if (is_file($sourceFile) && !is_file($targetFile)) {
                copy($sourceFile, $targetFile);
                echo "✓ 配置文件复制: {$file}\n";
            }
        }
    }

    /**
     * 注册路由
     */
    private static function registerRoutes()
    {
        $routeFile = base_path() . '/config/plugin/webman/rbac/route.php';
        
        if (is_file($routeFile)) {
            echo "✓ 管理界面路由已注册\n";
            echo "  访问地址: /admin/rbac\n";
        }
    }

    /**
     * 显示数据库安装提示
     */
    private static function showDatabaseInstallTip()
    {
        echo "\n";
        echo "📊 数据库安装\n";
        echo "请选择以下方式之一安装数据库表：\n";
        echo "\n";
        echo "方式1（推荐）：\n";
        echo "composer run install-db\n";
        echo "\n";
        echo "方式2：\n";
        echo "mysql -u username -p database < vendor/webman/rbac/database/migrations/001_create_rbac_tables.sql\n";
        echo "\n";
        echo "方式3：\n";
        echo "手动执行 vendor/webman/rbac/database/migrations/001_create_rbac_tables.sql 文件中的SQL\n";
        echo "\n";
        echo "🎉 安装完成后可以访问管理界面：\n";
        echo "http://your-domain.com/admin/rbac\n";
        echo "\n";
    }
} 