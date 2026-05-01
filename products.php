<?php
require_once 'db.php';
include 'header.php';

// Fetch categories for sidebar
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>

    <div class="container" style="margin-top: 30px; margin-bottom: 30px;">

        <div class="shop-header-card">

            <div class="sh-content-wrapper">
                <div class="sh-icon-box">
                    <i class="fas fa-gem"></i> </div>

                <div class="sh-text-group">
                    <span class="sh-subtitle">BROWSE OUR PREMIUM SELECTION</span>
                    <h1 class="sh-title">Shop Collection</h1>
                </div>
            </div>

            <div class="sh-status-wrapper">
                <div class="sh-pill">
                    <span class="sh-pill-dot"></span>
                    Electronics & Fashion
                </div>
            </div>

        </div>

    </div>

    <div class="container" style="margin-top: 40px; margin-bottom: 80px;">
        <div class="layout-grid">

            <aside class="filters-sidebar">

                <div class="filters-header-mobile filters-header">

                    <div class="search-wrapper-mobile">
                        <input type="text" id="searchInput" name="q" class="form-control" placeholder="Search..." style="padding-left: 35px; margin-bottom: 0px !important;">
                        <i class="fas fa-search search-icon"></i>
                    </div>

                    <button class="btn-toggle-filters" onclick="toggleMobileFilters()">
                        <i class="fas fa-sliders-h"></i>
                    </button>
                </div>

                <div class="filters-collapsible" id="filtersBody">

                    <div class="filter-group">
                        <h3>Category</h3>
                        <div class="custom-select-wrapper" id="catWrapper">
                            <input type="hidden" id="categoryFilter" name="category" value="">

                            <div class="custom-select-trigger">All Categories</div>
                            <div class="custom-options">
                                <div class="custom-option selected" data-value="">All Categories</div>
                                <?php foreach($categories as $c): ?>
                                    <div class="custom-option" data-value="<?= htmlspecialchars($c['category_id']) ?>">
                                        <?= htmlspecialchars($c['name']) ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="filter-group">
                        <h3>Price Range</h3>
                        <div style="display:flex; gap:10px;">
                            <input type="number" id="minPrice" name="min" class="form-control price-range" placeholder="Min $">
                            <input type="number" id="maxPrice" name="max" class="form-control price-range" placeholder="Max $">
                        </div>
                    </div>

                    <div class="filter-group">
                        <h3>Sort By</h3>
                        <div class="custom-select-wrapper" id="sortWrapper">
                            <input type="hidden" id="sortFilter" name="sort" value="newest">
                            <div class="custom-select-trigger">Newest Arrivals</div>
                            <div class="custom-options">
                                <div class="custom-option selected" data-value="newest">Newest Arrivals</div>
                                <div class="custom-option" data-value="oldest">Oldest Items</div>
                                <div class="custom-option" data-value="price_asc">Price: Lowest First</div>
                                <div class="custom-option" data-value="price_desc">Price: Highest First</div>
                            </div>
                        </div>
                    </div>

                    <div class="filter-group">
                        <button class="btn btn-secondary w-100" onclick="window.location.href='products.php'">Reset Filters</button>
                    </div>
                </div>
            </aside>

            <div style="width: 100%;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid var(--border);">
                <span style="font-size: 0.9rem; color: var(--text-muted); font-weight: 500;">
                    Showing results
                </span>

                    <div class="products-toolbar">
                        <span>Showing results</span>

                        <div class="view-btn-group">
                            <button class="view-btn active" onclick="switchView('view-grid-3', this)" title="3 Columns">
                                <i class="fas fa-th-large"></i>
                            </button>
                            <button class="view-btn" onclick="switchView('view-grid-4', this)" title="4 Columns">
                                <i class="fas fa-th"></i>
                            </button>
                            <button class="view-btn" onclick="switchView('view-list', this)" title="List View">
                                <i class="fas fa-list"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <main id="productsContainer" class="products-grid view-grid-3">
                </main>
            </div>
        </div>

    </div>

    <script>
        function switchView(viewClass, btn) {
            const container = document.getElementById('productsContainer');
            const buttons = document.querySelectorAll('.view-btn');
            container.classList.remove('view-grid-3', 'view-grid-4', 'view-list');
            container.classList.add(viewClass);
            buttons.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            localStorage.setItem('preferredView', viewClass);
        }

        document.addEventListener('DOMContentLoaded', () => {
            const savedView = localStorage.getItem('preferredView');
            if(savedView) {
                const btnMap = { 'view-grid-3': 0, 'view-grid-4': 1, 'view-list': 2 };
                const buttons = document.querySelectorAll('.view-btn');
                if(buttons[btnMap[savedView]]) {
                    switchView(savedView, buttons[btnMap[savedView]]);
                }
            }
        });
    </script>

<?php include 'footer.php'; ?>