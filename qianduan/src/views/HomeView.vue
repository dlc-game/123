<template>
  <div class="fanqie-home">
    <!-- 顶部导航栏 -->
    <header class="header">
      <div class="container">
        <div class="logo">
          <h1>番茄读书</h1>
        </div>
        <nav class="nav">
          <ul>
            <li><span class="active">首页</span></li>
            <li><span @click="goToBookshelf">书架</span></li>
            <li><span @click="goToRank">排行</span></li>
            <li><span @click="goToLibrary">书库</span></li>
          </ul>
        </nav>
        <div class="search-box">
          <input 
            type="text" 
            placeholder="搜索小说" 
            v-model="searchQuery"
            @keyup.enter="handleSearchKey"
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

    <!-- 搜索结果区域 -->
    <section class="search-results" v-if="showSearchResults">
      <div class="container">
        <div class="section-header">
          <h2>搜索结果</h2>
          <div class="search-info" v-if="searchCompleted">
            <span>找到 {{ searchResults.length }} 本与 "{{ searchQuery }}" 相关的小说</span>
          </div>
        </div>
        
        <div class="results-container" v-if="searchResults.length > 0">
          <div class="book-card" v-for="book in searchResults" :key="book.id" @click="goToBookDetail(book.id)">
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
        
        <div class="no-results" v-else-if="searchCompleted && searchResults.length === 0">
          <p>没有找到与 "{{ searchQuery }}" 相关的小说</p>
          <p>试试其他关键词吧</p>
        </div>
        
        <div class="loading" v-else>
          <p>搜索中...</p>
        </div>
        
        <div class="back-to-home">
          <button @click="backToHome">返回首页</button>
        </div>
      </div>
    </section>

    <!-- 首页内容区域 -->
    <div v-else>
      <!-- 轮播图区域 -->
      <section class="banner-slider">
        <div class="slider-container" @mouseenter="pauseAutoPlay" @mouseleave="startAutoPlay">
          <div class="slider-wrapper" :style="{ transform: `translateX(-${currentIndex * 100}%)` }">
            <div class="slide" v-for="(slide, index) in slides" :key="index">
              <img :src="slide.image" :alt="slide.title">
              <div class="slide-content">
                <h2>{{ slide.title }}</h2>
                <p>{{ slide.description }}</p>
                <button class="read-btn">立即阅读</button>
              </div>
            </div>
          </div>
          <div class="slider-dots">
            <span 
              v-for="(slide, index) in slides" 
              :key="index" 
              :class="{ active: currentIndex === index }"
              @click="setCurrentIndex(index)"
            ></span>
          </div>
          <button class="slider-arrow prev" @click="prevSlide">‹</button>
          <button class="slider-arrow next" @click="nextSlide">›</button>
        </div>
      </section>

      <!-- 番茄巅峰榜 -->
      <section class="top-books">
        <div class="container">
          <div class="section-header">
            <h2>番茄巅峰榜</h2>
            <div class="header-actions">
              <span class="more-link">更多榜单 ›</span>
            </div>
          </div>
          <div class="books-container">
            <div class="book-card" v-for="(book, index) in topBooks" :key="book.id" @click="goToBookDetail(book.id)">
              <div class="rank-badge" :class="{ 'top-three': index < 3 }">{{ index + 1 }}</div>
              <div class="book-cover">
                <img :src="book.image || defaultCover" :alt="book.title" @error="handleImageError">
              </div>
              <div class="book-info">
                <h3 class="book-title">{{ book.title }}</h3>
                <p class="book-author">{{ book.author || '未知作者' }}</p>
                <p class="book-stats">
                  <span class="stats-item">
                    <i class="icon-fire"></i> 热度 {{ formatCount(getBookPopularity(book)) }}
                  </span>
                </p>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>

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
  name: 'HomeView',
  data() {
    return {
      currentIndex: 0,
      intervalId: null,
      searchQuery: '', // 添加搜索查询字段
      slides: [
        {
          image: new URL('@/assets/tp1.jpg', import.meta.url).href,
          title: '热门小说推荐',
          description: '精彩小说，免费阅读，畅享无限'
        },
        {
          image: new URL('@/assets/tp2.jpg', import.meta.url).href,
          title: '新书上线',
          description: '最新热门作品，抢先阅读'
        },
        { 
          image: new URL('@/assets/tp3.jpg', import.meta.url).href,
          title: '限时免费',
          description: '精选好书，限时免费阅读'
        }
      ],
      isLoggedIn: false,
      user: null,
      topBooks: [],
      defaultCover: new URL('@/assets/default-cover.jpg', import.meta.url).href,
      // 搜索相关数据
      showSearchResults: false,
      searchResults: [],
      searchCompleted: false
    }
  },
  methods: {
    nextSlide() {
      this.currentIndex = (this.currentIndex + 1) % this.slides.length;
    },
    prevSlide() {
      this.currentIndex = (this.currentIndex - 1 + this.slides.length) % this.slides.length;
    },
    setCurrentIndex(index) {
      this.currentIndex = index;
    },
    startAutoPlay() {
      this.intervalId = setInterval(() => {
        this.nextSlide();
      }, 3000);
    },
    pauseAutoPlay() {
      if (this.intervalId) {
        clearInterval(this.intervalId);
        this.intervalId = null;
      }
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
    goToLibrary() {
      // 跳转到书库页面
      this.$router.push('/library');
    },
    goToCategory() {
      // 跳转到分类页面
      this.$router.push('/category');
    },
    goToBookshelf() {
      // 跳转到书架页面
      this.$router.push('/bookshelf');
    },
    goToRank() {
      // 跳转到排行页面
      this.$router.push('/rank');
    },
    // 实现搜索功能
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
    // 处理回车键搜索
    handleSearchKey(event) {
      if (event.key === 'Enter') {
        this.performSearch();
      }
    },
    async fetchTopBooks() {
      try {
        const response = await fetch('/api/fanqie/list');
        const result = await response.json();
        
        if (result.success && result.data) {
          // 取前8本书作为巅峰榜，使用随机热度排序
          this.topBooks = result.data.map(book => ({
            ...book,
            // 为每本书生成一个随机热度值
            popularity: Math.floor(Math.random() * 1000000)
          })).sort((a, b) => {
            // 根据热度值降序排列
            return b.popularity - a.popularity;
          }).slice(0, 8);
        }
      } catch (error) {
        console.error('获取书籍列表失败:', error);
      }
    },
    getBookPopularity(book) {
      // 获取书籍的热度值，如果不存在则返回0
      return book.popularity || 0;
    },
    formatCount(num) {
      if (num >= 100000000) {
        return (num / 100000000).toFixed(1) + '亿';
      } else if (num >= 10000) {
        return (num / 10000).toFixed(1) + '万';
      }
      return num.toString();
    },
    handleImageError(event) {
      // 当图片加载失败时，使用默认封面
      event.target.src = this.defaultCover;
    },
    goToBookDetail(bookId) {
      // 跳转到书籍详情页面
      this.$router.push(`/book/${bookId}`);
    },
    backToHome() {
      // 返回首页
      this.showSearchResults = false;
      this.searchResults = [];
      this.searchCompleted = false;
    }
  },
  mounted() {
    this.startAutoPlay();
    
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
    
    // 获取巅峰榜数据
    this.fetchTopBooks();
  },
  beforeUnmount() {
    this.pauseAutoPlay();
  }
}
</script>

<style scoped>
.fanqie-home {
  font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
  background-color: #f5f5f5;
  color: #333;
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

.nav span {
  color: #666;
  font-size: 16px;
  transition: color 0.3s;
  cursor: pointer;
}

.nav span:hover,
.nav span.active {
  color: #ff6633;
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

/* 轮播图样式 */
.banner-slider {
  margin: 20px 0;
  position: relative;
  overflow: hidden;
  border-radius: 8px;
}

.slider-container {
  position: relative;
  height: 400px;
}

.slider-wrapper {
  display: flex;
  transition: transform 0.5s ease-in-out;
  height: 100%;
}

.slide {
  min-width: 100%;
  position: relative;
  height: 100%;
}

.slide img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.slide-content {
  position: absolute;
  left: 60px;
  top: 50%;
  transform: translateY(-50%);
  color: white;
  max-width: 500px;
  background-color: rgba(0,0,0,0.5);
  padding: 30px;
  border-radius: 8px;
}

.slide-content h2 {
  font-size: 32px;
  margin: 0 0 15px 0;
}

.slide-content p {
  font-size: 16px;
  margin: 0 0 20px 0;
}

.read-btn {
  background-color: #ff6633;
  color: white;
  border: none;
  padding: 10px 25px;
  font-size: 16px;
  border-radius: 4px;
  cursor: pointer;
  transition: background-color 0.3s;
}

.read-btn:hover {
  background-color: #e55a2b;
}

.slider-dots {
  position: absolute;
  bottom: 20px;
  left: 50%;
  transform: translateX(-50%);
  display: flex;
}

.slider-dots span {
  width: 12px;
  height: 12px;
  border-radius: 50%;
  background-color: rgba(255,255,255,0.5);
  margin: 0 5px;
  cursor: pointer;
  transition: background-color 0.3s;
}

.slider-dots span.active {
  background-color: #ff6633;
}

.slider-arrow {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  background-color: rgba(0,0,0,0.3);
  color: white;
  border: none;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  font-size: 20px;
  cursor: pointer;
  transition: background-color 0.3s;
}

.slider-arrow:hover {
  background-color: rgba(0,0,0,0.5);
}

.slider-arrow.prev {
  left: 20px;
}

.slider-arrow.next {
  right: 20px;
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

/* 番茄巅峰榜样式 */
.top-books {
  padding: 40px 0;
  background-color: #fff;
  box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 30px;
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

.more-link {
  color: #999;
  font-size: 14px;
  cursor: pointer;
  transition: color 0.3s;
}

.more-link:hover {
  color: #ff6633;
}

.books-container {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 20px;
}

.book-card {
  display: flex;
  padding: 15px;
  border-radius: 8px;
  transition: all 0.3s;
  position: relative;
  border: 1px solid #eee;
  cursor: pointer;
}

.book-card:hover {
  box-shadow: 0 5px 15px rgba(0,0,0,0.1);
  transform: translateY(-3px);
}

.rank-badge {
  position: absolute;
  top: -8px;
  left: -8px;
  width: 24px;
  height: 24px;
  background-color: #ccc;
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 12px;
  font-weight: bold;
  z-index: 2;
}

.rank-badge.top-three {
  background: linear-gradient(to bottom, #ff9933, #ff6633);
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

.book-stats {
  display: flex;
  justify-content: space-between;
  margin: 0;
}

.stats-item {
  font-size: 12px;
  color: #999;
  display: flex;
  align-items: center;
}

.stats-item i {
  margin-right: 3px;
}

.icon-fire::before {
  content: "🔥";
}

/* 搜索结果样式 */
.search-results {
  padding: 40px 0;
  background-color: #fff;
  box-shadow: 0 2px 10px rgba(0,0,0,0.05);
  min-height: calc(100vh - 200px);
}

.search-results .section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 30px;
  flex-wrap: wrap;
}

.search-results .section-header h2 {
  font-size: 28px;
  color: #333;
  margin: 0;
  position: relative;
  padding-left: 15px;
}

.search-results .section-header h2::before {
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

.search-info {
  color: #666;
  font-size: 14px;
}

.results-container {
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

.no-results {
  text-align: center;
  padding: 60px 20px;
  color: #999;
}

.no-results p:first-child {
  font-size: 18px;
  margin-bottom: 10px;
}

.loading {
  text-align: center;
  padding: 60px 20px;
  color: #666;
}

.back-to-home {
  text-align: center;
  margin-top: 30px;
}

.back-to-home button {
  background-color: #ff6633;
  color: white;
  border: none;
  padding: 10px 20px;
  border-radius: 4px;
  cursor: pointer;
  font-size: 16px;
  transition: background-color 0.3s;
}

.back-to-home button:hover {
  background-color: #e55a2b;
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
  
  .slide-content {
    left: 20px;
    right: 20px;
    padding: 15px;
  }
  
  .slide-content h2 {
    font-size: 24px;
  }
  
  .footer-content {
    flex-direction: column;
    align-items: center;
  }
  
  .footer-section {
    margin-bottom: 20px;
    text-align: center;
  }
  
  .results-container {
    grid-template-columns: 1fr;
  }
}
</style>