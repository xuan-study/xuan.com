// js/admin.js
/**
 * 轩轩个人网站 - 后台管理JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // 检查登录状态
    checkLoginStatus();

    // 初始化后台
    initAdmin();

    // 绑定后台事件
    bindAdminEvents();

    // 加载后台数据
    loadAdminData();
});

// 检查登录状态
function checkLoginStatus() {
    // 如果是登录页面，不检查
    if (window.location.pathname.includes('login.html')) {
        return;
    }

    // 检查sessionStorage中的登录状态
    const isLoggedIn = sessionStorage.getItem('admin_logged_in');
    const adminInfo = sessionStorage.getItem('admin_info');

    if (!isLoggedIn || !adminInfo) {
        // 跳转到登录页面
        window.location.href = 'login.html';
        return;
    }

    // 显示管理员信息
    try {
        const adminData = JSON.parse(adminInfo);
        updateAdminInfo(adminData);
    } catch (e) {
        console.error('解析管理员信息失败:', e);
    }
}

// 更新管理员信息显示
function updateAdminInfo(adminData) {
    const adminNameEl = document.getElementById('adminName');
    const adminAvatarEl = document.getElementById('adminAvatar');

    if (adminNameEl && adminData.nickname) {
        adminNameEl.textContent = adminData.nickname;
    }

    if (adminAvatarEl && adminData.avatar) {
        adminAvatarEl.src = adminData.avatar;
    } else if (adminAvatarEl && adminData.nickname) {
        // 生成默认头像
        const firstChar = adminData.nickname.charAt(0).toUpperCase();
        adminAvatarEl.textContent = firstChar;
    }
}

// 初始化后台
function initAdmin() {
    // 侧边栏折叠/展开
    const toggleBtn = document.getElementById('toggleSidebar');
    const sidebar = document.getElementById('sidebar');

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');

            // 保存折叠状态
            const isCollapsed = sidebar.classList.contains('collapsed');
            localStorage.setItem('sidebar_collapsed', isCollapsed);

            // 更新按钮图标
            const icon = this.querySelector('i');
            if (icon) {
                icon.className = isCollapsed ? 'fas fa-bars' : 'fas fa-times';
            }
        });

        // 恢复折叠状态
        const savedState = localStorage.getItem('sidebar_collapsed');
        if (savedState === 'true') {
            sidebar.classList.add('collapsed');
            const icon = toggleBtn.querySelector('i');
            if (icon) {
                icon.className = 'fas fa-bars';
            }
        }
    }

    // 设置菜单项高亮
    setActiveMenu();

    // 初始化日期选择器
    initDatePickers();

    // 初始化富文本编辑器
    initRichTextEditor();
}

// 设置活动菜单
function setActiveMenu() {
    const currentPage = window.location.pathname.split('/').pop();
    const menuLinks = document.querySelectorAll('.menu-link');

    menuLinks.forEach(link => {
        const href = link.getAttribute('href');
        if (href === currentPage ||
            (currentPage === '' && href === 'index.html')) {
            link.classList.add('active');
        } else {
            link.classList.remove('active');
        }
    });
}

// 绑定后台事件
function bindAdminEvents() {
    // 登出按钮
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function(e) {
            e.preventDefault();
            logout();
        });
    }

    // 数据表格操作
    bindTableActions();

    // 表单提交
    bindFormSubmits();

    // 文件上传
    bindFileUploads();
}

// 加载后台数据
async function loadAdminData() {
    // 如果是仪表盘页面，加载统计数据
    if (document.getElementById('dashboardStats')) {
        await loadDashboardStats();
    }

    // 根据当前页面加载相应数据
    const currentPage = window.location.pathname.split('/').pop();

    switch(currentPage) {
        case 'blog_manage.html':
            await loadBlogList();
            break;
        case 'learning_manage.html':
            await loadLearningList();
            break;
        case 'message_manage.html':
            await loadMessageListForAdmin();
            break;
    }
}

// 加载仪表盘统计数据
async function loadDashboardStats() {
    try {
        const response = await fetch('php/blog_api.php?action=admin_stats');
        const data = await response.json();

        if (data.code === 0) {
            updateDashboardStats(data.data);
        }
    } catch (error) {
        console.error('加载统计数据失败:', error);
        Common.showTip('加载统计数据失败', 'error');
    }
}

// 更新仪表盘统计
function updateDashboardStats(stats) {
    // 博客统计
    const blogCountEl = document.getElementById('blogCount');
    if (blogCountEl && stats.blogCount) {
        blogCountEl.textContent = stats.blogCount;
    }

    const todayBlogsEl = document.getElementById('todayBlogs');
    if (todayBlogsEl && stats.todayBlogs) {
        todayBlogsEl.textContent = stats.todayBlogs;
    }

    // 学习记录统计
    const learningCountEl = document.getElementById('learningCount');
    if (learningCountEl && stats.learningCount) {
        learningCountEl.textContent = stats.learningCount;
    }

    // 留言统计
    const messageCountEl = document.getElementById('messageCount');
    if (messageCountEl && stats.messageCount) {
        messageCountEl.textContent = stats.messageCount;
    }

    const unreadMessagesEl = document.getElementById('unreadMessages');
    if (unreadMessagesEl && stats.unreadMessages) {
        unreadMessagesEl.textContent = stats.unreadMessages;
        if (stats.unreadMessages > 0) {
            unreadMessagesEl.parentElement.classList.add('has-unread');
        }
    }
}

// 登出功能
async function logout() {
    try {
        const response = await fetch('php/login_check.php?action=logout');
        const data = await response.json();

        if (data.code === 0) {
            // 清除sessionStorage
            sessionStorage.removeItem('admin_logged_in');
            sessionStorage.removeItem('admin_info');

            // 跳转到登录页面
            window.location.href = 'login.html';
        }
    } catch (error) {
        console.error('登出失败:', error);
        Common.showTip('登出失败', 'error');
    }
}

// 绑定表格操作
function bindTableActions() {
    // 删除确认
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('delete-btn') ||
            e.target.closest('.delete-btn')) {
            e.preventDefault();

            const id = e.target.dataset.id || e.target.closest('.delete-btn').dataset.id;
            const type = e.target.dataset.type || e.target.closest('.delete-btn').dataset.type;

            if (id && type) {
                showDeleteConfirm(id, type);
            }
        }
    });

    // 发布/取消发布
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('publish-btn') ||
            e.target.closest('.publish-btn')) {
            e.preventDefault();

            const btn = e.target.classList.contains('publish-btn') ? e.target : e.target.closest('.publish-btn');
            const id = btn.dataset.id;
            const action = btn.dataset.action;

            if (id && action) {
                togglePublishStatus(id, action);
            }
        }
    });
}

// 显示删除确认对话框
function showDeleteConfirm(id, type) {
    const typeNames = {
        'blog': '博客',
        'learning': '学习记录',
        'message': '留言'
    };

    const typeName = typeNames[type] || '项目';

    if (confirm(`确定要删除这条${typeName}吗？此操作不可撤销。`)) {
        deleteItem(id, type);
    }
}

// 删除项目
async function deleteItem(id, type) {
    try {
        const response = await fetch(`php/${type}_api.php`, {
            method: 'POST',
            body: new URLSearchParams({
                action: 'delete',
                id: id
            })
        });

        const data = await response.json();

        if (data.code === 0) {
            Common.showTip('删除成功', 'success');

            // 从DOM中移除项目
            const itemElement = document.querySelector(`[data-id="${id}"]`);
            if (itemElement) {
                itemElement.remove();
            }

            // 如果表格为空，显示提示
            const tableBody = document.querySelector('.data-table tbody');
            if (tableBody && tableBody.children.length === 0) {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="10" style="text-align: center; padding: 40px;">
                            <i class="far fa-folder-open"></i>
                            <p style="margin-top: 10px; color: #666;">暂无数据</p>
                        </td>
                    </tr>
                `;
            }
        } else {
            Common.showTip(data.msg || '删除失败', 'error');
        }
    } catch (error) {
        console.error('删除失败:', error);
        Common.showTip('删除失败', 'error');
    }
}

// 切换发布状态
async function togglePublishStatus(id, action) {
    try {
        const response = await fetch('php/blog_api.php', {
            method: 'POST',
            body: new URLSearchParams({
                action: 'toggle_publish',
                id: id,
                publish_action: action
            })
        });

        const data = await response.json();

        if (data.code === 0) {
            Common.showTip('操作成功', 'success');

            // 更新按钮状态
            const btn = document.querySelector(`.publish-btn[data-id="${id}"]`);
            if (btn) {
                const newAction = action === 'publish' ? 'unpublish' : 'publish';
                const newText = action === 'publish' ? '取消发布' : '发布';
                const newClass = action === 'publish' ? 'secondary-btn' : 'publish-btn';

                btn.dataset.action = newAction;
                btn.textContent = newText;
                btn.className = `action-btn ${newClass}`;

                // 更新状态显示
                const statusCell = btn.closest('tr').querySelector('.status-cell');
                if (statusCell) {
                    statusCell.textContent = action === 'publish' ? '已发布' : '草稿';
                    statusCell.className = `status-cell status-${action === 'publish' ? 'published' : 'draft'}`;
                }
            }
        } else {
            Common.showTip(data.msg || '操作失败', 'error');
        }
    } catch (error) {
        console.error('操作失败:', error);
        Common.showTip('操作失败', 'error');
    }
}

// 绑定表单提交
function bindFormSubmits() {
    const forms = document.querySelectorAll('.admin-form');

    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            submitAdminForm(this);
        });
    });
}

// 提交管理表单
async function submitAdminForm(form) {
    if (!Common.validateForm(form)) {
        return;
    }

    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn ? submitBtn.innerHTML : '';

    // 显示加载状态
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> 提交中...';
    }

    try {
        const formData = new FormData(form);
        const action = form.dataset.action || 'add';
        const type = form.dataset.type || 'blog';

        formData.append('action', action);

        const response = await fetch(`php/${type}_api.php`, {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.code === 0) {
            Common.showTip(data.msg || '操作成功', 'success');

            // 如果是添加操作，重置表单
            if (action === 'add') {
                form.reset();
                if (window.editor) {
                    window.editor.setContent('');
                }
            }

            // 延迟后刷新列表
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            Common.showTip(data.msg || '操作失败', 'error');
        }
    } catch (error) {
        console.error('表单提交失败:', error);
        Common.showTip('提交失败，请检查网络连接', 'error');
    } finally {
        // 恢复按钮状态
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    }
}

// 绑定文件上传
function bindFileUploads() {
    const fileInputs = document.querySelectorAll('input[type="file"]');

    fileInputs.forEach(input => {
        input.addEventListener('change', function(e) {
            const file = this.files[0];
            if (!file) return;

            // 预览图片
            if (file.type.startsWith('image/')) {
                previewImage(file, this);
            }

            // 验证文件大小
            const maxSize = 2 * 1024 * 1024; // 2MB
            if (file.size > maxSize) {
                Common.showTip('文件大小不能超过2MB', 'error');
                this.value = '';
                return;
            }
        });
    });
}

// 预览图片
function previewImage(file, input) {
    const reader = new FileReader();

    reader.onload = function(e) {
        const previewId = input.dataset.preview;
        let previewEl;

        if (previewId) {
            previewEl = document.getElementById(previewId);
        } else {
            // 如果没有指定预览元素，创建一个
            previewEl = document.createElement('div');
            previewEl.className = 'upload-preview';
            input.parentNode.appendChild(previewEl);
        }

        previewEl.innerHTML = `
            <img src="${e.target.result}" alt="预览">
            <p>${file.name} (${(file.size / 1024).toFixed(1)}KB)</p>
        `;
    };

    reader.readAsDataURL(file);
}

// 初始化日期选择器
function initDatePickers() {
    const dateInputs = document.querySelectorAll('input[type="date"]');

    dateInputs.forEach(input => {
        if (!input.value) {
            input.value = new Date().toISOString().split('T')[0];
        }
    });
}

// 初始化富文本编辑器
function initRichTextEditor() {
    const editorEl = document.getElementById('editorContent');
    if (!editorEl) return;

    // 简单的富文本编辑器实现
    editorEl.setAttribute('contenteditable', 'true');

    // 工具栏
    const toolbar = document.createElement('div');
    toolbar.className = 'editor-toolbar';

    const buttons = [
        { icon: 'bold', cmd: 'bold', title: '加粗' },
        { icon: 'italic', cmd: 'italic', title: '斜体' },
        { icon: 'underline', cmd: 'underline', title: '下划线' },
        { separator: true },
        { icon: 'list-ul', cmd: 'insertUnorderedList', title: '无序列表' },
        { icon: 'list-ol', cmd: 'insertOrderedList', title: '有序列表' },
        { separator: true },
        { icon: 'link', cmd: 'createLink', title: '链接', prompt: '请输入链接地址:' },
        { icon: 'image', cmd: 'insertImage', title: '图片', prompt: '请输入图片地址:' },
        { separator: true },
        { icon: 'undo', cmd: 'undo', title: '撤销' },
        { icon: 'redo', cmd: 'redo', title: '重做' }
    ];

    buttons.forEach(btn => {
        if (btn.separator) {
            const separator = document.createElement('span');
            separator.style.cssText = 'width: 1px; background: #ddd; margin: 0 10px;';
            toolbar.appendChild(separator);
        } else {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'editor-btn';
            button.innerHTML = `<i class="fas fa-${btn.icon}"></i>`;
            button.title = btn.title;

            button.addEventListener('click', function() {
                if (btn.prompt) {
                    const url = prompt(btn.prompt);
                    if (url) {
                        document.execCommand(btn.cmd, false, url);
                    }
                } else {
                    document.execCommand(btn.cmd, false, null);
                }
                editorEl.focus();
            });

            toolbar.appendChild(button);
        }
    });

    editorEl.parentNode.insertBefore(toolbar, editorEl);

    // 保存编辑器实例
    window.editor = {
        getContent: () => editorEl.innerHTML,
        setContent: (content) => { editorEl.innerHTML = content; }
    };
}

// 加载博客列表（后台）
async function loadBlogList() {
    try {
        const response = await fetch('php/blog_api.php?action=admin_list');
        const data = await response.json();

        if (data.code === 0) {
            renderBlogTable(data.data);
        }
    } catch (error) {
        console.error('加载博客列表失败:', error);
        Common.showTip('加载博客列表失败', 'error');
    }
}

// 渲染博客表格
function renderBlogTable(blogs) {
    const tbody = document.querySelector('.data-table tbody');
    if (!tbody) return;

    if (blogs.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="10" style="text-align: center; padding: 40px;">
                    <i class="far fa-folder-open"></i>
                    <p style="margin-top: 10px; color: #666;">暂无博客</p>
                </td>
            </tr>
        `;
        return;
    }

    let html = '';
    blogs.forEach(blog => {
        html += `
            <tr data-id="${blog.id}">
                <td>${blog.id}</td>
                <td><a href="../blog_detail.html?id=${blog.id}" target="_blank">${escapeHtml(blog.title)}</a></td>
                <td>${escapeHtml(blog.category)}</td>
                <td class="status-cell status-${blog.is_publish ? 'published' : 'draft'}">
                    ${blog.is_publish ? '已发布' : '草稿'}
                </td>
                <td>${blog.view_count}</td>
                <td>${Common.formatDate(blog.create_time, 'YYYY-MM-DD')}</td>
                <td class="actions">
                    <a href="blog_edit.html?id=${blog.id}" class="action-btn edit-btn">
                        <i class="fas fa-edit"></i> 编辑
                    </a>
                    <button class="action-btn ${blog.is_publish ? 'secondary-btn' : 'publish-btn'}" 
                            data-id="${blog.id}" 
                            data-action="${blog.is_publish ? 'unpublish' : 'publish'}">
                        ${blog.is_publish ? '取消发布' : '发布'}
                    </button>
                    <button class="action-btn delete-btn" data-id="${blog.id}" data-type="blog">
                        <i class="fas fa-trash"></i> 删除
                    </button>
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
}