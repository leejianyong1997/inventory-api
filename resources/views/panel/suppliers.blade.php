{{-- Suppliers tab: client-side search --}}
<section id="tab-suppliers" class="hidden">
    <div class="toolbar">
        <div class="field">
            <label for="sup-search">Search</label>
            <input id="sup-search" type="search" placeholder="Name, email or phone">
        </div>
        <button class="btn btn-ghost" id="sup-filter-apply" type="button">Apply</button>
        <button class="btn btn-ghost" id="sup-filter-reset" type="button">Reset</button>
        <div class="spacer"></div>
        <button class="btn btn-primary" id="new-supplier-btn" type="button">New supplier</button>
    </div>
    <div class="table-card">
        <div class="table-scroll">
            <table class="slim">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th class="num">Products</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="supplier-rows"></tbody>
            </table>
        </div>
        <div id="supplier-empty" class="empty hidden">
            <div class="brand-empty">No suppliers</div>Add the first supplier.
        </div>
    </div>
</section>
