<script>
	// @ts-nocheck
	import { router } from '@inertiajs/svelte';
	import { formatNumber } from '@components/utilities/NumberFormat.js';

	export let deposit;
	export let stock = [];
	export let audits = [];

	function goTo(route) {
		router.visit(route);
	}

	let showAdjust = false;
	let adjustProduct = '';
	let adjustQuantity = '';
	let adjustError = null;

	function toggleAdjust() {
		showAdjust = !showAdjust;
		adjustProduct = '';
		adjustQuantity = '';
		adjustError = null;
	}

	async function saveAdjust() {
		adjustError = null;

		try {
			const response = await fetch(`/deposits/${deposit.id}/stock`, {
				method: 'PUT',
				headers: {
					'Content-Type': 'application/json',
					'Accept': 'application/json',
					'X-Requested-With': 'XMLHttpRequest',
				},
				body: JSON.stringify({
					product_id: Number(adjustProduct),
					dp_quantity: Number(adjustQuantity),
				}),
			});

			const data = await response.json();

			if (!response.ok) {
				adjustError = data.error ?? data.message ?? 'No se pudo actualizar el stock';
				return;
			}

			showAdjust = false;
			router.reload({ only: ['stock'] });
		} catch (e) {
			adjustError = 'Error de red';
		}
	}
</script>

<div class="breadcrumbs text-md mb-4">
	<ul>
		<!-- svelte-ignore a11y-click-events-have-key-events -->
		<!-- svelte-ignore a11y-no-noninteractive-element-interactions -->
		<li><span class="cursor-pointer" role="button" tabindex="0" on:click={() => goTo('/')}>Inicio</span></li>
		<!-- svelte-ignore a11y-click-events-have-key-events -->
		<!-- svelte-ignore a11y-no-noninteractive-element-interactions -->
		<li><span class="cursor-pointer" role="button" tabindex="0" on:click={() => goTo('/deposits')}>Depósitos</span></li>
	</ul>
</div>

{#if deposit}
	<div>
		<h1 class="text-xl font-bold">Descripción:</h1>
		<p class="text-1xl">{deposit.deposit_desc}</p>
		<h1 class="text-xl font-bold mt-4">Código:</h1>
		<p class="text-1xl">{deposit.deposit_code ?? '-'}</p>
		<h1 class="text-xl font-bold mt-4">Responsable:</h1>
		<p class="text-1xl">
			{#if deposit.person}
				{deposit.person.person_fname} {deposit.person.person_lastname}
			{:else}
				General
			{/if}
		</p>
		<h1 class="text-xl font-bold mt-4">Tipo:</h1>
		<p class="text-1xl">
			{#if deposit.deposit_is_main}
				Depósito principal (local)
			{:else}
				Camión / deposito operativo
			{/if}
		</p>
	</div>

	<div class="mt-8">
		<div class="flex items-center justify-between mb-2">
			<h2 class="text-xl font-bold">Stock del depósito</h2>
			<button class="btn btn-sm btn-primary" on:click={toggleAdjust}>
				{showAdjust ? 'Cancelar' : 'Ajustar stock'}
			</button>
		</div>

		{#if showAdjust}
			<div class="bg-base-200 p-4 rounded-lg mb-4 grid grid-cols-3 gap-2 items-end">
				<div>
					<label class="block text-sm font-medium mb-1" for="adj-product">Producto</label>
					<select
						id="adj-product"
						class="w-full border rounded px-2 py-1"
						bind:value={adjustProduct}
					>
						<option value="">Seleccionar...</option>
						{#each stock as row}
							<option value={row.product_id}>{row.product?.product_name}</option>
						{/each}
					</select>
				</div>
				<div>
					<label class="block text-sm font-medium mb-1" for="adj-qty">Cantidad</label>
					<input
						id="adj-qty"
						type="number"
						step="0.001"
						min="0"
						class="w-full border rounded px-2 py-1"
						bind:value={adjustQuantity}
					/>
				</div>
				<button class="btn btn-primary" on:click={saveAdjust}>Guardar</button>
				{#if adjustError}
					<p class="text-red-500 text-sm col-span-3">{adjustError}</p>
				{/if}
			</div>
		{/if}

		{#if stock.length === 0}
			<p class="text-gray-500">Sin stock registrado en este depósito.</p>
		{:else}
			<div class="overflow-x-auto">
				<table class="table w-full">
					<thead>
						<tr>
							<th class="text-center text-lg">Producto</th>
							<th class="text-center text-lg">Unidad</th>
							<th class="text-center text-lg">Cantidad</th>
							<th class="text-center text-lg">Costo unit.</th>
						</tr>
					</thead>
					<tbody>
						{#each stock as row}
							<tr class="hover">
								<td class="text-center">{row.product?.product_name ?? 'N/A'}</td>
								<td class="text-center">{row.product?.measurementUnit?.unit_abbreviation ?? 'u'}</td>
								<td class="text-center">{formatNumber(row.dp_quantity)}</td>
								<td class="text-center">{formatNumber(row.product?.product_cost_price ?? 0)}</td>
							</tr>
						{/each}
					</tbody>
				</table>
			</div>
		{/if}
	</div>
{/if}

{#if audits && audits.length > 0}
	<div class="mt-8">
		<h2 class="text-xl font-bold mb-2">Detalles de cambios:</h2>
		<table class="table w-full">
			<thead>
				<tr>
					<th class="text-center text-lg">Usuario</th>
					<th class="text-center text-lg">Evento</th>
					<th class="text-center text-lg">Fecha</th>
					<th class="text-center text-lg">Detalles</th>
				</tr>
			</thead>
			<tbody>
				{#each audits as audit}
					<tr>
						<td class="text-center">{audit.user ? audit.user.name : ''}</td>
						<td class="text-center">{audit.event}</td>
						<td class="text-center">{new Date(audit.created_at).toLocaleString()}</td>
						<td class="text-center">
							<strong>Valores antiguos:</strong> {JSON.stringify(audit.old_values)}<br>
							<strong>Valores nuevos:</strong> {JSON.stringify(audit.new_values)}
						</td>
					</tr>
				{/each}
			</tbody>
		</table>
	</div>
{/if}
