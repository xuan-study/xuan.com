// js/common.js
/**
 * 轩轩个人网站 - 全局通用JavaScript函数
 */

// 显示提示消息
function showTip(text, type = 'info', duration = 3000) {
    // 创建或获取提示框
    let tipBox = document.getElementById('tipBox');
    if (!tipBox) {
        tipBox = document.createElement('div');
        tipBox.id = 'tipBox';
        tipBox.style.cssText = `
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            max-width: 500px;
            padding: 16px 20px;
            border-radius: 6px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            font-weight: 500;
            transform: translateX(120%);
            transition: transform 0.3s ease;
        `;
        document.body.appendChild(tipBox);
    }

    // 设置内容和样式
    tipBox.textContent = text;

    const colors = {
        success: '#52C41A',
        error: '#F5222D',
        warning: '#FAAD14',
        info: '#165DFF'
    };

    const bgColors = {
        success: 'rgba(82, 196, 26, 0.1)',
        error: 'rgba(245, 34, 45, 0.1)',
        warning: 'rgba(250, 173, 20, 0.1)',
        info: 'rgba(22, 93, 255, 0.1)'
    };

    tipBox.style.backgroundColor = bgColors[type] || bgColors.info;
    tipBox.style.color = colors[type] || colors.info;
    tipBox.style.borderLeft = `4px solid ${colors[type] || colors.info}`;

    // 显示提示
    setTimeout(() => {
        tipBox.style.transform = 'translateX(0)';
    }, 10);

    // 自动隐藏
    setTimeout(() => {
        tipBox.style.transform = 'translateX(120%)';
        setTimeout(() => {
            tipBox.style.display = 'none';
        }, 300);
    }, duration);
}

// 验证邮箱格式
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// 验证手机号格式
function validatePhone(phone) {
    const re = /^1[3-9]\d{9}$/;
    return re.test(phone);
}

// 防抖函数
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// 节流函数
function throttle(func, limit) {
    let inThrottle;
    return function(...args) {
        if (!inThrottle) {
            func.apply(this, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

// 格式化日期
function formatDate(date, format = 'YYYY-MM-DD HH:mm:ss') {
    const d = new Date(date);
    const year = d.getFullYear();
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    const hours = String(d.getHours()).padStart(2, '0');
    const minutes = String(d.getMinutes()).padStart(2, '0');
    const seconds = String(d.getSeconds()).padStart(2, '0');

    return format
        .replace('YYYY', year)
        .replace('MM', month)
        .replace('DD', day)
        .replace('HH', hours)
        .replace('mm', minutes)
        .replace('ss', seconds);
}

// 计算相对时间
function timeAgo(date) {
    const now = new Date();
    const diff = now - new Date(date);

    const minute = 60 * 1000;
    const hour = minute * 60;
    const day = hour * 24;
    const week = day * 7;
    const month = day * 30;
    const year = day * 365;

    if (diff < minute) {
        return '刚刚';
    } else if (diff < hour) {
        return `${Math.floor(diff / minute)}分钟前`;
    } else if (diff < day) {
        return `${Math.floor(diff / hour)}小时前`;
    } else if (diff < week) {
        return `${Math.floor(diff / day)}天前`;
    } else if (diff < month) {
        return `${Math.floor(diff / week)}周前`;
    } else if (diff < year) {
        return `${Math.floor(diff / month)}个月前`;
    } else {
        return `${Math.floor(diff / year)}年前`;
    }
}

// 设置导航栏高亮
function setActiveNav() {
    const currentPage = window.location.pathname.split('/').pop();
    const navLinks = document.querySelectorAll('.nav-links a');

    navLinks.forEach(link => {
        const linkPage = link.getAttribute('href').split('/').pop();
        if (currentPage === linkPage ||
            (currentPage === '' && linkPage === 'index.html')) {
            link.classList.add('active');
        } else {
            link.classList.remove('active');
        }
    });
}

// 加载数据（带缓存）
async function loadData(url, cacheKey, cacheTime = 30 * 60 * 1000) {
    // 检查缓存
    const cachedData = localStorage.getItem(cacheKey);
    if (cachedData) {
        const { data, timestamp } = JSON.parse(cachedData);
        if (Date.now() - timestamp < cacheTime) {
            return data;
        }
    }

    try {
        const response = await fetch(url);
        if (!response.ok) throw new Error('网络响应错误');

        const data = await response.json();

        // 缓存数据
        localStorage.setItem(cacheKey, JSON.stringify({
            data: data,
            timestamp: Date.now()
        }));

        return data;
    } catch (error) {
        console.error('loadData,加载数据失败:', error);
        throw error;
    }
}

// 验证表单
function validateForm(form) {
    const inputs = form.querySelectorAll('[required]');
    let isValid = true;
    let firstInvalidInput = null;

    inputs.forEach(input => {
        input.classList.remove('error');

        if (input.type === 'email' && !validateEmail(input.value)) {
            isValid = false;
            input.classList.add('error');
            if (!firstInvalidInput) firstInvalidInput = input;
        } else if (input.value.trim() === '') {
            isValid = false;
            input.classList.add('error');
            if (!firstInvalidInput) firstInvalidInput = input;
        }
    });

    if (!isValid && firstInvalidInput) {
        firstInvalidInput.focus();
        showTip('请填写完整且正确的表单信息', 'error');
    }

    return isValid;
}

// 页面初始化
document.addEventListener('DOMContentLoaded', function() {
    // 设置导航栏高亮
    setActiveNav();

    // 给所有链接添加平滑滚动（非外部链接）
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href === '#') return;

            e.preventDefault();
            const targetElement = document.querySelector(href);
            if (targetElement) {
                window.scrollTo({
                    top: targetElement.offsetTop - 80,
                    behavior: 'smooth'
                });
            }
        });
    });

    // 图片懒加载
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.classList.remove('lazy');
                    imageObserver.unobserve(img);
                }
            });
        });

        document.querySelectorAll('img.lazy').forEach(img => {
            imageObserver.observe(img);
        });
    }
});

// 导出函数供其他文件使用
window.Common = {
    showTip,
    validateEmail,
    validatePhone,
    debounce,
    throttle,
    formatDate,
    timeAgo,
    setActiveNav,
    loadData,
    validateForm
};