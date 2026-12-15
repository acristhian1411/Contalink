<script>
	// @ts-nocheck
	import { router } from '@inertiajs/svelte';
	import { formatNumber } from '@components/utilities/NumberFormat.js';
	import QuantityInput from '@components/utilities/QuantityInput.svelte';

	export let deposit;
	export let stock = [];
	export let audits = [];

	function goTo(route) {
		router.visit(route);
	}

	function printPdf() {
		window.open(`/deposits/${deposit.id}/stock/pdf`, '_blank');
	}

	let editing = false;
	let saving = null;
	let rowErrors = {};
	let saveAllError = null;

	// Cantidad editada por el usuario, indexada por product_id.
	// Se reasigna (no se muta) para que Svelte la trate como fuente reactiva.
	let drafts = {};

	function toggleAdjust() {
		editing = !editing;
		drafts = {};
		rowErrors = {};
		saveAllError = null;
	}

	// Filas cuya cantidad sigue distinta del valor guardado en el servidor.
	function changedRows() {
		return stock.filter((row) => {
			const draft = drafts[row.product_id];
			return draft !== undefined && Number(draft) !== Number(row.dp_quantity);
		});
	}

	// Se lee drafts directamente en el template para que Svelte lo registre
	// como dependencia reactiva (dentro de una funcion no lo puede detectar).
	$: changedCount = (Object.keys(drafts).length, changedRows().length);

	function setDraft(row, value) {
		drafts = { ...drafts, [row.product_id]: value };
		rowErrors = { ...rowErrors, [row.product_id]: undefined };
	}

	async function saveRow(row) {
		const ok = await persistRow(row);

		if (ok) {
			const next = { ...drafts };
			delete next[row.product_id];
			drafts = next;
			await router.reload({ only: ['stock'] });
		}

		return ok;
	}

	// Envia la cantidad de una fila al servidor. No recarga la pagina.
	async function persistRow(row) {
		const productId = row.product_id;
		saving = productId;
		rowErrors = { ...rowErrors, [productId]: undefined };

		try {
			const response = await fetch(`/deposits/${deposit.id}/stock`, {
				method: 'PUT',
				headers: {
					'Content-Type': 'application/json',
					'Accept': 'application/json',
					'X-Requested-With': 'XMLHttpRequest',
				},
				body: JSON.stringify({
					product_id: Number(productId),
					dp_quantity: Number(drafts[productId] ?? row.dp_quantity),
				}),
			});

			const data = await response.json().catch(() => ({}));

			if (!response.ok) {
				rowErrors = { ...rowErrors, [productId]: data.message ?? data.error ?? 'No se pudo actualizar el stock' };
				return false;
			}

			return true;
		} catch (e) {
			rowErrors = { ...rowErrors, [productId]: 'Error de red' };
			return false;
		} finally {
			saving = null;
		}
	}

	async function saveAll() {
		saveAllError = null;
		const rows = changedRows();
		let failed = false;

		for (const row of rows) {
			const ok = await persistRow(row);

			if (!ok) {
				failed = true;
			}
		}

		await router.reload({ only: ['stock'] });

		if (failed) {
			saveAllError = 'Algunas filas no se pudieron guardar.';
		} else {
			drafts = {};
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
			<div class="flex items-center gap-2">
				<button class="btn btn-sm btn-accent" on:click={printPdf}>Imprimir PDF</button>
				{#if editing}
					<button
						class="btn btn-sm btn-success"
						on:click={saveAll}
						disabled={changedCount === 0 || saving !== null}
					>
						{saving !== null ? 'Guardando...' : `Guardar todo (${changedCount})`}
					</button>
				{/if}
				<button class="btn btn-sm btn-primary" on:click={toggleAdjust}>
					{editing ? 'Cancelar' : 'Ajustar stock'}
				</button>
			</div>
		</div>

		{#if editing}
			<p class="text-sm text-gray-500 mb-2">
				Edita la cantidad de cada fila y guarda con el botón ✓ o con "Guardar todo".
			</p>
		{/if}

		{#if saveAllError}
			<p class="text-red-500 text-sm mb-2">{saveAllError}</p>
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
						{#each stock as row (row.product_id)}
							<tr class="hover">
								<td class="text-center">{row.product?.product_name ?? 'N/A'}</td>
								<td class="text-center">{row.product?.measurementUnit?.unit_abbreviation ?? 'u'}</td>
								<td class="text-center">
									{#if editing}
										<QuantityInput
											quantity={drafts[row.product_id] ?? String(row.dp_quantity)}
											step={row.product?.measurement_unit?.allows_decimals ? '0.001' : '1'}
											label={`Cantidad de ${row.product?.product_name ?? 'producto'}`}
											saving={saving === row.product_id}
											on:input={(e) => setDraft(row, e.detail)}
											on:save={() => saveRow(row)}
										/>
										{#if rowErrors[row.product_id]}
											<p class="text-red-500 text-xs mt-1">{rowErrors[row.product_id]}</p>
										{/if}
									{:else}
										{formatNumber(row.dp_quantity)}
									{/if}
								</td>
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
