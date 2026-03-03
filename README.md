# 轩轩个人网站 - PHP+HTML5+MySQL全栈项目

## 🎯 项目简介

这是一个基于PHP+HTML5+MySQL技术栈的个人网站系统，是轩轩前12课全栈技术学习的综合落地成果。项目集成了个人介绍、技术博客、学习记录、留言互动等功能模块，展示了完整的Web开发能力闭环。

## ✨ 核心特性

- **响应式设计**: 适配电脑、平板、手机等多终端访问
- **模块化架构**: 前后端分离，便于维护和扩展
- **安全性保障**: SQL注入防护、XSS防护、SESSION登录验证
- **用户友好**: 简洁直观的界面，流畅的交互体验
- **易于部署**: 支持本地XAMPP运行和云服务器部署

## 🛠 技术栈

### 前端技术
- HTML5 - 语义化页面结构
- CSS3 + Flex/Grid - 响应式布局和样式
- JavaScript (ES6+) - 交互逻辑和异步请求
- Font Awesome - 图标库

### 后端技术
- PHP 7.4+ - 后端业务逻辑和API接口
- MySQL 8.0+ - 数据持久化存储
- Apache/Nginx - Web服务器

### 开发工具
- XAMPP - 本地开发环境
- PhpStorm/VSCode - 代码编辑器
- Chrome DevTools - 调试工具
- Git - 版本控制

## 📁 项目结构
    xuan_personal_website/
    ├── css/ # 样式文件
    │ ├── common.css 全局通用样式
    │ ├── index.css 前台首页样式
    │ └── admin.css 后台管理样式
    ├── js/ # JavaScript文件
    │ ├── common.js 全局通用函数
    │ ├── index.js 首页交互逻辑
    │ ├── message.js 留言板交互
    │ └── admin.js 后台管理逻辑
    ├── php/ # PHP后端接口
    │ ├── db_config.php 数据库连接配置
    │ ├── login_check.php 后台登录校验
    │ ├── blog_api.php 博客相关接口
    │ ├── learning_api.php 学习记录接口
    │ └── message_api.php 留言相关接口
    ├── admin/ # 后台管理页面
    │ ├── login.html 后台登录页
    │ ├── index.html 后台首页
    │ ├── blog_manage.html 博客管理页
    │ ├── learning_manage.html 学习记录管理
    │ └── message_manage.html 留言管理页
    ├── images/ # 图片资源
    ├── uploads/ # 上传文件目录
    ├── logs/ # 日志目录
    ├── index.html 前台首页
    ├── blog_detail.html 博客详情页
    ├── message.html 留言板页面
    └── README.md 项目说明文档