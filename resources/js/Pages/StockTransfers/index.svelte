<script>
	// @ts-nocheck
	import { router } from '@inertiajs/svelte';
	import { Pagination, DeleteModal, Modal } from '@components/utilities/';
	import { Alert } from '@components/Alerts/';
	import { SearchIcon, SortIcon } from '@components/Icons/';
	import Form from './form.svelte';

	export let items;
	export let filters = {};
	export let user;
	export let staticData = null;

	const deposits = staticData?.deposits ?? [];

	let openAlert = false;
	let _new = false;
	let edit = false;
	let item = null;
	let search_param = filters.search ?? '';
	let openDeleteModal = false;
	let alertMessage = '';
	let alertType = '';
	let id = 0;
	let orderBy = filters.sort_by ?? 't_transfer_date';
	let order = filters.order ?? 'desc';
	let items_per_page = String(items.per_page);
	let originFilter = filters.origin_id ?? '';
	let destinyFilter = filters.destiny_id ?? '';

	function updateData() {
		router.reload({ only: ['items', 'filters'] });
		closeModal();
	}

	function visit(params = {}) {
		const query = {
			search: search_param || undefined,
			origin_id: originFilter || undefined,
			destiny_id: destinyFilter || undefined,
			sort_by: orderBy,
			order,
			per_page: items_per_page,
			page: items.current_page,
			...params,
		};

		router.get(window.location.pathname, query, {
			preserveState: true,
			preserveScroll: true,
			replace: true,
		});
	}

	function closeAlert() {
		openAlert = false;
	}

	function OpenAlertMessage(event) {
		openAlert = true;
		alertType = event.detail.type;
		alertMessage = event.detail.message;
	}

	function deleteRecord() {
		router.delete(`${window.location.pathname}/${id}`, {
			onSuccess: () => {
				OpenAlertMessage({ detail: { type: 'delete', message: 'Transferencia anulada correctamente' } });
				closeDeleteModal();
			},
		});
	}

	function closeModal() {
		edit = false;
		_new = false;
	}

	function openNewModal() {
		edit = false;
		item = null;
		_new = true;
	}

	function closeDeleteModal() {
		openDeleteModal = false;
		router.reload({ only: ['items', 'filters'] });
	}

	function sortData(param) {
		orderBy = param;
		order = order === 'asc' ? 'desc' : 'asc';
		visit({ page: 1, sort_by: orderBy, order });
	}

	function OpenDeleteModal(data) {
		id = data;
		openDeleteModal = true;
	}

	function handleRowsPerPage(event) {
		items_per_page = event.detail.value;
		visit({ page: 1, per_page: items_per_page });
	}

	function handlePage(event) {
		visit({ page: event.detail.value, per_page: items_per_page });
	}

	function search() {
		visit({ page: 1 });
	}

	function printPdf(id) {
		window.open(`/api/transfers/${id}/pdf`, '_blank');
	}

	function printDispatchReport() {
		const params = new URLSearchParams({
			origin_id: originFilter || '',
			destiny_id: destinyFilter || '',
			from_view: 'false',
		});
		window.open(`/api/transfers/report/dispatched/pdf?${params.toString()}`, '_blank');
	}
</script>

<h3 class="mb-4 text-center text-2xl">Transferencias de Stock</h3>

<div class="flex justify-center mb-4">
	<label class="input input-bordered flex items-center gap-2">
		<input type="text" class="grow" placeholder="Buscar" bind:value={search_param} on:change={search} />
		<SearchIcon />
	</label>
</div>

<div class="flex flex-wrap justify-center gap-2 mb-4">
	<select class="select select-bordered" bind:value={originFilter} on:change={search}>
		<option value="">Origen: todos</option>
		{#each deposits as d}
			<option value={d.id}>{d.deposit_desc}</option>
		{/each}
	</select>
	<select class="select select-bordered" bind:value={destinyFilter} on:change={search}>
		<option value="">Destino: todos</option>
		{#each deposits as d}
			<option value={d.id}>{d.deposit_desc}</option>
		{/each}
	</select>
	<button class="btn btn-outline" on:click={printDispatchReport}>Reporte de despachos (PDF)</button>
</div>

{#if openAlert}
	<Alert {alertMessage} {alertType} on:close={closeAlert} />
{/if}
{#if openDeleteModal}
	<dialog class="modal modal-open">
		<DeleteModal on:close={closeDeleteModal} on:confirm={deleteRecord} />
	</dialog>
{/if}
{#if _new == true}
	<Modal on:close={() => updateData()}>
		<Form {edit} {staticData} on:message={OpenAlertMessage} on:close={() => updateData()} />
	</Modal>
{/if}

{#if items}
	<div class="overflow-x-auto">
		<table class="table w-full">
			<thead>
				<tr>
					<th class="text-center text-lg">#</th>
					<th class="text-center text-lg">
						<div class="flex items-center justify-center">
							Número
							<button on:click={() => sortData('t_transfer_number')}>
								<SortIcon />
							</button>
						</div>
					</th>
					<th class="text-center text-lg">
						<div class="flex items-center justify-center">
							Fecha
							<button on:click={() => sortData('t_transfer_date')}>
								<SortIcon />
							</button>
						</div>
					</th>
					<th class="text-center text-lg">Origen</th>
					<th class="text-center text-lg">Destino</th>
					<th class="text-center text-lg">Responsable</th>
					{#if user.permissions != undefined && user.permissions.includes('transfers.create')}
						<th><button class="btn btn-primary" on:click={() => (_new = true)}>Agregar</button></th>
					{/if}
				</tr>
			</thead>
			<tbody>
				{#each items.data as transfer (transfer.id)}
					<tr class="hover">
						<td>{transfer.id}</td>
						<td class="text-center">{transfer.t_transfer_number}</td>
						<td class="text-center">{transfer.t_transfer_date}</td>
						<td class="text-center">{transfer.origin_desc ?? 'N/A'}</td>
						<td class="text-center">{transfer.destiny_desc ?? 'N/A'}</td>
						<td class="text-center">
							{#if transfer.person_id}
								{transfer.person_fname} {transfer.person_lastname}
							{:else}
								-
							{/if}
						</td>
						{#if user.permissions != undefined && user.permissions.includes('transfers.show')}
							<td>
								<button class="btn btn-info" on:click={() => router.visit(`/transfers/${transfer.id}`)}>
									Mostrar
								</button>
							</td>
							<td>
								<button class="btn btn-accent" on:click={() => printPdf(transfer.id)}>PDF</button>
							</td>
						{/if}
						{#if user.permissions != undefined && user.permissions.includes('transfers.destroy')}
							<td>
								<button class="btn btn-secondary" on:click={() => OpenDeleteModal(transfer.id)}>
									Anular
								</button>
							</td>
						{/if}
					</tr>
				{/each}
			</tbody>
		</table>
		<Pagination
			current_page={items.current_page}
			total_pages={items.last_page}
			{items_per_page}
			on:page={handlePage}
			on:row={handleRowsPerPage}
		/>
	</div>
{/if}
