<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue'

const isAdminPage = window.location.pathname.startsWith('/admin')
const isDetailsPage = ref(false)
const storeName = ref('متجر الحواسيب المحمولة')
const whatsapp = ref('')
const products = ref([])
const filters = ref({ brands: [], rams: [], cores: [] })
const activeFilters = reactive({ brand: '', ram: '', core: '' })
const pagination = reactive({ page: 1, perPage: 10, total: 0, totalPages: 1 })
const loading = ref(true)
const pageError = ref('')
const currentProduct = ref(null)
const configLoaded = ref(false)
const admin = reactive({ ready: false, mustChangePassword: false, email: '', csrfToken: '', error: '', busy: false })
const credentials = reactive({ email: '', password: '' })
const passwordChange = reactive({ newPassword: '', confirmPassword: '' })
const mainImageFile = ref(null)
const mainImagePreview = ref('')
const subImageFiles = ref([])
const subImagePreviews = ref([])
const mainImageInput = ref(null)
const subImageInput = ref(null)
const selectedDetailImage = ref('')
const form = reactive(emptyProduct())
const editingId = ref(null)
const adminProducts = ref([])

function emptyProduct() {
  return {
    name: '',
    brand: '',
    category: '',
    price: '',
    currency: 'MRU',
    stock: 1,
    image_url: '',
    gallery_images: [],
    description: '',
    specificationsText: '',
  }
}

async function request(path, options = {}) {
  const isFormData = options.body instanceof FormData
  const headers = { ...(options.body && !isFormData ? { 'Content-Type': 'application/json' } : {}), ...options.headers }
  if (options.method && options.method !== 'GET' && admin.csrfToken) {
    headers['X-CSRF-Token'] = admin.csrfToken
  }
  const response = await fetch(`/api${path}`, {
    credentials: 'same-origin',
    ...options,
    headers,
  })
  const data = await response.json()
  if (!response.ok) {
    const error = new Error(data.error || 'حدث خطأ غير متوقع.')
    error.status = response.status
    throw error
  }
  return data
}

const pageNumbers = computed(() => {
  const end = Math.min(pagination.totalPages, Math.max(5, pagination.page + 2))
  const start = Math.max(1, end - 4)
  return Array.from({ length: end - start + 1 }, (_, index) => start + index)
})

function price(value, currency) {
  return new Intl.NumberFormat('ar-MR', {
    style: 'currency',
    currency: 'MRU',
    currencyDisplay: 'name',
    maximumFractionDigits: 0,
  }).format(value)
}

function specValue(product, keys) {
  const specification = Object.entries(product.specifications || {}).find(
    ([key, value]) => keys.includes(key.toLowerCase()) && value !== '',
  )

  return specification ? specification[1] : ''
}

function specLabel(key) {
  const labels = {
    memory: 'الذاكرة العشوائية',
    ram: 'الذاكرة العشوائية',
    processor: 'المعالج',
    core: 'المعالج',
    cpu: 'المعالج',
    storage: 'التخزين',
    disk: 'التخزين',
    display: 'الشاشة',
    graphics: 'بطاقة الرسومات',
  }

  return labels[key.toLowerCase()] || key
}

function specText(value) {
  return String(value)
    .replace(/\bGB\b/gi, 'جيجابايت')
    .replace(/\bTB\b/gi, 'تيرابايت')
    .replace(/\binch\b/gi, 'بوصة')
}

function whatsappLink(product) {
  if (!whatsapp.value) return ''
  const productUrl = new URL(`/laptops/${encodeURIComponent(product.slug)}`, window.location.origin).href
  const message = `مرحبًا، أود طلب ${product.brand ? `${product.brand} ` : ''}${product.name} بسعر ${price(product.price, product.currency)}. تفاصيل المنتج: ${productUrl}`
  return `https://wa.me/${whatsapp.value}?text=${encodeURIComponent(message)}`
}

async function loadStore() {
  loading.value = true
  pageError.value = ''
  try {
    if (!configLoaded.value) {
      const config = await request('/config')
      storeName.value = config.storeName
      whatsapp.value = config.whatsapp
      configLoaded.value = true
    }
    const query = new URLSearchParams({ page: String(pagination.page) })
    for (const [key, value] of Object.entries(activeFilters)) {
      if (value) query.set(key, value)
    }
    const result = await request(`/products?${query}`)
    products.value = result.products
    filters.value = result.filters
    Object.assign(pagination, result.pagination)
  } catch (error) {
    pageError.value = error.message
  } finally {
    loading.value = false
  }
}

function applyFilters() {
  pagination.page = 1
  loadStore()
}

function clearFilters() {
  Object.assign(activeFilters, { brand: '', ram: '', core: '' })
  applyFilters()
}

function goToPage(page) {
  if (page < 1 || page > pagination.totalPages || page === pagination.page) return
  pagination.page = page
  loadStore().then(() => document.getElementById('catalog-results')?.scrollIntoView({ behavior: 'smooth' }))
}

async function loadProduct(slug) {
  loading.value = true
  pageError.value = ''
  currentProduct.value = null
  selectedDetailImage.value = ''
  try {
    if (!configLoaded.value) {
      const config = await request('/config')
      storeName.value = config.storeName
      whatsapp.value = config.whatsapp
      configLoaded.value = true
    }
    const result = await request(`/products/${encodeURIComponent(slug)}`)
    currentProduct.value = result.product
  } catch (error) {
    pageError.value = error.message
  } finally {
    loading.value = false
  }
}

function openProduct(event, product) {
  if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return
  event.preventDefault()
  window.history.pushState({}, '', `/laptops/${encodeURIComponent(product.slug)}`)
  isDetailsPage.value = true
  currentProduct.value = product
  selectedDetailImage.value = ''
  window.scrollTo({ top: 0, behavior: 'auto' })
  loadProduct(product.slug)
}

function navigateToCatalog() {
  if (window.location.pathname !== '/') window.history.pushState({}, '', '/')
  isDetailsPage.value = false
  currentProduct.value = null
  selectedDetailImage.value = ''
  pageError.value = ''
  pagination.page = 1
  window.scrollTo({ top: 0, behavior: 'auto' })
  loadStore()
}

function syncRoute() {
  if (isAdminPage) return
  const match = window.location.pathname.match(/^\/laptops\/([^/]+)\/?$/)
  isDetailsPage.value = Boolean(match)
  if (match) loadProduct(decodeURIComponent(match[1]))
  else {
    currentProduct.value = null
    loadStore()
  }
}

function onPopState() {
  syncRoute()
}

async function openAdmin() {
  admin.error = ''
  try {
    const result = await request('/admin/session')
    admin.ready = true
    admin.email = result.email
    admin.mustChangePassword = result.mustChangePassword
    admin.csrfToken = result.csrfToken
    if (!admin.mustChangePassword) await loadAdminProducts()
  } catch (error) {
    admin.ready = false
    if (error.status !== 401) admin.error = error.message
  }
}

async function login() {
  admin.busy = true
  admin.error = ''
  try {
    const result = await request('/admin/login', {
      method: 'POST',
      body: JSON.stringify(credentials),
    })
    admin.ready = true
    admin.email = result.email
    admin.mustChangePassword = result.mustChangePassword
    admin.csrfToken = result.csrfToken
    credentials.password = ''
    if (!admin.mustChangePassword) await loadAdminProducts()
  } catch (error) {
    admin.error = error.message
  } finally {
    admin.busy = false
  }
}

async function changePassword() {
  admin.busy = true
  admin.error = ''
  try {
    const result = await request('/admin/password', {
      method: 'POST',
      body: JSON.stringify(passwordChange),
    })
    admin.mustChangePassword = result.mustChangePassword
    admin.csrfToken = result.csrfToken
    passwordChange.newPassword = ''
    passwordChange.confirmPassword = ''
    await loadAdminProducts()
  } catch (error) {
    admin.error = error.message
  } finally {
    admin.busy = false
  }
}

async function loadAdminProducts() {
  const result = await request('/products?all=1')
  adminProducts.value = result.products
}

function editProduct(product) {
  clearImagePreviews()
  editingId.value = product.id
  Object.assign(form, {
    ...product,
    specificationsText: Object.entries(product.specifications || {}).map(([key, value]) => `${key}: ${value}`).join('\n'),
  })
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function clearImagePreviews() {
  if (mainImagePreview.value) URL.revokeObjectURL(mainImagePreview.value)
  subImagePreviews.value.forEach((preview) => URL.revokeObjectURL(preview))
  mainImageFile.value = null
  mainImagePreview.value = ''
  subImageFiles.value = []
  subImagePreviews.value = []
  if (mainImageInput.value) mainImageInput.value.value = ''
  if (subImageInput.value) subImageInput.value.value = ''
}

function setMainImage(event) {
  if (mainImagePreview.value) URL.revokeObjectURL(mainImagePreview.value)
  const file = event.target.files?.[0] || null
  mainImageFile.value = file
  mainImagePreview.value = file ? URL.createObjectURL(file) : ''
}

function setSubImages(event) {
  subImagePreviews.value.forEach((preview) => URL.revokeObjectURL(preview))
  subImageFiles.value = Array.from(event.target.files || [])
  subImagePreviews.value = subImageFiles.value.map((file) => URL.createObjectURL(file))
}

function resetForm() {
  clearImagePreviews()
  editingId.value = null
  Object.assign(form, emptyProduct())
}

function parseSpecifications(text) {
  return Object.fromEntries(text.split('\n').map((line) => {
    const separator = line.indexOf(':')
    return separator > -1 ? [line.slice(0, separator).trim(), line.slice(separator + 1).trim()] : ['', '']
  }).filter(([key, value]) => key && value))
}

async function saveProduct() {
  admin.error = ''
  admin.busy = true
  const payload = new FormData()
  payload.append('name', form.name)
  payload.append('brand', form.brand)
  payload.append('category', form.category)
  payload.append('price', String(Number(form.price)))
  payload.append('currency', 'MRU')
  payload.append('stock', String(Number(form.stock)))
  payload.append('description', form.description)
  payload.append('specifications', JSON.stringify(parseSpecifications(form.specificationsText)))
  if (editingId.value) payload.append('_method', 'PUT')
  if (mainImageFile.value) payload.append('mainImage', mainImageFile.value)
  subImageFiles.value.forEach((file) => payload.append('subImages[]', file))
  try {
    await request(editingId.value ? `/admin/products/${editingId.value}` : '/admin/products', {
      method: 'POST',
      body: payload,
    })
    resetForm()
    await loadAdminProducts()
  } catch (error) {
    admin.error = error.message
  } finally {
    admin.busy = false
  }
}

async function deleteProduct(product) {
  if (!window.confirm(`هل تريد حذف ${product.name}؟`)) return
  admin.error = ''
  try {
    await request(`/admin/products/${product.id}`, { method: 'DELETE' })
    await loadAdminProducts()
  } catch (error) {
    admin.error = error.message
  }
}

async function logout() {
  try {
    await request('/admin/logout', { method: 'POST' })
  } finally {
    admin.ready = false
    admin.mustChangePassword = false
    admin.email = ''
    admin.csrfToken = ''
    adminProducts.value = []
  }
}

onMounted(() => {
  if (isAdminPage) openAdmin()
  else {
    window.addEventListener('popstate', onPopState)
    syncRoute()
  }
})

onUnmounted(() => {
  window.removeEventListener('popstate', onPopState)
  clearImagePreviews()
})
</script>

<template>
  <div v-if="isAdminPage" class="admin-shell">
    <header class="admin-topbar">
      <a class="brand admin-brand" href="/">{{ storeName }}</a>
      <a class="back-link" href="/">عرض المتجر <span aria-hidden="true">↗</span></a>
    </header>

    <main v-if="!admin.ready" class="login-panel">
      <p class="eyebrow">إدارة المتجر</p>
      <h1>مرحبًا بعودتك</h1>
      <p class="muted">سجّل الدخول لإدارة الحواسيب المعروضة.</p>
      <form class="admin-form login-form" @submit.prevent="login">
        <label>البريد الإلكتروني<input v-model="credentials.email" type="email" autocomplete="username" required /></label>
        <label>كلمة المرور<input v-model="credentials.password" type="password" autocomplete="current-password" required /></label>
        <p v-if="admin.error" class="form-error" role="alert">{{ admin.error }}</p>
        <button class="button button-dark" :disabled="admin.busy">{{ admin.busy ? 'جارٍ تسجيل الدخول…' : 'تسجيل الدخول' }}</button>
      </form>
    </main>

    <main v-else-if="admin.mustChangePassword" class="login-panel">
      <p class="eyebrow">حماية الحساب</p>
      <h1>غيّر كلمة المرور للمتابعة</h1>
      <p class="muted">مرحبًا {{ admin.email }}، اختر كلمة مرور جديدة من 12 حرفًا على الأقل.</p>
      <form class="admin-form login-form" @submit.prevent="changePassword">
        <label>كلمة المرور الجديدة<input v-model="passwordChange.newPassword" type="password" autocomplete="new-password" minlength="12" required /></label>
        <label>تأكيد كلمة المرور<input v-model="passwordChange.confirmPassword" type="password" autocomplete="new-password" minlength="12" required /></label>
        <p v-if="admin.error" class="form-error" role="alert">{{ admin.error }}</p>
        <button class="button button-dark" :disabled="admin.busy">{{ admin.busy ? 'جارٍ التحديث…' : 'تحديث كلمة المرور والمتابعة' }}</button>
      </form>
    </main>

    <main v-else class="admin-content">
      <div class="admin-heading">
        <div><p class="eyebrow">إدارة المتجر</p><h1>الحواسيب والمنتجات</h1></div>
        <button class="button button-light" @click="logout">تسجيل الخروج</button>
      </div>
      <p v-if="admin.error" class="form-error" role="alert">{{ admin.error }}</p>
      <form class="admin-form product-form" @submit.prevent="saveProduct">
        <div class="form-heading">
          <div><p class="eyebrow">{{ editingId ? 'تعديل منتج' : 'منتج جديد' }}</p><h2>{{ editingId ? 'تعديل الحاسوب' : 'إضافة حاسوب' }}</h2></div>
          <button v-if="editingId" type="button" class="text-button" @click="resetForm">إلغاء التعديل</button>
        </div>
        <div class="form-grid">
          <label>اسم المنتج<input v-model="form.name" required maxlength="160" /></label>
          <label>العلامة التجارية<input v-model="form.brand" /></label>
          <label>الفئة<input v-model="form.category" placeholder="أعمال، ألعاب…" /></label>
          <label>السعر (أوقية موريتانية)<input v-model="form.price" type="number" min="0" step="1" required /></label>
          <label>الكمية المتاحة<input v-model="form.stock" type="number" min="0" step="1" required /></label>
          <label class="form-wide">الصورة الرئيسية<input ref="mainImageInput" type="file" accept="image/jpeg,image/png,image/webp" :required="!editingId" @change="setMainImage" /><img v-if="mainImagePreview || form.image_url" class="upload-main-preview" :src="mainImagePreview || form.image_url" alt="معاينة الصورة الرئيسية" /></label>
          <label class="form-wide">صور إضافية (من 1 إلى 6 صور عند إضافة منتج)<input ref="subImageInput" type="file" accept="image/jpeg,image/png,image/webp" multiple :required="!editingId" @change="setSubImages" /><span class="label-hint">JPG أو PNG أو WebP، بحد أقصى 5 ميجابايت للصورة. رفع صور جديدة يستبدل الصور الإضافية الحالية.</span><span v-if="!subImagePreviews.length && form.gallery_images.length" class="label-hint">{{ form.gallery_images.length }} صورة إضافية محفوظة</span><div v-if="subImagePreviews.length || form.gallery_images.length" class="upload-preview-grid"><img v-for="(image, index) in (subImagePreviews.length ? subImagePreviews : form.gallery_images)" :key="image" :src="image" :alt="`معاينة الصورة الإضافية ${index + 1}`" /></div></label>
          <label class="form-wide">الوصف<textarea v-model="form.description" rows="3"></textarea></label>
          <label class="form-wide">المواصفات <span class="label-hint">اكتب مواصفة واحدة في كل سطر</span><textarea v-model="form.specificationsText" rows="4" placeholder="المعالج: Intel Core i7&#10;الذاكرة: 16 جيجابايت"></textarea></label>
        </div>
        <button class="button button-dark" :disabled="admin.busy">{{ admin.busy ? 'جارٍ الحفظ…' : editingId ? 'حفظ التعديلات' : 'إضافة المنتج' }}</button>
      </form>

      <section class="admin-list">
        <div class="form-heading"><div><p class="eyebrow">المخزون</p><h2>{{ adminProducts.length }} منتج</h2></div></div>
        <div v-if="!adminProducts.length" class="empty-state">لا توجد منتجات بعد. أضف أول حاسوب من النموذج أعلاه.</div>
        <article v-for="product in adminProducts" :key="product.id" class="admin-product">
          <img v-if="product.image_url" :src="product.image_url" :alt="product.name" />
          <div class="admin-product-info"><strong>{{ product.name }}</strong><span>{{ product.brand }} · {{ product.category }} · {{ price(product.price, product.currency) }} · {{ product.stock }} متوفر</span></div>
          <div class="admin-actions"><button class="text-button" @click="editProduct(product)">تعديل</button><button class="text-button delete-button" @click="deleteProduct(product)">حذف</button></div>
        </article>
      </section>
    </main>
  </div>

  <div v-else class="store-shell">
    <header class="site-header">
      <a class="brand" href="/" @click.prevent="navigateToCatalog">
        <span class="brand-mark">م</span>
        <span>{{ storeName }}</span>
      </a>
      <span class="header-caption">حواسيب مختارة للعمل والدراسة والترفيه</span>
    </header>

    <main v-if="!isDetailsPage" class="catalog-main">
      <section class="catalog-intro">
        <div>
          <p class="eyebrow">كتالوج الحواسيب المحمولة</p>
          <h1>اختر حاسوبك المحمول</h1>
          <p class="intro-copy">قارن المواصفات، اختر الأنسب، ثم تواصل معنا لإتمام الطلب.</p>
        </div>
        <div class="catalog-count"><strong>{{ pagination.total }}</strong><span>حاسوب متاح</span></div>
      </section>

      <section class="filter-panel" aria-label="تصفية الحواسيب">
        <label class="filter-field">
          <span>العلامة التجارية</span>
          <select v-model="activeFilters.brand" aria-label="تصفية حسب العلامة التجارية" @change="applyFilters">
            <option value="">كل العلامات التجارية</option>
            <option v-for="brand in filters.brands" :key="brand" :value="brand">{{ brand }}</option>
          </select>
        </label>
        <label class="filter-field">
          <span>الذاكرة العشوائية</span>
          <select v-model="activeFilters.ram" aria-label="تصفية حسب الذاكرة العشوائية" @change="applyFilters">
            <option value="">أي سعة</option>
            <option v-for="ram in filters.rams" :key="ram" :value="String(ram)">{{ ram }} جيجابايت</option>
          </select>
        </label>
        <label class="filter-field">
          <span>المعالج</span>
          <select v-model="activeFilters.core" aria-label="تصفية حسب المعالج" @change="applyFilters">
            <option value="">أي معالج</option>
            <option v-for="core in filters.cores" :key="core" :value="core">{{ core }}</option>
          </select>
        </label>
        <button v-if="activeFilters.brand || activeFilters.ram || activeFilters.core" class="clear-filters" @click="clearFilters">مسح التصفية</button>
      </section>

      <section id="catalog-results" class="results-section" aria-live="polite">
        <div class="results-heading">
          <h2>الحواسيب المتاحة</h2>
          <p v-if="pagination.total">عرض {{ (pagination.page - 1) * pagination.perPage + 1 }}–{{ Math.min(pagination.page * pagination.perPage, pagination.total) }} من {{ pagination.total }}</p>
        </div>
        <p v-if="pageError" class="notice" role="alert">{{ pageError }}</p>
        <div v-else-if="loading && !products.length" class="empty-state">جارٍ تحميل الحواسيب…</div>
        <div v-else-if="!products.length" class="empty-state">
          <h3>لا توجد حواسيب مطابقة</h3>
          <p>جرّب تغيير خيارات التصفية لعرض نتائج أخرى.</p>
          <button class="button button-secondary" @click="clearFilters">مسح التصفية</button>
        </div>
        <div v-else class="product-grid">
          <a
            v-for="product in products"
            :key="product.id"
            class="laptop-card"
            :href="`/laptops/${encodeURIComponent(product.slug)}`"
            @click="openProduct($event, product)"
          >
            <div class="card-image">
              <img v-if="product.image_url" :src="product.image_url" :alt="product.name" loading="lazy" decoding="async" />
              <span v-else class="image-placeholder">صورة الحاسوب</span>
              <span class="brand-chip">{{ product.brand || 'حاسوب' }}</span>
              <span class="card-arrow" aria-hidden="true">↗</span>
            </div>
            <div class="card-content">
              <h3>{{ product.name }}</h3>
              <div class="card-specs">
                <span v-if="specValue(product, ['processor', 'core', 'cpu', 'المعالج', 'النواة'])">{{ specText(specValue(product, ['processor', 'core', 'cpu', 'المعالج', 'النواة'])) }}</span>
                <span v-if="specValue(product, ['memory', 'ram', 'الذاكرة', 'الذاكرة العشوائية', 'رام'])">{{ specText(specValue(product, ['memory', 'ram', 'الذاكرة', 'الذاكرة العشوائية', 'رام'])) }} رام</span>
                <span v-if="specValue(product, ['storage', 'disk', 'التخزين'])">{{ specText(specValue(product, ['storage', 'disk', 'التخزين'])) }}</span>
              </div>
              <div class="card-footer">
                <strong>{{ price(product.price, product.currency) }}</strong>
                <span>{{ product.stock > 0 ? 'متوفر' : 'غير متوفر' }}</span>
              </div>
            </div>
          </a>
        </div>

        <nav v-if="pagination.totalPages > 1" class="pagination" aria-label="صفحات قائمة الحواسيب">
          <button class="page-button page-arrow" :disabled="pagination.page <= 1" @click="goToPage(pagination.page - 1)">السابق</button>
          <div class="page-numbers">
            <button
              v-for="page in pageNumbers"
              :key="page"
              class="page-button"
              :class="{ 'page-current': page === pagination.page }"
              :aria-current="page === pagination.page ? 'page' : undefined"
              @click="goToPage(page)"
            >{{ page }}</button>
          </div>
          <button class="page-button page-arrow" :disabled="pagination.page >= pagination.totalPages" @click="goToPage(pagination.page + 1)">التالي</button>
        </nav>
      </section>
    </main>

    <main v-else class="detail-main">
      <a class="back-link" href="/" @click.prevent="navigateToCatalog"><span aria-hidden="true">←</span> العودة إلى الحواسيب</a>
      <p v-if="pageError" class="notice" role="alert">{{ pageError }}</p>
      <div v-else-if="loading && !currentProduct" class="empty-state">جارٍ تحميل تفاصيل الحاسوب…</div>
      <section v-else-if="currentProduct" class="product-detail">
        <div class="detail-gallery">
          <div class="detail-image">
            <img v-if="selectedDetailImage || currentProduct.image_url" :src="selectedDetailImage || currentProduct.image_url" :alt="currentProduct.name" />
            <span v-else class="image-placeholder">صورة الحاسوب</span>
            <span class="detail-brand">{{ currentProduct.brand }}</span>
          </div>
          <div v-if="currentProduct.gallery_images && currentProduct.gallery_images.length" class="detail-thumbnails" role="group" aria-label="صور الحاسوب">
            <button type="button" class="detail-thumbnail" :class="{ 'detail-thumbnail-active': !selectedDetailImage }" aria-label="عرض الصورة الرئيسية" @click="selectedDetailImage = ''">
              <img :src="currentProduct.image_url" :alt="`${currentProduct.name} - الصورة الرئيسية`" />
            </button>
            <button v-for="(image, index) in currentProduct.gallery_images" :key="image" type="button" class="detail-thumbnail" :class="{ 'detail-thumbnail-active': selectedDetailImage === image }" :aria-label="`عرض الصورة ${index + 2}`" @click="selectedDetailImage = image">
              <img :src="image" :alt="`${currentProduct.name} - الصورة ${index + 2}`" />
            </button>
          </div>
        </div>
        <div class="detail-content">
          <p class="eyebrow">تفاصيل الحاسوب</p>
          <h1>{{ currentProduct.name }}</h1>
          <p class="detail-description">{{ currentProduct.description }}</p>
          <div class="detail-price-row">
            <strong class="detail-price">{{ price(currentProduct.price, currentProduct.currency) }}</strong>
            <span class="availability"><i></i>{{ currentProduct.stock > 0 ? 'متاح للطلب' : 'غير متاح حاليًا' }}</span>
          </div>
          <div class="specification-panel">
            <h2>المواصفات</h2>
            <dl>
              <div v-for="(value, key) in currentProduct.specifications" :key="key">
                <dt>{{ specLabel(key) }}</dt><dd>{{ specText(value) }}</dd>
              </div>
              <div><dt>العلامة التجارية</dt><dd>{{ currentProduct.brand || '—' }}</dd></div>
              <div><dt>الموديل</dt><dd>{{ currentProduct.name }}</dd></div>
            </dl>
          </div>
          <a
            v-if="whatsapp && currentProduct.stock > 0"
            class="button button-whatsapp"
            :href="whatsappLink(currentProduct)"
            target="_blank"
            rel="noopener noreferrer"
          ><span class="whatsapp-icon" aria-hidden="true">☎</span> اطلب عبر واتساب <span aria-hidden="true">↗</span></a>
          <p v-else-if="currentProduct.stock < 1" class="notice">هذا الحاسوب غير متاح حاليًا.</p>
          <p v-else class="contact-hint">الطلب عبر واتساب غير متاح حاليًا، يُرجى المحاولة لاحقًا.</p>
          <p class="order-note">ستتضمن رسالتك اسم الحاسوب وسعره ورابط تفاصيله.</p>
        </div>
      </section>
    </main>

    <footer class="site-footer">
      <a class="brand" href="/" @click.prevent="navigateToCatalog"><span class="brand-mark">م</span><span>{{ storeName }}</span></a>
      <p>للاستفسار أو الطلب، تواصل معنا عبر واتساب من صفحة تفاصيل الحاسوب.</p>
      <a href="/admin">الإدارة</a>
    </footer>
  </div>
</template>
