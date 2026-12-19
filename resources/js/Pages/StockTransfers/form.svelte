<script>
	// @ts-nocheck
	import { onMount } from 'svelte';
	import { useForm } from '@inertiajs/svelte';
	import { createEventDispatcher } from 'svelte';
	import axios from 'axios';
	import { formatNumber } from '@components/utilities/NumberFormat.js';
	import { ProductCombobox } from '@components/FormComponents';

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
		product_name: d.product?.product_name ?? '',
		available: null,
	}));

	let productSearch = '';
	let productCombobox;
	let stockByProduct = {};
	let errors = null;

	function close() {
		dispatch('close');
	}

	async function loadOriginStock() {
		if (!form.origin_id) {
			stockByProduct = {};
			return;
		}

		try {
			const response = await axios.get(`/deposits/${form.origin_id}/stock`, {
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

	function addDetail(product) {
		const productId = product.id;
		const existing = transferDetails.find((d) => d.product_id === productId);

		if (existing) {
			transferDetails = transferDetails.map((d) =>
				d.product_id === productId
					? { ...d, td_qty: (Number(d.td_qty) || 0) + 1 }
					: d,
			);
			return;
		}

		transferDetails = [
			...transferDetails,
			{
				product_id: productId,
				td_qty: 1,
				product_name: product.product_name ?? '',
				available: stockByProduct[productId] ?? 0,
			},
		];
	}

	function removeDetail(index) {
		transferDetails = transferDetails.filter((_, i) => i !== index);
	}

	function updateQty(index, value) {
		transferDetails = transferDetails.map((d, i) =>
			i === index ? { ...d, td_qty: value } : d,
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
		await loadOriginStock();
		productCombobox?.focus();
	});
</script>

<svelte:head>
	<title>{edit ? 'Actualizar Transferencia' : 'Nueva Transferencia'}</title>
</svelte:head>

<form on:submit|preventDefault={handleSubmit}>
	{#if errors?.general}
		<p class="mb-4 text-sm text-error">{errors.general}</p>
	{/if}

	<header class="mb-5 flex flex-wrap items-center justify-between gap-3">
		<div>
			<p class="text-sm opacity-60">Administración › Transferencias › {edit ? 'Editar' : 'Nueva'}</p>
			<h1 class="text-2xl font-semibold">
				{edit ? 'Actualizar transferencia' : 'Nueva transferencia'}
			</h1>
		</div>
		<button class="btn btn-ghost" type="button" on:click={close}>Cancelar</button>
	</header>

	<section
		class="rounded-xl border border-base-300 bg-base-100 p-4 shadow-sm sm:p-6"
		aria-label="Datos de la transferencia"
	>
		<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
			<div>
				<label class="mb-1 block text-sm font-medium" for="transfer-origin">
					Depósito origen <span class="text-error">*</span>
				</label>
				<select
					id="transfer-origin"
					class="select select-bordered w-full"
					class:select-error={errors?.origin_id}
					bind:value={form.origin_id}
					on:change={loadOriginStock}
					disabled={edit}
					required
				>
					<option value="" disabled>Seleccione un depósito</option>
					{#each deposits as d (d.id)}
						<option value={d.id}>{d.deposit_desc}</option>
					{/each}
				</select>
				{#if errors?.origin_id}<p class="mt-1 text-sm text-error">{errors.origin_id}</p>{/if}
			</div>

			<div>
				<label class="mb-1 block text-sm font-medium" for="transfer-destiny">
					Depósito destino <span class="text-error">*</span>
				</label>
				<select
					id="transfer-destiny"
					class="select select-bordered w-full"
					class:select-error={errors?.destiny_id}
					bind:value={form.destiny_id}
					disabled={edit}
					required
				>
					<option value="" disabled>Seleccione un depósito</option>
					{#each deposits as d (d.id)}
						<option value={d.id}>{d.deposit_desc}</option>
					{/each}
				</select>
				{#if errors?.destiny_id}<p class="mt-1 text-sm text-error">{errors.destiny_id}</p>{/if}
			</div>

			<div>
				<label class="mb-1 block text-sm font-medium" for="transfer-date">
					Fecha <span class="text-error">*</span>
				</label>
				<input
					id="transfer-date"
					class="input input-bordered w-full"
					type="date"
					bind:value={form.t_transfer_date}
					required
				/>
				{#if form.errors?.t_transfer_date}<p class="mt-1 text-sm text-error">
						{form.errors.t_transfer_date}
					</p>{/if}
			</div>

			<div>
				<label class="mb-1 block text-sm font-medium" for="transfer-obs">
					Observación
				</label>
				<input
					id="transfer-obs"
					class="input input-bordered w-full"
					type="text"
					bind:value={form.t_transfer_obs}
				/>
				{#if form.errors?.t_transfer_obs}<p class="mt-1 text-sm text-error">
						{form.errors.t_transfer_obs}
					</p>{/if}
			</div>
		</div>
	</section>

	<section class="mt-6" aria-label="Productos">
		<h2 class="mb-2 text-lg font-semibold">Productos a transferir</h2>
		<ProductCombobox
			bind:this={productCombobox}
			bind:search={productSearch}
			inputId="transfer-product"
			placeholder="Buscar por nombre o escanear código de barras · Enter para agregar"
			on:select={(event) => addDetail(event.detail)}
		/>

		{#if errors?.transfer_details}<p class="mt-2 text-sm text-error">
				{errors.transfer_details}
			</p>{/if}
		<div class="mt-3 overflow-x-auto rounded-xl border border-base-300 bg-base-100">
			<table class="table min-w-120">
				<thead>
					<tr>
						<th class="w-28">Cant.</th>
						<th>Producto</th>
						<th class="w-32 text-right">Disponible en origen</th>
						<th class="w-24 text-right">
							<span class="sr-only">Acciones</span>
						</th>
					</tr>
				</thead>
				<tbody>
					{#each transferDetails as detail, index (index)}
						<tr>
							<td>
								<input
									class="input input-bordered input-sm w-24 text-center"
									type="number"
									min="0.001"
									step="0.001"
									aria-label={`Cantidad de ${detail.product_name}`}
									value={detail.td_qty ?? ''}
									on:input={(event) => updateQty(index, event.currentTarget.value)}
								/>
							</td>
							<td>
								<span class="block font-medium">{detail.product_name}</span>
							</td>
							<td class="text-right">
								{#if detail.available !== null}
									<span class="badge badge-ghost">{formatNumber(detail.available)}</span>
								{:else}
									<span class="opacity-60">—</span>
								{/if}
							</td>
							<td class="text-right">
								<button
									class="btn btn-ghost btn-sm text-error"
									type="button"
									aria-label={`Quitar ${detail.product_name}`}
									on:click={() => removeDetail(index)}
								>
									Quitar
								</button>
							</td>
						</tr>
					{:else}
						<tr>
							<td colspan="4" class="py-10 text-center text-sm opacity-60">
								<strong class="mb-1 block text-base-content">
									Todavía no hay productos
								</strong>
								Busca por nombre o escanea un código para agregar el primero.
							</td>
						</tr>
					{/each}
				</tbody>
			</table>
		</div>
	</section>

	<footer
		class="sticky bottom-0 z-20 -mx-4 mt-6 border-t border-base-300 bg-base-100/95 p-4 shadow-lg backdrop-blur sm:-mx-6 sm:px-6"
	>
		<div class="flex justify-end gap-2">
			<button class="btn btn-primary min-w-36" type="submit" disabled={form.processing}>
				{form.processing ? 'Guardando…' : 'Guardar transferencia'}
			</button>
		</div>
	</footer>
</form>
