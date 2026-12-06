<script>
	// @ts-nocheck
	import { onMount } from 'svelte';
	import { useForm } from '@inertiajs/svelte';
	import { createEventDispatcher } from 'svelte';
	import axios from 'axios';
	import { Textfield } from '@components/FormComponents';

	const dispatch = createEventDispatcher();

	export let edit = false;
	export let item = null;
	export let staticData = null;

	const deposits = staticData?.deposits ?? [];

	let form = useForm({
		origin_id: item?.origin_id || '',
		destiny_id: item?.destiny_id || '',
		t_transfer_date: item?.t_transfer_date || new Date().toISOString().slice(0, 10),
		t_transfer_obs: item?.t_transfer_obs || '',
		transfer_details: item?.details ?? [],
	});

	let transferDetails = (item?.details ?? []).map((d) => ({
		product_id: d.product_id,
		td_qty: d.td_qty,
		td_amount: d.td_amount,
		product_name: d.product?.product_name ?? '',
		available: null,
	}));

	let products = [];
	let productSearch = '';
	let loadingProducts = false;
	let errors = null;
	let stockByProduct = {};

	function close() {
		dispatch('close');
	}

	async function loadProducts() {
		loadingProducts = true;
		try {
			const response = await axios.get('/api/products', {
				params: { search: productSearch, per_page: 20 },
				headers: { 'X-Requested-With': 'XMLHttpRequest' },
			});
			products = response.data.data ?? [];
		} catch (e) {
			products = [];
		}
		loadingProducts = false;
	}

	async function loadOriginStock() {
		if (!form.origin_id) {
			stockByProduct = {};
			return;
		}

		try {
			const response = await axios.get(`/api/deposits/${form.origin_id}/stock`, {
				headers: { 'X-Requested-With': 'XMLHttpRequest' },
			});
			const rows = response.data.data ?? [];
			stockByProduct = {};
			rows.forEach((row) => {
				stockByProduct[row.product_id] = row.dp_quantity;
			});
			transferDetails = transferDetails.map((d) => ({
				...d,
				available: stockByProduct[d.product_id] ?? 0,
			}));
		} catch (e) {
			stockByProduct = {};
		}
	}

	function addDetail() {
		transferDetails = [
			...transferDetails,
			{ product_id: '', td_qty: '', td_amount: '', product_name: '', available: null },
		];
	}

	function removeDetail(index) {
		transferDetails = transferDetails.filter((_, i) => i !== index);
	}

	function updateDetail(index, field, value) {
		transferDetails = transferDetails.map((d, i) => (i === index ? { ...d, [field]: value } : d));
	}

	function selectProduct(index, event) {
		const productId = Number(event.target.value);
		const product = products.find((p) => p.id === productId);
		transferDetails = transferDetails.map((d, i) =>
			i === index
				? {
						...d,
						product_id: productId,
						product_name: product?.product_name ?? '',
						td_amount: d.td_amount || product?.product_cost_price || '',
						available: stockByProduct[productId] ?? 0,
				  }
				: d
		);
	}

	function handleSubmit() {
		errors = null;

		const details = transferDetails
			.filter((d) => d.product_id && Number(d.td_qty) > 0)
			.map((d) => ({
				product_id: d.product_id,
				td_qty: Number(d.td_qty),
			}));

		if (details.length === 0) {
			errors = { transfer_details: 'Agregue al menos un producto con cantidad' };
			return;
		}

		if (!form.origin_id || !form.destiny_id) {
			errors = { origin_id: 'Seleccione el origen y el destino' };
			return;
		}

		if (form.origin_id === form.destiny_id) {
			errors = { destiny_id: 'El destino debe ser distinto al origen' };
			return;
		}

		form.transfer_details = details;

		const options = {
			onSuccess: () => close(),
			onError: (errs) => {
				errors = errs;
				console.error('Validation errors:', errs);
			},
		};

		if (edit) {
			form.put(`/transfers/${item.id}`, options);
		} else {
			form.post('/transfers', options);
		}
	}

	onMount(async () => {
		await loadProducts();
		await loadOriginStock();
	});
</script>

{#if edit == true}
	<h3 class="mb-4 text-center text-2xl">Actualizar Transferencia</h3>
{:else}
	<h3 class="mb-4 text-center text-2xl">Crear Transferencia</h3>
{/if}

<form on:submit|preventDefault={handleSubmit} class="grid grid-cols-2 gap-4">
	<div class="max-w-sm space-y-3 mb-2">
		<label class="block text-sm font-medium" for="transfer-origin">Depósito origen</label>
		<select
			id="transfer-origin"
			class="peer p-4 block w-full border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500"
			bind:value={form.origin_id}
			on:change={loadOriginStock}
			disabled={edit}
		>
			<option value="">Seleccionar...</option>
			{#each deposits as d}
				<option value={d.id}>{d.deposit_desc}</option>
			{/each}
		</select>
		{#if errors?.origin_id}
			<span class="mt-2 text-sm text-red-500 block">{errors.origin_id}</span>
		{/if}
	</div>

	<div class="max-w-sm space-y-3 mb-2">
		<label class="block text-sm font-medium" for="transfer-destiny">Depósito destino</label>
		<select
			id="transfer-destiny"
			class="peer p-4 block w-full border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500"
			bind:value={form.destiny_id}
			disabled={edit}
		>
			<option value="">Seleccionar...</option>
			{#each deposits as d}
				<option value={d.id}>{d.deposit_desc}</option>
			{/each}
		</select>
		{#if errors?.destiny_id}
			<span class="mt-2 text-sm text-red-500 block">{errors.destiny_id}</span>
		{/if}
	</div>

	<Textfield
		label="Fecha"
		type="date"
		required={true}
		bind:value={form.t_transfer_date}
		errors={form.errors?.t_transfer_date ? { message: form.errors.t_transfer_date } : null}
	/>
	<Textfield
		label="Observación"
		bind:value={form.t_transfer_obs}
		errors={form.errors?.t_transfer_obs ? { message: form.errors.t_transfer_obs } : null}
	/>

	<div class="col-span-2">
		<div class="flex items-center justify-between mb-2">
			<span class="text-sm font-medium">Productos a transferir</span>
			<button type="button" class="btn btn-sm btn-outline" on:click={addDetail}>Agregar producto</button>
		</div>

		{#if errors?.transfer_details}
			<p class="text-sm text-red-500 mb-2">{errors.transfer_details}</p>
		{/if}

		{#each transferDetails as detail, index}
			<div class="flex items-end gap-2 mb-2">
				<div class="max-w-sm space-y-3 mb-2 flex-1">
					<label class="block text-sm font-medium" for="detail-product-{index}">Producto</label>
					<input
						id="detail-product-{index}"
						type="text"
						class="w-full border rounded px-2 py-2"
						placeholder={loadingProducts ? 'Cargando...' : 'Buscar producto...'}
						bind:value={productSearch}
						on:change={loadProducts}
					/>
					<select
						class="peer p-4 block w-full border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500"
						value={detail.product_id ?? ''}
						on:change={(event) => selectProduct(index, event)}
					>
						<option value="">Seleccionar...</option>
						{#each products as product}
							<option value={product.id}>{product.product_name}</option>
						{/each}
					</select>
					{#if detail.product_id && detail.available !== null}
						<p class="text-xs text-gray-500 mt-1">Disponible en origen: {detail.available}</p>
					{/if}
				</div>

				<div class="max-w-sm space-y-3 mb-2">
					<label class="block text-sm font-medium" for="detail-qty-{index}">Cantidad</label>
					<input
						id="detail-qty-{index}"
						type="number"
						step="0.001"
						min="0.001"
						class="w-full border rounded px-2 py-2"
						value={detail.td_qty ?? ''}
						on:input={(event) => updateDetail(index, 'td_qty', event.target.value)}
					/>
				</div>

				<button type="button" class="btn btn-sm btn-error mb-2" on:click={() => removeDetail(index)}>
					Quitar
				</button>
			</div>
		{/each}
	</div>

	<div class="col-span-2 flex gap-2 mt-4">
		<button class="btn btn-primary" type="submit" disabled={form.processing}>
			{form.processing ? 'Guardando...' : 'Guardar'}
		</button>
		<button class="btn btn-secondary" type="button" on:click={close}>Cancelar</button>
	</div>
</form>
