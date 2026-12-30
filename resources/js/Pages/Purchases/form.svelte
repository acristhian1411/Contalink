<script>
    import { onMount, onDestroy } from "svelte";
    import { useForm } from "@inertiajs/svelte";
    import axios from "axios";
    import { formatNumber } from "@components/utilities/NumberFormat.js";
    import { SearchIcon } from "@components/Icons/";
    import {
        Autocomplete,
        SearchPersons,
        SelectMultiple,
    } from "@components/FormComponents";
    import { Modal } from "@components/utilities";
    import { Alert } from "@components/Alerts/";
    import DetailsTable from "./DetailsTable.svelte";
    import Form from "@pages/Providers/form.svelte";
    import { registerHelpGuides } from "@components/Commons/helpGuides.js";
    import HelpButton from "@components/Commons/HelpButton.svelte";

    // Props from Inertia pre-loading
    export let staticData;
    export let userContext;
    export let formConfig;
    export let mode = 'create';
    export let edit = mode === 'edit';
    export let item = null;
    export let autoStartGuide = true;
    export let userId = userContext?.user?.id;

    // Destructure static data from props
    const { paymentTypes, ivaTypes, measurementUnits, categories, brands, providers } = staticData;
    const { user, permissions, userTills } = userContext;
    const { purchaseNumber, defaultDate, validationRules, businessRules, tillAmounts } = formConfig;

    // Form state management with Inertia
    let form = useForm({
        person_id: item?.person_id || '',
        purchase_date: item?.purchase_date || defaultDate,
        purchase_number: item?.purchase_number || purchaseNumber,
        till_id: userTills.length === 1 ? userTills[0].id : (item?.till_id || ''),
        purchase_details: item?.purchase_details || [],
        proofPayments: item?.proofPayments || []
    });

    // UI state variables
    let tillsSelected = userTills.length === 1 ? 
        { value: userTills[0].id, label: userTills[0].till_name } : 
        (item ? { value: item.till_id, label: item.till?.till_name } : []);
    let tillsSearchTerm = userTills.length === 1 ? userTills[0].till_name : 
        (item?.till?.till_name || "");
    let paymentTypesProcessed = paymentTypes.map(x => ({
        label: x.paymentTypeDesc,
        value: x.id,
        proof_payments: x.proofPayments ?? [],
    }));
    let paymentTypesSelected = [];
    let proofPaymentTypes = [];
    let providersSelected = item?.person_id || '';
    let searchTermProviders = item?.person?.person_fname ? 
        `${item.person.person_fname} ${item.person.person_lastname}` : '';
    let showPersonSearchForm = false;
    let showProviderForm = false;
    let modal = false;
    let openAlert = false;
    let alertMessage = "";
    let alertType = "";
    let purchaseDetails = item?.purchase_details || [];
    let formElement;

    $: purchaseDetails;
    $: purchaseTotal = purchaseDetails.reduce(
        (total, detail) =>
            total +
            (Number(detail.product_cost_price) || 0) *
                (Number(detail.quantity) || 0),
        0,
    );
    $: receivedTotal = proofPaymentTypes.reduce(
        (total, payment) => total + (parseInt(payment.amount, 10) || 0),
        0,
    );
    let unregisterHelpGuides;

    // Dynamic data functions (using protected APIs)
    async function searchProviders(searchTerm) {
        if (searchTerm.length < 3) return [];
        
        try {
            const response = await axios.get('/persons/search', {
                params: { q: searchTerm, type: 1, limit: 8 },
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            return response.data.data;
        } catch (error) {
            handleApiError(error);
            return [];
        }
    }

    function handleChangePaymentType(event) {
        paymentTypesSelected = event.detail;
        filterProofPaymentTypes();
    }

    /**
     * Función para seleccionar el proveedor
     * @param {event} item
     * @returns {void}
     */
    function selectProvider(item) {
        providersSelected = item.detail.person.id;
        searchTermProviders = item.detail.label;
        form.person_id = item.detail.person.id;
    }

    // Alert and error handling
    function closeAlert() {
        openAlert = false;
    }
    
    function openAlerts(message, type) {
        openAlert = true;
        alertType = type;
        alertMessage = message;
    }

    function handleApiError(error) {
        console.error('API Error:', error);
        if (error.response?.data?.message) {
            openAlerts(error.response.data.message, 'error');
        } else {
            openAlerts('Error de conexión', 'error');
        }
    }

    function OpenAlertMessage(event) {
        openAlerts(event.detail.message, event.detail.type);
    }

    function money(value) {
        return formatNumber(value) || "0";
    }

    function handleValidationErrors(errors) {
        const firstError = Object.values(errors)[0];
        if (Array.isArray(firstError)) {
            openAlerts(firstError[0], 'error');
        } else {
            openAlerts('Error de validación', 'error');
        }
    }

    /**
     * Función para seleccionar el proveedor desde búsqueda
     * @param {event} item
     * @returns {void}
     */
    function selectPerson(item) {
        providersSelected = item.detail.person.id;
        searchTermProviders = item.detail.label;
        form.person_id = item.detail.person.id;
    }

    function OpenPersonSearchForm() {
        showPersonSearchForm = true;
    }

    function ClosePersonSearchForm() {
        showPersonSearchForm = false;
    }

    function OpenProviderForm() {
        showProviderForm = true;
    }
    function CloseProviderForm() {
        showProviderForm = false;
    }

    function handleKeydown(e) {
        if (e.altKey && e.key === "g") {
            e.preventDefault();
            formElement?.requestSubmit();
        }
    }
    onMount(() => {
        window.addEventListener("keydown", handleKeydown);

        unregisterHelpGuides = registerHelpGuides([
            {
                id: "purchases-create",
                title: "Registrar una compra",
                version: 1,
                autoStart: autoStartGuide,
                steps: [
                    {
                        element: '[data-testid="purchases-guide-heading"]',
                        popover: {
                            title: "Registrar una compra",
                            description:
                                "Completa los datos de la compra, revisa los productos y registra sus pagos. Puedes cerrar la guía cuando quieras.",
                        },
                    },
                    {
                        element: '[data-testid="purchases-guide-provider"]',
                        popover: {
                            title: "Selecciona el proveedor",
                            description:
                                "Busca o selecciona el proveedor de esta compra.",
                        },
                    },
                    {
                        element: '[data-testid="purchases-guide-info"]',
                        popover: {
                            title: "Completa los datos",
                            description:
                                "Confirma el número de factura y la fecha de compra.",
                        },
                    },
                    {
                        element: '[data-testid="purchases-guide-till"]',
                        popover: {
                            title: "Selecciona la caja",
                            description:
                                "Elige la caja disponible para registrar el pago de la compra.",
                        },
                    },
                    {
                        element: '[data-testid="purchases-guide-products"]',
                        popover: {
                            title: "Agrega productos",
                            description:
                                "Abre el selector para buscar productos y añadirlos al detalle.",
                        },
                    },
                    {
                        element: '[data-testid="purchases-guide-details"]',
                        popover: {
                            title: "Revisa el detalle",
                            description:
                                "Comprueba las cantidades y los costos de los productos agregados.",
                        },
                    },
                    {
                        element: '[data-testid="purchases-guide-total"]',
                        popover: {
                            title: "Verifica el total",
                            description:
                                "El importe se calcula con las cantidades y los costos del detalle.",
                        },
                    },
                    {
                        element: '[data-testid="purchases-guide-payments"]',
                        popover: {
                            title: "Registra el pago",
                            description:
                                "Selecciona los tipos de pago y completa los importes o referencias que correspondan.",
                        },
                    },
                    {
                        element: '[data-testid="purchases-guide-save"]',
                        popover: {
                            title: "Guarda la compra",
                            description:
                                "Cuando completes los campos requeridos, guarda la compra.",
                        },
                    },
                ],
            },
        ]);
        
        // Initialize form with pre-loaded data
        if (edit && item) {
            purchaseDetails = item.purchase_details || [];
            if (item.proofPayments) {
                // Reconstruct payment types and proof payments from existing data
                paymentTypesSelected = item.proofPayments.map(pp => ({
                    value: pp.payment_type_id,
                    label: pp.payment_type?.paymentTypeDesc || 'Unknown'
                }));
                filterProofPaymentTypes();
            }
        }
    });
    onDestroy(() => {
        unregisterHelpGuides?.();
        window.removeEventListener("keydown", handleKeydown);
    });

    function OpenModal() {
        modal = true;
    }

    function CloseModal() {
        modal = false;
    }

    function filterProofPaymentTypes() {
        if (paymentTypesSelected != null && paymentTypesSelected.length > 0) {
            proofPaymentTypes = paymentTypes
                .filter((x) =>
                    paymentTypesSelected.some((pt) => pt.value === x.id),
                )
                .flatMap((x) =>
                    (x.proofPayments ?? []).map((p) => ({
                        label: p.proof_payment_desc,
                        paymentTypeDesc: x.paymentTypeDesc,
                        value: p.id,
                        amount: 0,
                        td_pr_desc: "",
                    })),
                );
        } else {
            proofPaymentTypes = [];
        }
    }

    // Form submission with Inertia
    function handleSubmit() {
        // Validate till amount before submission
        if (tillAmounts && tillsSelected.value) {
            const totalAmount = purchaseDetails.reduce(
                (acc, curr) => acc + (curr.product_cost_price * curr.quantity), 0
            );
            const availableAmount = tillAmounts[tillsSelected.value] || 0;
            
            if (totalAmount > availableAmount) {
                openAlerts(`La caja no tiene fondos suficientes. Disponible: $${availableAmount.toFixed(2)}, Requerido: $${totalAmount.toFixed(2)}`, 'error');
                return;
            }
        }

        // Update form data with current values
        form.person_id = providersSelected;
        form.till_id = tillsSelected.value;
        form.purchase_details = purchaseDetails.map((x) => ({
            product_id: x.id,
            pd_qty: x.quantity,
            pd_amount: x.product_cost_price,
        }));
        form.proofPayments = proofPaymentTypes;

        if (edit) {
            form.put(`/purchases/${item.id}`, {
                onSuccess: (page) => {
                    openAlerts('Compra actualizada exitosamente', 'success');
                },
                onError: (errors) => {
                    handleValidationErrors(errors);
                }
            });
        } else {
            form.post('/purchases', {
                onSuccess: (page) => {
                    openAlerts('Compra creada exitosamente', 'success');
                    resetForm();
                },
                onError: (errors) => {
                    handleValidationErrors(errors);
                }
            });
        }
    }

    function resetForm() {
        form.reset();
        purchaseDetails = [];
        proofPaymentTypes = [];
        paymentTypesSelected = [];
        tillsSelected = userTills.length === 1 ? 
            { value: userTills[0].id, label: userTills[0].till_name } : [];
        providersSelected = '';
        searchTermProviders = "";
        tillsSearchTerm = userTills.length === 1 ? userTills[0].till_name : "";
        form.purchase_number = formConfig.purchaseNumber;
    }

    function addDetail(item) {
        let details = purchaseDetails;
        if (details.filter((x) => x.id === item.id).length > 0) {
            let itemIdx = details.findIndex((x) => x.id === item.id);
            if (details[itemIdx].quantity == item.quantity) {
                details[itemIdx].quantity =
                    parseInt(details[itemIdx].quantity) + 1;
            } else {
                details[itemIdx].quantity = item.quantity;
            }
        } else {
            details.push(item);
        }
        purchaseDetails = details;
    }

    function removeDetail(item) {
        let newItem = purchaseDetails;
        let itemIdx = newItem.findIndex((x) => x.id === item.id);
        newItem.splice(itemIdx, 1);
        purchaseDetails = newItem;
    }
</script>

{#if showPersonSearchForm == true}
    <Modal on:close={() => ClosePersonSearchForm()}>
        <SearchPersons
            label="Proveedor"
            type="1"
            on:selectPerson={selectPerson}
            on:close={() => ClosePersonSearchForm()}
        />
    </Modal>
{/if}
{#if showProviderForm == true}
    <Modal on:close={() => CloseProviderForm()}>
        <Form
            on:providerSelected={selectProvider}
            from={"purchases"}
            edit={false}
            on:message={OpenAlertMessage}
            on:close={() => CloseProviderForm()}
        />
    </Modal>
{/if}
{#if modal == true}
    <Modal on:close={() => CloseModal()}>
        <DetailsTable
            {edit}
            on:close={() => CloseModal()}
            on:checked={(event) => addDetail(event.detail)}
            on:remove={(event) => removeDetail(event.detail)}
        />
    </Modal>
{/if}
{#if openAlert}
    <Alert {alertMessage} {alertType} on:close={closeAlert} />
{/if}
<svelte:head>
    <title>{edit == true ? "Actualizar Compra" : "Nueva Compra"}</title>
</svelte:head>
<form
    bind:this={formElement}
    on:submit|preventDefault={handleSubmit}
    data-testid="purchases-form"
    class="pb-0 sm:pb-28"
>
    <header
        class="mb-5 flex flex-wrap items-center justify-between gap-3"
        data-testid="purchases-guide-heading"
    >
        <div>
            <p class="text-sm opacity-60">Administración › Compras › {edit ? "Editar" : "Nueva"}</p>
            <h1 class="text-2xl font-semibold">
                {edit ? "Actualizar compra" : "Nueva compra"}
            </h1>
        </div>
        <div class="flex items-center gap-2">
            {#if !autoStartGuide && userId}
                <HelpButton {userId} testId="help-button-modal" />
            {/if}
            <button
                class="btn btn-ghost"
                type="button"
                on:click={() => history.back()}
                data-testid="purchases-cancel"
            >
                Cancelar compra
            </button>
        </div>
    </header>

    <section
        class="rounded-xl border border-base-300 bg-base-100 p-4 shadow-sm sm:p-6"
        aria-label="Datos de la compra"
    >
        <h2 class="mb-4 text-lg font-semibold">Proveedor y datos de compra</h2>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="sm:col-span-2" data-testid="purchases-guide-provider">
                <label class="mb-1 block text-sm font-medium" for="purchase-provider">
                    Proveedor <span class="text-error">*</span>
                </label>
                <div class="flex gap-2">
                    <input
                        id="purchase-provider"
                        class="input input-bordered w-full"
                        class:input-error={form.errors?.person_id}
                        type="text"
                        autocomplete="off"
                        bind:value={searchTermProviders}
                        required
                        aria-invalid={!!form.errors?.person_id}
                    />
                    <button
                        class="btn btn-square btn-primary"
                        type="button"
                        aria-label="Buscar proveedor"
                        on:click={OpenPersonSearchForm}
                    >
                        <SearchIcon />
                    </button>
                    <button
                        class="btn btn-square btn-outline"
                        type="button"
                        aria-label="Crear proveedor"
                        on:click={OpenProviderForm}
                    >
                        +
                    </button>
                </div>
                {#if form.errors?.person_id}
                    <p class="mt-1 text-sm text-error">{form.errors.person_id}</p>
                {/if}
            </div>

            <div data-testid="purchases-guide-info">
                <label class="mb-1 block text-sm font-medium" for="purchase-number">
                    Número de factura <span class="text-error">*</span>
                </label>
                <input
                    id="purchase-number"
                    class="input input-bordered w-full"
                    class:input-error={form.errors?.purchase_number}
                    type="text"
                    bind:value={form.purchase_number}
                    required
                    aria-invalid={!!form.errors?.purchase_number}
                />
                {#if form.errors?.purchase_number}
                    <p class="mt-1 text-sm text-error">{form.errors.purchase_number}</p>
                {/if}
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium" for="purchase-date">
                    Fecha <span class="text-error">*</span>
                </label>
                <input
                    id="purchase-date"
                    class="input input-bordered w-full"
                    class:input-error={form.errors?.purchase_date}
                    type="date"
                    bind:value={form.purchase_date}
                    required
                    aria-invalid={!!form.errors?.purchase_date}
                />
                {#if form.errors?.purchase_date}
                    <p class="mt-1 text-sm text-error">{form.errors.purchase_date}</p>
                {/if}
            </div>

            <div class="sm:col-span-2 xl:col-span-2" data-testid="purchases-guide-till">
                <Autocomplete
                    errors={form.errors?.till_id ? { message: form.errors.till_id } : null}
                    label="Caja"
                    bind:item_selected={tillsSelected}
                    items={userTills.map((till) => ({
                        label: `${till.till_name} (Disponible: $${tillAmounts?.[till.id]?.toFixed(2) || "0.00"})`,
                        value: till.id,
                    }))}
                    searchTerm={tillsSearchTerm}
                    showDropdown={false}
                    loading={false}
                    filterdItem={userTills}
                />
                {#if !userTills.length}
                    <p class="mt-1 text-sm text-warning">
                        No tenés cajas abiertas. Abrí una caja en la sección Cajas para poder registrar compras.
                    </p>
                {/if}
            </div>
        </div>
    </section>

    <section class="mt-6" aria-label="Productos de la compra">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold">Productos</h2>
                <p class="text-sm opacity-60">Agrega los artículos y revisa sus costos y cantidades.</p>
            </div>
            <div data-testid="purchases-guide-products">
                <button
                    type="button"
                    class="btn btn-primary"
                    on:click={OpenModal}
                    data-testid="purchases-add-products"
                >
                    Agregar productos
                </button>
            </div>
        </div>

        {#if form.errors?.purchase_details}
            <p class="mb-2 text-sm text-error">{form.errors.purchase_details}</p>
        {/if}
        <div
            class="overflow-x-auto rounded-xl border border-base-300 bg-base-100"
            data-testid="purchases-guide-details"
        >
            {#if purchaseDetails.length}
            <table class="table min-w-170">
                <thead>
                    <tr>
                        <th class="w-28">Cant.</th>
                        <th>Producto</th>
                        <th class="w-24">IVA</th>
                        <th class="w-36 text-right">Costo unitario</th>
                        <th class="w-36 text-right">Total</th>
                        <th class="w-24"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                    {#each purchaseDetails as detail, index (detail.id)}
                        <tr>
                            <td>
                                <input
                                    class="input input-bordered input-sm w-24 text-center"
                                    type="number"
                                    step="any"
                                    value={detail.quantity}
                                    aria-label={`Cantidad de ${detail.product_name}`}
                                    data-testid={`purchase-quantity-${detail.id}`}
                                    on:input={(event) => {
                                        detail.quantity = event.currentTarget.value;
                                        purchaseDetails = [...purchaseDetails];
                                    }}
                                />
                                {#if form.errors?.quantity}
                                    <p class="mt-1 text-xs text-error">{form.errors.quantity}</p>
                                {/if}
                            </td>
                            <td>
                                <span class="block font-medium">{detail.product_name}</span>
                                {#if detail.unit_name}
                                    <span class="text-xs opacity-60">{detail.unit_name}</span>
                                {/if}
                            </td>
                            <td>
                                <span class="badge badge-ghost">
                                    {Number(detail.iva_type_percent) ? `${detail.iva_type_percent}%` : "Exenta"}
                                </span>
                            </td>
                            <td class="text-right">
                                <input
                                    class="input input-bordered input-sm w-32 text-right"
                                    type="number"
                                    step="any"
                                    value={detail.product_cost_price}
                                    aria-label={`Costo unitario de ${detail.product_name}`}
                                    data-testid={`purchase-cost-${detail.id}`}
                                    on:input={(event) => {
                                        detail.product_cost_price = event.currentTarget.value;
                                        purchaseDetails = [...purchaseDetails];
                                    }}
                                />
                                {#if form.errors?.product_cost_price}
                                    <p class="mt-1 text-xs text-error">{form.errors.product_cost_price}</p>
                                {/if}
                            </td>
                            <td class="text-right font-semibold">
                                {money(
                                    (Number(detail.product_cost_price) || 0) *
                                        (Number(detail.quantity) || 0),
                                )}
                            </td>
                            <td class="text-right">
                                <button
                                    class="btn btn-ghost btn-sm text-error"
                                    type="button"
                                    aria-label={`Quitar ${detail.product_name}`}
                                    on:click={() => removeDetail(detail)}
                                >
                                    Quitar
                                </button>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
            {:else}
                <div class="p-8 text-center text-sm opacity-60">
                    <strong class="mb-1 block text-base-content">Todavía no hay productos</strong>
                    Usa “Agregar productos” para incorporar el primero.
                </div>
            {/if}
        </div>

        <div
            class="card mt-4 ml-auto max-w-md border border-base-300 bg-base-100 shadow-sm"
            aria-live="polite"
            data-testid="purchases-guide-total"
        >
            <div class="card-body gap-1 p-4">
                <div class="flex justify-between text-sm opacity-70">
                    <span>Productos</span><span>{purchaseDetails.length}</span>
                </div>
                <div class="mt-2 flex justify-between border-t border-base-300 pt-3 text-xl font-bold">
                    <span>Total de compra</span><span>{money(purchaseTotal)}</span>
                </div>
            </div>
        </div>
    </section>

    <footer
        class="static bottom-0 z-20 -mx-4 mt-6 border-t border-base-300 bg-base-100/95 p-4 shadow-lg backdrop-blur sm:sticky sm:-mx-6 sm:px-6"
    >
        <div class="flex flex-col gap-3 xl:flex-row xl:items-end">
            <fieldset class="w-full xl:max-w-xs" data-testid="purchases-guide-payments">
                <legend class="mb-1 text-sm font-medium">
                    Tipo de pago <span class="text-error">*</span>
                </legend>
                <SelectMultiple
                    name="paymentTypes"
                    options={paymentTypesProcessed}
                    placeholder="Seleccione los tipos de pago"
                    on:change={handleChangePaymentType}
                />
                {#if form.errors?.proofPayments}
                    <p class="mt-1 text-sm text-error">{form.errors.proofPayments}</p>
                {/if}
            </fieldset>

            {#if proofPaymentTypes.length}
                <div class="flex max-h-32 flex-1 flex-wrap gap-3 overflow-y-auto">
                    {#each proofPaymentTypes as payment (payment.value)}
                        <div class="min-w-36 flex-1">
                            <label class="mb-1 block text-xs opacity-70" for={`purchase-payment-${payment.value}`}>
                                Monto {payment.paymentTypeDesc}
                            </label>
                            <input
                                id={`purchase-payment-${payment.value}`}
                                class="input input-bordered input-sm w-full"
                                type="number"
                                min="0"
                                step="0.01"
                                bind:value={payment.amount}
                            />
                            {#if form.errors?.amount}
                                <p class="mt-1 text-xs text-error">{form.errors.amount}</p>
                            {/if}
                            {#if payment.paymentTypeDesc !== "Efectivo"}
                                <input
                                    class="input input-bordered input-sm mt-1 w-full"
                                    type="text"
                                    aria-label={payment.label}
                                    placeholder={payment.label}
                                    bind:value={payment.td_pr_desc}
                                />
                                {#if form.errors?.td_pr_desc}
                                    <p class="mt-1 text-xs text-error">{form.errors.td_pr_desc}</p>
                                {/if}
                            {/if}
                        </div>
                    {/each}
                </div>
            {/if}

            <div class="flex items-end justify-between gap-4 xl:ml-auto xl:justify-end">
                {#if proofPaymentTypes.length}
                    <div class="text-right text-xs opacity-70">
                        <span class="block">Recibido: {money(receivedTotal)}</span>
                        {#if receivedTotal < purchaseTotal}
                            <span class="text-error">Pendiente: {money(purchaseTotal - receivedTotal)}</span>
                        {/if}
                        {#if receivedTotal > purchaseTotal}
                            <span class="block text-warning">Excede el total en {money(receivedTotal - purchaseTotal)}</span>
                        {/if}
                    </div>
                {/if}
                <div class="whitespace-nowrap text-right" data-testid="purchases-guide-save">
                    <small class="block text-xs opacity-60">Total</small>
                    <strong class="text-xl tabular-nums">{money(purchaseTotal)}</strong>
                </div>
                <button
                    class="btn btn-primary min-w-36"
                    type="submit"
                    data-testid="purchases-save-button"
                    disabled={form.processing}
                >
                    {form.processing ? "Guardando…" : "Guardar compra"}
                </button>
            </div>
        </div>
        {#if !proofPaymentTypes.length}
            <p class="mt-2 text-xs opacity-60">Selecciona un tipo de pago para guardar la compra.</p>
        {/if}
    </footer>
</form>
