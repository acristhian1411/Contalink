<script>
    // @ts-nocheck
    import axios from "axios";
    import { onMount } from "svelte";
    import { createEventDispatcher } from "svelte";
    import { Textfield } from "@components/FormComponents";
    import Form from "@pages/ProofPayments/form.svelte";

    const dispatch = createEventDispatcher();
    let id = 0;
    let paymentTypeDesc = "";
    export let edit;
    export let item;
    let errors = null;
    let saving = false;
    let proofPaymentState = { payments: [], removedIds: [] };

    function close() {
        dispatch("close");
    }

    function OpenAlertMessage(event) {
        dispatch("message", event.detail);
    }

    onMount(() => {
        if (edit == true) {
            id = item.id;
            paymentTypeDesc = item.paymentTypeDesc;
            proofPaymentState = {
                payments: (item.proofPayments ?? []).map((p) => ({
                    id: p.id,
                    proof_payment_desc: p.proof_payment_desc,
                    removed: false,
                })),
                removedIds: [],
            };
        }
    });

    function handleCreateObject(event) {
        event.preventDefault();
        saving = true;
        axios
            .post(`/payment-types`, {
                payment_type_desc: paymentTypeDesc,
            })
            .then((res) => {
                let detail = {
                    detail: {
                        type: "success",
                        message: res.data.message,
                    },
                };
                OpenAlertMessage(detail);
                close();
            })
            .catch((err) => {
                errors = err.response?.data?.details
                    ? err.response.data.details
                    : null;
                let detail = {
                    detail: {
                        type: "delete",
                        message:
                            err.response?.data?.message ??
                            "No se pudo crear el registro",
                    },
                };
                OpenAlertMessage(detail);
            })
            .finally(() => {
                saving = false;
            });
    }

    async function handleUpdateObject(event) {
        event.preventDefault();
        saving = true;
        try {
            const res = await axios.put(`/payment-types/${id}`, {
                payment_type_desc: paymentTypeDesc,
                proof_payments: proofPaymentState.payments
                    .filter((p) => !p.removed && p.proof_payment_desc.trim() !== "")
                    .map((p) => ({
                        id: p.id,
                        proof_payment_desc: p.proof_payment_desc.trim(),
                    })),
                removed_proof_payment_ids: proofPaymentState.removedIds,
            });
            OpenAlertMessage({
                detail: {
                    type: "success",
                    message: res.data.message,
                },
            });
            close();
        } catch (err) {
            errors = err.response?.data?.details ?? null;
            OpenAlertMessage({
                detail: {
                    type: "delete",
                    message:
                        err.response?.data?.message ??
                        "No se pudo actualizar el registro",
                },
            });
        } finally {
            saving = false;
        }
    }
</script>

{#if edit == true}
    <h3 class="mb-4 text-center text-2xl">Actualizar Tipos de pago</h3>
{:else}
    <h3 class="mb-4 text-center text-2xl">Crear Tipos de pago</h3>
{/if}
<form
    on:submit|preventDefault={edit == true
        ? handleUpdateObject
        : handleCreateObject}
>
    <Textfield
        errors={errors?.payment_type_desc
            ? { message: errors.payment_type_desc[0] }
            : null}
        bind:value={paymentTypeDesc}
        label="Descripción"
    />
    {#if edit == true}
        <div class="mt-4 mb-4">
            <Form
                payment_type_id={id}
                proof_payments={proofPaymentState.payments}
                on:change={(e) => (proofPaymentState = e.detail)}
            />
        </div>
    {/if}
    <button class="btn btn-primary" type="submit" disabled={saving}>
        {saving ? "Guardando..." : "Guardar"}
    </button>
    <button class="btn btn-secondary" type="button" on:click={close}>Cancelar</button>
</form>
