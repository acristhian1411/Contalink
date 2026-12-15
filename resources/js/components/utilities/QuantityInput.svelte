<script>
	// @ts-nocheck

	import { createEventDispatcher } from 'svelte';

	export let quantity;
	export let step = '1';
	export let label = 'Cantidad';
	export let saving = false;

	const dispatch = createEventDispatcher();

	function save() {
		dispatch('save');
	}
</script>

<div class="flex flex-col items-center">
	<input
		type="number"
		class="input input-bordered input-sm w-28 text-center"
		min="0"
		{step}
		aria-label={label}
		bind:value={quantity}
		on:input={() => dispatch('input', quantity)}
		on:keydown={(e) => e.key === 'Enter' && save()}
	/>
	<button
		class="btn btn-xs btn-success mt-1"
		on:click={save}
		disabled={saving}
		aria-label={`Guardar ${label}`}
	>
		{saving ? '...' : '✓'}
	</button>
</div>
