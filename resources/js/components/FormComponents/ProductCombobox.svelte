<script>
    import { onDestroy } from 'svelte';
    import { createEventDispatcher } from 'svelte';
    import axios from 'axios';
    import { formatNumber } from '@components/utilities/NumberFormat.js';

    const dispatch = createEventDispatcher();

    export let search = '';
    export let placeholder = 'Buscar por nombre o escanear código de barras · Enter para agregar';
    export let inputId = 'product-search';

    let productResults = [];
    let productsLoading = false;
    let showProductResults = false;
    let selectedProductIndex = 0;
    let productSearchTimer;
    let productSearchSequence = 0;
    let productInput;

    function money(value) {
        return formatNumber(Math.round(Number(value) || 0));
    }

    async function loadProducts(term) {
        const requestId = ++productSearchSequence;
        if (term.trim().length < 2) {
            productResults = [];
            productsLoading = false;
            return [];
        }

        productsLoading = true;
        showProductResults = true;
        try {
            const response = await axios.get('/products/search', {
                params: { q: term.trim() },
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            const results = response.data.data || [];
            if (requestId === productSearchSequence) {
                productResults = results;
                selectedProductIndex = 0;
            }
            return requestId === productSearchSequence ? results : [];
        } catch (error) {
            if (requestId === productSearchSequence) {
                productResults = [];
                dispatch('error', error);
            }
            return [];
        } finally {
            if (requestId === productSearchSequence) productsLoading = false;
        }
    }

    function handleInput() {
        productSearchSequence++;
        showProductResults = true;
        clearTimeout(productSearchTimer);
        const term = search;
        if (term.trim().length < 2) {
            productSearchSequence++;
            productResults = [];
            productsLoading = false;
            return;
        }
        productResults = [];
        selectedProductIndex = 0;
        productsLoading = true;
        productSearchTimer = setTimeout(() => loadProducts(term), 180);
    }

    function handleKeydown(event) {
        if (event.key === 'ArrowDown' && productResults.length) {
            event.preventDefault();
            selectedProductIndex = Math.min(
                selectedProductIndex + 1,
                productResults.length - 1,
            );
        } else if (event.key === 'ArrowUp' && productResults.length) {
            event.preventDefault();
            selectedProductIndex = Math.max(selectedProductIndex - 1, 0);
        } else if (event.key === 'Enter') {
            event.preventDefault();
            if (productResults[selectedProductIndex]) {
                selectProduct(productResults[selectedProductIndex]);
            } else if (search.trim().length >= 2) {
                clearTimeout(productSearchTimer);
                loadProducts(search).then((results) => {
                    if (results.length) selectProduct(results[0]);
                });
            }
        } else if (event.key === 'Escape') {
            showProductResults = false;
        }
    }

    function selectProduct(product) {
        dispatch('select', product);
        search = '';
        productResults = [];
        showProductResults = false;
        productInput?.focus();
    }

    function closeDropdown(event) {
        if (!event.target.closest('[data-product-combo]')) {
            showProductResults = false;
        }
    }

    document.addEventListener('click', closeDropdown);

    onDestroy(() => {
        document.removeEventListener('click', closeDropdown);
        clearTimeout(productSearchTimer);
    });

    export function focus() {
        productInput?.focus();
    }
</script>

<div class="relative" data-product-combo>
    <label class="sr-only" for={inputId}>Buscar producto</label>
    <input
        bind:this={productInput}
        {inputId}
        id={inputId}
        class="input input-bordered input-lg w-full"
        type="search"
        autocomplete="off"
        {placeholder}
        bind:value={search}
        on:input={handleInput}
        on:keydown={handleKeydown}
        on:focus={() => {
            if (search.trim().length >= 2) showProductResults = true;
        }}
        role="combobox"
        aria-autocomplete="list"
        aria-expanded={showProductResults}
        aria-controls="{inputId}-results"
    />
    {#if showProductResults}
        <div
            id="{inputId}-results"
            class="absolute z-30 mt-1 max-h-72 w-full overflow-auto rounded-box border border-base-300 bg-base-100 shadow-xl"
            role="listbox"
            aria-label="Resultados de productos"
        >
            {#if productsLoading}
                <p class="p-3 text-sm opacity-70">Buscando productos…</p>
            {:else if productResults.length}
                {#each productResults as product, index (product.id)}
                    <button
                        class="flex w-full items-center justify-between gap-4 p-3 text-left hover:bg-base-200"
                        class:bg-base-200={selectedProductIndex === index}
                        type="button"
                        role="option"
                        aria-selected={selectedProductIndex === index}
                        on:mouseenter={() => (selectedProductIndex = index)}
                        on:click={() => selectProduct(product)}
                    >
                        <span>
                            <span class="block font-medium">{product.product_name}</span>
                            <span class="text-xs opacity-60">
                                Stock: {product.product_quantity ?? 0}
                                {product.unit_abbreviation || 'u'}
                            </span>
                        </span>
                        <span class="whitespace-nowrap text-sm opacity-70">
                            Gs. {money(product.product_selling_price)} · IVA {product.iva_type_percent ||
                                'Exenta'}{Number(product.iva_type_percent) ? '%' : ''}
                        </span>
                    </button>
                {/each}
            {:else if search.trim().length >= 2}
                <p class="p-3 text-sm opacity-70">Sin resultados para esa búsqueda.</p>
            {/if}
        </div>
    {/if}
</div>
