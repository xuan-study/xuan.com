// js/message.js
/**
 * 轩轩个人网站 - 留言板JavaScript交互
 */

document.addEventListener('DOMContentLoaded', function() {
    // 初始化留言板
    initMessageBoard();

    // 加载留言列表
    loadMessageList();

    // 绑定事件
    bindMessageEvents();
});

// 初始化留言板
function initMessageBoard() {
    // 设置表单验证
    const messageForm = document.getElementById('messageForm');
    if (messageForm) {
        messageForm.addEventListener('submit', function(e) {
            e.preventDefault();
            submitMessage();
        });
    }
}

// 绑定事件
function bindMessageEvents() {
    // 留言字数统计
    const messageContent = document.getElementById('messageContent');
    if (messageContent) {
        const charCount = document.getElementById('charCount');

        messageContent.addEventListener('input', function() {
            const length = this.value.length;
            if (charCount) {
                charCount.textContent = length;

                if (length > 500) {
                    charCount.style.color = '#F5222D';
                } else if (length > 450) {
                    charCount.style.color = '#FAAD14';
                } else {
                    charCount.style.color = '#666';
                }
            }
        });
    }

    // 刷新留言列表按钮
    const refreshBtn = document.getElementById('refreshMessages');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', loadMessageList);
    }
}

// 提交留言
async function submitMessage() {
    const nameInput = document.getElementById('visitorName');
    const emailInput = document.getElementById('visitorEmail');
    const contentInput = document.getElementById('messageContent');

    // 获取表单数据
    const name = nameInput.value.trim();
    const email = emailInput.value.trim();
    const content = contentInput.value.trim();

    // 前端验证
    if (!name || name.length < 2) {
        Common.showTip('请输入至少2个字符的姓名', 'error');
        nameInput.focus();
        return;
    }

    if (email && !Common.validateEmail(email)) {
        Common.showTip('邮箱格式不正确', 'error');
        emailInput.focus();
        return;
    }

    if (!content || content.length < 5) {
        Common.showTip('留言内容至少5个字符', 'error');
        contentInput.focus();
        return;
    }

    if (content.length > 500) {
        Common.showTip('留言内容不能超过500字符', 'error');
        contentInput.focus();
        return;
    }

    // 禁用提交按钮，防止重复提交
    const submitBtn = document.querySelector('#messageForm button[type="submit"]');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> 提交中...';
    }

    try {
        // 构建表单数据
        const formData = new FormData();
        formData.append('action', 'submit');
        formData.append('visitorName', name);
        if (email) formData.append('visitorEmail', email);
        formData.append('content', content);

        // 发送请求
        const response = await fetch('php/message_api.php', {
            method: 'POST',
            body: new URLSearchParams({
                action: 'submit',
                visitorName: name,
                visitorEmail: email,
                content: content
            })
        });

        const data = await response.json();

        if (data.code === 0) {
            // 提交成功
            Common.showTip('留言提交成功，感谢你的反馈！', 'success');

            // 清空表单
            if (nameInput) nameInput.value = '';
            if (emailInput) emailInput.value = '';
            if (contentInput) contentInput.value = '';

            // 重置字数统计
            const charCount = document.getElementById('charCount');
            if (charCount) charCount.textContent = '0';

            // 重新加载留言列表
            setTimeout(() => {
                loadMessageList();
            }, 1000);
        } else {
            Common.showTip(data.msg || '留言提交失败', 'error');
        }
    } catch (error) {
        console.error('提交留言失败:', error);
        Common.showTip('提交失败，请检查网络连接', 'error');
    } finally {
        // 恢复提交按钮状态
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="far fa-paper-plane"></i> 提交留言';
        }
    }
}

// 加载留言列表
async function loadMessageList() {
    const messageList = document.getElementById('messageList');
    if (!messageList) return;

    // 显示加载状态
    messageList.innerHTML = `
        <div class="loading">
            <div class="spinner"></div>
            <span style="margin-left: 10px;">加载留言中...</span>
        </div>
    `;

    // 显示刷新按钮加载状态
    const refreshBtn = document.getElementById('refreshMessages');
    if (refreshBtn) {
        refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        refreshBtn.disabled = true;
    }

    try {
        const response = await fetch('php/message_api.php?action=load');
        const data = await response.json();

        if (data.code === 0) {
            if (data.data.length === 0) {
                // 没有留言
                messageList.innerHTML = `
                    <div class="no-messages">
                        <i class="far fa-comment-dots"></i>
                        <h3>还没有留言</h3>
                        <p>快来留下第一条留言吧！</p>
                    </div>
                `;
            } else {
                // 显示留言列表
                messageList.innerHTML = '';
                data.data.forEach(message => {
                    messageList.appendChild(createMessageItem(message));
                });
            }
        } else {
            messageList.innerHTML = `
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <p>加载留言失败：${data.msg}</p>
                </div>
            `;
        }
    } catch (error) {
        console.error('加载留言失败:', error);
        messageList.innerHTML = `
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i>
                <p>加载留言失败，请检查网络连接</p>
            </div>
        `;
    } finally {
        // 恢复刷新按钮状态
        if (refreshBtn) {
            refreshBtn.innerHTML = '<i class="fas fa-sync-alt"></i> 刷新留言';
            refreshBtn.disabled = false;
        }
    }
}

// 创建留言项
function createMessageItem(message) {
    const div = document.createElement('div');
    div.className = 'message-item';

    const hasReply = message.reply && message.reply.trim() !== '';

    div.innerHTML = `
        <div class="message-header">
            <div class="message-author">
                <i class="fas fa-user"></i> ${escapeHtml(message.visitor_name)}
            </div>
            <div class="message-time">
                ${Common.formatDate(message.create_time, 'YYYY-MM-DD HH:mm')}
            </div>
        </div>
        <div class="message-content">
            ${escapeHtml(message.content)}
        </div>
        ${hasReply ? `
            <div class="message-reply">
                <div class="reply-author">
                    <i class="fas fa-reply"></i> 博主回复：
                </div>
                <div class="reply-content">
                    ${escapeHtml(message.reply)}
                </div>
                <div class="reply-time">
                    ${Common.formatDate(message.reply_time, 'YYYY-MM-DD HH:mm')}
                </div>
            </div>
        ` : ''}
    `;

    return div;
}

// HTML转义
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// 留言点赞（扩展功能）
async function likeMessage(messageId) {
    try {
        const response = await fetch('php/message_api.php', {
            method: 'POST',
            body: new URLSearchParams({
                action: 'like',
                messageId: messageId
            })
        });

        const data = await response.json();

        if (data.code === 0) {
            Common.showTip('感谢你的点赞！', 'success');

            // 更新点赞数显示
            const likeCountEl = document.querySelector(`.message-item[data-id="${messageId}"] .like-count`);
            if (likeCountEl) {
                const current = parseInt(likeCountEl.textContent) || 0;
                likeCountEl.textContent = current + 1;
            }
        }
    } catch (error) {
        console.error('点赞失败:', error);
    }
}