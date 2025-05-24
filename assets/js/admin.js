        // ========================================================================
        // AMINA SHOP DZ - ADMIN PANEL SCRIPT - VERSION WITH PROMOTION BADGE FIX
        // ========================================================================

        // --- Configuration et Constantes ---
        const API_BASE_PATH = "api/";
        const productsPageSize = 10;
        const ordersPageSize = 10;
        const STANDARD_SIZES = ["XS", "S", "M", "L", "XL", "XXL", "XXXL", "36", "38", "40", "42", "44", "46"];
        const STANDARD_COLORS = [
            { name: "Noir", code: "#000000", key: "color_black" },
            { name: "Blanc", code: "#FFFFFF", key: "color_white" },
            { name: "Rouge", code: "#FF0000", key: "color_red" },
            { name: "Bleu", code: "#0000FF", key: "color_blue" },
            { name: "Vert", code: "#008000", key: "color_green" },
            { name: "Jaune", code: "#FFFF00", key: "color_yellow" },
            { name: "Rose", code: "#FFC0CB", key: "color_pink" },
            { name: "Gris", code: "#808080", key: "color_gray" },
            { name: "Marron", code: "#8B4513", key: "color_brown" },
            { name: "Violet", code: "#800080", key: "color_purple" },
        ];

        // --- Variables Globales ---
        let currentProducts = [];
        let currentOrders = [];
        let currentCategories = [];
        let currentProductPage = 1;
        let currentOrderPage = 1;
        let addSizeSelect, addColorSelect, editSizeSelect, editColorSelect;
        let sidebar, sidebarToggle, sidebarClose, tabs, tabContents, notificationArea;
        let categoriesListBody, categoryModal, categoryModalTitle, categoryForm, categoryIdInput, categoryNameFrInput, categoryNameArInput, categoryErrorMessage;
        let languageChangeHandlerAttached = false;
        let sortField = 'name';
        let sortDirection = 'asc';

        // --- Fonctions Utilitaires ---
        function closeModal(modalId) {
            document.getElementById(modalId)?.classList.add("hidden");
        }

        async function fetchApi(url, options = {}) {
            try {
                const res = await fetch(url, { credentials: 'same-origin', ...options });
                if (!res.ok) {
                    let errorData;
                    try { errorData = await res.json(); } catch { errorData = { message: `HTTP error ${res.status}` }; }
                    const error = new Error(errorData.message || errorData.error || errorData.message);
                    error.data = errorData;
                    error.status = res.status;
                    throw error;
                }
                if (res.status === 204 || res.headers.get("content-length") === "0") {
                    return { success: true };
                }
                return await res.json();
            } catch (error) {
                console.error(`API Call Failed: ${options?.method || 'GET'} ${url}`, error);
                if (typeof showNotification === 'function') {
                    showNotification('api_error', 'error', { code: error.status || 'N/A', message: error.message });
                }
                throw error;
            }
        }

        function escapeHtml(unsafe) {
            if (unsafe === null || unsafe === undefined) return '';
            const str = String(unsafe);
            return str
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        function safe_json_decode_client(json_string) {
            if (typeof json_string !== 'string') return Array.isArray(json_string) ? json_string : [];
            try {
                const decoded = JSON.parse(json_string);
                return Array.isArray(decoded) ? decoded : [];
            } catch (e) {
                return [];
            }
        }

        function showTableLoading(tbodyId, colspan, loadingKey = 'loading') {
            const tbody = document.getElementById(tbodyId);
            if (tbody && typeof getTranslation === 'function') {
                tbody.innerHTML = `<tr><td colspan="${colspan}" class="px-4 py-10 text-center text-gray-500" data-lang="${loadingKey}">${getTranslation(loadingKey)}...</td></tr>`;
            }
        }

        function showTableError(tbodyId, colspan, errorKey = 'error_loading_data') {
            const tbody = document.getElementById(tbodyId);
            if (tbody && typeof getTranslation === 'function') {
                tbody.innerHTML = `<tr><td colspan="${colspan}" class="px-4 py-10 text-center text-red-500" data-lang="${errorKey}">${getTranslation(errorKey)}</td></tr>`;
            }
        }

        function showNotification(key, type, params = {}) {
            if (!notificationArea || typeof getTranslation !== 'function') return;
            const notification = document.createElement('div');
            notification.className = `notification notification-${type} p-4 rounded-lg shadow-lg flex items-start space-x-3 rtl:space-x-reverse`;
            let icon = '';
            if (type === 'success') icon = 'fa-check-circle';
            else if (type === 'error') icon = 'fa-exclamation-circle';
            else if (type === 'info') icon = 'fa-info-circle';
            let message = getTranslation(key, params);
            notification.innerHTML = `
                <i class="fas ${icon} text-lg"></i>
                <div class="flex-1">
                    <p class="text-sm">${message}</p>
                </div>
                <button class="close-notification text-lg hover:opacity-80" aria-label="${getTranslation('close')}">
                    <i class="fas fa-times"></i>
                </button>
            `;
            notificationArea.appendChild(notification);
            setTimeout(() => {
                notification.classList.add('fade-out');
                setTimeout(() => notification.remove(), 500);
            }, 5000);
            notification.querySelector('.close-notification').addEventListener('click', () => {
                notification.classList.add('fade-out');
                setTimeout(() => notification.remove(), 500);
            });
        }

        // --- Fonctions API ---
        async function fetchCategoriesForAdmin() {
            console.log("Fetching categories...");
            try {
                const data = await fetchApi(`${API_BASE_PATH}categories.php?lang=${getLanguage()}`);
                currentCategories = Array.isArray(data) ? data : [];
                console.log("Categories fetched:", currentCategories.length);
                return currentCategories;
            } catch (e) {
                currentCategories = [];
                return [];
            }
        }

        async function fetchProductsForAdmin() {
            console.log("Fetching products...");
            try {
                const data = await fetchApi(`${API_BASE_PATH}products.php?lang=${getLanguage()}`);
                currentProducts = Array.isArray(data) ? data : [];
                console.log("Products fetched:", currentProducts.length);
                return currentProducts;
            } catch (e) {
                currentProducts = [];
                return [];
            }
        }

        async function fetchOrdersForAdmin() {
            console.log("Fetching orders...");
            try {
                const data = await fetchApi(`${API_BASE_PATH}orders.php?lang=${getLanguage()}`);
                if (!data.success || !Array.isArray(data.orders)) {
                    currentOrders = [];
                    return [];
                }
                currentOrders = data.orders.map(order => ({
                    order_id: order.id,
                    customer_name: order.name,
                    order_date: order.created_at,
                    items: order.items || [],
                    total: parseFloat(order.total_price) || 0,
                    status: order.status,
                    wilaya: order.wilaya,
                    email: order.email_or_whatsapp,
                    phone: order.phone,
                    item_count: order.item_count || 0
                }));
                console.log("Orders fetched and transformed:", currentOrders.length);
                return currentOrders;
            } catch (e) {
                console.error("Failed to fetch orders:", e);
                currentOrders = [];
                return [];
            }
        }

        async function fetchOrderDetailsForAdmin(id) {
            console.log(`Fetching details for order ${id}...`);
            try {
                const data = await fetchApi(`${API_BASE_PATH}orders.php?id=${id}&lang=${getLanguage()}`);
                if (!data.success || !data.order) return null;
                const order = data.order;
                return {
                    order_id: order.id,
                    customer_name: order.name,
                    order_date: order.created_at,
                    items: order.items || [],
                    total: parseFloat(order.total_price) || 0,
                    status: order.status,
                    wilaya: order.wilaya,
                    email: order.email_or_whatsapp,
                    phone: order.phone,
                    item_count: order.item_count || 0
                };
            } catch (e) {
                console.error("Failed to fetch order details:", e);
                return null;
            }
        }

        async function fetchProductForEditModal(id) {
            console.log(`Fetching details for product ${id} for edit...`);
            try {
                const data = await fetchApi(`${API_BASE_PATH}products.php?id=${id}`);
                if (typeof data !== 'object' || data === null) throw new Error('Invalid product data for edit');
                data.images = safe_json_decode_client(data.images);
                data.sizes = safe_json_decode_client(data.sizes);
                data.colors = safe_json_decode_client(data.colors);
                data.name_fr = data.name_fr || '';
                data.name_ar = data.name_ar || '';
                data.description_fr = data.description_fr || '';
                data.description_ar = data.description_ar || '';
                return data;
            } catch (error) {
                showNotification('error_loading_product', 'error');
                return null;
            }
        }

        async function addProduct(formData) {
            try {
                const response = await fetchApi(`${API_BASE_PATH}products.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(Object.fromEntries(formData))
                });
                showNotification('product_added', 'success');
                await loadProducts();
                return response;
            } catch (error) {
                showNotification('error_adding_product', 'error', { message: error.message });
                throw error;
            }
        }

        async function updateProduct(id, formData) {
            try {
                const response = await fetchApi(`${API_BASE_PATH}products.php?id=${id}`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(Object.fromEntries(formData))
                });
                showNotification('product_updated', 'success');
                await loadProducts();
                return response;
            } catch (error) {
                showNotification('error_updating_product', 'error', { message: error.message });
                throw error;
            }
        }

        async function deleteProduct(id) {
            try {
                const response = await fetchApi(`${API_BASE_PATH}products.php?id=${id}`, {
                    method: 'DELETE'
                });
                showNotification('product_deleted', 'success');
                await loadProducts();
                return response;
            } catch (error) {
                showNotification('error_deleting_product', 'error', { message: error.message });
                throw error;
            }
        }

        async function updateOrderStatus(id, status) {
            try {
                const response = await fetchApi(`${API_BASE_PATH}orders.php?id=${id}`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ status })
                });
                showNotification('order_updated', 'success');
                await loadOrders();
                return response;
            } catch (error) {
                showNotification('error_updating_order', 'error', { message: error.message });
                throw error;
            }
        }

        async function addCategory(formData) {
            try {
                const response = await fetchApi(`${API_BASE_PATH}categories.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(Object.fromEntries(formData))
                });
                showNotification('category_added', 'success');
                await loadCategoriesAndRefreshSelects();
                return response;
            } catch (error) {
                showNotification('error_adding_category', 'error', { message: error.message });
                throw error;
            }
        }

        async function updateCategory(id, formData) {
            try {
                const response = await fetchApi(`${API_BASE_PATH}categories.php?id=${id}`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(Object.fromEntries(formData))
                });
                showNotification('category_updated', 'success');
                await loadCategoriesAndRefreshSelects();
                return response;
            } catch (error) {
                showNotification('error_updating_category', 'error', { message: error.message });
                throw error;
            }
        }

        async function deleteCategory(id) {
            try {
                const response = await fetchApi(`${API_BASE_PATH}categories.php?id=${id}`, {
                    method: 'DELETE'
                });
                showNotification('category_deleted', 'success');
                await loadCategoriesAndRefreshSelects();
                return response;
            } catch (error) {
                showNotification('error_deleting_category', 'error', { message: error.message });
                throw error;
            }
        }

        // --- Fonctions de Chargement des Données ---
        async function loadProducts() {
            console.log("Loading products...");
            showTableLoading("products-list", 7, "loading_products");
            try {
                const products = await fetchProductsForAdmin();
                renderTable();
                updateStats(products, currentCategories, currentOrders);
            } catch (e) {
                console.error("Failed to load products:", e);
                showTableError("products-list", 7, "error_loading_products");
            }
        }

        async function loadOrders() {
            console.log("Loading orders...");
            showTableLoading("orders-list", 7, "loading_orders");
            try {
                const orders = await fetchOrdersForAdmin();
                renderOrdersTable();
                updateStats(currentProducts, currentCategories, orders);
            } catch (e) {
                console.error("Failed to load orders:", e);
                showTableError("orders-list", 7, "error_loading_orders");
            }
        }

        async function loadCategories() {
            console.log("Loading categories...");
            showTableLoading("categories-list", 4, "loading_categories");
            try {
                const categories = await fetchCategoriesForAdmin();
                renderCategoriesTable(categories);
                updateStats(currentProducts, categories, currentOrders);
            } catch (e) {
                console.error("Failed to load categories:", e);
                showTableError("categories-list", 4, "error_loading_categories");
            }
        }

        async function loadCategoriesAndRefreshSelects() {
            console.log("Refreshing categories and related selects/filters...");
            try {
                const cats = await fetchCategoriesForAdmin();
                await populateCategorySelects(cats);
                populateCategoryFilter(cats);
                if (document.querySelector('.tab[data-tab="categories"].active')) {
                    renderCategoriesTable(cats);
                }
            } catch (e) {
                console.error("Failed to refresh categories:", e);
            }
        }

        // --- Fonctions UI ---
        function updateStats(products = [], categories = [], orders = []) {
            console.log("Updating stats...");
            const totalProducts = document.getElementById('total-products');
            const promoProducts = document.getElementById('promo-products');
            const newProducts = document.getElementById('new-products');
            const totalCategories = document.getElementById('total-categories');
            const totalOrders = document.getElementById('total-orders');
            const totalRevenue = document.getElementById('total-revenue');
            const pendingOrders = document.getElementById('pending-orders');
            const paidOrders = document.getElementById('paid-orders');

            if (totalProducts) totalProducts.textContent = products.length;
            if (promoProducts) promoProducts.textContent = products.filter(p => p.promotion).length;
            if (newProducts) newProducts.textContent = products.filter(p => p.new).length;
            if (totalCategories) totalCategories.textContent = categories.length;
            if (totalOrders) totalOrders.textContent = orders.length;
            if (totalRevenue) {
                const revenue = orders.reduce((sum, order) => sum + (order.total || 0), 0);
                totalRevenue.textContent = `${revenue.toFixed(2)} DZD`;
            }
            if (pendingOrders) pendingOrders.textContent = orders.filter(o => o.status === 'pending').length;
            if (paidOrders) paidOrders.textContent = orders.filter(o => o.status === 'paid').length;
        }

        function populateCategorySelects(categories = []) {
            const selects = [document.getElementById('category'), document.getElementById('edit-category')].filter(Boolean);
            selects.forEach(select => {
                select.innerHTML = `<option value="" data-lang="select_category">${getTranslation('select_category')}</option>`;
                categories.forEach(cat => {
                    const option = document.createElement('option');
                    option.value = cat.id;
                    option.textContent = cat.name_fr || cat.name_ar || `Category ${cat.id}`;
                    select.appendChild(option);
                });
            });
        }

        function populateCategoryFilter(categories = []) {
            const filter = document.getElementById('filter-category');
            if (filter) {
                filter.innerHTML = `<option value="all" data-lang="all_categories_filter">${getTranslation('all_categories_filter')}</option>`;
                categories.forEach(cat => {
                    const option = document.createElement('option');
                    option.value = cat.id;
                    option.textContent = cat.name_fr || cat.name_ar || `Category ${cat.id}`;
                    filter.appendChild(option);
                });
            }
        }

        function renderTable(page = currentProductPage) {
            const tbody = document.getElementById('products-list');
            if (!tbody) return;

            const search = document.getElementById('search-products')?.value.toLowerCase() || '';
            const category = document.getElementById('filter-category')?.value || 'all';

            let filteredProducts = currentProducts.filter(p => {
                const matchesSearch = (p.name_fr || '').toLowerCase().includes(search) || (p.name_ar || '').toLowerCase().includes(search);
                const matchesCategory = category === 'all' || String(p.category_id) === category;
                return matchesSearch && matchesCategory;
            });

            // Apply sorting
            filteredProducts.sort((a, b) => {
                let valueA = a[sortField] || '';
                let valueB = b[sortField] || '';
                if (sortField === 'price') {
                    valueA = parseFloat(valueA) || 0;
                    valueB = parseFloat(valueB) || 0;
                } else {
                    valueA = valueA.toString().toLowerCase();
                    valueB = valueB.toString().toLowerCase();
                }
                if (sortDirection === 'asc') {
                    return valueA > valueB ? 1 : -1;
                } else {
                    return valueA < valueB ? 1 : -1;
                }
            });

            const totalItems = filteredProducts.length;
            const totalPages = Math.ceil(totalItems / productsPageSize);
            currentProductPage = Math.max(1, Math.min(page, totalPages));

            const start = (currentProductPage - 1) * productsPageSize;
            const end = start + productsPageSize;
            const paginatedProducts = filteredProducts.slice(start, end);

            tbody.innerHTML = '';
            if (paginatedProducts.length === 0) {
                tbody.innerHTML = `<tr><td colspan="7" class="px-4 py-10 text-center text-gray-500" data-lang="no_products">${getTranslation('no_products')}</td></tr>`;
            } else {
                paginatedProducts.forEach(product => {
                    const image = product.images && product.images.length > 0 ? product.images[0] : 'assets/images/placeholder.png';
                    const category = currentCategories.find(c => c.id === product.category_id);
                    const categoryName = category ? (category.name_fr || category.name_ar || 'N/A') : 'N/A';
                    const status = [];
                    // Debug translation for promotion_badge
                    const promotionBadgeText = getTranslation('promotion_badge') || 'Promo';
                    console.log(`Translation for promotion_badge: "${promotionBadgeText}"`);
                    if (product.promotion) {
                        status.push(`<span class="badge badge-success" data-lang="promotion_badge">${escapeHtml(promotionBadgeText)}</span>`);
                    }
                    if (product.new) {
                        status.push(`<span class="badge badge-info" data-lang="new_badge">${getTranslation('new_badge') || 'New'}</span>`);
                    }
                    if (product.stock <= 0) {
                        status.push(`<span class="badge badge-danger" data-lang="out_of_stock">${getTranslation('out_of_stock') || 'Out of Stock'}</span>`);
                    }

                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td class="px-4 py-2"><img src="${escapeHtml(image)}" alt="${escapeHtml(product.name_fr || product.name_ar)}" class="product-image" onerror="this.src='assets/images/placeholder.png'"></td>
                        <td class="px-4 py-2">${escapeHtml(product.name_fr || product.name_ar)}</td>
                        <td class="px-4 py-2">${parseFloat(product.price).toFixed(2)} DZD</td>
                        <td class="px-4 py-2">${escapeHtml(categoryName)}</td>
                        <td class="px-4 py-2">${product.stock}</td>
                        <td class="px-4 py-2">${status.join(' ')}</td>
                        <td class="px-4 py-2 ltr:text-right rtl:text-left">
                            <button class="edit-btn text-indigo-600 hover:text-indigo-800 ltr:mr-2 rtl:ml-2" data-id="${product.id}" aria-label="${getTranslation('edit')}">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="delete-btn text-red-600 hover:text-red-800" data-id="${product.id}" data-name="${escapeHtml(product.name_fr || product.name_ar)}" aria-label="${getTranslation('delete')}">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    `;
                    tbody.appendChild(row);
                });
            }

            updatePagination(totalItems, totalPages, currentProductPage, 'products');
        }

        function renderOrdersTable(page = currentOrderPage) {
            const tbody = document.getElementById('orders-list');
            if (!tbody) return;

            const search = document.getElementById('search-orders')?.value.toLowerCase() || '';
            const status = document.getElementById('filter-status')?.value || 'all';

            let filteredOrders = currentOrders.filter(o => {
                const matchesSearch = (o.customer_name || '').toLowerCase().includes(search) || (o.order_id || '').toLowerCase().includes(search);
                const matchesStatus = status === 'all' || o.status === status;
                return matchesSearch && matchesStatus;
            });

            const totalItems = filteredOrders.length;
            const totalPages = Math.ceil(totalItems / ordersPageSize);
            currentOrderPage = Math.max(1, Math.min(page, totalPages));

            const start = (currentOrderPage - 1) * ordersPageSize;
            const end = start + ordersPageSize;
            const paginatedOrders = filteredOrders.slice(start, end);

            tbody.innerHTML = '';
            if (paginatedOrders.length === 0) {
                tbody.innerHTML = `<tr><td colspan="7" class="px-4 py-10 text-center text-gray-500" data-lang="no_orders">${getTranslation('no_orders')}</td></tr>`;
            } else {
                paginatedOrders.forEach(order => {
                    const statusClass = {
                        pending: 'badge-warning',
                        paid: 'badge-success',
                        shipped: 'badge-info',
                        cancelled: 'badge-danger'
                    }[order.status] || 'badge-info';

                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td class="px-4 py-2">${escapeHtml(order.order_id)}</td>
                        <td class="px-4 py-2">${escapeHtml(order.customer_name || 'N/A')}</td>
                        <td class="px-4 py-2">${new Date(order.order_date).toLocaleDateString()}</td>
                        <td class="px-4 py-2">${order.item_count || (order.items?.length || 0)}</td>
                        <td class="px-4 py-2">${parseFloat(order.total || 0).toFixed(2)} DZD</td>
                        <td class="px-4 py-2"><span class="badge ${statusClass}" data-lang="status_${order.status}">${getTranslation(`status_${order.status}`)}</span></td>
                        <td class="px-4 py-2 ltr:text-right rtl:text-left">
                            <button class="view-order-btn text-indigo-600 hover:text-indigo-800" data-id="${order.order_id}" aria-label="${getTranslation('view')}">
                                <i class="fas fa-eye"></i>
                            </button>
                        </td>
                    `;
                    tbody.appendChild(row);
                });
            }

            updatePagination(totalItems, totalPages, currentOrderPage, 'orders');
        }

        function renderCategoriesTable(categories = currentCategories) {
            const tbody = document.getElementById('categories-list');
            if (!tbody) return;

            tbody.innerHTML = '';
            if (categories.length === 0) {
                tbody.innerHTML = `<tr><td colspan="4" class="px-4 py-10 text-center text-gray-500" data-lang="no_categories">${getTranslation('no_categories')}</td></tr>`;
            } else {
                categories.forEach(category => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td class="px-4 py-2">${category.id}</td>
                        <td class="px-4 py-2">${escapeHtml(category.name_fr || 'N/A')}</td>
                        <td class="px-4 py-2">${escapeHtml(category.name_ar || 'N/A')}</td>
                        <td class="px-4 py-2 ltr:text-right rtl:text-left">
                            <button class="edit-category-btn text-indigo-600 hover:text-indigo-800 ltr:mr-2 rtl:ml-2" data-id="${category.id}" aria-label="${getTranslation('edit')}">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="delete-category-btn text-red-600 hover:text-red-800" data-id="${category.id}" data-name="${escapeHtml(category.name_fr || category.name_ar)}" aria-label="${getTranslation('delete')}">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    `;
                    tbody.appendChild(row);
                });
            }
        }

        function updatePagination(totalItems, totalPages, currentPage, type) {
            const pageNumbers = document.getElementById(`${type}-page-numbers`);
            const prevBtn = document.getElementById(`${type}-prev-page`);
            const nextBtn = document.getElementById(`${type}-next-page`);
            const tableInfo = document.getElementById(`${type === 'products' ? 'table' : 'orders-table'}-info`);

            if (!pageNumbers || !prevBtn || !nextBtn || !tableInfo) return;

            const start = Math.max(1, (currentPage - 1) * (type === 'products' ? productsPageSize : ordersPageSize) + 1);
            const end = Math.min(totalItems, currentPage * (type === 'products' ? productsPageSize : ordersPageSize));

            pageNumbers.innerHTML = `<span class="text-sm text-gray-700">${currentPage} / ${totalPages}</span>`;
            prevBtn.disabled = currentPage === 1;
            nextBtn.disabled = currentPage === totalPages;

            tableInfo.textContent = getTranslation('table_info', { start, end, total: totalItems });
            tableInfo.dataset.start = start;
            tableInfo.dataset.end = end;
            tableInfo.dataset.total = totalItems;
        }

        function setupMultiSelect(containerId, items, tagsId, inputId, dropdownId, standardItemsId, toggleId, hiddenId, isColor = false) {
            const tagsContainer = document.getElementById(tagsId);
            const input = document.getElementById(inputId);
            const dropdown = document.getElementById(dropdownId);
            const standardItems = document.getElementById(standardItemsId);
            const toggleBtn = document.getElementById(toggleId);
            const hiddenInput = document.getElementById(hiddenId);

            let selectedItems = [];

            function updateHiddenInput() {
                hiddenInput.value = JSON.stringify(selectedItems);
            }

            function addTag(item, isColor = false) {
                if (!selectedItems.includes(item) && item) {
                    selectedItems.push(item);
                    const tag = document.createElement('span');
                    tag.className = 'multi-select-tag';
                    tag.innerHTML = isColor
                        ? `<span class="color-option" style="background-color: ${item};"></span> <span class="ltr:ml-1 rtl:mr-1">${getTranslation('color_' + item.toLowerCase()) || item}</span> <i class="fas fa-times multi-select-tag-remove"></i>`
                        : `${item} <i class="fas fa-times multi-select-tag-remove"></i>`;
                    tagsContainer.appendChild(tag);
                    tag.querySelector('.multi-select-tag-remove').addEventListener('click', () => {
                        selectedItems = selectedItems.filter(i => i !== item);
                        tag.remove();
                        updateHiddenInput();
                    });
                    updateHiddenInput();
                }
                input.value = '';
            }

            function populateDropdown() {
                standardItems.innerHTML = '';
                items.forEach(item => {
                    const div = document.createElement('div');
                    div.className = 'multi-select-option';
                    if (isColor) {
                        const colorObj = STANDARD_COLORS.find(c => c.code === item);
                        div.innerHTML = `<span class="color-option" style="background-color: ${item};"></span> <span class="ltr:ml-2 rtl:mr-2">${colorObj ? getTranslation(colorObj.key) : item}</span>`;
                    } else {
                        div.textContent = item;
                    }
                    div.addEventListener('click', () => {
                        addTag(item, isColor);
                        dropdown.classList.remove('show');
                    });
                    standardItems.appendChild(div);
                });
            }

            input.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && input.value.trim()) {
                    e.preventDefault();
                    addTag(input.value.trim(), isColor);
                }
            });

            toggleBtn.addEventListener('click', () => {
                dropdown.classList.toggle('show');
            });

            document.addEventListener('click', (e) => {
                if (!document.getElementById(containerId).contains(e.target)) {
                    dropdown.classList.remove('show');
                }
            });

            populateDropdown();
            return {
                setItems: (newItems) => {
                    selectedItems = newItems.filter(item => item);
                    tagsContainer.innerHTML = '';
                    selectedItems.forEach(item => addTag(item, isColor));
                },
                getItems: () => selectedItems
            };
        }

        // --- Event Handlers ---
        function setupEventListeners() {
            sidebar = document.getElementById('sidebar');
            sidebarToggle = document.getElementById('sidebar-toggle');
            sidebarClose = document.getElementById('sidebar-close');
            tabs = document.querySelectorAll('.tab');
            tabContents = document.querySelectorAll('.tab-content');
            notificationArea = document.getElementById('notification-area');
            categoriesListBody = document.getElementById('categories-list');
            categoryModal = document.getElementById('category-modal');
            categoryModalTitle = document.getElementById('category-modal-title');
            categoryForm = document.getElementById('category-form');
            categoryIdInput = document.getElementById('category-id');
            categoryNameFrInput = document.getElementById('category-name-fr');
            categoryNameArInput = document.getElementById('category-name-ar');
            categoryErrorMessage = document.getElementById('category-error-message');

            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', () => sidebar.classList.add('is-open'));
            }
            if (sidebarClose) {
                sidebarClose.addEventListener('click', () => sidebar.classList.remove('is-open'));
            }

            tabs.forEach(tab => {
                tab.addEventListener('click', () => {
                    tabs.forEach(t => t.classList.remove('active'));
                    tabContents.forEach(c => c.classList.add('hidden'));
                    tab.classList.add('active');
                    const tabContent = document.getElementById(`${tab.dataset.tab}-tab`);
                    if (tabContent) tabContent.classList.remove('hidden');

                    if (tab.dataset.tab === 'products') loadProducts();
                    else if (tab.dataset.tab === 'orders') loadOrders();
                    else if (tab.dataset.tab === 'categories') loadCategories();
                });
            });

            document.getElementById('add-product-btn')?.addEventListener('click', () => {
                document.getElementById('add-product-container').classList.toggle('hidden');
            });

            document.getElementById('cancel-add-product')?.addEventListener('click', () => {
                document.getElementById('add-product-container').classList.add('hidden');
                document.getElementById('add-product-form').reset();
                addSizeSelect.setItems([]);
                addColorSelect.setItems([]);
            });

            document.getElementById('add-product-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const formData = new FormData(e.target);
                formData.set('sizes', document.getElementById('sizes').value);
                formData.set('colors', document.getElementById('colors').value);
                formData.set('images', formData.get('images')?.split(',').map(s => s.trim()).filter(s => s) || []);
                formData.set('promotion', formData.get('promotion') === 'on' ? 1 : 0);
                formData.set('new', formData.get('new') === 'on' ? 1 : 0);
                try {
                    await addProduct(formData);
                    e.target.reset();
                    addSizeSelect.setItems([]);
                    addColorSelect.setItems([]);
                    document.getElementById('add-product-container').classList.add('hidden');
                } catch (error) {
                    console.error('Add product failed:', error);
                }
            });

            document.getElementById('edit-product-form')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const formData = new FormData(e.target);
                formData.set('sizes', document.getElementById('edit-sizes-hidden').value);
                formData.set('colors', document.getElementById('edit-colors-hidden').value);
                formData.set('images', formData.get('images')?.split(',').map(s => s.trim()).filter(s => s) || []);
                formData.set('promotion', formData.get('promotion') === 'on' ? 1 : 0);
                formData.set('new', formData.get('new') === 'on' ? 1 : 0);
                const id = document.getElementById('edit-id').value;
                try {
                    await updateProduct(id, formData);
                    closeModal('edit-modal');
                } catch (error) {
                    console.error('Update product failed:', error);
                }
            });

            document.getElementById('products-list')?.addEventListener('click', async (e) => {
                if (e.target.closest('.edit-btn')) {
                    const id = e.target.closest('.edit-btn').dataset.id;
                    const product = await fetchProductForEditModal(id);
                    if (product) {
                        document.getElementById('edit-id').value = product.id;
                        document.getElementById('edit-name').value = product.name_fr || '';
                        document.getElementById('edit-name_ar').value = product.name_ar || '';
                        document.getElementById('edit-price').value = product.price;
                        document.getElementById('edit-stock').value = product.stock;
                        document.getElementById('edit-description').value = product.description_fr || '';
                        document.getElementById('edit-description_ar').value = product.description_ar || '';
                        document.getElementById('edit-category').value = product.category_id || '';
                        document.getElementById('edit-images').value = product.images?.join(', ') || '';
                        document.getElementById('edit-promotion').checked = !!product.promotion;
                        document.getElementById('edit-new').checked = !!product.new;
                        editSizeSelect.setItems(product.sizes || []);
                        editColorSelect.setItems(product.colors || []);
                        document.getElementById('edit-modal').classList.remove('hidden');
                    }
                } else if (e.target.closest('.delete-btn')) {
                    const id = e.target.closest('.delete-btn').dataset.id;
                    const name = e.target.closest('.delete-btn').dataset.name;
                    document.getElementById('delete-modal-text').textContent = getTranslation('delete_product_confirm', { name });
                    document.getElementById('delete-modal').classList.remove('hidden');
                    document.getElementById('confirm-delete').onclick = async () => {
                        try {
                            await deleteProduct(id);
                            closeModal('delete-modal');
                        } catch (error) {
                            console.error('Delete product failed:', error);
                        }
                    };
                }
            });

            document.getElementById('close-edit-modal')?.addEventListener('click', () => closeModal('edit-modal'));
            document.getElementById('close-edit-modal-x')?.addEventListener('click', () => closeModal('edit-modal'));
            document.getElementById('close-delete-modal')?.addEventListener('click', () => closeModal('delete-modal'));
            document.getElementById('cancel-delete')?.addEventListener('click', () => closeModal('delete-modal'));

            document.getElementById('orders-list')?.addEventListener('click', async (e) => {
                if (e.target.closest('.view-order-btn')) {
                    const id = e.target.closest('.view-order-btn').dataset.id;
                    const order = await fetchOrderDetailsForAdmin(id);
                    if (order) {
                        document.getElementById('modal-order-id').textContent = order.order_id;
                        document.getElementById('modal-order-name').textContent = order.customer_name || 'N/A';
                        document.getElementById('modal-order-wilaya').textContent = order.wilaya || 'N/A';
                        document.getElementById('modal-order-email').textContent = order.email || 'N/A';
                        document.getElementById('modal-order-phone').textContent = order.phone || 'N/A';
                        document.getElementById('modal-order-date').textContent = new Date(order.order_date).toLocaleString();
                        document.getElementById('modal-order-total').textContent = `${parseFloat(order.total || 0).toFixed(2)} DZD`;
                        const itemsList = document.getElementById('modal-order-items');
                        itemsList.innerHTML = order.items?.length > 0
                            ? order.items.map(item => `<li>${escapeHtml(item.name)} - ${item.quantity} x ${parseFloat(item.price).toFixed(2)} DZD</li>`).join('')
                            : `<li data-lang="no_items">${getTranslation('no_items')}</li>`;
                        document.getElementById('order-status').value = order.status;
                        document.getElementById('order-modal').classList.remove('hidden');
                    }
                }
            });

            document.getElementById('close-order-modal')?.addEventListener('click', () => closeModal('order-modal'));
            document.getElementById('close-order-modal-x')?.addEventListener('click', () => closeModal('order-modal'));

            document.getElementById('save-order-status')?.addEventListener('click', async () => {
                const id = document.getElementById('modal-order-id').textContent;
                const status = document.getElementById('order-status').value;
                try {
                    await updateOrderStatus(id, status);
                    closeModal('order-modal');
                } catch (error) {
                    console.error('Update order status failed:', error);
                }
            });

            document.getElementById('search-products')?.addEventListener('input', () => renderTable());
            document.getElementById('filter-category')?.addEventListener('change', () => renderTable());
            document.getElementById('search-orders')?.addEventListener('input', () => renderOrdersTable());
            document.getElementById('filter-status')?.addEventListener('change', () => renderOrdersTable());

            document.getElementById('prev-page')?.addEventListener('click', () => renderTable(currentProductPage - 1));
            document.getElementById('next-page')?.addEventListener('click', () => renderTable(currentProductPage + 1));
            document.getElementById('orders-prev-page')?.addEventListener('click', () => renderOrdersTable(currentOrderPage - 1));
            document.getElementById('orders-next-page')?.addEventListener('click', () => renderOrdersTable(currentOrderPage + 1));

            document.getElementById('logout-btn')?.addEventListener('click', async () => {
                try {
                    await fetchApi('api/logout.php', { method: 'POST' });
                    window.location.href = 'login.html';
                } catch (error) {
                    console.error('Logout failed:', error);
                }
            });

            document.getElementById('products-list')?.addEventListener('click', (e) => {
                const th = e.target.closest('th[data-sort]');
                if (th) {
                    const newSortField = th.dataset.sort;
                    if (sortField === newSortField) {
                        sortDirection = sortDirection === 'asc' ? 'desc' : 'asc';
                    } else {
                        sortField = newSortField;
                        sortDirection = 'asc';
                    }
                    renderTable();
                }
            });

            document.getElementById('add-category-btn')?.addEventListener('click', () => {
                categoryModalTitle.innerHTML = `<i class="fas fa-plus-circle ltr:mr-2 rtl:ml-2 text-indigo-500"></i> <span data-lang="add_category">${getTranslation('add_category')}</span>`;
                categoryForm.reset();
                categoryIdInput.value = '';
                categoryErrorMessage.classList.add('hidden');
                categoryModal.classList.remove('hidden');
            });

            document.getElementById('close-category-modal')?.addEventListener('click', () => closeModal('category-modal'));
            document.getElementById('close-category-modal-x')?.addEventListener('click', () => closeModal('category-modal'));

            document.getElementById('categories-list')?.addEventListener('click', async (e) => {
                if (e.target.closest('.edit-category-btn')) {
                    const id = e.target.closest('.edit-category-btn').dataset.id;
                    const category = currentCategories.find(c => c.id == id);
                    if (category) {
                        categoryModalTitle.innerHTML = `<i class="fas fa-edit ltr:mr-2 rtl:ml-2 text-indigo-500"></i> <span data-lang="edit_category">${getTranslation('edit_category')}</span>`;
                        categoryIdInput.value = category.id;
                        categoryNameFrInput.value = category.name_fr || '';
                        categoryNameArInput.value = category.name_ar || '';
                        categoryErrorMessage.classList.add('hidden');
                        categoryModal.classList.remove('hidden');
                    }
                } else if (e.target.closest('.delete-category-btn')) {
                    const id = e.target.closest('.delete-category-btn').dataset.id;
                    const name = e.target.closest('.delete-category-btn').dataset.name;
                    document.getElementById('delete-modal-text').textContent = getTranslation('delete_category_confirm', { name });
                    document.getElementById('delete-modal').classList.remove('hidden');
                    document.getElementById('confirm-delete').onclick = async () => {
                        try {
                            await deleteCategory(id);
                            closeModal('delete-modal');
                        } catch (error) {
                            console.error('Delete category failed:', error);
                            if (error.status === 409) {
                                showNotification('category_in_use', 'error');
                            }
                        }
                    };
                }
            });

            categoryForm?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const formData = new FormData(e.target);
                try {
                    if (categoryIdInput.value) {
                        await updateCategory(categoryIdInput.value, formData);
                    } else {
                        await addCategory(formData);
                    }
                    closeModal('category-modal');
                } catch (error) {
                    console.error('Category operation failed:', error);
                    categoryErrorMessage.textContent = getTranslation('error_saving_category', { message: error.message });
                    categoryErrorMessage.classList.remove('hidden');
                }
            });

            // Handle initial tab from URL
            const urlParams = new URLSearchParams(window.location.search);
            const initialTab = urlParams.get('tab') || 'products';
            const statusFilter = urlParams.get('status');
            tabs.forEach(tab => {
                if (tab.dataset.tab === initialTab) {
                    tab.click();
                    if (initialTab === 'orders' && statusFilter) {
                        const filterStatus = document.getElementById('filter-status');
                        if (filterStatus) {
                            filterStatus.value = statusFilter;
                            filterStatus.dispatchEvent(new Event('change'));
                        }
                    }
                }
            });
        }

        // --- Initialisation ---
        async function init() {
            try {
                addSizeSelect = setupMultiSelect(
                    'add-size-container', STANDARD_SIZES, 'size-tags', 'size-input',
                    'size-dropdown', 'standard-sizes', 'size-dropdown-toggle', 'sizes'
                );
                addColorSelect = setupMultiSelect(
                    'add-color-container', STANDARD_COLORS.map(c => c.code), 'color-tags', 'color-input',
                    'color-dropdown', 'standard-colors', 'color-dropdown-toggle', 'colors', true
                );
                editSizeSelect = setupMultiSelect(
                    'edit-size-container', STANDARD_SIZES, 'edit-size-tags', 'edit-size-input',
                    'edit-size-dropdown', 'edit-standard-sizes', 'edit-size-dropdown-toggle', 'edit-sizes-hidden'
                );
                editColorSelect = setupMultiSelect(
                    'edit-color-container', STANDARD_COLORS.map(c => c.code), 'edit-color-tags', 'edit-color-input',
                    'edit-color-dropdown', 'edit-standard-colors', 'edit-color-dropdown-toggle', 'edit-colors-hidden', true
                );

                await loadCategoriesAndRefreshSelects();
                setupEventListeners();

                if (!languageChangeHandlerAttached) {
                    document.addEventListener('languageChange', async () => {
                        console.log("Language changed, refreshing data...");
                        await loadCategoriesAndRefreshSelects();
                        const activeTab = document.querySelector('.tab.active')?.dataset.tab;
                        if (activeTab === 'products') await loadProducts();
                        else if (activeTab === 'orders') await loadOrders();
                        else if (activeTab === 'categories') await loadCategories();
                    });
                    languageChangeHandlerAttached = true;
                }

                // Load initial tab data
                const activeTab = document.querySelector('.tab.active')?.dataset.tab;
                if (activeTab === 'products') await loadProducts();
                else if (activeTab === 'orders') await loadOrders();
                else if (activeTab === 'categories') await loadCategories();
            } catch (error) {
                console.error('Initialization failed:', error);
                showNotification('init_error', 'error', { message: error.message });
            }
        }

        // --- Start ---
        document.addEventListener('DOMContentLoaded', init);