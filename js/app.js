/* =========================================
   1. GLOBAL MODAL SYSTEM
   ========================================= */
const modal = {
    init: () => {
        if (!document.getElementById('globalModal')) return false;
        return true;
    },

    // Standard Message Modal (Success/Error)
    show: (title, message, type = 'success', redirectUrl = null) => {
        if(!modal.init()) { alert(message); return; }

        const overlay = document.getElementById('globalModal');
        const box = overlay.querySelector('.modal-box');
        const icon = box.querySelector('.modal-icon i');
        const titleEl = box.querySelector('.modal-title');
        const msgEl = box.querySelector('.modal-msg');

        // 1. Reset Style
        box.className = 'modal-box';
        box.classList.add(type === 'error' ? 'modal-error' : 'modal-success');

        if(type === 'error') icon.className = 'fas fa-times-circle';
        else icon.className = 'fas fa-check-circle';

        titleEl.textContent = title;
        msgEl.textContent = message;

        // 2. Cleanup Old Buttons
        const defaultBtn = document.getElementById('modalCloseBtn');
        if(defaultBtn) defaultBtn.remove();

        let btnContainer = box.querySelector('.modal-actions');
        if(btnContainer) btnContainer.remove();

        // 3. Add "Okay" Button
        btnContainer = document.createElement('div');
        btnContainer.className = 'modal-actions';
        btnContainer.style.marginTop = '20px';
        btnContainer.innerHTML = `<button class="btn btn-primary w-100" id="modalOkBtn">Okay</button>`;
        box.appendChild(btnContainer);

        document.getElementById('modalOkBtn').onclick = () => {
            modal.hide();
            if (redirectUrl) window.location.href = redirectUrl;
        };

        overlay.classList.add('open');
    },

    // Confirmation Modal (Yes/No)
    confirm: (title, message, onConfirm, btnText = 'Delete', btnType = 'danger') => {
        if(!modal.init()) { if(confirm(message)) onConfirm(); return; }

        const overlay = document.getElementById('globalModal');
        const box = overlay.querySelector('.modal-box');
        const icon = box.querySelector('.modal-icon i');
        const titleEl = box.querySelector('.modal-title');
        const msgEl = box.querySelector('.modal-msg');

        // 1. Style
        box.className = 'modal-box';
        icon.className = 'fas fa-question-circle';
        icon.style.color = 'var(--primary)';

        titleEl.textContent = title;
        msgEl.textContent = message;

        // 2. Cleanup Old Buttons
        const defaultBtn = document.getElementById('modalCloseBtn');
        if(defaultBtn) defaultBtn.remove();

        let btnContainer = box.querySelector('.modal-actions');
        if(btnContainer) btnContainer.remove();

        // 3. Add Cancel/Confirm Buttons
        btnContainer = document.createElement('div');
        btnContainer.className = 'modal-actions';
        btnContainer.style.marginTop = '20px';
        btnContainer.style.display = 'flex';
        btnContainer.style.gap = '10px';

        const btnClass = btnType === 'danger' ? 'btn-danger' : 'btn-primary';

        btnContainer.innerHTML = `
            <button class="btn btn-secondary" style="flex:1;" id="cancelBtn">Cancel</button>
            <button class="btn ${btnClass}" style="flex:1;" id="confirmBtn">${btnText}</button>
        `;
        box.appendChild(btnContainer);

        document.getElementById('cancelBtn').onclick = () => modal.hide();
        document.getElementById('confirmBtn').onclick = () => {
            modal.hide();
            onConfirm();
        };

        overlay.classList.add('open');
    },

    hide: () => {
        const overlay = document.getElementById('globalModal');
        if (overlay) overlay.classList.remove('open');

        // ADDED: Trigger button cleanup when modal closes
        if (typeof finalizeCartButton === 'function') {
            finalizeCartButton();
        }
    }
};

// Close modal if clicking outside
window.addEventListener('click', (e) => {
    if (e.target.id === 'globalModal') modal.hide();
});
/* =========================================
   4. VIEW SWITCHING & SEARCH ANIMATIONS (PREMIUM)
   ========================================= */

// 1. Grid/List View Switcher
function switchView(viewClass, btn) {
    const grid = document.getElementById('productsContainer');
    if (!grid) return;

    // A. Start Exit Animation
    grid.classList.add('fade-out');

    // B. Wait for exit (300ms), THEN change layout
    setTimeout(() => {
        // Remove old classes
        grid.classList.remove('view-grid-3', 'view-grid-4', 'view-list');

        // Add new class
        grid.classList.add(viewClass);

        // Update Buttons
        document.querySelectorAll('.view-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');

        // C. Start Entry Animation
        grid.classList.remove('fade-out');

        // Re-trigger card animations by forcing a reflow (optional, but ensures smoothness)
        const cards = grid.querySelectorAll('.product-card');
        cards.forEach((card, index) => {
            card.style.animation = 'none';
            card.offsetHeight; /* Trigger reflow */
            card.style.animation = `premiumFlowIn 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94) forwards ${index * 0.05}s`;
        });
    }, 300);
}

// 2. Search Logic
document.addEventListener('DOMContentLoaded', () => {
    // Define the IDs of your search inputs so the script knows what to listen to
    const inputs = ['searchInput', 'categoryFilter', 'minPrice', 'maxPrice', 'sortFilter'];

    // --- UPDATED FETCH & RENDER LOGIC (Debug Friendly) ---
    const fetchProducts = async () => {
        const productsContainer = document.getElementById('productsContainer');
        if (!productsContainer) return; // Safety check

        // 1. Prepare Parameters
        const params = new URLSearchParams();
        inputs.forEach(id => {
            const el = document.getElementById(id);
            if(el && el.value) params.append(el.name || el.id, el.value);
        });

        const urlParams = new URLSearchParams(window.location.search);
        if(!document.getElementById('categoryFilter').value && urlParams.has('category_id')) {
            params.set('category', urlParams.get('category_id'));
        }

        // 2. Start Animation (Fade Out)
        productsContainer.classList.add('fade-out');

        // Debug: Let console know we started
        console.log("Fetching products with params:", params.toString());

        await new Promise(r => setTimeout(r, 250));

        try {
            // 3. Network Request
            const res = await fetch(`api/search.php?${params.toString()}`);

            // CHECK 1: Did Server Respond with 200 OK?
            if (!res.ok) {
                throw new Error(`Server Error: ${res.status} ${res.statusText}`);
            }

            const text = await res.text();

            // CHECK 2: Is the response valid JSON?
            let products;
            try {
                products = JSON.parse(text);
            } catch (err) {
                console.error("JSON Parse Error. Server sent:", text);
                throw new Error("Invalid data received from server.");
            }

            productsContainer.innerHTML = '';

            // CHECK 3: Do we have products?
            if(!products || products.length === 0) {
                console.warn("Search returned 0 results.");
                productsContainer.innerHTML = `<div style="grid-column: 1/-1; text-align: center; padding: 40px; color: #64748b;"><h3>No products found</h3></div>`;
            } else {
                console.log(`Rendered ${products.length} products.`);

                // 4. Generate HTML
                productsContainer.innerHTML = products.map((p, index) => {
                    // --- LOGIC START ---
                    const stock = parseInt(p.stock_quantity || 0);
                    const inCart = parseInt(p.user_quantity || 0);
                    const canBuy = stock - inCart;
                    const createdDate = new Date(p.created_at);
                    const now = new Date();
                    const diffTime = Math.abs(now - createdDate);
                    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

                    const isOutOfStock = (stock <= 0);
                    const isMaxedOut = (stock > 0 && canBuy <= 0);
                    const isLowStock = (stock > 0 && stock <= 5);
                    const isNew = (diffDays <= 7);

                    // Badges
                    let badgeHTML = '';
                    if (isOutOfStock) {
                        badgeHTML = '<span class="prod-badge badge-out">Sold Out</span>';
                    } else if (isMaxedOut) {
                        badgeHTML = `<span class="prod-badge badge-max" id="badge-incart-${p.product_id}" style="opacity:1; transform:translateY(0);">In Cart</span>`;
                    } else if (isLowStock) {
                        badgeHTML = `<span class="prod-badge badge-low" id="badge-low-${p.product_id}">Only ${stock} Left</span>`;
                    } else if (isNew) {
                        // NEW BADGE (Visible) + Hidden In-Cart Badge (So animation still works)
                        badgeHTML = `
                                    <span class="prod-badge badge-new" style="z-index:2;">NEW</span>
                                    <span class="prod-badge badge-max" id="badge-incart-${p.product_id}" style="opacity:0; transform:translateY(-5px); z-index:1;">In Cart</span>
                                    `;
                    } else {
                        // Hidden placeholder for JS animation
                        badgeHTML = `<span class="prod-badge badge-max" id="badge-incart-${p.product_id}" style="opacity:0; transform:translateY(-5px);">In Cart</span>`;
                    }

                    // Button Logic
                    let btnHTML = '';
                    if (isOutOfStock) {
                        btnHTML = `<button class="add-btn-mini disabled" disabled><i class="fas fa-ban"></i></button>`;
                    } else if (isMaxedOut) {
                        btnHTML = `<button class="add-btn-mini btn-maxed" disabled><i class="fas fa-check"></i></button>`;
                    } else {
                        btnHTML = `<button class="add-btn-mini" 
                                id="btn-add-${p.product_id}"
                                data-stock="${stock}"
                                data-incart="${inCart}"
                                onclick="event.preventDefault(); addToCart(${p.product_id})">
                                <i class="fas fa-plus"></i>
                           </button>`;
                    }
                    // --- LOGIC END ---

                    // Note: Added 'opacity: 1' to ensure visibility if animation fails
                    return `
                <div class="product-card" style="animation-delay: ${index * 0.1}s;"> 
                    <a href="product.php?id=${p.product_id}" class="full-card-link"></a>
                    <div class="product-img-wrap">
                        <img src="${p.image_url}" class="product-img" loading="lazy" alt="${p.name}">
                        ${badgeHTML}
                    </div>
                    <div class="product-info">
                        <div class="product-cat">${p.category_name || 'General'}</div>
                        <h3 class="product-title">${p.name}</h3>
                        <div class="product-bottom">
                            <span class="product-price">$${parseFloat(p.price).toFixed(2)}</span>
                            ${btnHTML}
                        </div>
                    </div>
                </div>`;
                }).join('');
            }
        } catch(e) {
            // 5. Error Handling UI
            console.error("Fetch Logic Failed:", e);
            productsContainer.innerHTML = `<div style="grid-column: 1/-1; text-align: center; padding: 40px; color: #ef4444;">
            <h3>Something went wrong</h3>
            <p style="font-size:0.9rem;">${e.message}</p>
        </div>`;
        } finally {
            // 6. Always Remove Fade
            productsContainer.classList.remove('fade-out');
        }
    };

    // 1. Activate Event Listeners with DEBOUNCE (Fixes the Twitch)
    let debounceTimer; // Stores the timer ID

    if (typeof inputs !== 'undefined') {
        inputs.forEach(id => {
            const element = document.getElementById(id);
            if (element) {
                // Determine the best event type: 'change' for dropdowns, 'input' for typing
                // Note: We check if it's a SELECT or a hidden input (often used in custom dropdowns)
                const isDropdown = element.tagName === 'SELECT' || element.type === 'hidden';
                const eventType = isDropdown ? 'change' : 'input';

                element.addEventListener(eventType, () => {
                    // STOP the previous timer if it's still running
                    clearTimeout(debounceTimer);

                    // START a new timer. Only run fetchProducts if
                    // no new events happen for 300 milliseconds.
                    debounceTimer = setTimeout(() => {
                        fetchProducts();
                    }, 300);
                });
            }
        });
    }

    // 2. Run immediately on page load (No delay needed here)
    fetchProducts();

    // --- DROPDOWN LOGIC (UNCHANGED) ---
    document.querySelectorAll('.custom-select-wrapper').forEach(wrapper => {
        const trigger = wrapper.querySelector('.custom-select-trigger');
        const options = wrapper.querySelectorAll('.custom-option');
        const hiddenInput = wrapper.querySelector('input[type="hidden"]');

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const isOpen = wrapper.classList.contains('open');
            document.querySelectorAll('.custom-select-wrapper').forEach(w => w.classList.remove('open'));
            if (!isOpen) wrapper.classList.add('open');
        });

        options.forEach(option => {
            option.addEventListener('click', (e) => {
                e.stopPropagation();
                trigger.textContent = option.textContent;
                hiddenInput.value = option.getAttribute('data-value');

                wrapper.querySelectorAll('.custom-option').forEach(o => o.classList.remove('selected'));
                option.classList.add('selected');

                wrapper.classList.remove('open');
                hiddenInput.dispatchEvent(new Event('change'));
            });
        });
    });

    document.addEventListener('click', () => document.querySelectorAll('.custom-select-wrapper').forEach(w => w.classList.remove('open')));
});

/* =========================================
   3. CART & ACTION FUNCTIONS
   ========================================= */

// --- 1. GLOBAL STATE FOR ANIMATION ---
let activeCartState = {
    btnId: null,
    isMaxed: false,
    originalIcon: 'fas fa-plus'
};

// --- 2. CLEANUP FUNCTION (Runs when Modal Closes) ---
function finalizeCartButton() {
    if (!activeCartState.btnId) return;

    const btn = document.getElementById(activeCartState.btnId);
    if (!btn) return;

    const icon = btn.querySelector('i');

    if (activeCartState.isMaxed) {
        // CASE A: Stock Finished -> Turn Green & Keep Disabled
        btn.classList.remove('processing');
        btn.classList.add('btn-maxed-anim');

        setTimeout(() => {
            btn.classList.remove('btn-maxed-anim');
            btn.classList.add('btn-maxed'); // Permanent Green
            icon.className = 'fas fa-check';
        }, 300);
        // Note: We keep btn.disabled = true;

    } else {
        // CASE B: Stock Available -> Reset to Plus & Unlock
        icon.className = activeCartState.originalIcon;
        btn.classList.remove('processing');
        btn.classList.remove('btn-maxed');
        btn.disabled = false; // Unlock!
    }

    // Reset global state
    activeCartState = { btnId: null, isMaxed: false, originalIcon: 'fas fa-plus' };
}

// --- 3. ADD TO CART (Robust Fix) ---
async function addToCart(productId) {
    const btn = document.getElementById('btn-add-' + productId);
    if (!btn) { fallbackAddToCart(productId); return; }

    const icon = btn.querySelector('i');

    // 1. SECURITY LOCK
    if (btn.classList.contains('processing')) return;
    btn.classList.add('processing');
    btn.disabled = true;

    // Save original state for error handling
    const originalIconClass = icon ? icon.className : 'fas fa-plus';
    if(icon) icon.className = 'fas fa-spinner fa-spin';

    // Get Data
    let stock = parseInt(btn.getAttribute('data-stock') || 999);
    let inCart = parseInt(btn.getAttribute('data-incart') || 0);
    const isMiniBtn = btn.classList.contains('add-btn-mini'); // Check if it's the small circle button

    const fd = new FormData();
    fd.append('action', 'add');
    fd.append('product_id', productId);
    fd.append('quantity', 1);

    try {
        const res = await fetch('api/cart_actions.php', { method: 'POST', body: fd });
        const data = await res.json();

        if (data.success) {
            inCart++;
            btn.setAttribute('data-incart', inCart);

            // 2. CHECK IF MAXED OUT
            const isNowMaxed = (inCart >= stock);

            if (isNowMaxed) {
                // --- FIX A: PERMANENT BUTTON UPDATE ---
                btn.className = isMiniBtn ? 'add-btn-mini btn-maxed' : 'btn-add-cart btn-maxed';
                btn.disabled = true;
                // If it's a mini button, just show Check icon. If full button, show Text.
                btn.innerHTML = isMiniBtn ? '<i class="fas fa-check"></i>' : '<i class="fas fa-check"></i> Max Quantity Reached';

                // --- FIX B: BADGE TRANSFORMATION LOGIC ---
                const stockBadge = document.getElementById('badge-stock-' + productId);
                const lowBadge = document.getElementById('badge-low-' + productId);
                let incartBadge = document.getElementById('badge-incart-' + productId);

                // If "In Cart" badge is missing (common in search results),
                // TRANSFORM the existing "Low" badge into it.
                if (!incartBadge && lowBadge) {
                    lowBadge.id = 'badge-incart-' + productId;   // Take over ID
                    lowBadge.className = 'prod-badge badge-max'; // Change Color
                    lowBadge.innerText = 'In Cart';              // Change Text
                    incartBadge = lowBadge;                      // Re-assign for animation
                } else {
                    // Standard: Hide the old badges
                    if (stockBadge) { stockBadge.style.opacity = '0'; stockBadge.style.transform = 'translateY(10px)'; }
                    if (lowBadge) { lowBadge.style.opacity = '0'; lowBadge.style.transform = 'translateY(10px)'; }
                }

                // Show the "In Cart" badge
                if (incartBadge) {
                    incartBadge.style.opacity = '1';
                    incartBadge.style.transform = 'translateY(0)';
                }

            } else {
                // --- NORMAL ADD ANIMATION ---
                // Show "Added" temporarily
                btn.innerHTML = isMiniBtn ? '<i class="fas fa-check"></i>' : '<i class="fas fa-check"></i> Added';

                // Revert after 1.5 seconds if not maxed
                setTimeout(() => {
                    if (parseInt(btn.getAttribute('data-incart')) < stock) {
                        btn.innerHTML = isMiniBtn ? '<i class="fas fa-plus"></i>' : '<i class="fas fa-shopping-bag"></i> Add to Cart';
                        btn.classList.remove('processing');
                        btn.disabled = false;
                    }
                }, 1500);
            }

            // 3. UPDATE STATE FOR MODAL
            activeCartState = {
                btnId: 'btn-add-' + productId,
                isMaxed: isNowMaxed,
                originalIcon: originalIconClass
            };

            // 4. SHOW SUCCESS
            modal.show('Added to Cart', 'Item added successfully!', 'success');
            if(typeof updateCartCount === 'function') updateCartCount(data.total_items);

        } else {
            // Error Handling
            if(data.message === 'Unauthorized') window.location.href = 'login.php';
            else {
                if(icon) icon.className = originalIconClass;
                btn.classList.remove('processing');
                btn.disabled = false;
                modal.show('Error', data.message, 'error');
            }
        }
    } catch(e) {
        console.error(e);
        if(icon) icon.className = originalIconClass;
        btn.classList.remove('processing');
        btn.disabled = false;
        modal.show('Error', 'Connection failed', 'error');
    }
}

// Fallback for when button ID is missing (optional safety)
async function fallbackAddToCart(id) {
    const fd = new FormData();
    fd.append('action', 'add');
    fd.append('product_id', id);
    fd.append('quantity', 1);
    try {
        const res = await fetch('api/cart_actions.php', { method:'POST', body:fd });
        const data = await res.json();
        if(data.success) modal.show('Success', 'Item added to cart!');
        else modal.show('Error', data.message || 'Error', 'error');
    } catch(e) { modal.show('Error', 'Connection failed', 'error'); }
}

// Remove from Cart
function removeFromCart(id) {
    modal.confirm('Remove Item?', 'Remove this item from your cart?', async () => {
        const fd = new FormData();
        fd.append('action', 'remove');
        fd.append('product_id', id);

        try {
            const res = await fetch('api/cart_actions.php', { method:'POST', body:fd });
            const data = await res.json();
            if(data.success) {
                location.reload();
            } else {
                modal.show('Error', data.message, 'error');
            }
        } catch(e) { modal.show('Error', 'Connection failed', 'error'); }
    });
}

// Update Quantity
/* --- DYNAMIC CART UPDATE (NO RELOAD) --- */

// 1. Helper to Calculate and Send New Quantity
function changeCartQty(productId, change) {
    const input = document.getElementById('qty-' + productId);
    if (!input) return;

    // Calculate new number based on current screen value
    let currentQty = parseInt(input.value);
    let newQty = currentQty + change;

    // If they click minus on 1, ask to remove
    if (newQty < 1) {
        removeFromCart(productId);
        return;
    }

    // Call API
    updateCartQuantity(productId, newQty);
}

// 2. The API Call & DOM Update
async function updateCartQuantity(productId, newQty) {
    // Optimistic UI: Update input immediately so it feels fast
    const input = document.getElementById('qty-' + productId);
    if(input) input.value = newQty;

    const fd = new FormData();
    fd.append('action', 'update_qty');
    fd.append('product_id', productId);
    fd.append('quantity', newQty);

    try {
        const res = await fetch('api/cart_actions.php', { method: 'POST', body: fd });
        const data = await res.json();

        if (data.success) {
            if (data.action === 'removed') {
                // If item was removed by server, delete row
                const row = document.getElementById('row-' + productId);
                if (row) row.remove();
            } else {
                // Update Item Total Text
                const itemTotalEl = document.getElementById('total-' + productId);
                if (itemTotalEl) itemTotalEl.innerText = data.item_total;
            }

            // Update Grand Total Text
            const grandTotalEl = document.getElementById('cart-grand-total');
            if (grandTotalEl) grandTotalEl.innerText = data.grand_total;

        } else {
            modal.show('Error', 'Could not update cart.', 'error');
            // Revert input if error
            location.reload();
        }
    } catch (e) {
        console.error(e);
        // Don't annoy user with modal for network blips, just log it or revert
    }
}

// Checkout
function checkout() {
    modal.confirm('Checkout', 'Proceed with order payment?', async () => {
        const fd = new FormData();
        fd.append('action', 'checkout');

        try {
            const res = await fetch('api/cart_actions.php', { method:'POST', body:fd });
            const data = await res.json();
            if(data.success) {
                modal.show('Order Placed', 'Thank you for your purchase!', 'success', 'index.php');
            } else {
                modal.show('Error', data.message, 'error');
            }
        } catch(e) { modal.show('Error', 'Connection failed', 'error'); }
    }, 'Pay Now', 'primary');
}

// Helpers
function confirmDelete(url) {
    modal.confirm('Delete Item?', 'Are you sure? This cannot be undone.', () => { window.location.href = url; });
}

function confirmDeleteUser(url) {
    modal.confirm('Delete User?', 'This cannot be undone.', () => { window.location.href = url; });
}

function toggleMobileFilters() {
    const filtersBody = document.getElementById('filtersBody');
    const btn = document.querySelector('.btn-toggle-filters');

    // 1. Toggle the class that activates the CSS animation
    filtersBody.classList.toggle('show');

    // 2. Change the button icon (Optional visual feedback)
    if (filtersBody.classList.contains('show')) {
        btn.style.backgroundColor = '#cbd5e1'; // Darker color when open
        btn.innerHTML = '<i class="fas fa-times"></i>'; // Close icon (X)
    } else {
        btn.style.backgroundColor = '#f1f5f9'; // Default color
        btn.innerHTML = '<i class="fas fa-sliders-h"></i>'; // Settings icon
    }
}
document.addEventListener('DOMContentLoaded', function() {
    const track = document.getElementById('msTrack');
    const prevBtn = document.getElementById('msPrevBtn');
    const nextBtn = document.getElementById('msNextBtn');
    const dots = document.querySelectorAll('.ms-dot');

    if (!track || dots.length === 0) return;

    // Function to update active dot based on scroll position
    const updateDots = () => {
        // Calculate current index based on scroll position vs width
        const slideWidth = track.clientWidth;
        const index = Math.round(track.scrollLeft / slideWidth);

        dots.forEach((dot, i) => {
            if (i === index) {
                dot.classList.add('active');
            } else {
                dot.classList.remove('active');
            }
        });
    };

    // Listen for scroll events (works for touch swipe and arrow clicks)
    track.addEventListener('scroll', updateDots, { passive: true });

    // Desktop Arrow Click Events
    if (nextBtn && prevBtn) {
        nextBtn.addEventListener('click', () => {
            track.scrollBy({ left: track.clientWidth, behavior: 'smooth' });
        });

        prevBtn.addEventListener('click', () => {
            track.scrollBy({ left: -track.clientWidth, behavior: 'smooth' });
        });
    }

    // Dot Click Events
    dots.forEach(dot => {
        dot.addEventListener('click', (e) => {
            const index = parseInt(e.target.dataset.index);
            track.scrollTo({
                left: track.clientWidth * index,
                behavior: 'smooth'
            });
        });
    });
});

function toggleNewEditProfile() {
    const wrapper = document.getElementById('phEditWrapper');
    const btn = document.getElementById('phEditBtn');

    // 1. Toggle Animation Class
    wrapper.classList.toggle('open');

    // 2. Change Button Text & Style
    if (wrapper.classList.contains('open')) {
        btn.innerText = "Close Form";
        btn.classList.add('ph-btn-cancel-mode'); // Turns button grey
    } else {
        btn.innerText = "Edit Profile";
        btn.classList.remove('ph-btn-cancel-mode'); // Returns to blue
    }
}

document.addEventListener("DOMContentLoaded", function() {
    const form = document.querySelector('.ph-edit-form');

    if (form) {
        form.addEventListener('submit', function(e) {
            // 1. Get Elements
            const pass1 = document.getElementById('newPass');
            const pass2 = document.getElementById('confirmPass');
            const err1 = document.getElementById('error-pass1');
            const err2 = document.getElementById('error-pass2');

            // 2. Get Values
            const val1 = pass1.value.trim();
            const val2 = pass2.value.trim();

            // 3. Helper: Reset Styles Function
            const resetUI = () => {
                [pass1, pass2].forEach(el => el.classList.remove('shake'));
                [err1, err2].forEach(el => {
                    el.classList.remove('show');
                    el.innerText = '';
                });
            };

            // 4. Helper: Trigger Error Function
            const showError = (input, errorEl, msg) => {
                input.classList.add('shake');
                input.focus();
                errorEl.innerText = msg;
                errorEl.classList.add('show');

                // Remove shake class after animation so it can trigger again
                setTimeout(() => input.classList.remove('shake'), 400);
            };

            // --- VALIDATION LOGIC START ---

            // SCENARIO A: Both Empty -> Do nothing, allow submit (updates name/email)
            if (val1 === "" && val2 === "") {
                resetUI();
                return; // Allow form to submit
            }

            // Reset UI before checking errors
            resetUI();
            let hasError = false;

            // SCENARIO B: First Empty, Second Filled
            if (val1 === "" && val2 !== "") {
                e.preventDefault();
                showError(pass1, err1, "Please enter a new password first.");
                hasError = true;
            }

            // SCENARIO C: First Filled, Second Empty
            else if (val1 !== "" && val2 === "") {
                e.preventDefault();
                showError(pass2, err2, "Please confirm your new password.");
                hasError = true;
            }

            // SCENARIO D: Mismatch (Both filled but different)
            else if (val1 !== val2) {
                e.preventDefault();
                // Shake Both
                showError(pass1, err1, "Passwords do not match.");
                showError(pass2, err2, "Passwords do not match.");
                hasError = true;
            }
        });

        // 5. Clear errors when user types
        ['newPass', 'confirmPass'].forEach(id => {
            document.getElementById(id).addEventListener('input', function() {
                // Remove shake and hide text immediately when typing starts
                this.classList.remove('shake');
                const errId = id === 'newPass' ? 'error-pass1' : 'error-pass2';
                document.getElementById(errId).classList.remove('show');
            });
        });
    }
});

document.addEventListener('DOMContentLoaded', () => {
    validateCartStock();
});

async function validateCartStock() {
    // 1. Collect all product IDs currently in the DOM
    const rows = document.querySelectorAll('.cart-row-card');
    const productIds = Array.from(rows).map(row => row.getAttribute('data-id'));

    if (productIds.length === 0) return;

    try {
        // 2. Ask Server for REAL-TIME stock
        const fd = new FormData();
        fd.append('ids', JSON.stringify(productIds));

        // You need to create this simple PHP file (Code below in section 4)
        const response = await fetch('api/get_stock_levels.php', {
            method: 'POST',
            body: fd
        });
        const stockData = await response.json();

        // 3. Loop through and compare
        rows.forEach(row => {
            const id = row.getAttribute('data-id');
            const currentQty = parseInt(row.getAttribute('data-qty')); // What user has in cart
            const realStock = parseInt(stockData[id] || 0); // What is actually in DB

            // SCENARIO A: Item is SOLD OUT (Real Stock is 0)
            if (realStock <= 0) {
                handleSoldOut(id);
            }
            // SCENARIO B: User has more than available (e.g. User has 5, Stock is now 2)
            else if (currentQty > realStock) {
                handleQtyAdjustment(id, currentQty, realStock);
            }
        });

    } catch (err) {
        console.error("Stock check failed", err);
    }
}

function handleSoldOut(id) {
    const row = document.getElementById('row-' + id);
    const overlay = document.getElementById('overlay-' + id);

    if(row && overlay) {
        // 1. Show the glassmorphism overlay
        overlay.classList.add('active');

        // 2. Disable Checkout Button (Global function assumed)
        disableCheckout(true);
    }
}

function handleQtyAdjustment(id, oldQty, newStock) {
    const row = document.getElementById('row-' + id);
    const alertBox = document.getElementById('alert-' + id);
    const msgText = alertBox.querySelector('.msg-text');
    const input = document.getElementById('qty-' + id);

    if(row && alertBox) {
        // 1. Update the Input to the MAX available
        input.value = newStock;

        // 2. Trigger the row shake animation
        row.classList.add('row-shake');

        // 3. Show the message
        msgText.innerText = `Adjusted! Only ${newStock} left (Someone bought the rest).`;
        alertBox.classList.add('show');

        // 4. Update the actual cart in database to reflect the new lower number
        // We silently call your existing update function to sync DB
        // Assuming updateQty(id, change, max_stock) logic exists
        const difference = newStock - oldQty; // will be negative
        // Note: You might need to adjust this call depending on how your updateQty works
        // Ideally, create a specific function setQty(id, exactNumber)
        updateQty(id, difference, newStock);
    }
}

// Simple helper to disable main checkout button
function disableCheckout(disable) {
    const btn = document.querySelector('.btn-checkout-main'); // Change class to your checkout button
    if(btn) {
        if(disable) {
            btn.disabled = true;
            btn.innerHTML = "Review Items";
            btn.style.opacity = "0.7";
            btn.style.cursor = "not-allowed";
        }
    }
}