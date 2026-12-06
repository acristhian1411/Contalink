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

	let openAlert = false;
	let _new = false;
	let edit = false;
	let item = null;
	let search_param = filters.search ?? '';
	let openDeleteModal = false;
	let alertMessage = '';
	let alertType = '';
	let id = 0;
	let orderBy = filters.sort_by ?? 'deposit_desc';
	let order = filters.order ?? 'asc';
	let items_per_page = String(items.per_page);

	function updateData() {
		router.reload({ only: ['items', 'filters'] });
		closeModal();
	}

	function visit(params = {}) {
		const query = {
			search: search_param || undefined,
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
				OpenAlertMessage({ detail: { type: 'delete', message: 'Registro eliminado correctamente' } });
				closeDeleteModal();
			},
		});
	}

	function openEditModal(data) {
		edit = true;
		item = data;
		_new = false;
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
</script>

<h3 class="mb-4 text-center text-2xl">Depósitos</h3>
<div class="flex justify-center">
	<label class="input input-bordered flex items-center gap-2">
		<input type="text" class="grow" placeholder="Buscar" bind:value={search_param} on:change={search} />
		<SearchIcon />
	</label>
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
{#if edit == true}
	<Modal on:close={() => updateData()}>
		<Form {edit} {item} {staticData} on:message={OpenAlertMessage} on:close={() => updateData()} />
	</Modal>
{/if}

{#if items}
	<div class="overflow-x-auto">
		<table class="table w-full">
			<thead>
				<tr>
					<th class="text-center text-lg">id</th>
					<th class="text-center text-lg">
						<div class="flex items-center justify-center">
							Descripción
							<button on:click={() => sortData('deposit_desc')}>
								<SortIcon />
							</button>
						</div>
					</th>
					<th class="text-center text-lg">
						<div class="flex items-center justify-center">
							Código
							<button on:click={() => sortData('deposit_code')}>
								<SortIcon />
							</button>
						</div>
					</th>
					<th class="text-center text-lg">Responsable</th>
					<th class="text-center text-lg">Tipo</th>
					{#if user.permissions != undefined && user.permissions.includes('deposits.create')}
						<th><button class="btn btn-primary" on:click={() => (_new = true)}>Agregar</button></th>
					{/if}
				</tr>
			</thead>
			<tbody>
				{#each items.data as deposit (deposit.id)}
					<tr class="hover">
						<td>{deposit.id}</td>
						<td class="text-center">{deposit.deposit_desc}</td>
						<td class="text-center">{deposit.deposit_code ?? '-'}</td>
						<td class="text-center">
							{#if deposit.person_id}
								{deposit.person_fname} {deposit.person_lastname}
							{:else}
								<span class="text-gray-500">General</span>
							{/if}
						</td>
						<td class="text-center">
							{#if deposit.deposit_is_main}
								<span class="badge badge-primary">Local</span>
							{:else if deposit.deposit_is_active}
								<span class="badge badge-success">Activo</span>
							{:else}
								<span class="badge badge-ghost">Inactivo</span>
							{/if}
						</td>
						{#if user.permissions != undefined && user.permissions.includes('deposits.show')}
							<td>
								<button class="btn btn-info" on:click={() => router.visit(`/deposits/${deposit.id}`)}>
									Mostrar
								</button>
							</td>
						{/if}
						{#if user.permissions != undefined && user.permissions.includes('deposits.update')}
							<td>
								<button class="btn btn-warning" on:click={() => openEditModal(deposit)}>Editar</button>
							</td>
						{/if}
						{#if user.permissions != undefined && user.permissions.includes('deposits.destroy')}
							<td>
								<button class="btn btn-secondary" on:click={() => OpenDeleteModal(deposit.id)}>Eliminar</button>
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
