{{-- Categories tab: client-side search --}}
<section id="tab-categories" class="hidden">
    <div class="toolbar">
        <div class="field">
            <label for="cat-search">Search</label>
            <input id="cat-search" type="search" placeholder="Name or description">
        </div>
        <button class="btn btn-ghost" id="cat-filter-apply" type="button">Apply</button>
        <button class="btn btn-ghost" id="cat-filter-reset" type="button">Reset</button>
        <div class="spacer"></div>
        <button class="btn btn-primary" id="new-category-btn" type="button">New category</button>
    </div>
    <div class="table-card">
        <div class="table-scroll">
            <table class="slim">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Description</th>
                        <th class="num">Products</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="category-rows"></tbody>
            </table>
        </div>
        <div id="category-empty" class="empty hidden">
            <div class="brand-empty">No categories</div>Add the first category.
        </div>
    </div>
</section>
