<script>
	// @ts-nocheck
	import { useForm } from '@inertiajs/svelte';
	import { createEventDispatcher } from 'svelte';
	import { Textfield } from '@components/FormComponents';

	const dispatch = createEventDispatcher();

	export let edit = false;
	export let item = null;
	export let staticData = null;

	const persons = staticData?.persons ?? [];

	let form = useForm({
		deposit_desc: item?.deposit_desc || '',
		deposit_code: item?.deposit_code || '',
		person_id: item?.person_id || '',
		deposit_is_main: item?.deposit_is_main ?? false,
		deposit_is_active: item?.deposit_is_active ?? true,
	});

	let selectedPerson = item?.person_id
		? {
				value: item.person_id,
				label: `${item.person_fname ?? ''} ${item.person_lastname ?? ''}`.trim(),
		  }
		: null;

	function close() {
		dispatch('close');
	}

	function selectPerson(event) {
		const value = event.target.value;
		form.person_id = value;
		selectedPerson = value
			? {
					value: Number(value),
					label: persons.find((p) => p.id === Number(value))?.name ?? '',
			  }
			: null;
	}

	function handleSubmit() {
		const options = {
			onSuccess: () => close(),
			onError: (errors) => console.error('Validation errors:', errors),
		};

		if (edit) {
			form.put(`/deposits/${item.id}`, options);
		} else {
			form.post('/deposits', options);
		}
	}
</script>

{#if edit == true}
	<h3 class="mb-4 text-center text-2xl">Actualizar Depósito</h3>
{:else}
	<h3 class="mb-4 text-center text-2xl">Crear Depósito</h3>
{/if}

<form on:submit|preventDefault={handleSubmit} class="grid grid-cols-2 gap-4">
	<Textfield
		label="Descripción"
		required={true}
		bind:value={form.deposit_desc}
		errors={form.errors?.deposit_desc ? { message: form.errors.deposit_desc } : null}
	/>
	<Textfield
		label="Código"
		bind:value={form.deposit_code}
		errors={form.errors?.deposit_code ? { message: form.errors.deposit_code } : null}
	/>

	<div class="max-w-sm space-y-3 mb-2">
		<label class="block text-sm font-medium" for="deposit-person">Responsable</label>
		<select
			id="deposit-person"
			class="peer p-4 block w-full border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500"
			value={form.person_id ?? ''}
			on:change={selectPerson}
		>
			<option value="">General (sin responsable)</option>
			{#each persons as person}
				<option value={person.id}>{person.name} {person.document ? `(${person.document})` : ''}</option>
			{/each}
		</select>
		{#if form.errors?.person_id}
			<span class="mt-2 text-sm text-red-500 block">{form.errors.person_id}</span>
		{/if}
	</div>

	<div class="max-w-sm space-y-3 mb-2">
		<label class="flex items-center gap-2">
			<input type="checkbox" class="checkbox" bind:checked={form.deposit_is_main} />
			<span class="label-text">Es el depósito principal (local)</span>
		</label>
		<label class="flex items-center gap-2">
			<input type="checkbox" class="checkbox" bind:checked={form.deposit_is_active} />
			<span class="label-text">Activo</span>
		</label>
	</div>

	{#if form.errors?.general}
		<p class="col-span-2 text-sm text-red-500">{form.errors.general}</p>
	{/if}

	<div class="col-span-2 flex gap-2 mt-4">
		<button class="btn btn-primary" type="submit" disabled={form.processing}>
			{form.processing ? 'Guardando...' : 'Guardar'}
		</button>
		<button class="btn btn-secondary" type="button" on:click={close}>Cancelar</button>
	</div>
</form>
