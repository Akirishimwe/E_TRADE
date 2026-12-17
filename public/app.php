<?php
declare(strict_types=1);
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#102b3f">
  <title>E-TRADE | Shop management</title>
  <style>
    :root{--ink:#132c3b;--muted:#667987;--line:#e2e9ed;--paper:#f3f7f8;--white:#fff;--navy:#102b3f;--teal:#087f78;--teal-soft:#e6f5f2;--gold:#f2b850;--red:#b33c3c;--shadow:0 12px 32px #19364b0c}
    *{box-sizing:border-box}body{margin:0;background:var(--paper);color:var(--ink);font:15px/1.5 Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}button,input,select,textarea{font:inherit}button{cursor:pointer}a{color:var(--teal);text-decoration:none}
    .hidden{display:none!important}.auth-wrap{min-height:100vh;display:grid;place-items:center;padding:28px;background:radial-gradient(circle at 15% 15%,#d9eee9 0,transparent 34%),radial-gradient(circle at 90% 80%,#dce8f0 0,transparent 32%),var(--paper)}
    .auth-card{width:min(100%,460px);padding:34px;background:var(--white);border:1px solid var(--line);border-radius:22px;box-shadow:0 24px 70px #17374b18}.brand-mark{display:flex;align-items:center;gap:12px;margin-bottom:28px}.brand-icon{display:grid;place-items:center;width:46px;height:46px;border-radius:14px;background:var(--teal);color:#fff;font-weight:800;font-size:20px}.brand-name{font-weight:800;letter-spacing:.08em}.brand-sub{color:var(--muted);font-size:12px}.auth-card h1{font-size:25px;margin:0 0 6px}.auth-card>p{color:var(--muted);margin:0 0 24px}.auth-tabs{display:flex;gap:6px;padding:5px;background:var(--paper);border-radius:12px;margin:22px 0}.auth-tabs button{width:50%;border:0;background:transparent;color:var(--muted);padding:10px;border-radius:9px;font-weight:700}.auth-tabs button.active{background:#fff;color:var(--ink);box-shadow:0 2px 8px #122b3c14}
    .field{display:grid;gap:6px;margin-bottom:14px}.field label{font-size:13px;font-weight:700;color:#405867}.field input,.field select,.field textarea{width:100%;border:1px solid #d7e0e5;border-radius:10px;padding:11px 12px;background:#fff;color:var(--ink);outline:none}.field input:focus,.field select:focus,.field textarea:focus{border-color:var(--teal);box-shadow:0 0 0 3px #087f781b}.btn{border:0;border-radius:10px;padding:11px 15px;font-weight:750;transition:.15s}.btn:hover{filter:brightness(.96);transform:translateY(-1px)}.btn-primary{background:var(--teal);color:#fff}.btn-dark{background:var(--navy);color:#fff}.btn-light{background:#eef3f5;color:#274353}.btn-danger{background:#fff0ee;color:var(--red)}.btn-small{padding:7px 10px;font-size:12px}.full{width:100%}.hint{font-size:12px;color:var(--muted);margin-top:12px}.message{min-height:22px;color:var(--red);font-size:13px;margin:8px 0}
    .shell{min-height:100vh}.topbar{height:74px;background:var(--navy);color:#fff;display:flex;align-items:center;justify-content:space-between;padding:0 clamp(18px,4vw,56px);gap:18px}.topbar .brand-mark{margin:0}.topbar .brand-icon{background:#1b9b8f;color:white;width:40px;height:40px}.topbar .brand-sub{color:#b9cbd5}.top-actions{display:flex;align-items:center;gap:12px}.user-label{font-size:13px;color:#d5e1e7}.top-actions .btn{background:#ffffff18;color:white;border:1px solid #ffffff2a;padding:8px 12px}
    .layout{width:min(1440px,100%);margin:0 auto;padding:30px clamp(16px,4vw,56px) 56px}.welcome{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;margin-bottom:22px}.eyebrow{font-size:11px;text-transform:uppercase;letter-spacing:.14em;font-weight:800;color:var(--teal)}h1,h2,h3,p{margin-top:0}.welcome h1{font-size:clamp(25px,3vw,34px);line-height:1.15;margin:5px 0}.welcome p{color:var(--muted);margin:0}.today{font-size:13px;color:var(--muted);white-space:nowrap}
    .nav{display:flex;gap:6px;overflow:auto;border-bottom:1px solid var(--line);margin-bottom:24px}.nav button{white-space:nowrap;border:0;border-bottom:2px solid transparent;background:transparent;padding:12px 15px;color:var(--muted);font-weight:700}.nav button.active{color:var(--teal);border-bottom-color:var(--teal)}
    .stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:20px}.stat,.card{background:var(--white);border:1px solid var(--line);border-radius:16px;box-shadow:var(--shadow)}.stat{padding:18px}.stat-label{font-size:12px;color:var(--muted);font-weight:700}.stat-value{font-size:24px;font-weight:800;letter-spacing:-.03em;margin-top:8px}.stat-note{font-size:11px;color:var(--muted);margin-top:4px}.card{padding:20px;margin-bottom:18px}.card-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px}.card h2{font-size:17px;margin:0}.card h3{font-size:14px;margin:0}.subtle{font-size:12px;color:var(--muted)}.grid2{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(300px,.9fr);gap:18px}.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 12px}.span2{grid-column:1/-1}.table-wrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:560px}th{text-align:left;text-transform:uppercase;letter-spacing:.08em;font-size:10px;color:#7a8d99;padding:10px 9px;border-bottom:1px solid var(--line)}td{padding:12px 9px;border-bottom:1px solid #edf1f3;font-size:13px;vertical-align:middle}tr:last-child td{border-bottom:0}.row-actions{display:flex;gap:6px}.pill{display:inline-flex;align-items:center;border-radius:999px;background:var(--teal-soft);color:#086c66;padding:4px 9px;font-size:11px;font-weight:750}.pill.warn{background:#fff5dc;color:#886116}.pill.red{background:#ffefed;color:#a33b35}.empty{padding:28px 12px;text-align:center;color:var(--muted);font-size:13px}.sale-line{display:grid;grid-template-columns:minmax(0,1fr) 90px 36px;gap:8px;align-items:center;margin-bottom:9px}.sale-line select,.sale-line input{min-width:0;border:1px solid #d7e0e5;border-radius:9px;padding:9px;background:white;color:var(--ink)}.icon-button{border:0;background:#eef3f5;border-radius:9px;height:36px;color:#486070;font-size:18px}.line-actions{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-top:8px}.toast{position:fixed;right:22px;bottom:22px;z-index:10;max-width:min(420px,calc(100vw - 44px));padding:13px 17px;border-radius:12px;background:var(--navy);color:white;box-shadow:0 12px 32px #102b3f33;font-size:13px}.toast.error{background:#a83838}.section-title{margin:0 0 14px;font-size:20px}.low-list{display:grid;gap:10px}.low-item{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #edf1f3}.low-item:last-child{border:0}.amount-negative{color:#ad4942}.amount-positive{color:#087f78}.tag{font-size:11px;color:var(--muted)}
    @media(max-width:900px){.stats{grid-template-columns:repeat(2,1fr)}.grid2{grid-template-columns:1fr}}@media(max-width:560px){.topbar{height:66px;padding:0 14px}.layout{padding:22px 14px 40px}.welcome{display:block}.today{margin-top:8px}.stats{gap:9px}.stat{padding:14px}.stat-value{font-size:20px}.card{padding:15px}.form-grid{grid-template-columns:1fr}.span2{grid-column:auto}.user-label{display:none}.auth-card{padding:25px 20px}.nav button{padding:11px 12px}}
  </style>
</head>
<body>
  <section id="authView" class="auth-wrap">
    <div class="auth-card">
      <div class="brand-mark"><div class="brand-icon">E</div><div><div class="brand-name">E-TRADE</div><div class="brand-sub">Business sales &amp; inventory</div></div></div>
      <h1 id="authTitle">Welcome back</h1><p id="authSubtitle">Sign in to manage your shop.</p>
      <div class="auth-tabs"><button id="loginTab" class="active" type="button">Sign in</button><button id="registerTab" type="button">Create account</button></div>
      <form id="authForm">
        <div id="nameField" class="field hidden"><label for="ownerName">Your name</label><input id="ownerName" autocomplete="name" maxlength="120"></div>
        <div class="field"><label for="authEmail">Email address</label><input id="authEmail" type="email" autocomplete="username" required maxlength="190"></div>
        <div class="field"><label for="authPassword">Password</label><input id="authPassword" type="password" autocomplete="current-password" required minlength="10" maxlength="200"></div>
        <div id="authMessage" class="message" role="status"></div>
        <button id="authSubmit" class="btn btn-primary full" type="submit">Sign in</button>
      </form>
      <div class="hint">Your shop information is private to your account.</div>
    </div>
  </section>

  <div id="appView" class="shell hidden">
    <header class="topbar">
      <div class="brand-mark"><div class="brand-icon">E</div><div><div class="brand-name">E-TRADE</div><div class="brand-sub">Shop management</div></div></div>
      <div class="top-actions"><span id="userLabel" class="user-label"></span><a class="btn" href="/docs" target="_blank" rel="noopener">API docs</a><button id="logoutButton" class="btn" type="button">Sign out</button></div>
    </header>
    <main class="layout">
      <div class="welcome"><div><div class="eyebrow">Your business at a glance</div><h1 id="greeting">Shop dashboard</h1><p>Manage products, record sales, and keep an eye on performance.</p></div><div class="today" id="todayLabel"></div></div>
      <nav class="nav" aria-label="Main navigation">
        <button class="active" data-page="dashboard">Overview</button><button data-page="products">Products</button><button data-page="categories">Categories</button><button data-page="sales">Sales</button><button data-page="expenses">Expenses</button><button data-page="inventory">Inventory</button><button data-page="reports">Reports</button>
      </nav>

      <section id="page-dashboard" class="page">
        <div class="stats">
          <div class="stat"><div class="stat-label">Revenue this month</div><div class="stat-value" id="statRevenue">—</div><div class="stat-note">Recorded sales</div></div>
          <div class="stat"><div class="stat-label">Gross profit</div><div class="stat-value" id="statGross">—</div><div class="stat-note">Sales less product cost</div></div>
          <div class="stat"><div class="stat-label">Expenses</div><div class="stat-value" id="statExpenses">—</div><div class="stat-note">For this month</div></div>
          <div class="stat"><div class="stat-label">Net profit</div><div class="stat-value" id="statNet">—</div><div class="stat-note">Gross profit less expenses</div></div>
        </div>
        <div class="grid2">
          <div class="card"><div class="card-head"><div><h2>Recent sales</h2><div class="subtle">Latest activity in your shop</div></div><button class="btn btn-light btn-small" data-goto="sales">View sales</button></div><div class="table-wrap"><table><thead><tr><th>Sale</th><th>Payment</th><th>Total</th><th>Date</th></tr></thead><tbody id="recentSales"></tbody></table></div></div>
          <div class="card"><div class="card-head"><div><h2>Low stock</h2><div class="subtle">Products at or below threshold</div></div><button class="btn btn-light btn-small" data-goto="inventory">Inventory</button></div><div id="lowStockList" class="low-list"></div></div>
        </div>
      </section>

      <section id="page-products" class="page hidden">
        <h2 class="section-title">Products</h2>
        <div class="grid2">
          <div class="card"><div class="card-head"><h2>Add a product</h2><span class="subtle">Set prices and opening stock</span></div>
            <form id="productForm"><div class="form-grid">
              <div class="field span2"><label for="productName">Product name</label><input id="productName" required maxlength="160"></div>
              <div class="field"><label for="productSku">SKU (optional)</label><input id="productSku" maxlength="80"></div>
              <div class="field"><label for="productCategory">Category</label><select id="productCategory"><option value="">Uncategorized</option></select></div>
              <div class="field"><label for="productThreshold">Low stock alert at</label><input id="productThreshold" type="number" min="0" value="5" required></div>
              <div class="field"><label for="productCost">Cost price</label><input id="productCost" type="number" min="0" step="0.01" value="0.00" required></div>
              <div class="field"><label for="productPrice">Selling price</label><input id="productPrice" type="number" min="0.01" step="0.01" required></div>
              <div class="field"><label for="productQuantity">Opening quantity</label><input id="productQuantity" type="number" min="0" value="0" required></div>
              <div class="field span2"><label for="productDescription">Description</label><textarea id="productDescription" rows="2" maxlength="5000"></textarea></div>
            </div><button class="btn btn-primary" type="submit">Save product</button></form>
          </div>
          <div class="card"><div class="card-head"><h2>Product catalogue</h2><span id="productCount" class="pill">0 products</span></div><div class="form-grid"><div class="field"><label for="productSearch">Search products</label><input id="productSearch" type="search" placeholder="Name or SKU"></div><div class="field"><label for="productCategoryFilter">Filter by category</label><select id="productCategoryFilter"><option value="">All categories</option></select></div></div><div class="table-wrap"><table><thead><tr><th>Product</th><th>SKU</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr></thead><tbody id="productsTable"></tbody></table></div></div>
        </div>
      </section>

      <section id="page-categories" class="page hidden">
        <h2 class="section-title">Category management</h2>
        <div class="grid2">
          <div class="card"><div class="card-head"><h2>Add a category</h2><span class="subtle">Categories are private to your shop</span></div>
            <form id="categoryForm"><div class="field"><label for="categoryName">Category name</label><input id="categoryName" required maxlength="120" placeholder="e.g. Beverages"></div><div class="field"><label for="categoryDescription">Description (optional)</label><textarea id="categoryDescription" rows="3"></textarea></div><button class="btn btn-primary" type="submit">Save category</button></form>
          </div>
          <div class="card"><div class="card-head"><h2>Your categories</h2><span id="categoryCount" class="pill">0 categories</span></div><div class="field"><label for="categorySearch">Search categories</label><input id="categorySearch" type="search" placeholder="Type a category name"></div><div class="table-wrap"><table><thead><tr><th>Category</th><th>Products</th><th>Created</th><th>Actions</th></tr></thead><tbody id="categoriesTable"></tbody></table></div></div>
        </div>
      </section>

      <section id="page-sales" class="page hidden">
        <h2 class="section-title">Sales</h2>
        <div class="grid2">
          <div class="card"><div class="card-head"><h2>Record a sale</h2><span class="subtle">Stock updates when saved</span></div>
            <form id="saleForm"><div class="field"><label for="paymentMethod">Payment method</label><select id="paymentMethod"><option value="cash">Cash</option><option value="mobile_money">Mobile Money</option></select></div>
              <div class="field"><label>Items</label><div id="saleLines"></div><div class="line-actions"><button id="addSaleLine" class="btn btn-light btn-small" type="button">+ Add item</button><span class="subtle">Prices use the saved product price.</span></div></div>
              <button class="btn btn-primary" type="submit">Complete sale</button></form>
          </div>
          <div class="card"><div class="card-head"><h2>Sales history</h2><span class="subtle">Most recent first</span></div><div class="table-wrap"><table><thead><tr><th>Sale</th><th>Payment</th><th>Total</th><th>Gross profit</th><th>Date</th></tr></thead><tbody id="salesTable"></tbody></table></div></div>
        </div>
      </section>

      <section id="page-expenses" class="page hidden">
        <h2 class="section-title">Expenses</h2>
        <div class="grid2">
          <div class="card"><div class="card-head"><h2>Record an expense</h2><span class="subtle">Shop running costs</span></div>
            <form id="expenseForm"><div class="field"><label for="expenseDescription">Description</label><input id="expenseDescription" required maxlength="240"></div><div class="form-grid"><div class="field"><label for="expenseCategory">Category</label><input id="expenseCategory" required maxlength="100" placeholder="e.g. Transport"></div><div class="field"><label for="expenseAmount">Amount</label><input id="expenseAmount" type="number" min="0.01" step="0.01" required></div></div><div class="field"><label for="expenseDate">Date</label><input id="expenseDate" type="date" required></div><button class="btn btn-primary" type="submit">Save expense</button></form>
          </div>
          <div class="card"><div class="card-head"><h2>Expense history</h2><span class="subtle">Edit or remove an entry</span></div><div class="table-wrap"><table><thead><tr><th>Description</th><th>Category</th><th>Amount</th><th>Date</th><th>Actions</th></tr></thead><tbody id="expensesTable"></tbody></table></div></div>
        </div>
      </section>

      <section id="page-inventory" class="page hidden">
        <h2 class="section-title">Inventory</h2>
        <div class="grid2">
          <div class="card"><div class="card-head"><h2>Adjust stock</h2><span class="subtle">Every adjustment is recorded</span></div>
            <form id="stockForm"><div class="field"><label for="stockProduct">Product</label><select id="stockProduct" required></select></div><div class="form-grid"><div class="field"><label for="stockDelta">Quantity change</label><input id="stockDelta" type="number" step="1" required placeholder="e.g. 10 or -2"></div><div class="field"><label for="stockReason">Reason</label><input id="stockReason" required maxlength="240" placeholder="Restock, correction…"></div></div><button class="btn btn-primary" type="submit">Apply adjustment</button></form>
          </div>
          <div class="card"><div class="card-head"><h2>Stock movement history</h2><span class="subtle">Sales and manual adjustments</span></div><div class="table-wrap"><table><thead><tr><th>Product</th><th>Change</th><th>Reason</th><th>Date</th></tr></thead><tbody id="movementsTable"></tbody></table></div></div>
        </div>
      </section>

      <section id="page-reports" class="page hidden">
        <h2 class="section-title">Business report</h2>
        <div class="card"><div class="card-head"><div><h2>Choose a period</h2><div class="subtle">Dates are inclusive</div></div></div><form id="reportForm" class="form-grid"><div class="field"><label for="reportFrom">From</label><input id="reportFrom" type="date" required></div><div class="field"><label for="reportTo">To</label><input id="reportTo" type="date" required></div><div class="field span2"><button class="btn btn-primary" type="submit">Update report</button></div></form></div>
        <div class="stats"><div class="stat"><div class="stat-label">Revenue</div><div class="stat-value" id="reportRevenue">—</div><div class="stat-note" id="reportSalesCount">0 sales</div></div><div class="stat"><div class="stat-label">Gross profit</div><div class="stat-value" id="reportGross">—</div><div class="stat-note">Before shop expenses</div></div><div class="stat"><div class="stat-label">Expenses</div><div class="stat-value" id="reportExpenses">—</div><div class="stat-note">For the selected period</div></div><div class="stat"><div class="stat-label">Net profit</div><div class="stat-value" id="reportNet">—</div><div class="stat-note">Gross profit less expenses</div></div></div>
        <div class="grid2"><div class="card"><div class="card-head"><h2>Payment methods</h2></div><div id="paymentBreakdown" class="low-list"></div></div><div class="card"><div class="card-head"><h2>Current stock</h2></div><div id="inventorySummary" class="low-list"></div></div></div>
      </section>
      <div id="toast" class="toast hidden" role="status"></div>
    </main>
  </div>
  <script>
  (() => {
    const $ = (id) => document.getElementById(id);
    const savedToken = localStorage.getItem('etrade_token') || sessionStorage.getItem('etrade_token') || '';
    if (savedToken) localStorage.setItem('etrade_token', savedToken);
    const state = {token: savedToken, user: null, products: [], filteredProducts: [], categories: [], sales: [], expenses: [], movements: [], report: null, dashboardReport: null, authMode: 'login'};
    let toastTimer;
    let productFilterTimer;
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const money = (v) => Number(v || 0).toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2});
    const dateTime = (v) => v ? new Date(String(v).replace(' ', 'T')).toLocaleString() : '—';
    const dateOnly = (v) => v ? String(v).slice(0,10) : '—';
    function toast(message, error=false) { const box=$('toast'); box.textContent=message; box.classList.toggle('error',error); box.classList.remove('hidden'); clearTimeout(toastTimer); toastTimer=setTimeout(()=>box.classList.add('hidden'),3600); }
    async function api(path, options={}) {
      const headers = {...(options.headers || {})};
      if (state.token) headers.Authorization = `Bearer ${state.token}`;
      if (options.body !== undefined) headers['Content-Type'] = 'application/json';
      const response = await fetch(path, {...options, headers, body: options.body === undefined ? undefined : JSON.stringify(options.body)});
      if (response.status === 204) return null;
      const data = await response.json().catch(()=>({}));
      if (!response.ok) throw new Error(data?.error?.message || `Request failed (${response.status})`);
      return data;
    }
    function showAuth(message='') { $('appView').classList.add('hidden'); $('authView').classList.remove('hidden'); $('authMessage').textContent=message; }
    function showApp() { $('authView').classList.add('hidden'); $('appView').classList.remove('hidden'); $('userLabel').textContent=state.user?.email || ''; $('greeting').textContent=`Hello, ${state.user?.name || 'Shop owner'}`; }
    function setAuthMode(mode) { state.authMode=mode; const register=mode==='register'; $('loginTab').classList.toggle('active',!register); $('registerTab').classList.toggle('active',register); $('nameField').classList.toggle('hidden',!register); $('ownerName').required=register; $('authTitle').textContent=register?'Create your shop account':'Welcome back'; $('authSubtitle').textContent=register?'Set up your owner account to get started.':'Sign in to manage your shop.'; $('authSubmit').textContent=register?'Create account':'Sign in'; $('authPassword').autocomplete=register?'new-password':'current-password'; $('authMessage').textContent=''; }
    async function enterApp(token) { state.token=token; localStorage.setItem('etrade_token',token); sessionStorage.setItem('etrade_token',token); try { const me=await api('/api/auth/me'); state.user=me.data; showApp(); await refreshAll(); } catch(e) { state.token=''; localStorage.removeItem('etrade_token'); sessionStorage.removeItem('etrade_token'); showAuth(e.message); } }
    function emptyRow(cols,text) { return `<tr><td colspan="${cols}" class="empty">${esc(text)}</td></tr>`; }
    async function refreshAll() {
      try {
        const [products,categories,sales,expenses,movements,report]=await Promise.all([api('/api/products'),api('/api/categories'),api('/api/sales'),api('/api/expenses'),api('/api/stock-movements'),api('/api/reports/summary')]);
        state.products=products.data||[]; state.filteredProducts=state.products; state.categories=categories.data||[]; state.sales=sales.data||[]; state.expenses=expenses.data||[]; state.movements=movements.data||[]; state.report=report.data; state.dashboardReport=report.data;
        renderAll();
      } catch(e) { toast(e.message,true); }
    }
    function renderAll() { renderStats(); renderProducts(); renderCategories(); renderSales(); renderExpenses(); renderInventory(); renderReport(); renderLowStock(); updateProductSelects(); }
    function renderStats() { const r=state.dashboardReport||{}; $('statRevenue').textContent=money(r.revenue); $('statGross').textContent=money(r.gross_profit); $('statExpenses').textContent=money(r.expenses); $('statNet').textContent=money(r.net_profit); }
    function renderProducts() {
      const shown=state.filteredProducts;
      $('productCount').textContent=`${shown.length}${shown.length!==state.products.length?` of ${state.products.length}`:''} product${shown.length===1?'':'s'}`;
      $('productsTable').innerHTML=shown.length?shown.map(p=>`<tr><td><strong>${esc(p.name)}</strong><div class="tag">${esc(p.description||'')}</div></td><td>${esc(p.sku||'—')}</td><td>${esc(p.category_name||'Uncategorized')}</td><td>${money(p.selling_price)}</td><td><span class="pill ${Number(p.quantity)<=Number(p.low_stock_threshold)?'warn':''}">${Number(p.quantity)} in stock</span></td><td><div class="row-actions"><button class="btn btn-light btn-small" data-edit-product="${Number(p.id)}">Edit</button><button class="btn btn-danger btn-small" data-delete-product="${Number(p.id)}">Deactivate</button></div></td></tr>`).join(''):emptyRow(6,'No products match this search.');
    }
    function renderCategories() {
      const search=($('categorySearch').value||'').trim().toLowerCase();
      const visible=state.categories.filter(c=>c.name.toLowerCase().includes(search));
      $('categoryCount').textContent=`${state.categories.length} categor${state.categories.length===1?'y':'ies'}`;
      $('categoriesTable').innerHTML=visible.length?visible.map(c=>`<tr><td><strong>${esc(c.name)}</strong><div class="tag">${esc(c.description||'')}</div></td><td><span class="pill ${Number(c.product_count)>0?'warn':''}">${Number(c.product_count)}</span></td><td>${esc(dateOnly(c.created_at))}</td><td><div class="row-actions"><button class="btn btn-light btn-small" data-edit-category="${Number(c.id)}">Edit</button><button class="btn btn-danger btn-small" data-delete-category="${Number(c.id)}" ${Number(c.product_count)>0?'disabled title="Remove this category from products first"':''}>Delete</button></div></td></tr>`).join(''):emptyRow(4,search?'No categories match your search.':'No categories yet. Add your first category.');
    }
    function renderSales() { $('salesTable').innerHTML=state.sales.length?state.sales.map(s=>`<tr><td><strong>#${Number(s.id)}</strong></td><td><span class="pill">${esc(s.payment_method==='mobile_money'?'Mobile Money':'Cash')}</span></td><td>${money(s.total_amount)}</td><td>${money(s.gross_profit)}</td><td>${esc(dateTime(s.sold_at))}</td></tr>`).join(''):emptyRow(5,'Sales you record will appear here.'); $('recentSales').innerHTML=state.sales.length?state.sales.slice(0,5).map(s=>`<tr><td>#${Number(s.id)}</td><td>${esc(s.payment_method==='mobile_money'?'Mobile Money':'Cash')}</td><td>${money(s.total_amount)}</td><td>${esc(dateOnly(s.sold_at))}</td></tr>`).join(''):emptyRow(4,'No sales recorded yet.'); }
    function renderExpenses() { $('expensesTable').innerHTML=state.expenses.length?state.expenses.map(e=>`<tr><td><strong>${esc(e.description)}</strong></td><td>${esc(e.category)}</td><td class="amount-negative">${money(e.amount)}</td><td>${esc(dateOnly(e.spent_at))}</td><td><div class="row-actions"><button class="btn btn-light btn-small" data-edit-expense="${Number(e.id)}">Edit</button><button class="btn btn-danger btn-small" data-delete-expense="${Number(e.id)}">Delete</button></div></td></tr>`).join(''):emptyRow(5,'No expenses recorded yet.'); }
    function renderInventory() { $('movementsTable').innerHTML=state.movements.length?state.movements.map(m=>{const p=state.products.find(x=>Number(x.id)===Number(m.product_id));return `<tr><td>${esc(p?.name||`Product #${m.product_id}`)}</td><td class="${Number(m.quantity_delta)<0?'amount-negative':'amount-positive'}">${Number(m.quantity_delta)>0?'+':''}${Number(m.quantity_delta)}</td><td>${esc(m.reason)}</td><td>${esc(dateTime(m.created_at))}</td></tr>`;}).join(''):emptyRow(4,'Stock adjustments and completed sales will appear here.'); }
    function renderLowStock() { const list=state.products.filter(p=>Number(p.quantity)<=Number(p.low_stock_threshold)); $('lowStockList').innerHTML=list.length?list.slice(0,6).map(p=>`<div class="low-item"><span><strong>${esc(p.name)}</strong><div class="tag">Alert at ${Number(p.low_stock_threshold)} units</div></span><span class="pill warn">${Number(p.quantity)} left</span></div>`).join(''):'<div class="empty">All products are above their low-stock thresholds.</div>'; }
    function renderReport() { const r=state.report||{}; $('reportRevenue').textContent=money(r.revenue); $('reportGross').textContent=money(r.gross_profit); $('reportExpenses').textContent=money(r.expenses); $('reportNet').textContent=money(r.net_profit); $('reportSalesCount').textContent=`${Number(r.sales_count||0)} sale${Number(r.sales_count)===1?'':'s'} · ${esc(r.period?.from||'')} to ${esc(r.period?.to||'')}`; const pays=r.payments||[]; $('paymentBreakdown').innerHTML=pays.length?pays.map(p=>`<div class="low-item"><span>${esc(p.payment_method==='mobile_money'?'Mobile Money':'Cash')} <span class="tag">(${Number(p.sales_count)} sales)</span></span><strong>${money(p.revenue)}</strong></div>`).join(''):'<div class="empty">No payments in this period.</div>'; const inv=r.inventory||{}; $('inventorySummary').innerHTML=`<div class="low-item"><span>Active products</span><strong>${Number(inv.active_products||0)}</strong></div><div class="low-item"><span>Units in stock</span><strong>${Number(inv.units_in_stock||0)}</strong></div><div class="low-item"><span>Low-stock products</span><strong>${Number(inv.low_stock_products||0)}</strong></div><div class="low-item"><span>Stock cost value</span><strong>${money(inv.stock_cost_value)}</strong></div>`; }
    function updateProductSelects() {
      const categoryOptions=state.categories.map(c=>`<option value="${Number(c.id)}">${esc(c.name)}</option>`).join('');
      $('productCategory').innerHTML='<option value="">Uncategorized</option>'+categoryOptions;
      const previousFilter=$('productCategoryFilter').value;
      $('productCategoryFilter').innerHTML='<option value="">All categories</option><option value="none">Uncategorized</option>'+categoryOptions;
      if(Array.from($('productCategoryFilter').options).some(o=>o.value===previousFilter))$('productCategoryFilter').value=previousFilter;
      $('stockProduct').innerHTML=state.products.length?state.products.map(p=>`<option value="${Number(p.id)}">${esc(p.name)} · ${Number(p.quantity)} in stock</option>`).join(''):'<option value="">Add an active product first</option>';
      document.querySelectorAll('.sale-product').forEach(select=>{const old=select.value; select.innerHTML=state.products.length?state.products.map(p=>`<option value="${Number(p.id)}">${esc(p.name)} · ${money(p.selling_price)} · ${Number(p.quantity)} available</option>`).join(''):'<option value="">No active products</option>'; if(state.products.some(p=>String(p.id)===old))select.value=old;});
    }
    async function loadProductFilter() {
      const params=new URLSearchParams(); const search=$('productSearch').value.trim(); const category=$('productCategoryFilter').value;
      if(search)params.set('search',search); if(category)params.set('category_id',category);
      const query=params.toString();
      try { const result=await api('/api/products'+(query?'?'+query:'')); state.filteredProducts=result.data||[]; renderProducts(); }
      catch(e) { toast(e.message,true); }
    }
    function addSaleLine() { const row=document.createElement('div'); row.className='sale-line'; row.innerHTML='<select class="sale-product" aria-label="Product"></select><input class="sale-quantity" type="number" min="1" step="1" value="1" aria-label="Quantity"><button class="icon-button remove-line" type="button" aria-label="Remove item">×</button>'; $('saleLines').appendChild(row); updateProductSelects(); }
    function navigate(page) { document.querySelectorAll('.nav button').forEach(b=>b.classList.toggle('active',b.dataset.page===page)); document.querySelectorAll('.page').forEach(p=>p.classList.toggle('hidden',p.id!==`page-${page}`)); if(page==='reports')loadReport(); }
    async function loadReport() { const from=$('reportFrom').value,to=$('reportTo').value; if(!from||!to)return; try { const r=await api(`/api/reports/summary?from=${encodeURIComponent(from)}&to=${encodeURIComponent(to)}`); state.report=r.data; renderReport(); } catch(e) { toast(e.message,true); } }
    function localDate(d=new Date()) { const offset=d.getTimezoneOffset(); return new Date(d.getTime()-offset*60000).toISOString().slice(0,10); }
    $('todayLabel').textContent=new Date().toLocaleDateString(undefined,{weekday:'long',year:'numeric',month:'long',day:'numeric'});
    $('expenseDate').value=localDate(); $('reportTo').value=localDate(); $('reportFrom').value=localDate(new Date(new Date().getFullYear(),new Date().getMonth(),1));
    $('loginTab').addEventListener('click',()=>setAuthMode('login')); $('registerTab').addEventListener('click',()=>setAuthMode('register'));
    $('authForm').addEventListener('submit',async e=>{e.preventDefault();$('authMessage').textContent='';const register=state.authMode==='register';const body={email:$('authEmail').value.trim(),password:$('authPassword').value};if(register)body.name=$('ownerName').value.trim();try{const r=await api(register?'/api/auth/register':'/api/auth/login',{method:'POST',body});await enterApp(r.data.token);}catch(err){$('authMessage').textContent=err.message;}});
    $('logoutButton').addEventListener('click',async()=>{try{await api('/api/auth/logout',{method:'POST'});}catch{}state.token='';state.user=null;localStorage.removeItem('etrade_token');sessionStorage.removeItem('etrade_token');showAuth('You have signed out.');});
    document.querySelectorAll('.nav button').forEach(b=>b.addEventListener('click',()=>navigate(b.dataset.page))); document.querySelectorAll('[data-goto]').forEach(b=>b.addEventListener('click',()=>navigate(b.dataset.goto)));
    $('categorySearch').addEventListener('input',renderCategories);
    $('categoryForm').addEventListener('submit',async e=>{e.preventDefault();const body={name:$('categoryName').value.trim(),description:$('categoryDescription').value.trim()||null};try{await api('/api/categories',{method:'POST',body});e.target.reset();toast('Category added.');await refreshAll();}catch(err){toast(err.message,true);}});
    $('categoriesTable').addEventListener('click',async e=>{const edit=e.target.closest('[data-edit-category]');const del=e.target.closest('[data-delete-category]');if(edit){const c=state.categories.find(x=>Number(x.id)===Number(edit.dataset.editCategory));if(!c)return;const name=prompt('Category name',c.name);if(name===null)return;const description=prompt('Description (optional)',c.description||'');if(description===null)return;try{await api(`/api/categories/${c.id}`,{method:'PUT',body:{name:name.trim(),description:description.trim()||null}});toast('Category updated.');await refreshAll();}catch(err){toast(err.message,true);}}if(del){const c=state.categories.find(x=>Number(x.id)===Number(del.dataset.deleteCategory));if(!c||!confirm(`Delete category “${c.name}”?`))return;try{await api(`/api/categories/${c.id}`,{method:'DELETE'});toast('Category deleted.');await refreshAll();}catch(err){toast(err.message,true);}}});
    $('productSearch').addEventListener('input',()=>{clearTimeout(productFilterTimer);productFilterTimer=setTimeout(loadProductFilter,250);}); $('productCategoryFilter').addEventListener('change',loadProductFilter);
    $('productForm').addEventListener('submit',async e=>{e.preventDefault();const body={name:$('productName').value.trim(),sku:$('productSku').value.trim()||null,description:$('productDescription').value.trim()||null,cost_price:Number($('productCost').value),selling_price:Number($('productPrice').value),quantity:Number($('productQuantity').value),low_stock_threshold:Number($('productThreshold').value),category_id:$('productCategory').value?Number($('productCategory').value):null};try{await api('/api/products',{method:'POST',body});e.target.reset();$('productCost').value='0.00';$('productQuantity').value='0';$('productThreshold').value='5';toast('Product added.');await refreshAll();}catch(err){toast(err.message,true);}});
    $('productsTable').addEventListener('click',async e=>{const edit=e.target.closest('[data-edit-product]');const del=e.target.closest('[data-delete-product]');if(edit){const p=state.products.find(x=>Number(x.id)===Number(edit.dataset.editProduct));if(!p)return;const name=prompt('Product name',p.name);if(name===null)return;const price=prompt('Selling price',p.selling_price);if(price===null)return;const cost=prompt('Cost price',p.cost_price);if(cost===null)return;const threshold=prompt('Low-stock threshold',p.low_stock_threshold);if(threshold===null)return;const categoryChoices=state.categories.map(c=>`${c.id}: ${c.name}`).join('\n');const category=prompt(`Category ID (blank for uncategorized):\n${categoryChoices||'No categories yet'}`,p.category_id??'');if(category===null)return;if(category.trim()&&!/^\d+$/.test(category.trim())){toast('Enter a category ID from the list or leave it blank.',true);return;}try{await api(`/api/products/${p.id}`,{method:'PATCH',body:{name:name.trim(),selling_price:Number(price),cost_price:Number(cost),low_stock_threshold:Number(threshold),category_id:category.trim()?Number(category):null}});toast('Product updated.');await refreshAll();}catch(err){toast(err.message,true);}}if(del){const p=state.products.find(x=>Number(x.id)===Number(del.dataset.deleteProduct));if(!p||!confirm(`Deactivate ${p.name}?`))return;try{await api(`/api/products/${p.id}`,{method:'DELETE'});toast('Product deactivated.');await refreshAll();}catch(err){toast(err.message,true);}}});
    $('addSaleLine').addEventListener('click',addSaleLine); $('saleLines').addEventListener('click',e=>{if(e.target.closest('.remove-line')){if($('saleLines').children.length>1)e.target.closest('.sale-line').remove();else toast('A sale needs at least one item.',true);}});
    $('saleForm').addEventListener('submit',async e=>{e.preventDefault();const items=Array.from(document.querySelectorAll('.sale-line')).map(row=>({product_id:Number(row.querySelector('.sale-product').value),quantity:Number(row.querySelector('.sale-quantity').value)}));try{const r=await api('/api/sales',{method:'POST',body:{payment_method:$('paymentMethod').value,items}});toast(`Sale #${r.data.id} saved · ${money(r.data.total_amount)}`);$('saleLines').innerHTML='';addSaleLine();await refreshAll();}catch(err){toast(err.message,true);}});
    $('expenseForm').addEventListener('submit',async e=>{e.preventDefault();const body={description:$('expenseDescription').value.trim(),category:$('expenseCategory').value.trim(),amount:Number($('expenseAmount').value),spent_at:$('expenseDate').value};try{await api('/api/expenses',{method:'POST',body});e.target.reset();$('expenseDate').value=localDate();toast('Expense saved.');await refreshAll();}catch(err){toast(err.message,true);}});
    $('expensesTable').addEventListener('click',async e=>{const edit=e.target.closest('[data-edit-expense]');const del=e.target.closest('[data-delete-expense]');if(edit){const item=state.expenses.find(x=>Number(x.id)===Number(edit.dataset.editExpense));if(!item)return;const description=prompt('Description',item.description);if(description===null)return;const category=prompt('Category',item.category);if(category===null)return;const amount=prompt('Amount',item.amount);if(amount===null)return;const spent_at=prompt('Date (YYYY-MM-DD)',dateOnly(item.spent_at));if(spent_at===null)return;try{await api(`/api/expenses/${item.id}`,{method:'PATCH',body:{description:description.trim(),category:category.trim(),amount:Number(amount),spent_at}});toast('Expense updated.');await refreshAll();}catch(err){toast(err.message,true);}}if(del){const item=state.expenses.find(x=>Number(x.id)===Number(del.dataset.deleteExpense));if(!item||!confirm(`Delete expense “${item.description}”?`))return;try{await api(`/api/expenses/${item.id}`,{method:'DELETE'});toast('Expense deleted.');await refreshAll();}catch(err){toast(err.message,true);}}});
    $('stockForm').addEventListener('submit',async e=>{e.preventDefault();const body={product_id:Number($('stockProduct').value),quantity_delta:Number($('stockDelta').value),reason:$('stockReason').value.trim()};try{await api('/api/stock-adjustments',{method:'POST',body});e.target.reset();toast('Stock adjustment recorded.');await refreshAll();}catch(err){toast(err.message,true);}});
    $('reportForm').addEventListener('submit',e=>{e.preventDefault();loadReport();});
    setAuthMode('login'); addSaleLine();
    if(state.token)enterApp(state.token);
  })();
  </script>
</body>
</html>
