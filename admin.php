<?php
// admin.php
session_start(); // Start or resume the existing session

// Check if the user is logged in AND has the 'admin' role
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    if (isset($_SESSION['user_id'])) { // Destroy session if it exists but is invalid
        $_SESSION = array();
        if (ini_get("session.use_cookies")) { 
            $params = session_get_cookie_params(); 
            setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]); 
        }
        session_destroy();
    }
    header('Location: login.html?error=unauthorized'); // Redirect
    exit; // Stop execution
}
// User is admin and logged in
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-lang="admin_panel">Panneau d'administration - Amina Shop DZ</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,aspect-ratio"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:ital,wght@0,400;0,700;1,400;1,700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Fonts managed by JS via .font-latin / .font-arabic classes */
        body { scroll-behavior: smooth; }
        body.font-latin { font-family: 'Inter', sans-serif; }
        body.font-arabic { font-family: 'Amiri', 'Inter', sans-serif; }
        :root { --primary-color: #4f46e5; --secondary-color: #7c3aed; }
        /* Sidebar */
        .sidebar { transition: transform 0.3s ease-in-out; transform: translateX(-100%); width: 16rem; position: fixed; height: 100%; top: 0; left: 0; z-index: 50; background-image: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%); color: white; display: flex; flex-direction: column; } 
        .sidebar.is-open { transform: translateX(0); }
        .rtl .sidebar { transform: translateX(100%); left: auto; right: 0; } 
        .rtl .sidebar.is-open { transform: translateX(0); }
        @media (min-width: 768px) { 
            .sidebar { transform: translateX(0) !important; position: sticky; flex-shrink: 0; height: 100vh; } 
            .main-content-area { flex-grow: 1; } 
            .mobile-header { display: none; } 
        }
        /* Other Styles */
        .card { background-color: white; border-radius: 0.5rem; box-shadow: 0 1px 3px 0 rgba(0,0,0,0.1), 0 1px 2px -1px rgba(0,0,0,0.1); transition: transform 0.2s ease, box-shadow 0.2s ease; } 
        .card:hover { transform: translateY(-2px); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -2px rgba(0,0,0,0.1); }
        .btn { transition: all 0.2s ease; display: inline-flex; align-items: center; justify-content: center; padding: 0.5rem 1rem; border-radius: 0.375rem; font-weight: 500; cursor: pointer; border: 1px solid transparent; }
        .btn:disabled { opacity: 0.7; cursor: not-allowed; }
        .btn-primary { background-image: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%); color: white; } 
        .btn-primary:hover:not(:disabled) { filter: brightness(1.1); }
        .btn-danger { background-color: #ef4444; color: white; } 
        .btn-danger:hover:not(:disabled) { background-color: #dc2626; }
        .btn-success { background-color: #10b981; color: white; } 
        .btn-success:hover:not(:disabled) { background-color: #059669; }
        .btn-secondary { background-color: #e5e7eb; color: #374151; border-color: #d1d5db; } 
        .btn-secondary:hover:not(:disabled) { background-color: #f3f4f6; }
        .table-responsive { overflow-x: auto; -webkit-overflow-scrolling: touch; border: 1px solid #e5e7eb; border-radius: 0.25rem; }
        .badge { display: inline-flex; align-items: center; padding: 0.25rem 0.6rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 500; line-height: 1; }
        .badge-success { background-color: #d1fae5; color: #065f46; } 
        .badge-danger { background-color: #fee2e2; color: #991b1b; } 
        .badge-info { background-color: #dbeafe; color: #1e40af; } 
        .badge-warning { background-color: #fef3c7; color: #92400e; }
        .form-label { display: block; font-size: 0.875rem; font-weight: 500; color: #374151; margin-bottom: 0.25rem; }
        .form-input, .form-select, .form-textarea { display: block; width: 100%; border: 1px solid #d1d5db; border-radius: 0.375rem; box-shadow: 0 1px 2px 0 rgba(0,0,0,0.05); padding: 0.5rem 0.75rem; font-size: 0.875rem; line-height: 1.25rem; transition: border-color 0.2s ease, box-shadow 0.2s ease; }
        .form-input:focus, .form-select:focus, .form-textarea:focus { border-color: var(--primary-color); outline: none; box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.3); }
        .form-checkbox { border-radius: 0.25rem; border-color: #d1d5db; color: var(--primary-color); } 
        .form-checkbox:focus { outline: none; box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.3); ring-offset: 0 !important; }
        .multi-select-container { position: relative; } 
        .multi-select-input-wrapper { display: flex; flex-wrap: wrap; align-items: center; border: 1px solid #d1d5db; border-radius: 0.375rem; padding: 0.5rem 0.75rem; min-height: 42px; } 
        .multi-select-input-wrapper:focus-within { border-color: var(--primary-color); box-shadow: 0 0 0 1px var(--primary-color); } 
        .multi-select-tag { display: inline-flex; align-items: center; background-color: #e5e7eb; border-radius: 9999px; padding: 0.15rem 0.6rem; margin-right: 0.3rem; margin-bottom: 0.3rem; font-size: 0.8rem; } 
        .multi-select-tag-remove { margin-left: 0.25rem; cursor: pointer; color: #6b7280; } 
        .multi-select-tag-remove:hover { color: #111827; } 
        .multi-select-input { flex-grow: 1; border: none; outline: none; padding: 0.2rem 0; min-width: 80px; font-size: 0.875rem; } 
        .multi-select-dropdown { display: none; position: absolute; width: 100%; max-height: 200px; overflow-y: auto; background: white; border: 1px solid #d1d5db; border-radius: 0.375rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); z-index: 50; margin-top: 0.25rem; } 
        .multi-select-dropdown.show { display: block; } 
        .multi-select-option { padding: 0.5rem 0.75rem; cursor: pointer; font-size: 0.875rem; } 
        .multi-select-option:hover { background-color: #f3f4f6; } 
        .color-option { display: inline-block; width: 16px; height: 16px; border-radius: 50%; border: 1px solid #d1d5db; vertical-align: middle; }
        .tabs { display: flex; border-bottom: 2px solid #e5e7eb; margin-bottom: 1.5rem; } 
        .tab { padding: 0.75rem 1.5rem; cursor: pointer; font-weight: 500; color: #6b7280; transition: all 0.2s ease; border-bottom: 2px solid transparent; margin-bottom: -2px; } 
        .tab.active { color: var(--primary-color); border-bottom-color: var(--primary-color); } 
        .tab:hover { color: var(--primary-color); }
        th { background-color: #f9fafb; } 
        th, td { padding: 0.75rem 1rem; white-space: nowrap; font-size: 0.875rem; } 
        td { color: #374151; } 
        .product-image { width: 40px; height: 40px; object-fit: cover; border-radius: 4px; } 
        .status-bar { display: flex; gap: 1rem; align-items: center; flex-wrap: wrap; }
        /* Notifications */
        #notification-area { position: fixed; top: 1.25rem; right: 1.25rem; z-index: 100; width: 100%; max-width: 24rem; space-y: 0.75rem; }
        .rtl #notification-area { right: auto; left: 1.25rem; }
        .notification { opacity: 1; transition: opacity 0.5s ease-out, transform 0.5s ease-out; transform: translateX(0); margin-left: auto; margin-right: 0; } 
        .notification.fade-out { opacity: 0; transform: translateX(20px); }
        .rtl .notification { margin-left: 0; margin-right: auto; } 
        .rtl .notification.fade-out { transform: translateX(-20px); }
        .notification-success { background-color: #f0fdf4; border-left-width: 4px; border-color: #22c55e; color: #166534; } 
        .notification-success i { color: #16a34a; } 
        .notification-success button { color: #15803d; } 
        .notification-success button:hover { color: #166534; }
        .notification-error { background-color: #fff1f2; border-left-width: 4px; border-color: #f43f5e; color: #9f1239; } 
        .notification-error i { color: #e11d48; } 
        .notification-error button { color: #be123c; } 
        .notification-error button:hover { color: #9f1239; }
        .notification-info { background-color: #eff6ff; border-left-width: 4px; border-color: #3b82f6; color: #1e40af; } 
        .notification-info i { color: #2563eb; } 
        .notification-info button { color: #1d4ed8; } 
        .notification-info button:hover { color: #1e40af; }
        .rtl .notification-success, .rtl .notification-error, .rtl .notification-info { border-left-width: 0; border-right-width: 4px; }
        /* Language Switcher Active */
        .lang-switcher button.lang-active { font-weight: 700; }
        .sidebar-footer .lang-switcher button.lang-active { color: #facc15 !important; }
        .mobile-header .lang-switcher button.lang-active { color: var(--primary-color) !important; }
        /* RTL Specific Adjustments */
        .rtl { direction: rtl; } 
        .rtl .text-left { text-align: right; } 
        .rtl .text-right { text-align: left; } 
        .rtl .ml-1 { margin-left: 0; margin-right: 0.25rem; } 
        .rtl .mr-1 { margin-right: 0; margin-left: 0.25rem; } 
        .rtl .ml-2 { margin-left: 0; margin-right: 0.5rem; } 
        .rtl .mr-2 { margin-right: 0; margin-left: 0.5rem; } 
        .rtl .ml-3 { margin-left: 0; margin-right: 0.75rem; } 
        .rtl .mr-3 { margin-right: 0; margin-left: 0.75rem; } 
        .rtl .space-x-1 > :not([hidden]) ~ :not([hidden]) { margin-right: 0.25rem; margin-left: 0; } 
        .rtl .space-x-2 > :not([hidden]) ~ :not([hidden]) { margin-right: 0.5rem; margin-left: 0; } 
        .rtl .space-x-3 > :not([hidden]) ~ :not([hidden]) { margin-right: 0.75rem; margin-left: 0; } 
        .rtl .pl-3 { padding-left: 0; padding-right: 0.75rem; } 
        .rtl .pr-4 { padding-right: 0; padding-left: 1rem; } 
        .rtl .pl-10 { padding-left: 0; padding-right: 2.5rem; } 
        .rtl .left-0 { left: auto; right: 0; } 
        .rtl .right-0 { right: auto; left: 0; } 
        .rtl .inset-y-0.left-0 { left: auto; right: 0; } 
        .rtl .multi-select-tag { margin-left: 0.3rem; margin-right: 0; } 
        .rtl .multi-select-tag-remove { margin-right: 0.25rem; margin-left: 0; } 
        .rtl .color-option { margin-left: 5px; margin-right: 0; } 
        .rtl th, .rtl td { text-align: right; } 
        .rtl th.ltr\:text-right, .rtl td.ltr\:text-right { text-align: left; } 
        .rtl .justify-end { justify-content: flex-start; } 
        .rtl .justify-start { justify-content: flex-end; } 
        .rtl .form-checkbox { margin-left: 0.5rem; margin-right: 0; } 
        .rtl .sidebar-nav-link i { margin-right: 0; margin-left: 0.75rem;}
    </style>
</head>
<body class="antialiased">
    <div class="flex h-screen bg-gray-100">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="flex flex-col h-full">
                <div class="flex items-center justify-between h-16 px-4 border-b border-white/10 flex-shrink-0">
                    <a href="index.html" class="text-xl font-bold flex items-center text-white">
                        <i class="fas fa-store ltr:mr-2 rtl:ml-2"></i>
                        <span data-lang="amina_shop_dz">Amina Shop DZ</span>
                    </a>
                    <button id="sidebar-close" class="md:hidden text-white hover:bg-white/10 rounded p-1 focus:outline-none" aria-label="Close menu">
                        <i class="fas fa-times fa-fw"></i>
                    </button>
                </div>
                <nav class="flex-1 overflow-y-auto p-4">
                    <h3 class="text-xs uppercase font-semibold text-indigo-200 tracking-wider mb-2" data-lang="main_menu">Menu Principal</h3>
                    <ul class="space-y-1 mb-6">
                        <li><a href="index.html" class="sidebar-nav-link flex items-center px-3 py-2 rounded-lg text-indigo-100 hover:bg-white/10 hover:text-white transition"><i class="fas fa-home fa-fw w-5"></i><span data-lang="home">Accueil</span></a></li>
                        <li><a href="catalog.html" class="sidebar-nav-link flex items-center px-3 py-2 rounded-lg text-indigo-100 hover:bg-white/10 hover:text-white transition"><i class="fas fa-list fa-fw w-5"></i><span data-lang="catalog">Catalogue</span></a></li>
                        <li><a href="cart.html" class="sidebar-nav-link flex items-center px-3 py-2 rounded-lg text-indigo-100 hover:bg-white/10 hover:text-white transition"><i class="fas fa-shopping-cart fa-fw w-5"></i><span data-lang="cart">Panier</span></a></li>
                        <li><a href="admin.php" class="sidebar-nav-link flex items-center px-3 py-2 rounded-lg bg-white/20 text-white"><i class="fas fa-user-shield fa-fw w-5"></i><span data-lang="admin">Admin</span></a></li>
                    </ul>
                    <h3 class="text-xs uppercase font-semibold text-indigo-200 tracking-wider mb-2" data-lang="actions_menu">Actions</h3>
                    <ul class="space-y-1">
                        <li><a href="admin.php?tab=orders&status=paid" class="sidebar-nav-link flex items-center px-3 py-2 rounded-lg text-indigo-100 hover:bg-white/10 hover:text-white transition"><i class="fas fa-money-check-alt fa-fw w-5"></i><span data-lang="paid_orders_link">Commandes Payées</span></a></li>
                        <li><button id="logout-btn" class="w-full flex items-center px-3 py-2 rounded-lg text-indigo-100 hover:bg-white/10 hover:text-white transition ltr:text-left rtl:text-right"><i class="fas fa-sign-out-alt fa-fw w-5"></i><span data-lang="logout">Déconnexion</span></button></li>
                    </ul>
                </nav>
                <div class="mt-auto p-4 border-t border-white/10 sidebar-footer">
                    <div class="lang-switcher flex items-center justify-center space-x-2 rtl:space-x-reverse mb-2">
                        <button data-lang="fr" class="text-xs px-2 py-1 rounded text-indigo-200 hover:bg-white/20 transition">Français</button>
                        <span class="text-indigo-200 text-xs">|</span>
                        <button data-lang="ar" class="text-xs px-2 py-1 rounded text-indigo-200 hover:bg-white/20 transition">العربية</button>
                    </div>
                    <div class="text-center text-xs text-indigo-200" data-lang="rights_reserved">© 2025 Amina Shop DZ</div>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="main-content-area flex-1 flex flex-col overflow-hidden">
            <header class="mobile-header bg-white shadow-sm h-16 flex items-center justify-between px-4">
                <button id="sidebar-toggle" class="md:hidden text-gray-600 hover:text-indigo-600 focus:outline-none p-2 -ml-2" aria-label="Open menu">
                    <i class="fas fa-bars fa-fw text-xl"></i>
                </button>
                <a href="index.html" class="text-lg font-bold text-indigo-600" data-lang="amina_shop_dz">Amina Shop DZ</a>
                <div class="w-8"></div>
            </header>
            <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8">
                <!-- Notification Area -->
                <div id="notification-area" class="fixed top-5 right-5 z-[100] w-full max-w-sm space-y-3"></div>

                <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6">
                    <div>
                        <h1 class="text-2xl md:text-3xl font-bold text-gray-800" data-lang="admin_panel">Panneau d'administration</h1>
                        <p class="text-gray-600" data-lang="manage_products_orders">Gérer les produits, commandes et catégories</p>
                    </div>
                    <div class="status-bar mt-4 md:mt-0 space-x-3 rtl:space-x-reverse">
                        <div class="flex items-center bg-green-100 text-green-800 px-3 py-1.5 rounded-full text-sm">
                            <i class="fas fa-shopping-cart ltr:mr-1.5 rtl:ml-1.5"></i>
                            <span data-lang="total_orders_label">Total des commandes :</span>
                            <span id="total-orders" class="font-semibold ltr:ml-1 rtl:mr-1">0</span>
                        </div>
                        <div class="flex items-center bg-blue-100 text-blue-800 px-3 py-1.5 rounded-full text-sm">
                            <i class="fas fa-wallet ltr:mr-1.5 rtl:ml-1.5"></i>
                            <span data-lang="total_revenue_label">Revenus :</span>
                            <span id="total-revenue" class="font-semibold ltr:ml-1 rtl:mr-1">0 DZD</span>
                        </div>
                    </div>
                </div>
                <div class="tabs">
                    <button class="tab active" data-tab="products" data-lang="products">Produits</button>
                    <button class="tab" data-tab="orders" data-lang="orders">Commandes</button>
                    <button class="tab" data-tab="categories" data-lang="categories">Catégories</button>
                </div>

                <!-- Products Tab Content -->
                <div id="products-tab" class="tab-content">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                        <div class="card p-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm text-gray-500" data-lang="products_in_stock">En stock</p>
                                    <h3 class="text-2xl font-bold" id="total-products">0</h3>
                                </div>
                                <div class="bg-indigo-100 p-3 rounded-full text-indigo-600"><i class="fas fa-box-open text-lg"></i></div>
                            </div>
                        </div>
                        <div class="card p-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm text-gray-500" data-lang="on_promotion">En promotion</p>
                                    <h3 class="text-2xl font-bold" id="promo-products">0</h3>
                                </div>
                                <div class="bg-green-100 p-3 rounded-full text-green-600"><i class="fas fa-tag text-lg"></i></div>
                            </div>
                        </div>
                        <div class="card p-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm text-gray-500" data-lang="new_items">Nouveaux articles</p>
                                    <h3 class="text-2xl font-bold" id="new-products">0</h3>
                                </div>
                                <div class="bg-yellow-100 p-3 rounded-full text-yellow-700"><i class="fas fa-star text-lg"></i></div>
                            </div>
                        </div>
                        <div class="card p-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm text-gray-500" data-lang="categories">Catégories</p>
                                    <h3 class="text-2xl font-bold" id="total-categories">0</h3>
                                </div>
                                <div class="bg-purple-100 p-3 rounded-full text-purple-600"><i class="fas fa-list-alt text-lg"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end mb-6">
                        <button class="btn btn-primary" id="add-product-btn">
                            <i class="fas fa-plus ltr:mr-2 rtl:ml-2 text-xs"></i>
                            <span data-lang="add_product_btn">Ajouter un produit</span>
                        </button>
                    </div>
                    <div id="add-product-container" class="hidden mb-8">
                        <div class="card overflow-hidden">
                            <div class="bg-gray-50 px-6 py-4 border-b">
                                <h2 class="text-lg font-semibold flex items-center text-gray-700">
                                    <i class="fas fa-plus-circle ltr:mr-2 rtl:ml-2 text-indigo-500"></i>
                                    <span data-lang="add_new_product_title">Ajouter un nouveau produit</span>
                                </h2>
                            </div>
                            <div class="p-6">
                                <form id="add-product-form" class="space-y-5">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                        <div>
                                            <label for="name" class="form-label" data-lang="product_name">Nom (FR)</label>
                                            <input type="text" id="name" name="name" required class="form-input" />
                                        </div>
                                        <div>
                                            <label for="name_ar" class="form-label" data-lang="product_name_ar">Nom (AR)</label>
                                            <input type="text" id="name_ar" name="name_ar" class="form-input rtl:text-right" />
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                        <div>
                                            <label for="price" class="form-label" data-lang="price_label">Prix</label>
                                            <input type="number" id="price" name="price" required step="0.01" min="0" class="form-input" />
                                        </div>
                                        <div>
                                            <label for="stock" class="form-label" data-lang="stock">Stock</label>
                                            <input type="number" id="stock" name="stock" required min="0" class="form-input" />
                                        </div>
                                    </div>
                                    <div>
                                        <label for="description" class="form-label" data-lang="description_fr">Description (FR)</label>
                                        <textarea id="description" name="description" rows="3" class="form-textarea"></textarea>
                                    </div>
                                    <div>
                                        <label for="description_ar" class="form-label" data-lang="description_ar">Description (AR)</label>
                                        <textarea id="description_ar" name="description_ar" rows="3" class="form-textarea rtl:text-right"></textarea>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                        <div>
                                            <label for="category" class="form-label" data-lang="category">Catégorie</label>
                                            <select id="category" name="category_id" required class="form-select">
                                                <option value="" data-lang="select_category">Sélectionner...</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label for="images" class="form-label" data-lang="images_label">Images</label>
                                            <input type="text" id="images" name="images" class="form-input" />
                                        </div>
                                    </div>
                                    <div class="multi-select-container" id="add-size-container">
                                        <label class="form-label" data-lang="sizes">Tailles</label>
                                        <div class="multi-select-input-wrapper">
                                            <div id="size-tags" class="flex flex-wrap items-center flex-1"></div>
                                            <input type="text" id="size-input" data-lang="add_size" class="multi-select-input" />
                                            <button type="button" id="size-dropdown-toggle" class="text-gray-400 hover:text-gray-600 ltr:ml-2 rtl:mr-2 flex-shrink-0"><i class="fas fa-chevron-down"></i></button>
                                        </div>
                                        <div id="size-dropdown" class="multi-select-dropdown">
                                            <div class="p-2 border-b"><h4 class="text-xs font-semibold text-gray-500 uppercase" data-lang="standard_sizes">Tailles standard</h4></div>
                                            <div id="standard-sizes" class="divide-y divide-gray-100"></div>
                                        </div>
                                    </div>
                                    <div class="multi-select-container" id="add-color-container">
                                        <label class="form-label" data-lang="colors">Couleurs</label>
                                        <div class="multi-select-input-wrapper">
                                            <div id="color-tags" class="flex flex-wrap items-center flex-1"></div>
                                            <input type="text" id="color-input" data-lang="add_color" class="multi-select-input" />
                                            <button type="button" id="color-dropdown-toggle" class="text-gray-400 hover:text-gray-600 ltr:ml-2 rtl:mr-2 flex-shrink-0"><i class="fas fa-chevron-down"></i></button>
                                        </div>
                                        <div id="color-dropdown" class="multi-select-dropdown">
                                            <div class="p-2 border-b"><h4 class="text-xs font-semibold text-gray-500 uppercase" data-lang="standard_colors">Couleurs standard</h4></div>
                                            <div id="standard-colors" class="p-2 grid grid-cols-5 gap-2"></div>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-6 rtl:space-x-reverse pt-2">
                                        <label class="inline-flex items-center">
                                            <input type="checkbox" id="promotion" name="promotion" class="form-checkbox ltr:mr-2 rtl:ml-2" />
                                            <span class="text-sm text-gray-700" data-lang="promotion_checkbox">Promotion</span>
                                        </label>
                                        <label class="inline-flex items-center">
                                            <input type="checkbox" id="new" name="new" class="form-checkbox ltr:mr-2 rtl:ml-2" />
                                            <span class="text-sm text-gray-700" data-lang="new_checkbox">Nouveau</span>
                                        </label>
                                    </div>
                                    <div class="flex justify-end space-x-3 rtl:space-x-reverse pt-4 border-t mt-4">
                                        <button type="button" id="cancel-add-product" class="btn btn-secondary" data-lang="cancel">Annuler</button>
                                        <button type="submit" class="btn btn-success">
                                            <i class="fas fa-check ltr:mr-2 rtl:ml-2 text-xs"></i>
                                            <span data-lang="add_product_submit">Ajouter</span>
                                        </button>
                                    </div>
                                    <input type="hidden" id="sizes" name="sizes" value="[]" />
                                    <input type="hidden" id="colors" name="colors" value="[]" />
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="card overflow-hidden">
                        <div class="bg-gray-50 px-6 py-4 border-b">
                            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                                <h2 class="text-lg font-semibold flex items-center text-gray-700">
                                    <i class="fas fa-boxes ltr:mr-2 rtl:ml-2 text-indigo-500"></i>
                                    <span data-lang="product_list">Liste des produits</span>
                                </h2>
                                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                                    <div class="relative flex-grow sm:flex-grow-0">
                                        <input type="text" id="search-products" data-lang="search" class="form-input ltr:pl-10 rtl:pr-10 w-full sm:w-56" aria-label="Search products"/>
                                        <div class="absolute inset-y-0 ltr:left-0 rtl:right-0 ltr:pl-3 rtl:pr-3 flex items-center pointer-events-none"><i class="fas fa-search text-gray-400"></i></div>
                                    </div>
                                    <div class="flex items-center space-x-2 rtl:space-x-reverse flex-shrink-0">
                                        <label for="filter-category" class="text-sm text-gray-600 whitespace-nowrap" data-lang="filter_by">Filtrer par :</label>
                                        <select id="filter-category" class="form-select !py-1.5 !px-3 !text-sm" aria-label="Filter category">
                                            <option value="all" data-lang="all_categories_filter">Toutes les catégories</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col" class="px-4 py-3 ltr:text-left rtl:text-right text-xs font-medium text-gray-500 uppercase tracking-wider" data-lang="image">Image</th>
                                        <th data-sort="name" scope="col" class="px-4 py-3 ltr:text-left rtl:text-right text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer" data-lang="name">Nom</th>
                                        <th data-sort="price" scope="col" class="px-4 py-3 ltr:text-left rtl:text-right text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer" data-lang="price">Prix</th>
                                        <th scope="col" class="px-4 py-3 ltr:text-left rtl:text-right text-xs font-medium text-gray-500 uppercase tracking-wider" data-lang="category">Catégorie</th>
                                        <th scope="col" class="px-4 py-3 ltr:text-left rtl:text-right text-xs font-medium text-gray-500 uppercase tracking-wider" data-lang="stock">Stock</th>
                                        <th scope="col" class="px-4 py-3 ltr:text-left rtl:text-right text-xs font-medium text-gray-500 uppercase tracking-wider" data-lang="status">Statut</th>
                                        <th scope="col" class="relative px-4 py-3 ltr:text-right rtl:text-left" data-lang="actions">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="products-list" class="bg-white divide-y divide-gray-200">
                                    <tr><td colspan="7" class="px-4 py-10 text-center text-gray-500" data-lang="loading_products">Chargement des produits...</td></tr>
                                </tbody>
                            </table>

<div class="bg-gray-50 px-4 py-3 flex items-center justify-between border-t">
    <div class="text-sm text-gray-500" id="products-table-info" data-lang-dynamic="table_info" data-start="0" data-end="0" data-total="0">Affichage de 0 à 0 sur 0</div>
    <div class="inline-flex rounded-md shadow-sm space-x-1 rtl:space-x-reverse">
        <button id="products-prev-page" class="btn btn-secondary !rounded-r-none !rounded-l-md !px-3 !py-1 disabled:opacity-50" aria-label="Previous page products" data-lang="previous">Précédent</button>
        <div id="products-page-numbers" class="flex items-center border-t border-b border-gray-300 px-2 bg-white"></div>
        <button id="products-next-page" class="btn btn-secondary !rounded-l-none !rounded-r-md !px-3 !py-1 disabled:opacity-50" aria-label="Next page products" data-lang="next">Suivant</button>
    </div>
</div>
                        </div>
                       
                    </div>
                </div>

                <!-- Orders Tab Content -->
                <div id="orders-tab" class="tab-content hidden">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
                        <div class="card p-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm text-gray-500" data-lang="pending_orders_stat">Commandes en attente</p>
                                    <h3 class="text-2xl font-bold" id="pending-orders">0</h3>
                                </div>
                                <div class="bg-yellow-100 p-3 rounded-full text-yellow-700"><i class="fas fa-hourglass-half text-lg"></i></div>
                            </div>
                        </div>
                        <div class="card p-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm text-gray-500" data-lang="paid_orders_stat">Commandes payées</p>
                                    <h3 class="text-2xl font-bold" id="paid-orders">0</h3>
                                </div>
                                <div class="bg-green-100 p-3 rounded-full text-green-600"><i class="fas fa-check-circle text-lg"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="card overflow-hidden">
                        <div class="bg-gray-50 px-6 py-4 border-b">
                            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                                <h2 class="text-lg font-semibold flex items-center text-gray-700">
                                    <i class="fas fa-shopping-bag ltr:mr-2 rtl:ml-2 text-indigo-500"></i>
                                    <span data-lang="order_list">Liste des commandes</span>
                                </h2>
                                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                                    <div class="relative flex-grow sm:flex-grow-0">
                                        <input type="text" id="search-orders" data-lang="search" class="form-input ltr:pl-10 rtl:pr-10 w-full sm:w-56" aria-label="Search orders"/>
                                        <div class="absolute inset-y-0 ltr:left-0 rtl:right-0 ltr:pl-3 rtl:pr-3 flex items-center pointer-events-none"><i class="fas fa-search text-gray-400"></i></div>
                                    </div>
                                    <div class="flex items-center space-x-2 rtl:space-x-reverse flex-shrink-0">
                                        <label for="filter-status" class="text-sm text-gray-600 whitespace-nowrap" data-lang="filter_by">Filtrer par :</label>
                                        <select id="filter-status" class="form-select !py-1.5 !px-3 !text-sm" aria-label="Filter status">
                                            <option value="all" data-lang="all_statuses">Tous les statuts</option>
                                            <option value="pending" data-lang="status_pending">En attente</option>
                                            <option value="paid" data-lang="status_paid">Payé</option>
                                            <option value="shipped" data-lang="status_shipped">Expédié</option>
                                            <option value="cancelled" data-lang="status_cancelled">Annulé</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col" class="px-4 py-3 ltr:text-left rtl:text-right text-xs font-medium text-gray-500 uppercase tracking-wider" data-lang="order_id">ID Commande</th>
                                        <th scope="col" class="px-4 py-3 ltr:text-left rtl:text-right text-xs font-medium text-gray-500 uppercase tracking-wider" data-lang="customer">Client</th>
                                        <th scope="col" class="px-4 py-3 ltr:text-left rtl:text-right text-xs font-medium text-gray-500 uppercase tracking-wider" data-lang="date">Date</th>
                                        <th scope="col" class="px-4 py-3 ltr:text-left rtl:text-right text-xs font-medium text-gray-500 uppercase tracking-wider" data-lang="items">Articles</th>
                                        <th scope="col" class="px-4 py-3 ltr:text-left rtl:text-right text-xs font-medium text-gray-500 uppercase tracking-wider" data-lang="total">Total</th>
                                        <th scope="col" class="px-4 py-3 ltr:text-left rtl:text-right text-xs font-medium text-gray-500 uppercase tracking-wider" data-lang="status">Statut</th>
                                        <th scope="col" class="relative px-4 py-3 ltr:text-right rtl:text-left" data-lang="actions">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="orders-list" class="bg-white divide-y divide-gray-200">
                                    <tr><td colspan="7" class="px-4 py-10 text-center text-gray-500" data-lang="loading_orders">Chargement des commandes...</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="bg-gray-50 px-4 py-3 flex items-center justify-between border-t">
                            <div class="text-sm text-gray-500" id="orders-table-info" data-lang-dynamic="table_info" data-start="0" data-end="0" data-total="0">Affichage de 0 à 0 sur 0</div>
                            <div class="inline-flex rounded-md shadow-sm space-x-1 rtl:space-x-reverse">
                                <button id="orders-prev-page" class="btn btn-secondary !rounded-r-none !rounded-l-md !px-3 !py-1 disabled:opacity-50" aria-label="Previous page orders"><i class="fas fa-chevron-left"></i></button>
                                <div id="orders-page-numbers" class="flex items-center border-t border-b border-gray-300 px-2 bg-white"></div>
                                <button id="orders-next-page" class="btn btn-secondary !rounded-l-none !rounded-r-md !px-3 !py-1 disabled:opacity-50" aria-label="Next page orders"><i class="fas fa-chevron-right"></i></button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Categories Tab Content -->
                <div id="categories-tab" class="tab-content hidden">
                    <div class="flex justify-end mb-6">
                        <button class="btn btn-primary" id="add-category-btn">
                            <i class="fas fa-plus ltr:mr-2 rtl:ml-2 text-xs"></i>
                            <span data-lang="add_category">Ajouter une catégorie</span>
                        </button>
                    </div>
                    <div class="card overflow-hidden">
                        <div class="bg-gray-50 px-6 py-4 border-b">
                            <h2 class="text-lg font-semibold flex items-center text-gray-700">
                                <i class="fas fa-tags ltr:mr-2 rtl:ml-2 text-indigo-500"></i>
                                <span data-lang="category_list">Liste des catégories</span>
                            </h2>
                        </div>
                        <div class="table-responsive">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col" class="px-4 py-3 ltr:text-left rtl:text-right text-xs font-medium text-gray-500 uppercase tracking-wider" data-lang="category_id_col">ID</th>
                                        <th scope="col" class="px-4 py-3 ltr:text-left rtl:text-right text-xs font-medium text-gray-500 uppercase tracking-wider" data-lang="category_name_fr_col">Nom (FR)</th>
                                        <th scope="col" class="px-4 py-3 ltr:text-left rtl:text-right text-xs font-medium text-gray-500 uppercase tracking-wider" data-lang="category_name_ar_col">Nom (AR)</th>
                                        <th scope="col" class="relative px-4 py-3 ltr:text-right rtl:text-left" data-lang="actions">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="categories-list" class="bg-white divide-y divide-gray-200">
                                    <tr><td colspan="4" class="px-4 py-10 text-center text-gray-500" data-lang="loading_categories">Chargement des catégories...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>

        <!-- Modals -->
        <!-- Edit Product Modal -->
        <div id="edit-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center hidden z-[60] p-4" role="dialog" aria-modal="true" aria-labelledby="edit-modal-title">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-3xl max-h-[90vh] flex flex-col">
                <div class="bg-gray-50 px-6 py-4 border-b rounded-t-lg flex justify-between items-center flex-shrink-0">
                    <h2 class="text-lg font-semibold text-gray-700 flex items-center" id="edit-modal-title">
                        <i class="fas fa-edit ltr:mr-2 rtl:ml-2 text-indigo-500"></i>
                        <span data-lang="edit_product_title">Modifier le produit</span>
                    </h2>
                    <button id="close-edit-modal-x" class="text-gray-400 hover:text-gray-600" aria-label="Close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="p-6 overflow-y-auto flex-grow">
                    <form id="edit-product-form" class="space-y-5">
                        <input type="hidden" id="edit-id" name="id" />
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label for="edit-name" class="form-label" data-lang="product_name">Nom (FR)</label>
                                <input type="text" id="edit-name" name="name" required class="form-input" />
                            </div>
                            <div>
                                <label for="edit-name_ar" class="form-label" data-lang="product_name_ar">Nom (AR)</label>
                                <input type="text" id="edit-name_ar" name="name_ar" class="form-input rtl:text-right" />
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label for="edit-price" class="form-label" data-lang="price_label">Prix</label>
                                <input type="number" id="edit-price" name="price" required step="0.01" min="0" class="form-input" />
                            </div>
                            <div>
                                <label for="edit-stock" class="form-label" data-lang="stock">Stock</label>
                                <input type="number" id="edit-stock" name="stock" required min="0" class="form-input" />
                            </div>
                        </div>
                        <div>
                            <label for="edit-description" class="form-label" data-lang="description_fr">Description (FR)</label>
                            <textarea id="edit-description" name="description" rows="3" class="form-textarea"></textarea>
                        </div>
                        <div>
                            <label for="edit-description_ar" class="form-label" data-lang="description_ar">Description (AR)</label>
                            <textarea id="edit-description_ar" name="description_ar" rows="3" class="form-textarea rtl:text-right"></textarea>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label for="edit-category" class="form-label" data-lang="category">Catégorie</label>
                                <select id="edit-category" name="category_id" required class="form-select"><option value="" data-lang="select_category">Sélectionner...</option></select>
                            </div>
                            <div>
                                <label for="edit-images" class="form-label" data-lang="images_label">Images</label>
                                <input type="text" id="edit-images" name="images" class="form-input" />
                            </div>
                        </div>
                        <div class="multi-select-container" id="edit-size-container">
                            <label class="form-label" data-lang="sizes">Tailles</label>
                            <div class="multi-select-input-wrapper">
                                <div id="edit-size-tags" class="flex flex-wrap items-center flex-1"></div>
                                <input type="text" id="edit-size-input" data-lang="add_size" class="multi-select-input" />
                                <button type="button" id="edit-size-dropdown-toggle" class="text-gray-400 hover:text-gray-600 ltr:ml-2 rtl:mr-2 flex-shrink-0"><i class="fas fa-chevron-down"></i></button>
                            </div>
                            <div id="edit-size-dropdown" class="multi-select-dropdown">
                                <div class="p-2 border-b"><h4 class="text-xs font-semibold text-gray-500 uppercase" data-lang="standard_sizes">Tailles standard</h4></div>
                                <div id="edit-standard-sizes" class="divide-y divide-gray-100"></div>
                            </div>
                        </div>
                        <div class="multi-select-container" id="edit-color-container">
                            <label class="form-label" data-lang="colors">Couleurs</label>
                            <div class="multi-select-input-wrapper">
                                <div id="edit-color-tags" class="flex flex-wrap items-center flex-1"></div>
                                <input type="text" id="edit-color-input" data-lang="add_color" class="multi-select-input" />
                                <button type="button" id="edit-color-dropdown-toggle" class="text-gray-400 hover:text-gray-600 ltr:ml-2 rtl:mr-2 flex-shrink-0"><i class="fas fa-chevron-down"></i></button>
                            </div>
                            <div id="edit-color-dropdown" class="multi-select-dropdown">
                                <div class="p-2 border-b"><h4 class="text-xs font-semibold text-gray-500 uppercase" data-lang="standard_colors">Couleurs standard</h4></div>
                                <div id="edit-standard-colors" class="p-2 grid grid-cols-5 gap-2"></div>
                            </div>
                        </div>
                        <div class="flex items-center space-x-6 rtl:space-x-reverse pt-2">
                            <label class="inline-flex items-center">
                                <input type="checkbox" id="edit-promotion" name="promotion" class="form-checkbox ltr:mr-2 rtl:ml-2" />
                                <span class="text-sm text-gray-700" data-lang="promotion_checkbox">Promotion</span>
                            </label>
                            <label class="inline-flex items-center">
                                <input type="checkbox" id="edit-new" name="new" class="form-checkbox ltr:mr-2 rtl:ml-2" />
                                <span class="text-sm text-gray-700" data-lang="new_checkbox">Nouveau</span>
                            </label>
                        </div>
                        <input type="hidden" id="edit-sizes-hidden" name="sizes" value="[]"/>
                        <input type="hidden" id="edit-colors-hidden" name="colors" value="[]"/>
                    </form>
                </div>
                <div class="flex justify-end space-x-3 rtl:space-x-reverse p-4 border-t bg-gray-50 rounded-b-lg flex-shrink-0">
                    <button type="button" id="close-edit-modal" class="btn btn-secondary" data-lang="cancel">Annuler</button>
                    <button type="submit" form="edit-product-form" class="btn btn-primary">
                        <i class="fas fa-save ltr:mr-2 rtl:ml-2 text-xs"></i>
                        <span data-lang="save">Enregistrer</span>
                    </button>
                </div>
            </div>
        </div>
        <!-- Delete Confirmation Modal -->
        <div id="delete-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center hidden z-[60] p-4" role="dialog" aria-modal="true" aria-labelledby="delete-modal-title">
            <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md">
                <div class="flex justify-between items-start mb-4">
                    <h3 class="text-lg font-bold text-gray-900" id="delete-modal-title" data-lang="delete_confirm_title">Confirmer la suppression</h3>
                    <button id="close-delete-modal" class="text-gray-400 hover:text-gray-600" aria-label="Close"><i class="fas fa-times"></i></button>
                </div>
                <p class="mb-6 text-sm text-gray-600" id="delete-modal-text" data-lang="delete_confirm_message">Êtes-vous sûr de vouloir supprimer cet élément ?</p>
                <div class="flex justify-end space-x-3 rtl:space-x-reverse">
                    <button id="cancel-delete" class="btn btn-secondary" data-lang="cancel">Annuler</button>
                    <button id="confirm-delete" class="btn btn-danger">
                        <i class="fas fa-trash ltr:mr-2 rtl:ml-2 text-xs"></i>
                        <span data-lang="delete">Supprimer</span>
                    </button>
                </div>
            </div>
        </div>
        <!-- Order Details Modal -->
        <div id="order-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center hidden z-[60] p-4" role="dialog" aria-modal="true" aria-labelledby="order-modal-title">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-3xl max-h-[90vh] flex flex-col">
                <div class="bg-gray-50 px-6 py-4 border-b rounded-t-lg flex justify-between items-center flex-shrink-0">
                    <h2 class="text-lg font-semibold text-gray-700 flex items-center" id="order-modal-title">
                        <i class="fas fa-shopping-bag ltr:mr-2 rtl:ml-2 text-indigo-500"></i>
                        <span data-lang="order_details_title">Détails de la commande</span>
                    </h2>
                    <button id="close-order-modal-x" class="text-gray-400 hover:text-gray-600" aria-label="Close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="p-6 overflow-y-auto flex-grow">
                    <div id="order-details" class="space-y-3 text-sm">
                        <p><strong data-lang="order_id_label" class="font-medium text-gray-600 w-24 inline-block">ID :</strong> <span class="order-val" id="modal-order-id"></span></p>
                        <p><strong data-lang="customer_label" class="font-medium text-gray-600 w-24 inline-block">Client :</strong> <span class="order-val" id="modal-order-name"></span></p>
                        <p><strong data-lang="wilaya_label" class="font-medium text-gray-600 w-24 inline-block">Wilaya :</strong> <span class="order-val" id="modal-order-wilaya"></span></p>
                        <p><strong data-lang="email_label" class="font-medium text-gray-600 w-24 inline-block">Contact :</strong> <span class="order-val" id="modal-order-email"></span></p>
                        <p><strong data-lang="phone_label" class="font-medium text-gray-600 w-24 inline-block">Téléphone :</strong> <span class="order-val" id="modal-order-phone"></span></p>
                        <p><strong data-lang="date_label" class="font-medium text-gray-600 w-24 inline-block">Date :</strong> <span class="order-val" id="modal-order-date"></span></p>
                        <p><strong data-lang="total_label" class="font-medium text-gray-600 w-24 inline-block">Total :</strong> <span class="order-val font-semibold" id="modal-order-total"></span></p>
                        <hr class="my-3">
                        <h3 class="text-base font-semibold mt-4 mb-2" data-lang="items_label">Articles</h3>
                        <ul id="modal-order-items" class="space-y-2 text-xs text-gray-600 ltr:pl-5 rtl:pr-5 list-disc"></ul>
                    </div>
                    <div class="mt-6 border-t pt-4">
                        <label for="order-status" class="form-label" data-lang="status_label">Statut</label>
                        <select id="order-status" class="form-select mt-1 w-full sm:w-auto" aria-label="Update order status">
                            <option value="pending" data-lang="status_pending">En attente</option>
                            <option value="paid" data-lang="status_paid">Payé</option>
                            <option value="shipped" data-lang="status_shipped">Expédié</option>
                            <option value="cancelled" data-lang="status_cancelled">Annulé</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end space-x-3 rtl:space-x-reverse p-4 border-t bg-gray-50 rounded-b-lg flex-shrink-0">
                    <button id="close-order-modal" class="btn btn-secondary" data-lang="close">Fermer</button>
                    <button id="save-order-status" class="btn btn-primary">
                        <i class="fas fa-save ltr:mr-2 rtl:ml-2 text-xs"></i>
                        <span data-lang="save">Enregistrer</span>
                    </button>
                </div>
            </div>
        </div>
        <!-- Category Add/Edit Modal -->
        <div id="category-modal" class="fixed inset-0 bg-black/50 flex items-center justify-center hidden z-[70] p-4" role="dialog" aria-modal="true" aria-labelledby="category-modal-title">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-md">
                <div class="bg-gray-50 px-6 py-4 border-b rounded-t-lg flex justify-between items-center">
                    <h2 class="text-lg font-semibold text-gray-700 flex items-center" id="category-modal-title">
                        <i class="fas fa-plus-circle ltr:mr-2 rtl:ml-2 text-indigo-500"></i>
                        <span data-lang="add_category">Ajouter une catégorie</span>
                    </h2>
                    <button id="close-category-modal-x" class="text-gray-400 hover:text-gray-600" aria-label="Close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <form id="category-form" class="space-y-5 p-6">
                    <input type="hidden" id="category-id" name="id" />
                    <div>
                        <label for="category-name-fr" class="form-label" data-lang="category_name_fr_col">Nom (FR) <span class="text-red-500">*</span></label>
                        <input type="text" id="category-name-fr" name="name" required class="form-input" />
                    </div>
                    <div>
                        <label for="category-name-ar" class="form-label" data-lang="category_name_ar_col">Nom (AR)</label>
                        <input type="text" id="category-name-ar" name="name_ar" class="form-input rtl:text-right" />
                    </div>
                    <div id="category-error-message" class="text-red-600 text-sm hidden"></div>
                    <div class="flex justify-end space-x-3 rtl:space-x-reverse pt-4 border-t mt-5">
                        <button type="button" id="close-category-modal" class="btn btn-secondary" data-lang="cancel">Annuler</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save ltr:mr-2 rtl:ml-2 text-xs"></i>
                            <span data-lang="save">Enregistrer</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts (ORDER MATTERS) -->
    <script src="assets/js/translations.js?v=1"></script>
    <script src="assets/js/language.js?v=1"></script>
 <script>
    // --- Global Variables ---
let currentProducts = [];
let currentCategories = [];
let currentOrders = [];
let currentProductPage = 1;
let currentOrderPage = 1;
let productsPageSize = 10;
let ordersPageSize = 10;
let productSortField = 'name_fr';
let productSortOrder = 'asc';
let productSearchQuery = '';
let productFilterCategory = 'all';
let orderSearchQuery = '';
let orderFilterStatus = 'all';
let notificationArea = null;
let categoriesListBody = null;
let categoryModal = null;
let categoryModalTitle = null;
let categoryForm = null;
let categoryIdInput = null;
let categoryNameFrInput = null;
let categoryNameArInput = null;
let categoryErrorMessage = null;
let sidebar = null;
let sidebarToggle = null;
let sidebarClose = null;
let tabs = null;
let tabContents = null;
let addSizeSelect = null;
let addColorSelect = null;
let editSizeSelect = null;
let editColorSelect = null;
let languageChangeHandlerAttached = false;

const STANDARD_SIZES = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
const STANDARD_COLORS = [
    { code: '#000000', key: 'color_black', name: 'Noir' },
    { code: '#FFFFFF', key: 'color_white', name: 'Blanc' },
    { code: '#FF0000', key: 'color_red', name: 'Rouge' },
    { code: '#00FF00', key: 'color_green', name: 'Vert' },
    { code: '#0000FF', key: 'color_blue', name: 'Bleu' }
];

const API_BASE_PATH = 'api/';
const ITEMS_PER_PAGE = 10;

// --- Utility Functions ---
function escapeHtml(unsafe) {
    if (typeof unsafe !== 'string') return unsafe;
    return unsafe
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function safe_json_decode_client(jsonString) {
    //console.log("Decoding JSON:", jsonString);
    try {
        if (!jsonString) return [];
        if (Array.isArray(jsonString)) return jsonString; // Handle case where input is already an array
        if (typeof jsonString !== 'string') return [];
        return JSON.parse(jsonString);
    } catch (e) {
        console.error("JSON decode error:", e, "Input:", jsonString);
        return [];
    }
}

async function fetchApi(url, options = {}) {
    try {
        const response = await fetch(url, {
            ...options,
            headers: {
                'Content-Type': 'application/json',
                ...options.headers
            }
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'API request failed');
        return data;
    } catch (error) {
        console.error(`Fetch API error for ${url}:`, error);
        throw error;
    }
}

function showTableLoading(tableId, colspan, messageKey) {
    const tbody = document.getElementById(tableId);
    if (tbody) {
        tbody.innerHTML = `<tr><td colspan="${colspan}" class="px-4 py-10 text-center text-gray-500" data-lang="${messageKey}">${getTranslation(messageKey) || 'Chargement...'}</td></tr>`;
    }
}

function showTableError(tableId, colspan, messageKey) {
    const tbody = document.getElementById(tableId);
    if (tbody) {
        tbody.innerHTML = `<tr><td colspan="${colspan}" class="px-4 py-10 text-center text-red-500" data-lang="${messageKey}">${getTranslation(messageKey) || 'Erreur lors du chargement'}</td></tr>`;
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('hidden');
        console.log(`Closed modal: ${modalId}`);
    }
}

function showNotification(messageKey, type) {
    if (!notificationArea) return;
    const message = getTranslation(messageKey) || messageKey;
    const classes = type === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800';
    notificationArea.innerHTML = `<div class="p-4 rounded ${classes}">${escapeHtml(message)}</div>`;
    setTimeout(() => notificationArea.innerHTML = '', 5000);
}

// --- Data Fetching ---
async function fetchProductsForAdmin() {
    try {
       // console.log("Fetching products from API...");
        const data = await fetchApi(`${API_BASE_PATH}products.php`);
        currentProducts = Array.isArray(data) ? data : [];
        //console.log("Products fetched:", currentProducts.length, "Data:", currentProducts);
        return currentProducts;
    } catch (error) {
        console.error("Error fetching products:", error);
        showNotification('fetch_products_failed', 'error');
        return [];
    }
}

async function fetchProductForEditModal(id) {
    try {
        console.log(`Fetching product ${id} for edit modal...`);
        const data = await fetchApi(`${API_BASE_PATH}products.php?id=${id}`);
        console.log("Raw product data fetched:", data);
        let productData = data;
        // Handle different response structures
        if (data.success && data.product) {
            productData = data.product;
        } else if (Array.isArray(data) && data.length > 0) {
            productData = data[0];
        } else if (!data.id) {
            throw new Error('Invalid product data structure');
        }
        console.log("Processed product data:", productData);
        return productData;
    } catch (error) {
        console.error(`Error fetching product ${id}:`, error);
        showNotification('error_loading_product', 'error');
        return null;
    }
}

async function fetchCategoriesForAdmin() {
    try {
        //console.log("Fetching categories from API...");
        const response = await fetchApi(`${API_BASE_PATH}categories.php?action=get_categories`);
        if (Array.isArray(response)) {
            currentCategories = response;
        } else if (response.success && Array.isArray(response.categories)) {
            currentCategories = response.categories;
        } else {
            throw new Error('Invalid categories response');
        }
        //console.log("Categories fetched:", currentCategories.length, "Data:", currentCategories);
        return currentCategories;
    } catch (error) {
        console.error("Error fetching categories:", error);
        showNotification('fetch_categories_failed', 'error');
        return [];
    }
}

async function fetchOrdersForAdmin(page = 1, search = '', status = '') {
    try {
        //console.log("Fetching orders...", { page, search, status });
        const params = new URLSearchParams({
            action: 'get_orders',
            page: page.toString(),
            limit: ordersPageSize.toString(),
            search,
            status
        });
        const response = await fetchApi(`${API_BASE_PATH}orders.php?${params}`);
        if (!response.success || !Array.isArray(response.orders)) {
            throw new Error(response.error || 'Failed to fetch orders');
        }
        currentOrders = response.orders;
        //console.log("Orders fetched:", currentOrders.length, "Total:", response.total, "Data:", currentOrders);
        return {
            success: true,
            orders: response.orders,
            total: parseInt(response.total) || 0
        };
    } catch (error) {
        console.error('Error fetching orders:', error);
        showNotification('fetch_orders_failed', 'error');
        return { success: false, orders: [], total: 0 };
    }
}

async function fetchOrderDetailsForAdmin(id) {
    try {
        //console.log(`Fetching order ${id} details...`);
        const data = await fetchApi(`${API_BASE_PATH}orders.php?id=${id}`);
        //console.log("Raw order details fetched:", data);
        let orderData = data;
        // Handle different response structures
        if (data.success && data.order) {
            orderData = data.order;
        } else if (Array.isArray(data) && data.length > 0) {
            orderData = data[0];
        } else if (!data.id && !data.order_id) {
            throw new Error('Invalid order data structure');
        }
        //console.log("Processed order data:", orderData);
        return orderData;
    } catch (error) {
        console.error(`Error fetching order ${id}:`, error);
        showNotification('error_loading_order', 'error');
        return null;
    }
}

// --- Stats Update ---
function updateStats(products, categories, orders) {
    //console.log("Updating stats...");
    try {
        const totalProducts = products.length;
        const promoProducts = products.filter(p => p.promotion).length;
        const newProducts = products.filter(p => p.new).length;
        const totalCategories = categories.length;
        const totalOrders = orders.length;
        const pendingOrders = orders.filter(o => o.status === 'pending').length;
        const paidOrders = orders.filter(o => o.status === 'paid').length;
        const totalRevenue = orders.reduce((sum, o) => sum + (parseFloat(o.total_price) || 0), 0).toFixed(2);
        document.getElementById('total-products').textContent = totalProducts;
        document.getElementById('promo-products').textContent = promoProducts;
        document.getElementById('new-products').textContent = newProducts;
        document.getElementById('total-categories').textContent = totalCategories;
        document.getElementById('total-orders').textContent = totalOrders;
        document.getElementById('pending-orders').textContent = pendingOrders;
        document.getElementById('paid-orders').textContent = paidOrders;
        document.getElementById('total-revenue').textContent = `${totalRevenue.toLocaleString('fr-DZ')} DZD`;
        //console.log("Stats updated:", { totalProducts, promoProducts, newProducts, totalCategories, totalOrders, pendingOrders, paidOrders, totalRevenue });
    } catch (error) {
        console.error("Error updating stats:", error);
    }
}

// --- Table Rendering Functions ---
function renderProductsTable(page = 1, sortField = productSortField, sortOrder = productSortOrder, search = productSearchQuery, category = productFilterCategory) {
    //console.log(`Rendering products table: page=${page}, sort=${sortField} ${sortOrder}, search="${search}", category="${category}"`);
    try {
        let filteredProducts = [...currentProducts];
        if (search) {
            const searchLower = search.toLowerCase();
            filteredProducts = filteredProducts.filter(p => 
                (p.name_fr && p.name_fr.toLowerCase().includes(searchLower)) ||
                (p.name_ar && p.name_ar.toLowerCase().includes(searchLower))
            );
        }
        if (category !== 'all') {
            filteredProducts = filteredProducts.filter(p => p.category_id == category);
        }
        filteredProducts.sort((a, b) => {
            const aValue = a[sortField] || '';
            const bValue = b[sortField] || '';
            if (sortField === 'price') {
                return sortOrder === 'asc' ? (parseFloat(aValue) || 0) - (parseFloat(bValue) || 0) : (parseFloat(bValue) || 0) - (parseFloat(aValue) || 0);
            }
            return sortOrder === 'asc' ? aValue.localeCompare(bValue) : bValue.localeCompare(aValue);
        });
        const start = (page - 1) * productsPageSize;
        const end = start + productsPageSize;
        const paginatedProducts = filteredProducts.slice(start, end);
        const tbody = document.getElementById('products-list');
        if (!tbody) {
            console.error("Products table body not found");
            return;
        }
        if (paginatedProducts.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7" class="px-4 py-10 text-center text-gray-500" data-lang="no_products">${getTranslation('no_products') || 'Aucun produit trouvé'}</td></tr>`;
            updateProductsPagination(filteredProducts.length, page);
            return;
        }
        tbody.innerHTML = paginatedProducts.map(product => {
            const images = safe_json_decode_client(product.images);
            const firstImage = images.length > 0 ? images[0] : '';
            const category = currentCategories.find(c => c.id == product.category_id);
            const categoryName = category ? (getLanguage() === 'ar' && category.name_ar ? category.name_ar : category.name_fr) : getTranslation('na') || 'N/A';
            return `
                <tr>
                    <td class="px-4 py-3">${firstImage ? `<img src="${firstImage}" alt="${escapeHtml(product.name_fr || product.name_ar || 'Product')}" class="product-image" onerror="this.style.display='none'">` : getTranslation('no_image') || 'Aucune image'}</td>
                    <td class="px-4 py-3">${escapeHtml(product.name_fr || product.name_ar || getTranslation('na') || 'N/A')}</td>
                    <td class="px-4 py-3">${(parseFloat(product.price) || 0).toLocaleString('fr-DZ')} DZD</td>
                    <td class="px-4 py-3">${escapeHtml(categoryName)}</td>
                    <td class="px-4 py-3">${parseInt(product.stock) || 0}</td>
                    <td class="px-4 py-3">
                        ${product.promotion ? `<span class="badge badge-success" data-lang="promo_badge">${getTranslation('promo_badge') || 'Promotion'}</span>` : ''}
                        ${product.new ? `<span class="badge badge-info" data-lang="new_badge">${getTranslation('new_badge') || 'Nouveau'}</span>` : ''}
                    </td>
                    <td class="px-4 py-3 ltr:text-right rtl:text-left space-x-2 rtl:space-x-reverse">
                        <button class="edit-product text-indigo-600 hover:text-indigo-800" data-id="${product.id}" title="${getTranslation('edit_product') || 'Modifier'}">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="delete-product text-red-600 hover:text-red-800" data-id="${product.id}" data-name="${escapeHtml(product.name_fr || product.name_ar)}" title="${getTranslation('delete_product') || 'Supprimer'}">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
        updateProductsPagination(filteredProducts.length, page);
    } catch (error) {
        console.error("Error rendering products table:", error);
        showTableError('products-list', 7, 'fetch_products_failed');
    }
}

function formatDate(dateStr) {
    //console.log("Formatting date:", dateStr);
    try {
        if (!dateStr) {
            console.warn("No date provided");
            return getTranslation('na') || 'N/A';
        }
        const date = new Date(dateStr);
        if (isNaN(date.getTime())) {
            console.warn("Invalid date:", dateStr);
            return getTranslation('na') || 'N/A';
        }
        return date.toLocaleDateString(getLanguage() === 'ar' ? 'ar-DZ' : 'fr-FR', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });
    } catch (e) {
        console.error("Error formatting date:", e, "Input:", dateStr);
        return getTranslation('na') || 'N/A';
    }
}

function formatPrice(price) {
    //console.log("Formatting price:", price);
    try {
        if (!price || isNaN(parseFloat(price))) {
            console.warn("Invalid price:", price);
            return getTranslation('na') || 'N/A';
        }
        return `${parseFloat(price).toLocaleString('fr-DZ')} DZD`;
    } catch (e) {
        console.error("Error formatting price:", e, "Input:", price);
        return getTranslation('na') || 'N/A';
    }
}

function renderOrdersTable(page = currentOrderPage, search = orderSearchQuery, status = orderFilterStatus) {
    //console.log('Rendering orders table with:', { page, search, status });
    const tbody = document.getElementById('orders-list');
    const tableInfo = document.getElementById('orders-table-info');
    const pageNumbers = document.getElementById('orders-page-numbers');
    const prevBtn = document.getElementById('orders-prev-page');
    const nextBtn = document.getElementById('orders-next-page');

    if (!tbody || !tableInfo || !pageNumbers || !prevBtn || !nextBtn) {
        console.error('Orders table elements not found');
        return;
    }

    showTableLoading('orders-list', 7, 'loading_orders');

    fetchOrdersForAdmin(page, search, status).then(response => {
        if (!response.success || !response.orders || response.orders.length === 0) {
            //console.log('No orders to display');
            tbody.innerHTML = `<tr><td colspan="7" class="px-4 py-10 text-center text-gray-500" data-lang="no_orders">${getTranslation('no_orders') || 'Aucune commande trouvée'}</td></tr>`;
            updateTableInfo(tableInfo, 0, 0, 0);
            updatePagination(pageNumbers, prevBtn, nextBtn, page, 0);
            applyLanguage(getLanguage());
            return;
        }

        tbody.innerHTML = response.orders.map(order => {
            const statusClass = {
                pending: 'bg-yellow-100 text-yellow-800',
                paid: 'bg-green-100 text-green-600',
                shipped: 'bg-blue-100 text-blue-800',
                cancelled: 'bg-red-100 text-red-800'
            }[order.status] || 'bg-gray-100 text-gray-800';

            return `
                <tr>
                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">${escapeHtml(order.id)}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">${escapeHtml(order.name || getTranslation('na') || 'N/A')}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">${formatDate(order.created_at)}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">${escapeHtml(order.item_count || '0')}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">${formatPrice(order.total_price)}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm">
                        <span class="px-2 py-1 rounded-full text-xs ${statusClass}" data-lang="status_${order.status}">
                            ${getTranslation(`status_${order.status}`) || order.status}
                        </span>
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm ltr:text-right rtl:text-left">
                        <button class="view-order-btn text-indigo-600 hover:text-indigo-800 mr-2" data-id="${order.id}" title="${getTranslation('view_order') || 'Voir'}">
                            <i class="fas fa-eye"></i>
                        </button>
                    </td>
                </tr>
            `;
        }).join('');

        updateTableInfo(tableInfo, page, response.orders.length, response.total);
        const totalPages = Math.ceil(response.total / ordersPageSize);
        updatePagination(pageNumbers, prevBtn, nextBtn, page, totalPages);
        applyLanguage(getLanguage());
    }).catch(error => {
        console.error('Error rendering orders table:', error);
        showTableError('orders-list', 7, 'fetch_orders_failed');
    });
}

function renderCategoriesTable() {
    //console.log("Rendering categories table...");
    try {
        const tbody = document.getElementById('categories-list');
        if (!tbody) {
            console.error('Categories table body not found');
            return;
        }
        if (!currentCategories || currentCategories.length === 0) {
            tbody.innerHTML = `<tr><td colspan="4" class="px-4 py-10 text-center text-gray-500" data-lang="no_categories">${getTranslation('no_categories') || 'Aucune catégorie trouvée'}</td></tr>`;
            return;
        }
        tbody.innerHTML = currentCategories.map(category => `
            <tr>
                <td class="px-4 py-3">${escapeHtml(category.id)}</td>
                <td class="px-4 py-3">${escapeHtml(category.name_fr || getTranslation('na') || 'N/A')}</td>
                <td class="px-4 py-3">${escapeHtml(category.name_ar || getTranslation('na') || 'N/A')}</td>
                <td class="px-4 py-3 ltr:text-right rtl:text-left space-x-2 rtl:space-x-reverse">
                    <button class="edit-category text-indigo-600 hover:text-indigo-800" data-id="${category.id}" title="${getTranslation('edit_category') || 'Modifier'}">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="delete-category text-red-600 hover:text-red-800" data-id="${category.id}" data-name="${escapeHtml(category.name_fr || category.name_ar)}" title="${getTranslation('delete_category') || 'Supprimer'}">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `).join('');
    } catch (error) {
        console.error("Error rendering categories table:", error);
        showTableError('categories-list', 4, 'fetch_categories_failed');
    }
}

function updateTableInfo(tableInfo, page, count, total) {
    if (!tableInfo) return;
    const start = (page - 1) * ordersPageSize + 1;
    const end = Math.min(page * ordersPageSize, total);
    tableInfo.textContent = getTranslation('table_info', { start, end, total }) || `Affichage de ${start} à ${end} sur ${total}`;
    tableInfo.dataset.start = start;
    tableInfo.dataset.end = end;
    tableInfo.dataset.total = total;
}

function updatePagination(pageNumbers, prevBtn, nextBtn, currentPage, totalPages) {
    if (!pageNumbers || !prevBtn || !nextBtn) {
        console.warn("Pagination elements missing:", { pageNumbers, prevBtn, nextBtn });
        return;
    }
    prevBtn.disabled = currentPage === 1;
    nextBtn.disabled = currentPage === totalPages || totalPages === 0;

    let pagesHtml = '';
    for (let i = 1; i <= totalPages; i++) {
        pagesHtml += `<button class="page-btn btn btn-secondary !px-3 !py-1 ${i === currentPage ? '!bg-indigo-600 !text-white' : ''}" data-page="${i}">${i}</button>`;
    }
    pageNumbers.innerHTML = pagesHtml;

    pageNumbers.querySelectorAll('.page-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const page = parseInt(btn.dataset.page);
            if (pageNumbers.id === 'products-page-numbers') {
                currentProductPage = page;
                renderProductsTable(page);
            } else if (pageNumbers.id === 'orders-page-numbers') {
                currentOrderPage = page;
                renderOrdersTable(page);
            }
        });
    });
}

function updateProductsPagination(totalItems, currentPage) {
    const pageNumbers = document.getElementById('products-page-numbers');
    const prevBtn = document.getElementById('products-prev-page');
    const nextBtn = document.getElementById('products-next-page');
    if (!pageNumbers || !prevBtn || !nextBtn) {
        console.warn("Products pagination elements missing:", {
            pageNumbers: !!pageNumbers,
            prevBtn: !!prevBtn,
            nextBtn: !!nextBtn
        });
        return;
    }
    const totalPages = Math.ceil(totalItems / productsPageSize);
    updatePagination(pageNumbers, prevBtn, nextBtn, currentPage, totalPages);
}

// --- Category Select Updates ---
function updateCategorySelects() {
    //console.log("Updating category selects...");
    const selects = [
        document.getElementById('category'),
        document.getElementById('edit-category'),
        document.getElementById('filter-category')
    ];
    selects.forEach(select => {
        if (!select) {
            console.warn(`Select element not found: ${select?.id}`);
            return;
        }
        const selectedValue = select.value;
        select.innerHTML = select.id === 'filter-category'
            ? `<option value="all" data-lang="all_categories_filter">${getTranslation('all_categories_filter') || 'All Categories'}</option>`
            : `<option value="" data-lang="select_category">${getTranslation('select_category') || 'Select a Category'}</option>`;
        
        (currentCategories || []).forEach(category => {
            const option = document.createElement('option');
            option.value = category.id;
            const displayName = getLanguage() === 'ar' && category.name_ar ? category.name_ar : category.name_fr || category.name_ar || getTranslation('na') || 'N/A';
            option.textContent = escapeHtml(displayName);
            if (category.id == selectedValue) {
                option.selected = true;
            }
            select.appendChild(option);
        });
    });
    if (typeof applyLanguage === 'function') {
        applyLanguage(getLanguage());
    }
}

// --- Modal Handlers ---
async function openEditProductModal(id) {
    //console.log(`Opening edit modal for product ${id}`);
    const product = await fetchProductForEditModal(id);
    if (!product) return;

    const modal = document.getElementById('edit-modal');
    if (!modal) return;

    document.getElementById('edit-id').value = product.id;
    document.getElementById('edit-name').value = product.name_fr || '';
    document.getElementById('edit-name_ar').value = product.name_ar || '';
    document.getElementById('edit-price').value = product.price || '';
    document.getElementById('edit-stock').value = product.stock || '';
    document.getElementById('edit-description').value = product.description_fr || '';
    document.getElementById('edit-description_ar').value = product.description_ar || '';
    document.getElementById('edit-images').value = product.images.join(', ') || '';
    document.getElementById('edit-promotion').checked = !!product.promotion;
    document.getElementById('edit-new').checked = !!product.new;

    const categorySelect = document.getElementById('edit-category');
    categorySelect.innerHTML = `<option value="" data-lang="select_category">${getTranslation('select_category') || 'Select a Category'}</option>` + 
        currentCategories.map(c => `<option value="${c.id}" ${c.id == product.category_id ? 'selected' : ''}>${escapeHtml(c.name_fr || c.name_ar)}</option>`).join('');

    document.getElementById('edit-sizes-hidden').value = JSON.stringify(product.sizes || []);
    document.getElementById('edit-colors-hidden').value = JSON.stringify(product.colors || []);

    editSizeSelect = initializeMultiSelect(
        'edit-size-container', 'edit-size-input', 'edit-size-tags', 'edit-size-dropdown',
        'edit-size-dropdown-toggle', 'edit-standard-sizes', 'edit-sizes-hidden',
        STANDARD_SIZES, false, 'edit'
    );

    editColorSelect = initializeMultiSelect(
        'edit-color-container', 'edit-color-input', 'edit-color-tags', 'edit-color-dropdown',
        'edit-color-dropdown-toggle', 'edit-standard-colors', 'edit-colors-hidden',
        STANDARD_COLORS, true, 'edit'
    );

    modal.classList.remove('hidden');
}

async function openOrderModal(id) {
    //console.log(`Opening order modal for order ${id}`);
    const order = await fetchOrderDetailsForAdmin(id);
    if (!order) {
        showNotification('error_loading_order', 'error');
        return;
    }

    const modal = document.getElementById('order-modal');
    if (!modal) {
        console.error("Order modal not found");
        return;
    }

    // Map fields with fallbacks
    const orderId = order.id || order.order_id || getTranslation('na') || 'N/A';
    const name = order.name || getTranslation('na') || 'N/A';
    const wilaya = order.wilaya || getTranslation('na') || 'N/A';
    const contact = order.email_or_whatsapp || order.email || getTranslation('na') || 'N/A';
    const phone = order.phone || getTranslation('na') || 'N/A';
    const createdAt = order.created_at || getTranslation('na') || 'N/A';
    const totalPrice = order.total_price || getTranslation('na') || 'N/A';

    // Update modal elements with checks
    const setTextContent = (id, value) => {
        const element = document.getElementById(id);
        if (element) {
            element.textContent = escapeHtml(value);
        } else {
            console.warn(`Element with ID ${id} not found`);
        }
    };

    setTextContent('modal-order-id', orderId);
    setTextContent('modal-order-name', name);
    setTextContent('modal-order-wilaya', wilaya);
    setTextContent('modal-order-email', contact);
    setTextContent('modal-order-phone', phone);
    setTextContent('modal-order-date', formatDate(createdAt));
    setTextContent('modal-order-total', formatPrice(totalPrice));

    const itemsList = document.getElementById('modal-order-items');
    if (itemsList) {
        const items = safe_json_decode_client(order.items || '[]');
        itemsList.innerHTML = items.length > 0
            ? items.map(item => `
                <li>${escapeHtml(item.name || 'N/A')} - ${item.quantity || 0} x ${formatPrice(item.price)}</li>
            `).join('')
            : `<li data-lang="no_items">${getTranslation('no_items') || 'Aucun article'}</li>`;
    } else {
        console.warn("Items list element not found");
    }

    const statusSelect = document.getElementById('order-status');
    if (statusSelect) {
        statusSelect.value = order.status || 'pending';
    } else {
        console.warn("Status select element not found");
    }

    modal.classList.remove('hidden');
}

function openDeleteModal(id, name, type) {
    const modal = document.getElementById('delete-modal');
    const text = document.getElementById('delete-modal-text');
    const confirmBtn = document.getElementById('confirm-delete');
    if (!modal || !text || !confirmBtn) return;

    text.textContent = getTranslation(`delete_${type}_confirm`, { name: escapeHtml(name) }) || `Confirmer la suppression de ${escapeHtml(name)} ?`;
    confirmBtn.dataset.id = id;
    confirmBtn.dataset.type = type;
    modal.classList.remove('hidden');
}

function openCategoryModal(category = null) {
    //console.log("Opening category modal...", { category });
    if (!categoryModal || !categoryModalTitle || !categoryForm || !categoryIdInput || !categoryNameFrInput || !categoryNameArInput) {
        console.error("Category modal elements not found");
        showNotification('error_opening_modal', 'error');
        return;
    }

    try {
        if (category) {
            //console.log(`Editing category: ${category.id}`);
            categoryModalTitle.querySelector('span').setAttribute('data-lang', 'edit_category');
            categoryModalTitle.querySelector('i').className = 'fas fa-edit ltr:mr-2 rtl:ml-2 text-indigo-500';
            categoryIdInput.value = category.id || '';
            categoryNameFrInput.value = category.name_fr || '';
            categoryNameArInput.value = category.name_ar || '';
        } else {
            //console.log("Adding new category");
            categoryModalTitle.querySelector('span').setAttribute('data-lang', 'add_category');
            categoryModalTitle.querySelector('i').className = 'fas fa-plus-circle ltr:mr-2 rtl:ml-2 text-indigo-500';
            categoryIdInput.value = '';
            categoryNameFrInput.value = '';
            categoryNameArInput.value = '';
        }
        categoryErrorMessage.classList.add('hidden');
        categoryErrorMessage.textContent = '';
        categoryModal.classList.remove('hidden');
        categoryNameFrInput.focus();
    } catch (error) {
        console.error("Error opening category modal:", error);
        showNotification('error_opening_modal', 'error');
    }
}

// --- Form Submission Handlers ---
async function handleAddProduct(e) {
    e.preventDefault();
    //console.log("Submitting add product form...");
    const form = e.target;
    const formData = new FormData(form);
    const data = Object.fromEntries(formData);
    data.sizes = safe_json_decode_client(data.sizes);
    data.colors = safe_json_decode_client(data.colors);
    data.images = data.images ? data.images.split(',').map(url => url.trim()).filter(url => url) : [];
    data.promotion = data.promotion === 'on' ? 1 : 0;
    data.new = data.new === 'on' ? 1 : 0;

    try {
        const response = await fetchApi(`${API_BASE_PATH}products.php`, {
            method: 'POST',
            body: JSON.stringify(data)
        });
        if (response.success) {
            showNotification('product_added', 'success');
            form.reset();
            document.getElementById('add-product-container').classList.add('hidden');
            document.getElementById('sizes').value = '[]';
            document.getElementById('colors').value = '[]';
            addSizeSelect.renderTags();
            addColorSelect.renderTags();
            await fetchProductsForAdmin();
            updateStats(currentProducts, currentCategories, currentOrders);
            renderProductsTable(currentProductPage);
        } else {
            throw new Error(response.error || 'Failed to add product');
        }
    } catch (error) {
        console.error("Error adding product:", error);
        showNotification('add_product_failed', 'error');
    }
}

async function handleEditProduct(e) {
    e.preventDefault();
    //console.log("Submitting edit product form...");
    const form = e.target;
    const formData = new FormData(form);
    const data = Object.fromEntries(formData);
    data.sizes = safe_json_decode_client(data.sizes);
    data.colors = safe_json_decode_client(data.colors);
    data.images = data.images ? data.images.split(',').map(url => url.trim()).filter(url => url) : [];
    data.promotion = data.promotion === 'on' ? 1 : 0;
    data.new = data.new === 'on' ? 1 : 0;

    try {
        const response = await fetchApi(`${API_BASE_PATH}products.php?id=${data.id}`, {
            method: 'PUT',
            body: JSON.stringify(data)
        });
        if (response.success) {
            showNotification('product_updated', 'success');
            closeModal('edit-modal');
            await fetchProductsForAdmin();
            updateStats(currentProducts, currentCategories, currentOrders);
            renderProductsTable(currentProductPage);
        } else {
            throw new Error(response.error || 'Failed to update product');
        }
    } catch (error) {
        console.error("Error updating product:", error);
        showNotification('update_product_failed', 'error');
    }
}

async function handleDelete(id, type) {
    //console.log(`Deleting ${type} with ID ${id}...`);
    try {
        const endpoint = type === 'product' ? 'products.php' : 'categories.php';
        const response = await fetchApi(`${API_BASE_PATH}${endpoint}?id=${id}`, {
            method: 'DELETE'
        });
        if (response.success) {
            showNotification(`${type}_deleted`, 'success');
            closeModal('delete-modal');
            if (type === 'product') {
                await fetchProductsForAdmin();
                renderProductsTable(currentProductPage);
            } else {
                await fetchCategoriesForAdmin();
                renderCategoriesTable();
                updateCategorySelects();
            }
            updateStats(currentProducts, currentCategories, currentOrders);
        } else {
            throw new Error(response.error || `Failed to delete ${type}`);
        }
    } catch (error) {
        console.error(`Error deleting ${type}:`, error);
        showNotification(`delete_${type}_failed`, 'error');
    }
}

async function handleCategorySubmit(e) {
    e.preventDefault();
    //console.log("Submitting category form...");
    const isEdit = !!categoryIdInput.value;
    const data = {
        name_fr: categoryNameFrInput.value.trim(),
        name_ar: categoryNameArInput.value.trim() || null
    };
    if (isEdit) {
        data.id = categoryIdInput.value;
    }

    if (!data.name_fr) {
        console.warn("Category name (French) is required");
        categoryErrorMessage.textContent = getTranslation('category_name_required') || 'Le nom de la catégorie (français) est requis';
        categoryErrorMessage.classList.remove('hidden');
        categoryNameFrInput.focus();
        return;
    }

    try {
        //console.log(`Sending ${isEdit ? 'PUT' : 'POST'} request for category:`, data);
        const response = await fetchApi(`${API_BASE_PATH}categories.php${isEdit ? `?id=${data.id}` : ''}`, {
            method: isEdit ? 'PUT' : 'POST',
            body: JSON.stringify(data)
        });
        if (response.success) {
            //console.log(`Category ${isEdit ? 'updated' : 'added'} successfully`);
            showNotification(isEdit ? 'category_updated' : 'category_added', 'success');
            closeModal('category-modal');
            categoryForm.reset();
            categoryIdInput.value = '';
            await fetchCategoriesForAdmin();
            renderCategoriesTable();
            updateCategorySelects();
            updateStats(currentProducts, currentCategories, currentOrders);
        } else {
            throw new Error(response.error || `Failed to ${isEdit ? 'update' : 'add'} category`);
        }
    } catch (error) {
        console.error(`Error ${isEdit ? 'updating' : 'adding'} category:`, error);
        categoryErrorMessage.textContent = error.message || getTranslation('update_category_failed') || 'Erreur lors de la sauvegarde de la catégorie';
        categoryErrorMessage.classList.remove('hidden');
    }
}

async function handleOrderStatusUpdate() {
    const orderId = document.getElementById('modal-order-id').textContent;
    const status = document.getElementById('order-status').value;
    //console.log(`Updating status for order ${orderId} to ${status}...`);
    try {
        const response = await fetchApi(`${API_BASE_PATH}orders.php`, {
            method: 'PUT',
            body: JSON.stringify({ id: orderId, status })
        });
        if (response.success) {
            showNotification('order_updated', 'success');
            closeModal('order-modal');
            await fetchOrdersForAdmin(currentOrderPage, orderSearchQuery, orderFilterStatus);
            updateStats(currentProducts, currentCategories, currentOrders);
            renderOrdersTable(currentOrderPage);
        } else {
            throw new Error(response.error || 'Failed to update order status');
        }
    } catch (error) {
        console.error("Error updating order status:", error);
        showNotification('error_updating_order', 'error');
    }
}

// --- Sidebar and Tabs ---
function initializeSidebar() {
    sidebar = document.getElementById('sidebar');
    sidebarToggle = document.getElementById('sidebar-toggle');
    sidebarClose = document.getElementById('sidebar-close');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', () => sidebar.classList.add('is-open'));
    }
    if (sidebarClose) {
        sidebarClose.addEventListener('click', () => sidebar.classList.remove('is-open'));
    }
}

function initializeTabs() {
    tabs = document.querySelectorAll('.tab');
    tabContents = document.querySelectorAll('.tab-content');
    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            tabs.forEach(t => t.classList.remove('active'));
            tabContents.forEach(content => content.classList.add('hidden'));
            tab.classList.add('active');
            const tabContent = document.getElementById(`${tab.dataset.tab}-tab`);
            if (tabContent) tabContent.classList.remove('hidden');
            if (tab.dataset.tab === 'products') {
                renderProductsTable(currentProductPage);
            } else if (tab.dataset.tab === 'orders') {
                renderOrdersTable(currentOrderPage);
            } else if (tab.dataset.tab === 'categories') {
                renderCategoriesTable();
            }
        });
    });
}

// --- Multi-Select Handlers ---
function initializeMultiSelect(containerId, inputId, tagsId, dropdownId, dropdownToggleId, optionsContainerId, hiddenInputId, options, isColor = false, prefix = '') {
    const container = document.getElementById(containerId);
    if (!container) return null;

    const input = document.getElementById(inputId);
    const tagsContainer = document.getElementById(tagsId);
    const dropdown = document.getElementById(dropdownId);
    const dropdownToggle = document.getElementById(dropdownToggleId);
    const optionsContainer = document.getElementById(optionsContainerId);
    const hiddenInput = document.getElementById(hiddenInputId);

    if (!input || !tagsContainer || !dropdown || !dropdownToggle || !optionsContainer || !hiddenInput) return null;

    const selectedItems = safe_json_decode_client(hiddenInput.value);

    function renderTags() {
        tagsContainer.innerHTML = selectedItems.map(item => `
            <span class="multi-select-tag">
                ${isColor ? `<span class="color-option" style="background-color: ${item};"></span> ${getTranslation(STANDARD_COLORS.find(c => c.code === item)?.key || 'color_custom') || item}` : escapeHtml(item)}
                <span class="multi-select-tag-remove" data-value="${escapeHtml(item)}"><i class="fas fa-times"></i></span>
            </span>
        `).join('');
        hiddenInput.value = JSON.stringify(selectedItems);
        tagsContainer.querySelectorAll('.multi-select-tag-remove').forEach(btn => {
            btn.addEventListener('click', () => {
                const value = btn.dataset.value;
                const index = selectedItems.indexOf(value);
                if (index !== -1) {
                    selectedItems.splice(index, 1);
                    renderTags();
                    renderOptions();
                }
            });
        });
    }

    function renderOptions() {
        optionsContainer.innerHTML = options.map(option => {
            const value = isColor ? option.code : option;
            const isSelected = selectedItems.includes(value);
            return `
                <div class="multi-select-option ${isSelected ? 'bg-gray-100' : ''}" data-value="${escapeHtml(value)}">
                    ${isColor ? `<span class="color-option" style="background-color: ${value};"></span> ${getTranslation(option.key) || option.name}` : escapeHtml(value)}
                </div>
            `;
        }).join('');
        optionsContainer.querySelectorAll('.multi-select-option').forEach(option => {
            option.addEventListener('click', () => {
                const value = option.dataset.value;
                if (!selectedItems.includes(value)) {
                    selectedItems.push(value);
                    renderTags();
                    renderOptions();
                    if (isColor) input.value = '';
                }
            });
        });
    }

    function toggleDropdown(show) {
        dropdown.classList.toggle('show', show);
        dropdownToggle.querySelector('i').classList.toggle('fa-chevron-down', !show);
        dropdownToggle.querySelector('i').classList.toggle('fa-chevron-up', show);
    }

    input.addEventListener('keydown', e => {
        if (e.key === 'Enter' && input.value.trim()) {
            e.preventDefault();
            const value = input.value.trim();
            if (!selectedItems.includes(value) && (!isColor || /^#[0-9A-F]{6}$/i.test(value))) {
                selectedItems.push(value);
                renderTags();
                renderOptions();
                input.value = '';
            }
        }
    });

    input.addEventListener('focus', () => toggleDropdown(true));
    input.addEventListener('blur', () => setTimeout(() => toggleDropdown(false), 200));
    dropdownToggle.addEventListener('click', () => toggleDropdown(!dropdown.classList.contains('show')));

    renderTags();
    renderOptions();

    return { renderTags, renderOptions, selectedItems };
}

// --- Event Listeners ---
function initializeEventListeners() {
    // Logout
    document.getElementById('logout-btn').addEventListener('click', async () => {
        try {
            await fetchApi(`${API_BASE_PATH}logout.php`, { method: 'POST' });
            window.location.href = 'login.html';
        } catch (error) {
            console.error("Error logging out:", error);
            showNotification('error_logging_out', 'error');
        }
    });

    // Add Product Form
    const addProductBtn = document.getElementById('add-product-btn');
    const cancelAddProduct = document.getElementById('cancel-add-product');
    const addProductContainer = document.getElementById('add-product-container');
    const addProductForm = document.getElementById('add-product-form');
    if (addProductBtn && addProductContainer) {
        addProductBtn.addEventListener('click', () => addProductContainer.classList.toggle('hidden'));
    }
    if (cancelAddProduct && addProductContainer) {
        cancelAddProduct.addEventListener('click', () => {
            addProductContainer.classList.add('hidden');
            addProductForm.reset();
            document.getElementById('sizes').value = '[]';
            document.getElementById('colors').value = '[]';
            addSizeSelect.renderTags();
            addColorSelect.renderTags();
        });
    }
    if (addProductForm) {
        addProductForm.addEventListener('submit', handleAddProduct);
    }

    // Edit Product Modal
    const editProductForm = document.getElementById('edit-product-form');
    if (editProductForm) {
        editProductForm.addEventListener('submit', handleEditProduct);
    }
    ['close-edit-modal', 'close-edit-modal-x'].forEach(id => {
        const btn = document.getElementById(id);
        if (btn) btn.addEventListener('click', () => closeModal('edit-modal'));
    });

    // Delete Modal
    const cancelDelete = document.getElementById('cancel-delete');
    const confirmDelete = document.getElementById('confirm-delete');
    if (cancelDelete) {
        cancelDelete.addEventListener('click', () => closeModal('delete-modal'));
    }
    if (confirmDelete) {
        confirmDelete.addEventListener('click', () => {
            const { id, type } = confirmDelete.dataset;
            handleDelete(id, type);
        });
    }
    document.getElementById('close-delete-modal')?.addEventListener('click', () => closeModal('delete-modal'));

    // Order Modal
    ['close-order-modal', 'close-order-modal-x'].forEach(id => {
        const btn = document.getElementById(id);
        if (btn) btn.addEventListener('click', () => closeModal('order-modal'));
    });
    const saveOrderStatus = document.getElementById('save-order-status');
    if (saveOrderStatus) {
        saveOrderStatus.addEventListener('click', handleOrderStatusUpdate);
    }

    // Category Modal
    ['close-category-modal', 'close-category-modal-x'].forEach(id => {
        const btn = document.getElementById(id);
        if (btn) btn.addEventListener('click', () => closeModal('category-modal'));
    });
    if (categoryForm) {
        categoryForm.addEventListener('submit', handleCategorySubmit);
    }
    const addCategoryBtn = document.getElementById('add-category-btn');
    if (addCategoryBtn) {
        addCategoryBtn.addEventListener('click', () => openCategoryModal());
    }

    // Products Table Interactions
    const productsList = document.getElementById('products-list');
    if (productsList) {
        productsList.addEventListener('click', e => {
            const editBtn = e.target.closest('.edit-product');
            const deleteBtn = e.target.closest('.delete-product');
            if (editBtn) {
                openEditProductModal(editBtn.dataset.id);
            } else if (deleteBtn) {
                openDeleteModal(deleteBtn.dataset.id, deleteBtn.dataset.name, 'product');
            }
        });
    }

    // Orders Table Interactions
    const ordersList = document.getElementById('orders-list');
    if (ordersList) {
        ordersList.addEventListener('click', e => {
            const viewBtn = e.target.closest('.view-order-btn');
            if (viewBtn) {
                openOrderModal(viewBtn.dataset.id);
            }
        });
    }

    // Categories Table Interactions
    if (categoriesListBody) {
        categoriesListBody.addEventListener('click', e => {
            const editBtn = e.target.closest('.edit-category');
            const deleteBtn = e.target.closest('.delete-category');
            if (editBtn) {
                const categoryId = editBtn.dataset.id;
                //console.log(`Edit category button clicked for ID: ${categoryId}`);
                const category = currentCategories.find(c => c.id == categoryId);
                if (category) {
                    openCategoryModal(category);
                } else {
                    console.error(`Category with ID ${categoryId} not found`);
                    showNotification('error_loading_category', 'error');
                }
            } else if (deleteBtn) {
                openDeleteModal(deleteBtn.dataset.id, deleteBtn.dataset.name, 'category');
            }
        });
    }

    // Pagination
    document.getElementById('products-prev-page')?.addEventListener('click', () => {
        if (currentProductPage > 1) {
            currentProductPage--;
            renderProductsTable(currentProductPage);
        }
    });
    document.getElementById('products-next-page')?.addEventListener('click', () => {
        const totalPages = Math.ceil(currentProducts.length / productsPageSize);
        if (currentProductPage < totalPages) {
            currentProductPage++;
            renderProductsTable(currentProductPage);
        }
    });
    document.getElementById('orders-prev-page')?.addEventListener('click', () => {
        if (currentOrderPage > 1) {
            currentOrderPage--;
            renderOrdersTable(currentOrderPage);
        }
    });
    document.getElementById('orders-next-page')?.addEventListener('click', () => {
        const totalPages = Math.ceil(currentOrders.length / ordersPageSize);
        if (currentOrderPage < totalPages) {
            currentOrderPage++;
            renderOrdersTable(currentOrderPage);
        }
    });

    // Search and Filter
    const searchProducts = document.getElementById('search-products');
    const filterCategory = document.getElementById('filter-category');
    const searchOrders = document.getElementById('search-orders');
    const filterStatus = document.getElementById('filter-status');

    if (searchProducts) {
        searchProducts.addEventListener('input', debounce(() => {
            productSearchQuery = searchProducts.value.trim();
            currentProductPage = 1;
            renderProductsTable(currentProductPage);
        }, 300));
    }
    if (filterCategory) {
        filterCategory.addEventListener('change', () => {
            productFilterCategory = filterCategory.value;
            currentProductPage = 1;
            renderProductsTable(currentProductPage);
        });
    }
    if (searchOrders) {
        searchOrders.addEventListener('input', debounce(() => {
            orderSearchQuery = searchOrders.value.trim();
            currentOrderPage = 1;
            renderOrdersTable(currentOrderPage);
        }, 300));
    }
    if (filterStatus) {
        filterStatus.addEventListener('change', () => {
            orderFilterStatus = filterStatus.value;
            currentOrderPage = 1;
            renderOrdersTable(currentOrderPage);
        });
    }

    // Sorting
    document.querySelectorAll('#products-list th[data-sort]').forEach(th => {
        th.addEventListener('click', () => {
            const field = th.dataset.sort;
            if (productSortField === field) {
                productSortOrder = productSortOrder === 'asc' ? 'desc' : 'asc';
            } else {
                productSortField = field;
                productSortOrder = 'asc';
            }
            renderProductsTable(currentProductPage);
        });
    });
}

// --- Debounce Utility ---
function debounce(func, wait) {
    let timeout;
    return function (...args) {
        clearTimeout(timeout);
        timeout = setTimeout(() => func.apply(this, args), wait);
    };
}

// --- Initialization ---
async function initializeAdminPanel() {
    //console.log("Initializing admin panel...");
    notificationArea = document.getElementById('notification-area');
    categoriesListBody = document.getElementById('categories-list');
    categoryModal = document.getElementById('category-modal');
    categoryModalTitle = document.getElementById('category-modal-title');
    categoryForm = document.getElementById('category-form');
    categoryIdInput = document.getElementById('category-id');
    categoryNameFrInput = document.getElementById('category-name-fr');
    categoryNameArInput = document.getElementById('category-name-ar');
    categoryErrorMessage = document.getElementById('category-error-message');

    initializeSidebar();
    initializeTabs();
    initializeEventListeners();

    addSizeSelect = initializeMultiSelect(
        'add-size-container', 'size-input', 'size-tags', 'size-dropdown',
        'size-dropdown-toggle', 'standard-sizes', 'sizes',
        STANDARD_SIZES, false
    );

    addColorSelect = initializeMultiSelect(
        'add-color-container', 'color-input', 'color-tags', 'color-dropdown',
        'color-dropdown-toggle', 'standard-colors', 'colors',
        STANDARD_COLORS, true
    );

    try {
        //console.log("Loading initial data...");
        showTableLoading('products-list', 7, 'loading_products');
        showTableLoading('orders-list', 7, 'loading_orders');
        showTableLoading('categories-list', 4, 'loading_categories');

        const [products, ordersResponse, categories] = await Promise.all([
            fetchProductsForAdmin(),
            fetchOrdersForAdmin(currentOrderPage, orderSearchQuery, orderFilterStatus),
            fetchCategoriesForAdmin()
        ]);

        //console.log("Initial data loaded:", { products: products.length, orders: ordersResponse.orders.length, categories: categories.length });

        updateCategorySelects();
        updateStats(currentProducts, currentCategories, currentOrders);
        renderProductsTable(currentProductPage);
        renderOrdersTable(currentOrderPage);
        renderCategoriesTable();
    } catch (error) {
        console.error("Initialization error:", error);
        showNotification('init_failed', 'error');
    }

    // Handle initial tab from URL
    const urlParams = new URLSearchParams(window.location.search);
    const initialTab = urlParams.get('tab') || 'products';
    const statusFilter = urlParams.get('status');
    if (statusFilter) {
        orderFilterStatus = statusFilter;
        const filterStatus = document.getElementById('filter-status');
        if (filterStatus) filterStatus.value = statusFilter;
    }
    const tabButton = document.querySelector(`.tab[data-tab="${initialTab}"]`);
    if (tabButton) {
        tabs.forEach(t => t.classList.remove('active'));
        tabContents.forEach(content => content.classList.add('hidden'));
        tabButton.classList.add('active');
        document.getElementById(`${initialTab}-tab`).classList.remove('hidden');
        if (initialTab === 'orders') renderOrdersTable(currentOrderPage);
        else if (initialTab === 'categories') renderCategoriesTable();
        else renderProductsTable(currentProductPage);
    }

    // Language change handler
    if (!languageChangeHandlerAttached) {
        window.addEventListener('languageChange', () => {
            //console.log("Language changed, refreshing UI...");
            updateCategorySelects();
            updateStats(currentProducts, currentCategories, currentOrders);
            renderProductsTable(currentProductPage);
            renderOrdersTable(currentOrderPage);
            renderCategoriesTable();
            addSizeSelect?.renderOptions();
            addColorSelect?.renderOptions();
            editSizeSelect?.renderOptions();
            editColorSelect?.renderOptions();
        });
        languageChangeHandlerAttached = true;
    }
}

// --- Start ---
document.addEventListener('DOMContentLoaded', initializeAdminPanel);
</script>

<footer class="bg-gray-50 py-4 text-center text-sm text-gray-600 border-t">
    <p data-lang="footer_copyright">© 2025 VotreEntreprise. Tous droits réservés.</p>
</footer>
</body>
</html>