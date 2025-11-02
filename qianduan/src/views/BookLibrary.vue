<template>
  <div class="book-library-page">
    <!-- 顶部导航栏 -->
    <header class="header">
      <div class="container">
        <div class="logo">
          <h1>番茄读书</h1>
        </div>
        <nav class="nav">
          <ul>
            <li><span @click="goToHome">首页</span></li>
            <li><span @click="goToBookshelf">书架</span></li>
            <li><span @click="goToRank">排行</span></li>
            <li><span class="active">书库</span></li>
          </ul>
        </nav>
        <div class="search-box">
          <input 
            type="text" 
            placeholder="搜索小说" 
            v-model="searchQuery"
            @keyup.enter="performSearch"
          >
          <button @click="performSearch">搜索</button>
        </div>
        <div class="user-actions" v-if="!isLoggedIn">
          <router-link to="/login" class="login-btn">登录</router-link>
          <router-link to="/login" class="register-btn">注册</router-link>
        </div>
        <div class="user-actions" v-else>
          <span class="welcome">欢迎, {{ user.name }}!</span>
          <button class="logout-btn" @click="logout">退出登录</button>
        </div>
      </div>
    </header>

    <!-- 书库内容区域 -->
    <section class="book-library">
      <div class="container">
        <div class="section-header">
          <h2>全部书籍</h2>
          <div class="header-actions">
            <span class="book-count">共 {{ books.length }} 本</span>
          </div>
        </div>
        
        <div class="filter-bar">
          <div class="filter-group">
            <label>分类:</label>
            <select v-model="selectedCategory" @change="filterAndSortBooks">
              <option value="">全部分类</option>
              <option v-for="category in categories" :key="category" :value="category">
                {{ category }}
              </option>
            </select>
          </div>
          
          <div class="filter-group">
            <label>排序:</label>
            <select v-model="sortOption" @change="filterAndSortBooks">
              <option value="created_at_desc">最新入库</option>
              <option value="created_at_asc">最早入库</option>
              <option value="price_desc">价格从高到低</option>
              <option value="price_asc">价格从低到高</option>
            </select>
          </div>
        </div>
        
        <div class="books-container" v-if="books.length > 0">
          <div class="book-card" v-for="book in books" :key="book.id" @click="goToBookDetail(book.id)">
            <div class="book-cover">
              <img :src="book.image || defaultCover" :alt="book.title" @error="handleImageError">
            </div>
            <div class="book-info">
              <h3 class="book-title">{{ book.title }}</h3>
              <p class="book-author">{{ book.author || '未知作者' }}</p>
              <p class="book-description">{{ book.description || '暂无简介' }}</p>
              <p class="book-meta">
                <span class="category">{{ book.category || '未知分类' }}</span>
                <span class="price">¥{{ Math.floor(book.price || 0) }}</span>
              </p>
            </div>
          </div>
        </div>
        
        <div class="no-books" v-else-if="!loading">
          <p>暂无书籍</p>
        </div>
        
        <div class="loading" v-else>
          <p>加载中...</p>
        </div>
      </div>
    </section>

    <!-- 底部 -->
    <footer class="footer">
      <div class="container">
        <div class="footer-content">
          <div class="footer-section">
            <h3>关于我们</h3>
            <ul>
              <li><span>关于我们</span></li>
              <li><span>联系我们</span></li>
              <li><span>加入我们</span></li>
            </ul>
          </div>
          <div class="footer-section">
            <h3>服务支持</h3>
            <ul>
              <li><span>帮助中心</span></li>
              <li><span>反馈建议</span></li>
              <li><span>网站地图</span></li>
            </ul>
          </div>
          <div class="footer-section">
            <h3>下载APP</h3>
            <div class="qr-code">
              <div class="qr-placeholder"></div>
              <p>扫码下载番茄小说APP</p>
            </div>
          </div>
        </div>
        <div class="copyright">
          <p>© 2025 番茄小说网 版权所有</p>
        </div>
      </div>
    </footer>
  </div>
</template>

<script>
export default {
  name: 'BookLibrary',
  data() {
    return {
      books: [],
      allBooks: [],
      categories: [], // 分类数组
      searchQuery: '',
      selectedCategory: '',
      sortOption: 'created_at_desc', // 排序选项
      isLoggedIn: false,
      user: null,
      defaultCover: new URL('@/assets/default-cover.jpg', import.meta.url).href,
      loading: false // 加载状态
    }
  },
  methods: {
    async fetchBooks() {
      this.loading = true;
      try {
        // 获取书籍列表
        const booksResponse = await fetch('/api/fanqie/list');
        const booksResult = await booksResponse.json();
        
        if (booksResult.success && booksResult.data) {
          this.allBooks = booksResult.data;
          this.books = [...this.allBooks];
        }
        
        // 尝试获取分类列表（如果后端提供了专门的接口）
        try {
          const categoriesResponse = await fetch('/api/fanqie/categories');
          if (categoriesResponse.ok) {
            const categoriesResult = await categoriesResponse.json();
            if (categoriesResult.success && categoriesResult.data) {
              this.categories = categoriesResult.data;
            } else {
              // 如果分类接口没有数据，则从书籍中提取分类
              this.extractCategories();
            }
          } else {
            // 如果分类接口不存在，则从书籍中提取分类
            this.extractCategories();
          }
        } catch (error) {
          // 如果分类接口调用失败，则从书籍中提取分类
          this.extractCategories();
        }
      } catch (error) {
        console.error('获取数据失败:', error);
        // 出错时从书籍中提取分类
        this.extractCategories();
      } finally {
        this.loading = false;
      }
    },
    // 提取所有书籍的分类（备用方案）
    extractCategories() {
      const categorySet = new Set();
      this.allBooks.forEach(book => {
        if (book.category) {
          categorySet.add(book.category);
        }
      });
      this.categories = Array.from(categorySet).sort();
    },
    // 统一处理筛选和排序
    filterAndSortBooks() {
      let filtered = [...this.allBooks];
      
      // 根据分类筛选
      if (this.selectedCategory) {
        filtered = filtered.filter(book => 
          book.category === this.selectedCategory
        );
      }
      
      // 根据排序方式排序
      switch (this.sortOption) {
        case 'created_at_desc':
          filtered.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
          break;
        case 'created_at_asc':
          filtered.sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
          break;
        case 'price_desc':
          filtered.sort((a, b) => (b.price || 0) - (a.price || 0));
          break;
        case 'price_asc':
          filtered.sort((a, b) => (a.price || 0) - (b.price || 0));
          break;
        default:
          // 默认按最新入库排序
          filtered.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
      }
      
      this.books = filtered;
    },
    async performSearch() {
      if (!this.searchQuery.trim()) {
        alert('请输入搜索关键词');
        return;
      }
      
      // 跳转到搜索结果页面
      this.$router.push({
        path: '/search',
        query: { q: this.searchQuery }
      });
    },
    logout() {
      // 清除本地存储的用户信息
      localStorage.removeItem('user');
      localStorage.removeItem('token');
      delete window.Authorization;
      
      // 更新登录状态
      this.isLoggedIn = false;
      this.user = null;
      
      // 跳转到登录页面
      this.$router.push('/login');
    },
    handleImageError(event) {
      // 当图片加载失败时，使用默认封面
      event.target.src = this.defaultCover;
    },
    goToBookDetail(bookId) {
      // 跳转到书籍详情页面
      this.$router.push(`/book/${bookId}`);
    },
    goToHome() {
      // 跳转到首页
      this.$router.push('/');
    },
    goToBookshelf() {
      // 跳转到书架页面
      this.$router.push('/bookshelf');
    },
    goToRank() {
      // 跳转到排行页面
      this.$router.push('/rank');
    }
  },
  mounted() {
    // 检查用户是否已登录
    const userString = localStorage.getItem('user');
    const token = localStorage.getItem('token');
    
    if (userString && token) {
      try {
        this.user = JSON.parse(userString);
        this.isLoggedIn = true;
        window.Authorization = `Bearer ${token}`;
      } catch (e) {
        console.error('解析用户信息失败:', e);
        // 如果解析失败，清除本地存储
        localStorage.removeItem('user');
        localStorage.removeItem('token');
      }
    }
    
    // 获取书籍数据
    this.fetchBooks();
  }
}
</script>

<style scoped>
.book-library-page {
  font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
  background-color: #f5f5f5;
  color: #333;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 20px;
}

/* 顶部导航栏样式 */
.header {
  background-color: #fff;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
  position: sticky;
  top: 0;
  z-index: 100;
}

.header .container {
  display: flex;
  align-items: center;
  justify-content: space-between;
  height: 60px;
}

.logo h1 {
  color: #ff6633;
  margin: 0;
  font-size: 24px;
}

.nav ul {
  display: flex;
  list-style: none;
}

.nav li {
  margin: 0 15px;
}

.nav a,
.nav span {
  color: #666;
  font-size: 16px;
  transition: color 0.3s;
  cursor: pointer;
  text-decoration: none;
  outline: none;
  border: none;
}

.nav a:hover,
.nav a:focus,
.nav a:active,
.nav a.active,
.nav span:hover,
.nav span:focus,
.nav span:active,
.nav span.active {
  color: #ff6633;
  outline: none;
  border: none;
}

.search-box {
  display: flex;
}

.search-box input {
  padding: 8px 12px;
  border: 1px solid #ddd;
  border-radius: 4px 0 0 4px;
  width: 200px;
}

.search-box button {
  background-color: #ff6633;
  color: white;
  border: none;
  border-radius: 0 4px 4px 0;
  padding: 8px 15px;
  cursor: pointer;
}

.user-actions a {
  text-decoration: none;
  display: inline-block;
  margin-left: 10px;
  padding: 6px 12px;
  border-radius: 4px;
  cursor: pointer;
  font-size: 14px;
  text-align: center;
  transition: all 0.3s;
}

.login-btn {
  background-color: transparent;
  color: #ff6633;
  border: 1px solid #ff6633;
}

.login-btn:hover {
  background-color: #ff6633;
  color: white;
}

.register-btn {
  background-color: #ff6633;
  color: white;
  border: 1px solid #ff6633;
}

.register-btn:hover {
  background-color: #e55a2b;
  border-color: #e55a2b;
}

.welcome {
  color: #333;
  margin-right: 15px;
  font-size: 14px;
}

.logout-btn {
  background-color: #ff6633;
  color: white;
  border: 1px solid #ff6633;
  padding: 6px 12px;
  border-radius: 4px;
  cursor: pointer;
  font-size: 14px;
  transition: all 0.3s;
}

.logout-btn:hover {
  background-color: #e55a2b;
  border-color: #e55a2b;
}

/* 书库样式 */
.book-library {
  flex: 1;
  padding: 40px 0;
  background-color: #fff;
  box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 30px;
  flex-wrap: wrap;
}

.section-header h2 {
  font-size: 28px;
  color: #333;
  margin: 0;
  position: relative;
  padding-left: 15px;
}

.section-header h2::before {
  content: '';
  position: absolute;
  left: 0;
  top: 50%;
  transform: translateY(-50%);
  width: 5px;
  height: 25px;
  background: linear-gradient(to bottom, #ff6633, #ff9966);
  border-radius: 2px;
}

.book-count {
  color: #666;
  font-size: 14px;
}

.filter-bar {
  display: flex;
  justify-content: space-between;
  margin-bottom: 30px;
  flex-wrap: wrap;
  gap: 15px;
}

.filter-group {
  display: flex;
  align-items: center;
  gap: 10px;
}

.filter-group label {
  font-weight: bold;
  color: #333;
}

.filter-group select {
  padding: 8px 12px;
  border: 1px solid #ddd;
  border-radius: 4px;
  background-color: white;
  cursor: pointer;
}

.books-container {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
  gap: 20px;
}

.book-card {
  display: flex;
  padding: 15px;
  border-radius: 8px;
  transition: all 0.3s;
  border: 1px solid #eee;
  cursor: pointer;
}

.book-card:hover {
  box-shadow: 0 5px 15px rgba(0,0,0,0.1);
  transform: translateY(-3px);
}

.book-cover {
  width: 80px;
  height: 110px;
  border-radius: 4px;
  overflow: hidden;
  flex-shrink: 0;
  margin-right: 15px;
  box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.book-cover img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.book-info {
  flex: 1;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.book-title {
  font-size: 16px;
  font-weight: bold;
  margin: 0 0 5px 0;
  color: #333;
  line-height: 1.3;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.book-author {
  font-size: 13px;
  color: #999;
  margin: 0 0 10px 0;
}

.book-description {
  font-size: 13px;
  color: #666;
  margin: 0 0 10px 0;
  line-height: 1.4;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.book-meta {
  display: flex;
  justify-content: space-between;
  margin: 0;
}

.category {
  font-size: 12px;
  color: #ff6633;
  background-color: rgba(255, 102, 51, 0.1);
  padding: 2px 6px;
  border-radius: 3px;
}

.price {
  font-size: 14px;
  font-weight: bold;
  color: #ff6633;
}

.no-books,
.loading {
  text-align: center;
  padding: 60px 20px;
  color: #999;
}

.no-books p,
.loading p {
  font-size: 18px;
  margin: 0;
}

/* 底部样式 */
.footer {
  background-color: #333;
  color: white;
  margin-top: 40px;
}

.footer-content {
  display: flex;
  justify-content: space-between;
  padding: 40px 0 20px 0;
}

.footer-section {
  flex: 1;
  margin: 0 15px;
}

.footer-section h3 {
  margin: 0 0 15px 0;
  color: #ff6633;
  font-size: 18px;
  position: relative;
  padding-bottom: 10px;
}

.footer-section h3::after {
  content: '';
  position: absolute;
  bottom: 0;
  left: 0;
  width: 30px;
  height: 2px;
  background-color: #ff6633;
}

.footer-section ul {
  list-style: none;
  padding: 0;
}

.footer-section li {
  margin: 10px 0;
}

.footer-section span {
  color: #ccc;
  transition: color 0.3s;
  cursor: pointer;
  font-size: 14px;
}

.footer-section span:hover {
  color: #ff6633;
}

.qr-code {
  text-align: center;
  padding: 10px;
}

.qr-placeholder {
  width: 120px;
  height: 120px;
  background: linear-gradient(45deg, #ff9966, #ff6633);
  border-radius: 8px;
  margin: 0 auto;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-weight: bold;
  box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

.qr-placeholder::before {
  content: "二维码";
}

.qr-code p {
  margin: 10px 0 0 0;
  font-size: 14px;
  color: #ccc;
}

.copyright {
  text-align: center;
  padding: 20px 0;
  border-top: 1px solid #555;
  color: #999;
  font-size: 14px;
  margin-top: 20px;
}

/* 响应式设计 */
@media (max-width: 768px) {
  .container {
    padding: 0 10px;
  }
  
  .header .container {
    flex-wrap: wrap;
    height: auto;
    padding: 10px 0;
  }
  
  .nav {
    order: 3;
    width: 100%;
    margin-top: 10px;
  }
  
  .nav ul {
    justify-content: center;
  }
  
  .search-box {
    margin: 0 10px;
  }
  
  .search-box input {
    width: 120px;
  }
  
  .filter-bar {
    flex-direction: column;
    align-items: flex-start;
  }
  
  .books-container {
    grid-template-columns: 1fr;
  }
  
  .footer-content {
    flex-direction: column;
    align-items: center;
  }
  
  .footer-section {
    margin-bottom: 20px;
    text-align: center;
  }
}
</style>