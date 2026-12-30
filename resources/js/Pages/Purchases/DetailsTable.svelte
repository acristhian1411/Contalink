<script>
    import {SearchIcon} from '@components/Icons';
    import { onMount } from 'svelte';
    import { createEventDispatcher } from 'svelte';
    const dispatch = createEventDispatcher();
    
    let query = '';
    
    let errors = null;
    let searchUrl = '/products';
    let options = [
    ];
  
    let filteredOptions = options;
  
    function checkItem(event,item) {
      if(event.target.checked == true) {
        dispatch('checked', item);
      }else{
        dispatch('remove', item);
      }
    }

    function getProducts(event) {
      
      if(event && event.target && event.target.value) {
        query = event.target.value;
        searchUrl = `/products?product_name=${encodeURIComponent(query)}&product_barcode=${encodeURIComponent(query)}`;
      }else{
        searchUrl = '/products';
      }
      axios.get(`${searchUrl}`).then((response) => {
        options = response.data.data.map(x=>({...x,quantity:"1"}));
      }).catch((err) => {
        let detail = {
          detail: {
            type: 'delete',
            message: err.response.data.message
          }
        };
      });
    }
    
    onMount(() => {
      getProducts();
    });
  
  </script>
  
  <div class="w-full min-w-0" data-testid="purchase-product-picker">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
      <div>
        <h2 class="text-lg font-semibold">Agregar productos</h2>
        <p class="text-sm opacity-60">Busca por nombre o código y elige los artículos para la compra.</p>
      </div>
      <label class="input input-bordered flex w-full items-center gap-2 sm:max-w-sm">
          <input type="search" class="grow" aria-label="Buscar productos" placeholder="Buscar por nombre o código" on:change={getProducts} />
          <SearchIcon />
      </label>
    </div>
    <div class="overflow-x-auto rounded-xl border border-base-300">
      <table class="table min-w-150">
          <thead>
              <tr>
                <th class="w-28">Cant.</th>
                <th>Producto</th>
                <th class="w-36 text-right">Costo</th>
                <th class="w-48 text-right">Acciones</th>
              </tr>
          </thead>
          <tbody>
            {#each options as item, i (item.id)}
              <tr class="hover" data-testid={`purchase-picker-product-${item.id}`}>
                <td>
                  <input
                    class="input input-bordered input-sm w-24 text-center"
                    type="number"
                    value={item.quantity}
                    step="any"
                    aria-label={`Cantidad de ${item.product_desc}`}
                    on:input={(event) => item.quantity = event.currentTarget.value}
                  />
                </td>
                <td class="font-medium">{item.product_desc}</td>
                <td class="text-right">{item.product_cost_price}</td>
                <td class="text-right">
                  <div class="flex justify-end gap-2">
                    <button class="btn btn-primary btn-sm" type="button" on:click={() => checkItem({target:{checked:true}},item)}>Seleccionar</button>
                    <button class="btn btn-ghost btn-sm text-error" type="button" on:click={() => checkItem({target:{checked:false}},item)}>Quitar</button>
                  </div>
                </td>
              </tr>
            {/each}
            {#if !options.length}
              <tr>
                <td colspan="4" class="py-8 text-center text-sm opacity-60">No hay productos para mostrar.</td>
              </tr>
            {/if}
          </tbody>
      </table>
    </div>
  </div>
