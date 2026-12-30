<script>
    import { onMount, onDestroy } from "svelte";
    import { createEventDispatcher } from "svelte";
    export let options = []; // Lista de opciones
    export let placeholder = "Seleccionar...";
    export let name = "";
    export let selected = [];

    let open = false;
    let container;

    const dispatch = createEventDispatcher();

    function updateSelected() {
        dispatch("change", selected);
    }

    function toggleOption(option) {
        const exists = selected.some(
            (o) => String(o.value) === String(option.value),
        );
        if (exists) {
            selected = selected.filter(
                (o) => String(o.value) !== String(option.value),
            );
        } else {
            selected = [...selected, option];
        }
        updateSelected();
    }
    function toggleDropdown() {
        open = !open;
    }

    function handleClickOutside(e) {
        if (container && !container.contains(e.target)) {
            open = false;
        }
    }

    const isSelected = (option) =>
        selected.some((o) => String(o.value) === String(option.value));

    onMount(() => {
        document.addEventListener("click", handleClickOutside);
    });
    onDestroy(() => {
        document.removeEventListener("click", handleClickOutside);
    });
</script>

<div {name} class="relative w-full" bind:this={container}>
    <!-- Selector principal -->
    <button
        type="button"
        class="select-multiple-btn min-h-11"
        aria-expanded={open}
        aria-controls="{name}-options"
        on:click={toggleDropdown}
    >
        <span class="truncate text-left block">
            {#if selected.length > 0}
                {selected.map((val) => val.label).join(", ")}
            {:else}
                <span class="text-gray-400">{placeholder}</span>
            {/if}
        </span>
        <svg
            class="w-4 h-4 text-gray-500"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
        >
            <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M19 9l-7 7-7-7"
            />
        </svg>
    </button>
    {#if open}
        <!-- Lista de opciones -->
        <div
            id="{name}-options"
            class="absolute z-10 mt-1 w-full bg-white border border-gray-200 rounded-lg shadow-md max-h-48 overflow-auto"
        >
            {#each options as option}
                <label
                    class="flex min-h-11 items-center gap-2 px-3 py-2 text-sm cursor-pointer text-gray-700 hover:bg-gray-100"
                >
                    <input
                        type="checkbox"
                        checked={isSelected(option)}
                        on:change={() => toggleOption(option)}
                        class="rounded text-blue-600 focus:ring-blue-500"
                    />
                    <span>{option.label}</span>
                </label>
            {/each}
        </div>
    {/if}
</div>

<style>
    @reference "../../../css/app.css";

    /* Evita que la lista se cierre al hacer clic (si se usa fuera de un form) */
    /* button: focus + div; */
    /* div:hover {
        display: block;
    } */
    .select-multiple-btn {
        @apply w-full bg-gray-700 border border-gray-200 rounded-lg shadow-sm pl-3 pr-10 py-2 text-left cursor-pointer;
        placeholder: text-transparent;
        focus: outline-none;
        focus: ring-1;
        focus: ring-blue-500;
        focus: border-blue-500;
        sm: text-sm;
    }
</style>
