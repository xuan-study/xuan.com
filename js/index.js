// js/index.js
/**
 * 轩轩个人网站 - 首页JavaScript交互
 */

document.addEventListener('DOMContentLoaded', function () {
    // 初始化
    initHomePage();

    // 绑定事件
    bindEvents();

    // 加载数据
    loadHomeData();
});

// 初始化首页
function initHomePage() {
    // 设置当前年份
    const currentYear = new Date().getFullYear();
    document.querySelectorAll('.current-year').forEach(el => {
        el.textContent = currentYear;
    });

    // 初始化统计卡片动画
    initStatsAnimation();
}

// 绑定事件
function bindEvents() {
    // 搜索功能
    const searchBtn = document.getElementById('searchBtn');
    const searchInput = document.getElementById('searchInput');

    if (searchBtn && searchInput) {
        searchBtn.addEventListener('click', handleSearch);
        searchInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') handleSearch();
        });
    }

    // 博客分类筛选
    const categoryLinks = document.querySelectorAll('.category-item a');
    categoryLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const category = link.dataset.category;
            filterBlogsByCategory(category);
        });
    });

    // 标签点击
    const tagLinks = document.querySelectorAll('.tag-item a');
    tagLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const tag = link.dataset.tag;
            filterBlogsByTag(tag);
        });
    });

    // 查看更多按钮
    const viewMoreBtn = document.getElementById('viewMoreBtn');
    if (viewMoreBtn) {
        viewMoreBtn.addEventListener('click', loadMoreBlogs);
    }

    // 滚动到顶部按钮
    const scrollToTopBtn = document.getElementById('scrollToTopBtn');
    if (scrollToTopBtn) {
        scrollToTopBtn.addEventListener('click', () => {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });

        // 显示/隐藏滚动到顶部按钮
        window.addEventListener('scroll', () => {
            if (window.pageYOffset > 300) {
                scrollToTopBtn.style.display = 'block';
            } else {
                scrollToTopBtn.style.display = 'none';
            }
        });
    }
}

// 处理搜索
async function handleSearch() {
    const searchInput = document.getElementById('searchInput');
    const keyword = searchInput.value.trim();

    if (!keyword) {
        Common.showTip('请输入搜索关键词', 'warning');
        return;
    }

    try {
        Common.showTip('正在搜索...', 'info');

        // 在实际项目中，这里应该调用后端搜索接口
        // 这里用模拟数据演示
        const response = await fetch(`php/blog_api.php?action=search&keyword=${encodeURIComponent(keyword)}`);
        const data = await response.json();

        if (data.code === 0) {
            displaySearchResults(data.data);
        } else {
            Common.showTip(data.msg, 'error');
        }
    } catch (error) {
        console.error('搜索失败:', error);
        Common.showTip('搜索失败，请稍后重试', 'error');
    }
}

// 显示搜索结果
function displaySearchResults(results) {
    const blogList = document.getElementById('blogList');
    if (!blogList) return;

    if (results.length === 0) {
        blogList.innerHTML = `
            <div class="no-results">
                <i class="fas fa-search"></i>
                <h3>未找到相关博客</h3>
                <p>换个关键词试试吧</p>
            </div>
        `;
        return;
    }

    let html = '';
    results.forEach(blog => {
        html += `
            <div class="blog-item">
                <div class="blog-cover">
                    ${blog.cover ? `<img src="${blog.cover}" alt="${blog.title}" class="lazy" data-src="${blog.cover}">` : '<div class="default-cover"><i class="fas fa-file-alt"></i></div>'}
                </div>
                <div class="blog-info">
                    <h3 class="blog-title">
                        <a href="blog_detail.html?id=${blog.id}">${blog.title}</a>
                    </h3>
                    <div class="blog-meta">
                        <span><i class="far fa-clock"></i> ${Common.timeAgo(blog.create_time)}</span>
                        <span><i class="far fa-folder"></i> ${blog.category}</span>
                        <span><i class="far fa-eye"></i> ${blog.view_count} 浏览</span>
                    </div>
                    <p class="blog-excerpt">${blog.excerpt || blog.content.substring(0, 100)}...</p>
                </div>
            </div>
        `;
    });

    blogList.innerHTML = html;
}

// 按分类筛选博客
async function filterBlogsByCategory(category) {
    try {
        // 更新UI
        document.querySelectorAll('.category-item a').forEach(link => {
            link.classList.remove('active');
            if (link.dataset.category === category) {
                link.classList.add('active');
            }
        });

        // 加载数据
        const response = await fetch(`php/blog_api.php?action=category&category=${encodeURIComponent(category)}`);
        const data = await response.json();

        if (data.code === 0) {
            updateBlogList(data.data);
            Common.showTip(`已筛选：${category}`, 'info');
        }
    } catch (error) {
        console.error('筛选失败:', error);
        Common.showTip('筛选失败', 'error');
    }
}

// 按标签筛选博客
function filterBlogsByTag(tag) {
    Common.showTip(`筛选标签：${tag}`, 'info');
    // 实际项目中应该调用后端接口
    // 这里只是演示
}

// 更新博客列表
function updateBlogList(blogs) {
    const blogList = document.getElementById('blogList');
    if (!blogList) return;

    let html = '';
    blogs.forEach(blog => {
        html += createBlogItemHTML(blog);
    });

    blogList.innerHTML = html;
}

// 创建博客项HTML
function createBlogItemHTML(blog) {
    return `
        <div class="blog-item">
            <div class="blog-cover">
                ${blog.cover ? `<img src="${blog.cover}" alt="${blog.title}" class="lazy" data-src="${blog.cover}">` : '<div class="default-cover"><i class="fas fa-file-alt"></i></div>'}
            </div>
            <div class="blog-info">
                <h3 class="blog-title">
                    <a href="blog_detail.html?id=${blog.id}">${blog.title}</a>
                </h3>
                <div class="blog-meta">
                    <span><i class="far fa-clock"></i> ${Common.timeAgo(blog.create_time)}</span>
                    <span><i class="far fa-folder"></i> ${blog.category}</span>
                    <span><i class="far fa-eye"></i> ${blog.view_count} 浏览</span>
                </div>
                <p class="blog-excerpt">${blog.content.replace(/<[^>]*>/g, '').substring(0, 120)}...</p>
            </div>
        </div>
    `;
}

// 加载更多博客
async function loadMoreBlogs() {
    const viewMoreBtn = document.getElementById('viewMoreBtn');
    const blogList = document.getElementById('blogList');

    if (!viewMoreBtn || !blogList) return;

    // 显示加载状态
    const originalText = viewMoreBtn.innerHTML;
    viewMoreBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> 加载中...';
    viewMoreBtn.disabled = true;

    try {
        // 获取当前博客数量
        const currentCount = document.querySelectorAll('.blog-item').length;

        // 加载更多数据
        const response = await fetch(`php/blog_api.php?action=more&offset=${currentCount}&limit=5`);
        const data = await response.json();

        if (data.code === 0 && data.data.length > 0) {
            // 添加新的博客
            data.data.forEach(blog => {
                blogList.appendChild(createBlogItemElement(blog));
            });

            // 如果没有更多数据，隐藏按钮
            if (data.data.length < 5) {
                viewMoreBtn.style.display = 'none';
            }

            Common.showTip('加载成功', 'success');
        } else {
            Common.showTip('没有更多数据了', 'info');
            viewMoreBtn.style.display = 'none';
        }
    } catch (error) {
        console.error('加载失败:', error);
        Common.showTip('加载失败', 'error');
    } finally {
        // 恢复按钮状态
        viewMoreBtn.innerHTML = originalText;
        viewMoreBtn.disabled = false;
    }
}

// 创建博客项元素
function createBlogItemElement(blog) {
    const div = document.createElement('div');
    div.className = 'blog-item';
    div.innerHTML = `
        <div class="blog-cover">
            ${blog.cover ? `<img src="${blog.cover}" alt="${blog.title}" class="lazy" data-src="${blog.cover}">` : '<div class="default-cover"><i class="fas fa-file-alt"></i></div>'}
        </div>
        <div class="blog-info">
            <h3 class="blog-title">
                <a href="blog_detail.html?id=${blog.id}">${blog.title}</a>
            </h3>
            <div class="blog-meta">
                <span><i class="far fa-clock"></i> ${Common.timeAgo(blog.create_time)}</span>
                <span><i class="far fa-folder"></i> ${blog.category}</span>
                <span><i class="far fa-eye"></i> ${blog.view_count} 浏览</span>
            </div>
            <p class="blog-excerpt">${blog.content.replace(/<[^>]*>/g, '').substring(0, 120)}...</p>
        </div>
    `;
    return div;
}

// 初始化统计动画
function initStatsAnimation() {
    const statNumbers = document.querySelectorAll('.stat-number');

    statNumbers.forEach(stat => {
        const target = parseInt(stat.textContent);
        const increment = target / 100;
        let current = 0;

        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                current = target;
                clearInterval(timer);
            }
            stat.textContent = Math.floor(current);
        }, 20);
    });
}

// 加载首页数据
async function loadHomeData() {
    try {
        // 加载博客数据
        console.log('加载博客数据');
        const blogResponse = await fetch('php/blog_api.php?action=latest&limit=5');
        const blogData = await blogResponse.json();
        console.log('博客数据:[' + blogData.data.length + ']' + blogData);

        if (blogData.code === 0) {
            updateBlogList(blogData.data);
        }

        // 加载学习记录
        const learningResponse = await fetch('php/learning_api.php?action=latest&limit=10');
        const learningData = await learningResponse.json();
        console.log('学习记录数据:[' + learningData.data.length + ']' + learningData);

        if (learningData.code === 0) {
            updateLearningTimeline(learningData.data);
        }

        // 加载统计信息
        const statsResponse = await fetch('php/blog_api.php?action=stats');
        const statsData = await statsResponse.json();

        if (statsData.code === 0) {
            updateStats(statsData.data);
        }
    } catch (error) {
        console.error('加载首页数据失败:', error);
        Common.showTip('loadHomeData,加载数据失败，请刷新重试' + error.toString(), 'error');
    }
}

// 更新学习时间线
function updateLearningTimeline(learningData) {
    const timeline = document.getElementById('learningTimeline');
    if (!timeline) return;

    let html = '';
    learningData.forEach(item => {
        html += `
            <div class="learning-item">
                <div class="learning-stage">${item.stage}</div>
                <div class="learning-course">${item.course_name}</div>
                <div class="learning-content">${item.learn_content}</div>
                <div class="learning-time">
                    <i class="far fa-calendar"></i> ${Common.formatDate(item.learn_time, 'YYYY-MM-DD')}
                    <span class="status-badge ${getStatusClass(item.status)}">${item.status}</span>
                </div>
            </div>
        `;
    });

    timeline.innerHTML = html;
}

// 获取状态类名
function getStatusClass(status) {
    switch (status) {
        case '已完成':
            return 'status-completed';
        case '进行中':
            return 'status-in-progress';
        case '未开始':
            return 'status-not-started';
        default:
            return '';
    }
}

// 更新统计信息
function updateStats(stats) {
    // 更新统计数字
    if (stats.blogCount) {
        const blogStat = document.getElementById('blogStat');
        if (blogStat) blogStat.textContent = stats.blogCount;
    }

    if (stats.learningCount) {
        const learningStat = document.getElementById('learningStat');
        if (learningStat) learningStat.textContent = stats.learningCount;
    }

    if (stats.messageCount) {
        const messageStat = document.getElementById('messageStat');
        if (messageStat) messageStat.textContent = stats.messageCount;
    }
}