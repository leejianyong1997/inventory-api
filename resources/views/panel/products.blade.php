{{-- Products tab: server-side filters + pagination --}}
<section id="tab-products">
    <div class="toolbar">
        <div class="field">
            <label for="f-search">Search</label>
            <input id="f-search" type="search" placeholder="Name or SKU">
        </div>
        <div class="field">
            <label for="f-category">Category</label>
            <select id="f-category"><option value="">All</option></select>
        </div>
        <div class="field">
            <label for="f-min">Min price</label>
            <input id="f-min" type="number" min="0" step="0.01" placeholder="0.00">
        </div>
        <div class="field">
            <label for="f-max">Max price</label>
            <input id="f-max" type="number" min="0" step="0.01" placeholder="999.00">
        </div>
        <div class="field">
            <label for="f-stock">Stock level</label>
            <select id="f-stock">
                <option value="">All</option>
                <option value="in_stock">In stock (&gt; 10)</option>
                <option value="low">Low (1–10)</option>
                <option value="out_of_stock">Out of stock</option>
            </select>
        </div>
        <button class="btn btn-ghost" id="filter-apply" type="button">Apply</button>
        <button class="btn btn-ghost" id="filter-reset" type="button">Reset</button>
        <div class="spacer"></div>
        <button class="btn btn-primary" id="new-product-btn" type="button">New product</button>
    </div>

    <div class="table-card">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Suppliers</th>
                        <th class="num">Price</th>
                        <th>Stock</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="product-rows"></tbody>
            </table>
        </div>
        <div id="table-empty" class="empty hidden"></div>
        <div id="table-loading" class="loading hidden">Loading…</div>
        <div class="table-foot">
            <span class="page-info" id="page-info"></span>
            <div class="pager">
                <label for="per-page" class="page-info">Per page</label>
                <select id="per-page">
                    <option>10</option>
                    <option selected>15</option>
                    <option>25</option>
                    <option>50</option>
                </select>
                <button class="btn btn-ghost" id="prev-btn" type="button">&larr; Prev</button>
                <button class="btn btn-ghost" id="next-btn" type="button">Next &rarr;</button>
            </div>
        </div>
    </div>
</section>
