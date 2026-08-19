{{-- Product create / edit modal --}}
<div id="product-overlay" class="overlay hidden">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-title">
        <div class="modal-head">
            <h2 id="modal-title">New product</h2>
            <button class="btn btn-ghost" type="button" data-close>&times;</button>
        </div>
        <form id="product-form" novalidate>
            <div class="modal-body">
                <div class="field">
                    <label for="p-name">Name</label>
                    <input id="p-name" type="text" required>
                    <div class="error" data-err="name"></div>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label for="p-sku">SKU</label>
                        <input id="p-sku" type="text" placeholder="KB-MECH-0100" required>
                        <div class="error" data-err="sku"></div>
                    </div>
                    <div class="field">
                        <label for="p-category">Category</label>
                        <select id="p-category" required></select>
                        <div class="error" data-err="category_id"></div>
                    </div>
                    <div class="field">
                        <label for="p-price">Price</label>
                        <input id="p-price" type="number" min="0" step="0.01" required>
                        <div class="error" data-err="price"></div>
                    </div>
                    <div class="field">
                        <label for="p-stock">Stock</label>
                        <input id="p-stock" type="number" min="0" step="1" required>
                        <div class="error" data-err="stock"></div>
                    </div>
                </div>
                <div class="field">
                    <label for="p-desc">Description</label>
                    <textarea id="p-desc" rows="2"></textarea>
                    <div class="error" data-err="description"></div>
                </div>
                <div class="field">
                    <label>Suppliers</label>
                    <div class="supplier-box" id="p-suppliers"></div>
                    <div class="error" data-err="supplier_ids"></div>
                </div>
            </div>
            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-close>Cancel</button>
                <button class="btn btn-primary" type="submit" id="save-btn">Save</button>
            </div>
        </form>
    </div>
</div>

{{-- Category create / edit modal --}}
<div id="category-overlay" class="overlay hidden">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="category-modal-title">
        <div class="modal-head">
            <h2 id="category-modal-title">New category</h2>
            <button class="btn btn-ghost" type="button" data-close>&times;</button>
        </div>
        <form id="category-form" novalidate>
            <div class="modal-body">
                <div class="field">
                    <label for="c-name">Name</label>
                    <input id="c-name" type="text" required>
                    <div class="error" data-err="name"></div>
                </div>
                <div class="field">
                    <label for="c-desc">Description</label>
                    <textarea id="c-desc" rows="2"></textarea>
                    <div class="error" data-err="description"></div>
                </div>
            </div>
            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-close>Cancel</button>
                <button class="btn btn-primary" type="submit" id="category-save-btn">Save</button>
            </div>
        </form>
    </div>
</div>

{{-- Supplier create / edit modal --}}
<div id="supplier-overlay" class="overlay hidden">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="supplier-modal-title">
        <div class="modal-head">
            <h2 id="supplier-modal-title">New supplier</h2>
            <button class="btn btn-ghost" type="button" data-close>&times;</button>
        </div>
        <form id="supplier-form" novalidate>
            <div class="modal-body">
                <div class="field">
                    <label for="s-name">Name</label>
                    <input id="s-name" type="text" required>
                    <div class="error" data-err="name"></div>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label for="s-email">Email</label>
                        <input id="s-email" type="email" required>
                        <div class="error" data-err="email"></div>
                    </div>
                    <div class="field">
                        <label for="s-phone">Phone</label>
                        <input id="s-phone" type="text">
                        <div class="error" data-err="phone"></div>
                    </div>
                </div>
            </div>
            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-close>Cancel</button>
                <button class="btn btn-primary" type="submit" id="supplier-save-btn">Save</button>
            </div>
        </form>
    </div>
</div>

{{-- Shared delete confirmation --}}
<div id="confirm-overlay" class="overlay hidden">
    <div class="modal" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title">
        <div class="modal-head"><h2 id="confirm-title">Delete product</h2></div>
        <div class="modal-body confirm-text" id="confirm-text"></div>
        <div class="modal-foot">
            <button class="btn btn-ghost" type="button" data-close>Cancel</button>
            <button class="btn btn-danger" type="button" id="confirm-delete-btn">Delete</button>
        </div>
    </div>
</div>
