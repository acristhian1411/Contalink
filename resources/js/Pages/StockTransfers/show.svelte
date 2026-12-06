<script>
	// @ts-nocheck
	import { router } from '@inertiajs/svelte';
	import { formatNumber } from '@components/utilities/NumberFormat.js';

	export let transfer;
	export let audits = [];

	function goTo(route) {
		router.visit(route);
	}

	function printPdf() {
		window.open(`/api/transfers/${transfer.id}/pdf`, '_blank');
	}
</script>

<div class="breadcrumbs text-md mb-4">
	<ul>
		<!-- svelte-ignore a11y-click-events-have-key-events -->
		<!-- svelte-ignore a11y-no-noninteractive-element-interactions -->
		<li><span class="cursor-pointer" role="button" tabindex="0" on:click={() => goTo('/')}>Inicio</span></li>
		<!-- svelte-ignore a11y-click-events-have-key-events -->
		<!-- svelte-ignore a11y-no-noninteractive-element-interactions -->
		<li><span class="cursor-pointer" role="button" tabindex="0" on:click={() => goTo('/transfers')}>Transferencias</span></li>
	</ul>
</div>

{#if transfer}
	<div>
		<h1 class="text-xl font-bold">Número:</h1>
		<p class="text-1xl">{transfer.t_transfer_number}</p>
		<h1 class="text-xl font-bold mt-4">Fecha:</h1>
		<p class="text-1xl">{transfer.t_transfer_date}</p>
		<h1 class="text-xl font-bold mt-4">Origen:</h1>
		<p class="text-1xl">{transfer.origin?.deposit_desc ?? 'N/A'}</p>
		<h1 class="text-xl font-bold mt-4">Destino:</h1>
		<p class="text-1xl">{transfer.destiny?.deposit_desc ?? 'N/A'}</p>
		<h1 class="text-xl font-bold mt-4">Responsable:</h1>
		<p class="text-1xl">
			{#if transfer.person}
				{transfer.person.person_fname} {transfer.person.person_lastname}
			{:else}
				-
			{/if}
		</p>
		{#if transfer.t_transfer_obs}
			<h1 class="text-xl font-bold mt-4">Observación:</h1>
			<p class="text-1xl">{transfer.t_transfer_obs}</p>
		{/if}
	</div>

	<div class="mt-8">
		<div class="flex items-center justify-between mb-2">
			<h2 class="text-xl font-bold">Productos transferidos</h2>
			<button class="btn btn-sm btn-accent" on:click={printPdf}>Imprimir PDF</button>
		</div>

		<div class="overflow-x-auto">
			<table class="table w-full">
				<thead>
					<tr>
						<th class="text-center text-lg">#</th>
						<th class="text-center text-lg">Producto</th>
						<th class="text-center text-lg">Unidad</th>
						<th class="text-center text-lg">Cantidad</th>
						<th class="text-center text-lg">Costo unit.</th>
						<th class="text-center text-lg">Subtotal</th>
					</tr>
				</thead>
				<tbody>
					{#each transfer.details as detail, i}
						<tr class="hover">
							<td>{i + 1}</td>
							<td class="text-center">{detail.product?.product_name ?? 'N/A'}</td>
							<td class="text-center">{detail.product?.measurementUnit?.unit_abbreviation ?? 'u'}</td>
							<td class="text-center">{formatNumber(detail.td_qty)}</td>
							<td class="text-center">{formatNumber(detail.td_amount ?? 0)}</td>
							<td class="text-center">{formatNumber((detail.td_amount ?? 0) * detail.td_qty)}</td>
						</tr>
					{/each}
				</tbody>
			</table>
		</div>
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
