-- =====================================================
-- Webman RBAC 权限系统数据表迁移文件
-- 版本: 1.0.0
-- 创建时间: 2025-09-15
-- =====================================================

-- 1. 用户表
CREATE TABLE IF NOT EXISTS `user` (
    `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '用户ID',
    `username` varchar(50) NOT NULL COMMENT '用户名',
    `email` varchar(100) DEFAULT NULL COMMENT '邮箱',
    `password` varchar(255) NOT NULL COMMENT '密码',
    `nickname` varchar(50) DEFAULT NULL COMMENT '昵称',
    `avatar` varchar(255) DEFAULT NULL COMMENT '头像',
    `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态 0=禁用,1=启用',
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_username` (`username`),
    UNIQUE KEY `uk_email` (`email`),
    KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户表';

-- 2. 用户组表
CREATE TABLE IF NOT EXISTS `group` (
    `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '组ID',
    `group_name` varchar(50) NOT NULL COMMENT '组名',
    `group_code` varchar(50) NOT NULL COMMENT '组编码',
    `description` text COMMENT '描述',
    `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态 0=禁用,1=启用',
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_group_code` (`group_code`),
    KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户组表';

-- 3. 权限表
CREATE TABLE IF NOT EXISTS `permission` (
    `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '权限ID',
    `title` varchar(100) DEFAULT NULL COMMENT '权限标题',
    `perm_code` varchar(100) NOT NULL COMMENT '权限编码',
    `method` varchar(10) NOT NULL COMMENT 'HTTP方法',
    `path` varchar(255) NOT NULL COMMENT '路径',
    `description` text COMMENT '描述',
    `type` tinyint(1) NOT NULL DEFAULT '0' COMMENT '权限类型 0=API,1=页面,2=按钮',
    `category` varchar(20) NOT NULL DEFAULT 'api' COMMENT '权限分类 api|page',
    `module` varchar(50) DEFAULT NULL COMMENT '模块',
    `resource` varchar(50) DEFAULT NULL COMMENT '资源',
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_perm_code` (`perm_code`),
    KEY `idx_method_path` (`method`, `path`),
    KEY `idx_category` (`category`),
    KEY `idx_module_resource` (`module`, `resource`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='权限表';

-- 4. 用户组关联表
CREATE TABLE IF NOT EXISTS `user_group` (
    `id` int(11) NOT NULL AUTO_INCREMENT COMMENT 'ID',
    `user_id` int(11) NOT NULL COMMENT '用户ID',
    `group_id` int(11) NOT NULL COMMENT '组ID',
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_user_group` (`user_id`, `group_id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_group_id` (`group_id`),
    CONSTRAINT `fk_user_group_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_user_group_group` FOREIGN KEY (`group_id`) REFERENCES `group` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户组关联表';

-- 5. 组权限关联表
CREATE TABLE IF NOT EXISTS `group_permission` (
    `id` int(11) NOT NULL AUTO_INCREMENT COMMENT 'ID',
    `group_id` int(11) NOT NULL COMMENT '组ID',
    `permission_id` int(11) NOT NULL COMMENT '权限ID',
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_group_permission` (`group_id`, `permission_id`),
    KEY `idx_group_id` (`group_id`),
    KEY `idx_permission_id` (`permission_id`),
    CONSTRAINT `fk_group_permission_group` FOREIGN KEY (`group_id`) REFERENCES `group` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_group_permission_permission` FOREIGN KEY (`permission_id`) REFERENCES `permission` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='组权限关联表';

-- =====================================================
-- 初始数据插入
-- =====================================================

-- 插入默认管理员用户组
INSERT IGNORE INTO `group` (`group_name`, `group_code`, `description`) VALUES
('超级管理员', 'admin', '系统超级管理员，拥有所有权限'),
('普通用户', 'user', '普通用户，基础权限');

-- 插入默认管理员用户 (密码: admin123)
INSERT IGNORE INTO `user` (`username`, `email`, `password`, `nickname`) VALUES
('admin', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '系统管理员');

-- 关联管理员用户到管理员组
INSERT IGNORE INTO `user_group` (`user_id`, `group_id`) 
SELECT u.id, g.id FROM `user` u, `group` g 
WHERE u.username = 'admin' AND g.group_code = 'admin';

-- =====================================================
-- 创建索引优化查询性能
-- =====================================================

-- 权限查询视图（用于快速权限验证）
CREATE OR REPLACE VIEW `user_permissions_view` AS
SELECT 
    u.id as user_id,
    u.username,
    g.id as group_id,
    g.group_code,
    p.id as permission_id,
    p.perm_code,
    p.method,
    p.path,
    p.module,
    p.resource
FROM `user` u
JOIN `user_group` ug ON u.id = ug.user_id
JOIN `group` g ON ug.group_id = g.id AND g.status = 1
JOIN `group_permission` gp ON g.id = gp.group_id
JOIN `permission` p ON gp.permission_id = p.id
WHERE u.status = 1;

-- 用户组权限统计视图
CREATE OR REPLACE VIEW `group_stats_view` AS
SELECT 
    g.id,
    g.group_name,
    g.group_code,
    COUNT(DISTINCT ug.user_id) as users_count,
    COUNT(DISTINCT gp.permission_id) as permissions_count
FROM `group` g
LEFT JOIN `user_group` ug ON g.id = ug.group_id
LEFT JOIN `group_permission` gp ON g.id = gp.group_id
WHERE g.status = 1
GROUP BY g.id, g.group_name, g.group_code; 