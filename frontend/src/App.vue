<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue'

const isAdminPage = window.location.pathname.startsWith('/admin')
const isDetailsPage = ref(false)
const storeName = ref('Laptop Store')
const whatsapp = ref('')
const products = ref([])
const filters = ref({ brands: [], rams: [], cores: [] })
const activeFilters = reactive({ brand: '', ram: '', core: '' })
const pagination = reactive({ page: 1, perPage: 10, total: 0, totalPages: 1 })
const loading = ref(true)
const pageError = ref('')
const currentProduct = ref(null)
const configLoaded = ref(false)
const admin = reactive({ ready: false, csrfToken: '', error: '', busy: false })
const credentials = reactive({ email: '', password: '' })
const form = reactive(emptyProduct())
const editingId = ref(null)
const adminProducts = ref([])

function emptyProduct() {
  return {
    name: '',
    brand: '',
    category: '',
    price: '',
    currency: 'USD',
    stock: 1,
    image_url: '',
    description: '',
    specificationsText: '',
  }
}

async function request(path, options = {}) {
  const headers = { ...(options.body ? { 'Content-Type': 'application/json' } : {}), ...options.headers }
  if (options.method && options.method !== 'GET' && admin.csrfToken) {
    headers['X-CSRF-Token'] = admin.csrfToken
  }
  const response = await fetch(`/api${path}`, {
    credentials: 'same-origin',
    ...options,
    headers,
  })
  const data = await response.json()
  if (!response.ok) throw new Error(data.error || 'Something went wrong.')
  return data
}

const pageNumbers = computed(() => {
  const end = Math.min(pagination.totalPages, Math.max(5, pagination.page + 2))
  const start = Math.max(1, end - 4)
  return Array.from({ length: end - start + 1 }, (_, index) => start + index)
})

function price(value, currency) {
  return new Intl.NumberFormat(undefined, { style: 'currency', currency }).format(value)
}

function specValue(product, keys) {
  const specification = Object.entries(product.specifications || {}).find(
    ([key, value]) => keys.includes(key.toLowerCase()) && value !== '',
  )

  return specification ? specification[1] : ''
}

function whatsappLink(product) {
  if (!whatsapp.value) return ''
  const productUrl = new URL(`/laptops/${encodeURIComponent(product.slug)}`, window.location.origin).href
  const message = `Hello, I would like to order the ${product.brand ? `${product.brand} ` : ''}${product.name} for ${price(product.price, product.currency)}. Product details: ${productUrl}`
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
  window.scrollTo({ top: 0, behavior: 'auto' })
  loadProduct(product.slug)
}

function navigateToCatalog() {
  if (window.location.pathname !== '/') window.history.pushState({}, '', '/')
  isDetailsPage.value = false
  currentProduct.value = null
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
    admin.csrfToken = result.csrfToken
    await loadAdminProducts()
  } catch {
    admin.ready = false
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
    admin.csrfToken = result.csrfToken
    credentials.password = ''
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
  editingId.value = product.id
  Object.assign(form, {
    ...product,
    specificationsText: Object.entries(product.specifications || {}).map(([key, value]) => `${key}: ${value}`).join('\n'),
  })
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function resetForm() {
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
  const payload = {
    name: form.name,
    brand: form.brand,
    category: form.category,
    price: Number(form.price),
    currency: form.currency,
    stock: Number(form.stock),
    image_url: form.image_url,
    description: form.description,
    specifications: parseSpecifications(form.specificationsText),
  }
  try {
    await request(editingId.value ? `/admin/products/${editingId.value}` : '/admin/products', {
      method: editingId.value ? 'PUT' : 'POST',
      body: JSON.stringify(payload),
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
  if (!window.confirm(`Delete ${product.name}?`)) return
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

onUnmounted(() => window.removeEventListener('popstate', onPopState))
</script>

<template>
  <div v-if="isAdminPage" class="admin-shell">
    <header class="admin-topbar">
      <a class="brand admin-brand" href="/">{{ storeName.toUpperCase() }}</a>
      <a class="back-link" href="/">View storefront <span aria-hidden="true">↗</span></a>
    </header>

    <main v-if="!admin.ready" class="login-panel">
      <p class="eyebrow">STORE MANAGEMENT</p>
      <h1>Welcome back.</h1>
      <p class="muted">Sign in to manage your laptop listings.</p>
      <form class="admin-form login-form" @submit.prevent="login">
        <label>Email address<input v-model="credentials.email" type="email" autocomplete="username" required /></label>
        <label>Password<input v-model="credentials.password" type="password" autocomplete="current-password" required /></label>
        <p v-if="admin.error" class="form-error" role="alert">{{ admin.error }}</p>
        <button class="button button-dark" :disabled="admin.busy">{{ admin.busy ? 'Signing in…' : 'Sign in' }}</button>
      </form>
    </main>

    <main v-else class="admin-content">
      <div class="admin-heading">
        <div><p class="eyebrow">STORE MANAGEMENT</p><h1>Your products</h1></div>
        <button class="button button-light" @click="logout">Sign out</button>
      </div>
      <p v-if="admin.error" class="form-error" role="alert">{{ admin.error }}</p>
      <form class="admin-form product-form" @submit.prevent="saveProduct">
        <div class="form-heading">
          <div><p class="eyebrow">{{ editingId ? 'UPDATE LISTING' : 'NEW LISTING' }}</p><h2>{{ editingId ? 'Edit laptop' : 'Add a laptop' }}</h2></div>
          <button v-if="editingId" type="button" class="text-button" @click="resetForm">Cancel edit</button>
        </div>
        <div class="form-grid">
          <label>Product name<input v-model="form.name" required maxlength="160" /></label>
          <label>Brand<input v-model="form.brand" /></label>
          <label>Category<input v-model="form.category" placeholder="Gaming, Business…" /></label>
          <label>Price<input v-model="form.price" type="number" min="0" step="0.01" required /></label>
          <label>Currency<input v-model="form.currency" maxlength="3" required /></label>
          <label>Stock<input v-model="form.stock" type="number" min="0" step="1" required /></label>
          <label class="form-wide">Image URL<input v-model="form.image_url" type="url" /></label>
          <label class="form-wide">Description<textarea v-model="form.description" rows="3"></textarea></label>
          <label class="form-wide">Specifications <span class="label-hint">One per line, for example: Memory: 16 GB</span><textarea v-model="form.specificationsText" rows="4" placeholder="Processor: Intel Core i7&#10;Memory: 16 GB"></textarea></label>
        </div>
        <button class="button button-dark" :disabled="admin.busy">{{ admin.busy ? 'Saving…' : editingId ? 'Save changes' : 'Add product' }}</button>
      </form>

      <section class="admin-list">
        <div class="form-heading"><div><p class="eyebrow">INVENTORY</p><h2>{{ adminProducts.length }} listings</h2></div></div>
        <div v-if="!adminProducts.length" class="empty-state">No products yet. Add your first laptop above.</div>
        <article v-for="product in adminProducts" :key="product.id" class="admin-product">
          <img v-if="product.image_url" :src="product.image_url" :alt="product.name" />
          <div class="admin-product-info"><strong>{{ product.name }}</strong><span>{{ product.brand }} · {{ product.category }} · {{ price(product.price, product.currency) }} · {{ product.stock }} in stock</span></div>
          <div class="admin-actions"><button class="text-button" @click="editProduct(product)">Edit</button><button class="text-button delete-button" @click="deleteProduct(product)">Delete</button></div>
        </article>
      </section>
    </main>
  </div>

  <div v-else class="store-shell">
    <header class="site-header">
      <a class="brand" href="/" @click.prevent="navigateToCatalog">
        <span class="brand-mark">L</span>
        <span>{{ storeName }}</span>
      </a>
      <span class="header-caption">Laptops selected for work, study & play</span>
    </header>

    <main v-if="!isDetailsPage" class="catalog-main">
      <section class="catalog-intro">
        <div>
          <p class="eyebrow">THE LAPTOP CATALOG</p>
          <h1>Find your next laptop</h1>
          <p class="intro-copy">Compare the specs, choose what fits, and message us to order.</p>
        </div>
        <div class="catalog-count"><strong>{{ pagination.total }}</strong><span>laptops available</span></div>
      </section>

      <section class="filter-panel" aria-label="Filter laptops">
        <label class="filter-field">
          <span>Brand</span>
          <select v-model="activeFilters.brand" aria-label="Filter by brand" @change="applyFilters">
            <option value="">All brands</option>
            <option v-for="brand in filters.brands" :key="brand" :value="brand">{{ brand }}</option>
          </select>
        </label>
        <label class="filter-field">
          <span>Memory (RAM)</span>
          <select v-model="activeFilters.ram" aria-label="Filter by memory" @change="applyFilters">
            <option value="">Any memory</option>
            <option v-for="ram in filters.rams" :key="ram" :value="String(ram)">{{ ram }} GB</option>
          </select>
        </label>
        <label class="filter-field">
          <span>Processor / Core</span>
          <select v-model="activeFilters.core" aria-label="Filter by processor" @change="applyFilters">
            <option value="">Any processor</option>
            <option v-for="core in filters.cores" :key="core" :value="core">{{ core }}</option>
          </select>
        </label>
        <button v-if="activeFilters.brand || activeFilters.ram || activeFilters.core" class="clear-filters" @click="clearFilters">Clear filters</button>
      </section>

      <section id="catalog-results" class="results-section" aria-live="polite">
        <div class="results-heading">
          <h2>Available laptops</h2>
          <p v-if="pagination.total">Showing {{ (pagination.page - 1) * pagination.perPage + 1 }}–{{ Math.min(pagination.page * pagination.perPage, pagination.total) }} of {{ pagination.total }}</p>
        </div>
        <p v-if="pageError" class="notice" role="alert">{{ pageError }}</p>
        <div v-else-if="loading && !products.length" class="empty-state">Loading laptops…</div>
        <div v-else-if="!products.length" class="empty-state">
          <h3>No matching laptops</h3>
          <p>Try changing a filter to see more results.</p>
          <button class="button button-secondary" @click="clearFilters">Clear filters</button>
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
              <span v-else class="image-placeholder">Laptop image</span>
              <span class="brand-chip">{{ product.brand || 'Laptop' }}</span>
              <span class="card-arrow" aria-hidden="true">↗</span>
            </div>
            <div class="card-content">
              <h3>{{ product.name }}</h3>
              <div class="card-specs">
                <span v-if="specValue(product, ['processor', 'core', 'cpu'])">{{ specValue(product, ['processor', 'core', 'cpu']) }}</span>
                <span v-if="specValue(product, ['memory', 'ram'])">{{ specValue(product, ['memory', 'ram']) }} RAM</span>
                <span v-if="specValue(product, ['storage', 'disk'])">{{ specValue(product, ['storage', 'disk']) }}</span>
              </div>
              <div class="card-footer">
                <strong>{{ price(product.price, product.currency) }}</strong>
                <span>{{ product.stock > 0 ? 'In stock' : 'Unavailable' }}</span>
              </div>
            </div>
          </a>
        </div>

        <nav v-if="pagination.totalPages > 1" class="pagination" aria-label="Laptop list pages">
          <button class="page-button page-arrow" :disabled="pagination.page <= 1" @click="goToPage(pagination.page - 1)">Previous</button>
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
          <button class="page-button page-arrow" :disabled="pagination.page >= pagination.totalPages" @click="goToPage(pagination.page + 1)">Next</button>
        </nav>
      </section>
    </main>

    <main v-else class="detail-main">
      <a class="back-link" href="/" @click.prevent="navigateToCatalog"><span aria-hidden="true">←</span> Back to laptops</a>
      <p v-if="pageError" class="notice" role="alert">{{ pageError }}</p>
      <div v-else-if="loading && !currentProduct" class="empty-state">Loading laptop details…</div>
      <section v-else-if="currentProduct" class="product-detail">
        <div class="detail-image">
          <img v-if="currentProduct.image_url" :src="currentProduct.image_url" :alt="currentProduct.name" />
          <span v-else class="image-placeholder">Laptop image</span>
          <span class="detail-brand">{{ currentProduct.brand }}</span>
        </div>
        <div class="detail-content">
          <p class="eyebrow">LAPTOP DETAILS</p>
          <h1>{{ currentProduct.name }}</h1>
          <p class="detail-description">{{ currentProduct.description }}</p>
          <div class="detail-price-row">
            <strong class="detail-price">{{ price(currentProduct.price, currentProduct.currency) }}</strong>
            <span class="availability"><i></i>{{ currentProduct.stock > 0 ? 'Available to order' : 'Currently unavailable' }}</span>
          </div>
          <div class="specification-panel">
            <h2>Specifications</h2>
            <dl>
              <div v-for="(value, key) in currentProduct.specifications" :key="key">
                <dt>{{ key }}</dt><dd>{{ value }}</dd>
              </div>
              <div><dt>Brand</dt><dd>{{ currentProduct.brand || '—' }}</dd></div>
              <div><dt>Model</dt><dd>{{ currentProduct.name }}</dd></div>
            </dl>
          </div>
          <a
            v-if="whatsapp && currentProduct.stock > 0"
            class="button button-whatsapp"
            :href="whatsappLink(currentProduct)"
            target="_blank"
            rel="noopener noreferrer"
          ><span class="whatsapp-icon" aria-hidden="true">W</span> Order in WhatsApp <span aria-hidden="true">↗</span></a>
          <p v-else-if="currentProduct.stock < 1" class="notice">This laptop is currently unavailable.</p>
          <p v-else class="contact-hint">WhatsApp ordering is currently unavailable. Please try again later.</p>
          <p class="order-note">Your message will include this laptop’s name, price, and details link.</p>
        </div>
      </section>
    </main>

    <footer class="site-footer">
      <a class="brand" href="/" @click.prevent="navigateToCatalog"><span class="brand-mark">L</span><span>{{ storeName }}</span></a>
      <p>Questions or ready to order? Contact us on WhatsApp from any laptop’s detail page.</p>
      <a href="/admin">Admin</a>
    </footer>
  </div>
</template>
