<script>
    import { createEventDispatcher } from "svelte";
    import { Textfield } from "@components/FormComponents";

    const dispatch = createEventDispatcher();

    export let payment_type_id = null;
    export let proof_payments = [];

    let nextKey = 1;
    let removedIds = [];

    // Normaliza las filas que llegan del padre (id => existente, id null => nueva)
    function normalize(rows) {
        return (rows ?? []).map((row) => ({
            id: row.id ?? null,
            proof_payment_desc: row.proof_payment_desc ?? "",
            removed: row.removed ?? false,
            _key: row._key ?? `existing-${row.id}`,
        }));
    }

    let payments = normalize(proof_payments);

    // Sincroniza si el padre reemplaza el array (p. ej. tras una recarga)
    $: if (proof_payments && payments.length === 0 && proof_payments.length > 0) {
        payments = normalize(proof_payments);
    }

    function emitChange() {
        dispatch("change", {
            payments: payments.map((p) => ({
                id: p.id,
                proof_payment_desc: p.proof_payment_desc,
                removed: p.removed,
            })),
            removedIds,
        });
    }

    function addPayment() {
        payments = [
            ...payments,
            {
                id: null,
                proof_payment_desc: "",
                removed: false,
                _key: `new-${nextKey++}`,
            },
        ];
        emitChange();
    }

    function removePayment(index) {
        const target = payments[index];
        if (target.id !== null && target.id !== undefined) {
            // Fila existente: se marca para eliminar al guardar
            payments = payments.map((p, i) =>
                i === index ? { ...p, removed: true } : p,
            );
            if (!removedIds.includes(target.id)) {
                removedIds = [...removedIds, target.id];
            }
        } else {
            // Fila nueva: se quita del arreglo
            payments = payments.filter((_, i) => i !== index);
        }
        emitChange();
    }

    function restorePayment(index) {
        const target = payments[index];
        payments = payments.map((p, i) =>
            i === index ? { ...p, removed: false } : p,
        );
        removedIds = removedIds.filter((id) => id !== target.id);
        emitChange();
    }

    function handleInput(index) {
        emitChange();
    }

    export function getState() {
        return {
            payments: payments.map((p) => ({
                id: p.id,
                proof_payment_desc: p.proof_payment_desc,
                removed: p.removed,
            })),
            removedIds,
        };
    }
</script>

<div class="space-y-2">
    <div class="flex items-center justify-between">
        <h4 class="text-sm font-semibold opacity-80">Comprobantes</h4>
        <button
            class="btn btn-sm btn-primary"
            type="button"
            on:click={addPayment}
        >
            Agregar
        </button>
    </div>

    {#if payments.length === 0}
        <p class="text-xs opacity-60">
            Sin comprobantes. Usá "Agregar" para crear uno.
        </p>
    {/if}

    {#each payments as item, i (item._key)}
        {#if !item.removed}
            <div class="flex items-end gap-2">
                <div class="grow">
                    <Textfield
                        raw={true}
                        label="Comprobante"
                        required={true}
                        type="text"
                        bind:value={item.proof_payment_desc}
                        onChange={() => handleInput(i)}
                    />
                </div>
                <button
                    class="btn btn-secondary"
                    type="button"
                    on:click={() => removePayment(i)}
                >
                    Eliminar
                </button>
            </div>
        {:else}
            <div
                class="flex items-center justify-between rounded border border-error/40 bg-error/10 px-3 py-2 text-sm"
            >
                <span class="opacity-80">
                    "{item.proof_payment_desc}" se eliminará al guardar.
                </span>
                <button
                    class="btn btn-xs btn-ghost"
                    type="button"
                    on:click={() => restorePayment(i)}
                >
                    Deshacer
                </button>
            </div>
        {/if}
    {/each}
</div>
