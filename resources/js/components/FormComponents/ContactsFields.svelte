<script>
	import { createEventDispatcher } from 'svelte';
	import { Textfield } from '@components/FormComponents';

	export let contacts = [];
	export let contactTypes = [];

	const dispatch = createEventDispatcher();

	function addContact() {
		contacts = [...contacts, { contact_type_id: '', contact_value: '' }];
		dispatch('change', contacts);
	}

	function removeContact(index) {
		contacts = contacts.filter((_, i) => i !== index);
		dispatch('change', contacts);
	}

	function updateContact(index, field, value) {
		contacts = contacts.map((contact, i) => (i === index ? { ...contact, [field]: value } : contact));
		dispatch('change', contacts);
	}

	function typeName(typeId) {
		return contactTypes.find((t) => t.id === Number(typeId))?.cont_type_desc ?? '';
	}
</script>

<div class="col-span-2 space-y-2">
	<div class="flex items-center justify-between">
		<span class="text-sm font-medium">Contactos</span>
		<button type="button" class="btn btn-sm btn-outline" on:click={addContact}>Agregar contacto</button>
	</div>

	{#if contacts.length === 0}
		<p class="text-sm text-gray-500">Sin contactos registrados.</p>
	{/if}

	{#each contacts as contact, index}
		<div class="flex items-end gap-2">
			<div class="max-w-sm space-y-3 mb-2 flex-1">
				<label class="block text-sm font-medium" for="contact-type-{index}">Tipo</label>
				<select
					id="contact-type-{index}"
					class="peer p-4 block w-full border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500"
					value={contact.contact_type_id ?? ''}
					on:change={(event) => updateContact(index, 'contact_type_id', event.target.value)}
				>
					<option value="">Seleccionar...</option>
					{#each contactTypes as type}
						<option value={type.id}>{type.cont_type_desc}</option>
					{/each}
				</select>
			</div>
			<Textfield
				label="Valor"
				value={contact.contact_value ?? ''}
				raw={true}
				onChange={(value) => updateContact(index, 'contact_value', value)}
			/>
			<button
				type="button"
				class="btn btn-sm btn-error mb-2"
				title="Quitar {typeName(contact.contact_type_id)}"
				on:click={() => removeContact(index)}
			>
				Quitar
			</button>
		</div>
	{/each}
</div>
