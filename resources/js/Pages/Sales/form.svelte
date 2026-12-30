<script>
    import { onDestroy, onMount } from "svelte";
    import { useForm } from "@inertiajs/svelte";
    import axios from "axios";
    import { SearchIcon } from "@components/Icons/";
    import { formatNumber } from "@components/utilities/NumberFormat.js";
    import { SearchPersons, SelectMultiple, ProductCombobox } from "@components/FormComponents";
    import { Modal } from "@components/utilities";
    import { Alert } from "@components/Alerts/";
    import ClientForm from "@pages/Clients/form.svelte";
    import { registerHelpGuides } from "@components/Commons/helpGuides.js";
    import HelpButton from "@components/Commons/HelpButton.svelte";

    export let staticData;
    export let userContext;
    export let userId;
    export let formConfig;
    export let mode = "create";
    export let edit = mode === "edit";
    export let item = null;
    export let autoStartGuide = true;

    const { paymentTypes } = staticData;
    const { userTills } = userContext;
    const { saleNumber, defaultDate } = formConfig;

    let form = useForm({
        person_id: item?.person_id || "",
        sale_date: item?.sale_date || defaultDate,
        sale_number: item?.sale_number || saleNumber,
        till_id: userTills.length === 1 ? userTills[0].id : item?.till_id || "",
        sale_details: item?.sale_details || [],
        proofPayments: item?.proofPayments || [],
    });

    let saleDetails = (item?.sale_details || []).map(normalizeDetail);
    let paymentTypesProcessed = paymentTypes.map((type) => ({
        label: type.paymentTypeDesc,
        value: type.id,
        proof_payments: type.proofPayments ?? [],
    }));
    let paymentTypesSelected = [];
    let proofPaymentTypes = item?.proofPayments || [];
    let paymentSelectorKey = 0;
    let selectedClientIndex = -1;
    let clientId = item?.person_id || "";
    let clientLabel = getClientLabel(item?.person);
    let clientSearch = clientLabel;
    let clientResults = [];
    let clientsLoading = false;
    let showClientResults = false;
    let productSearch = "";
    let showPersonSearchForm = false;
    let showClientForm = false;
    let openAlert = false;
    let alertMessage = "";
    let alertType = "";
    let productCombobox;
    let formElement;
    let clientSearchTimer;
    let clientSearchSequence = 0;
    let totals = { exenta: 0, five: 0, ten: 0, vat: 0, total: 0 };
    let receivedAmount = 0;
    let unregisterHelpGuides;

    $: totals = calculateTotals(saleDetails);
    $: receivedAmount = proofPaymentTypes.reduce(
        (sum, payment) => sum + (Number(payment.amount) || 0),
        0,
    );
    $: exceedsTotal = receivedAmount > totals.total;

    function normalizeDetail(detail) {
        const product = detail.product || detail;
        const ivaType = product.iva_type ?? product.ivaType;
        const measurementUnit =
            product.measurement_unit ?? product.measurementUnit;
        const percent =
            detail.iva_type_percent ??
            product.iva_type_percent ??
            ivaType?.iva_type_percent ??
            0;
        const allowsDecimals =
            detail.allows_decimals ??
            product.allows_decimals ??
            measurementUnit?.allows_decimals ??
            false;
        return {
            ...product,
            ...detail,
            id: detail.product_id ?? product.id ?? detail.id,
            product_name:
                detail.product_name ??
                product.product_name ??
                product.product_desc ??
                "Producto",
            product_selling_price: Number(
                detail.product_selling_price ??
                    detail.sd_amount ??
                    product.product_selling_price ??
                    0,
            ),
            quantity: Number(detail.quantity ?? detail.sd_qty ?? 1),
            iva_type_percent: Number(percent) || 0,
            iva_type_desc:
                detail.iva_type_desc ??
                product.iva_type_desc ??
                ivaType?.iva_type_desc ??
                "",
            product_quantity:
                detail.product_quantity ?? product.product_quantity,
            unit_name:
                detail.unit_name ??
                product.unit_name ??
                measurementUnit?.unit_name,
            unit_abbreviation:
                detail.unit_abbreviation ??
                product.unit_abbreviation ??
                measurementUnit?.unit_abbreviation,
            allows_decimals: [true, 1, "1", "t", "true"].includes(
                allowsDecimals,
            ),
        };
    }

    function getClientLabel(person) {
        if (!person) return "";
        return (
            person.person_corpname ||
            [person.person_fname, person.person_lastname]
                .filter(Boolean)
                .join(" ")
        );
    }

    function calculateTotals(details) {
        const subtotals = { exenta: 0, five: 0, ten: 0 };
        details.forEach((detail) => {
            const amount =
                (Number(detail.product_selling_price) || 0) *
                (Number(detail.quantity) || 0);
            const percent = Number(detail.iva_type_percent) || 0;
            if (percent === 5) subtotals.five += amount;
            else if (percent === 10) subtotals.ten += amount;
            else subtotals.exenta += amount;
        });

        const vat = subtotals.five / 21 + subtotals.ten / 11;
        return {
            ...subtotals,
            vat,
            total: subtotals.exenta + subtotals.five + subtotals.ten,
        };
    }

    function money(value) {
        return formatNumber(Math.round(Number(value) || 0)) || "0";
    }

    async function searchClients(term) {
        const requestId = ++clientSearchSequence;
        if (term.trim().length < 2) {
            clientResults = [];
            clientsLoading = false;
            return;
        }

        clientsLoading = true;
        try {
            const response = await axios.get("/persons/search", {
                params: { q: term.trim(), type: 2, limit: 8 },
                headers: { "X-Requested-With": "XMLHttpRequest" },
            });
            if (requestId === clientSearchSequence) {
                clientResults = response.data.data || [];
                selectedClientIndex = -1;
            }
        } catch (error) {
            if (requestId === clientSearchSequence) handleApiError(error);
        } finally {
            if (requestId === clientSearchSequence) clientsLoading = false;
        }
    }

    function handleClientInput() {
        clientSearchSequence++;
        selectedClientIndex = -1;
        if (clientSearch !== clientLabel) {
            clientId = "";
            form.person_id = "";
        }
        showClientResults = true;
        clearTimeout(clientSearchTimer);
        const term = clientSearch;
        if (term.trim().length < 2) {
            clientSearchSequence++;
            clientResults = [];
            clientsLoading = false;
            return;
        }
        clientResults = [];
        clientsLoading = true;
        clientSearchTimer = setTimeout(() => searchClients(term), 200);
    }

    function chooseClient(person, label = getClientLabel(person)) {
        clientId = person.id;
        form.person_id = person.id;
        clientLabel = label;
        clientSearch = label;
        clientResults = [];
        showClientResults = false;
        selectedClientIndex = -1;
    }

    function handleClientKeydown(event) {
        if (event.key === "Escape" && showClientResults) {
            event.preventDefault();
            showClientResults = false;
            selectedClientIndex = -1;
            return;
        }

        if (event.key === "ArrowDown" && clientResults.length) {
            event.preventDefault();
            showClientResults = true;
            selectedClientIndex = Math.min(
                selectedClientIndex + 1,
                clientResults.length - 1,
            );
        } else if (event.key === "ArrowUp" && clientResults.length) {
            event.preventDefault();
            showClientResults = true;
            selectedClientIndex =
                selectedClientIndex <= 0
                    ? clientResults.length - 1
                    : selectedClientIndex - 1;
        } else if (event.key === "Enter" && showClientResults) {
            event.preventDefault();
            const person =
                clientResults[selectedClientIndex] || clientResults[0];
            if (person) chooseClient(person);
        }
    }

    function selectClient(event) {
        const selected = event.detail;
        chooseClient(
            selected.person,
            selected.label || getClientLabel(selected.person),
        );
    }

    function handleProductSelect(event) {
        addDetail(event.detail);
    }

    function handleChangePaymentType(event) {
        paymentTypesSelected = event.detail || [];
        filterProofPaymentTypes();
    }

    function filterProofPaymentTypes() {
        const existing = new Map(
            proofPaymentTypes.map((payment) => [String(payment.value), payment]),
        );
        proofPaymentTypes = paymentTypes
            .filter((type) =>
                paymentTypesSelected.some(
                    (selected) => String(selected.value) === String(type.id),
                ),
            )
            .flatMap((type) =>
                (type.proofPayments ?? []).map((proof) => ({
                    ...existing.get(String(proof.id)),
                    label: proof.proof_payment_desc,
                    paymentTypeDesc: type.paymentTypeDesc,
                    value: proof.id,
                    amount: existing.get(String(proof.id))?.amount ?? 0,
                    td_pr_desc: existing.get(String(proof.id))?.td_pr_desc ?? "",
                })),
            );
    }

    function updatePayment(payment, field, value) {
        proofPaymentTypes = proofPaymentTypes.map((current) =>
            current.value === payment.value
                ? { ...current, [field]: value }
                : current,
        );
    }

    function updateDetail(detail, field, value) {
        const nextValue = value === "" ? "" : Number(value) || 0;
        saleDetails = saleDetails.map((current) =>
            current.id === detail.id
                ? { ...current, [field]: nextValue }
                : current,
        );
    }

    function addDetail(rawProduct) {
        const product = normalizeDetail(rawProduct);
        const index = saleDetails.findIndex(
            (detail) => String(detail.id) === String(product.id),
        );
        if (index >= 0) {
            const updated = [...saleDetails];
            const current = updated[index];
            const step = current.allows_decimals ? 0.1 : 1;
            updated[index] = {
                ...current,
                quantity: (Number(current.quantity) || 0) + step,
            };
            saleDetails = updated;
        } else {
            saleDetails = [...saleDetails, { ...product, quantity: 1 }];
        }
    }

    function removeDetail(id) {
        saleDetails = saleDetails.filter((detail) => detail.id !== id);
    }

    function openAlerts(message, type) {
        openAlert = true;
        alertType = type;
        alertMessage = message;
    }

    function closeAlert() {
        openAlert = false;
    }

    function handleApiError(error) {
        console.error("API Error:", error);
        openAlerts(
            error.response?.data?.message || "Error de conexión",
            "error",
        );
    }

    function getFieldError(field) {
        const error = form.errors?.[field];
        return Array.isArray(error) ? error[0] : error;
    }

    function isInlineValidationError(field) {
        return (
            ["person_id", "sale_date", "sale_number", "till_id", "sale_details", "proofPayments"].includes(field) ||
            /^sale_details\.\d+\.(product_id|sd_qty|sd_amount)$/.test(field) ||
            /^proofPayments\.\d+\.(value|amount)$/.test(field)
        );
    }

    function handleValidationErrors(errors) {
        const globalError = Object.entries(errors).find(
            ([field]) => !isInlineValidationError(field),
        );
        if (globalError) {
            const [, error] = globalError;
            openAlerts(
                Array.isArray(error) ? error[0] : error || "Error de validación",
                "error",
            );
        } else if (!Object.keys(errors).length) {
            openAlerts("Error de validación", "error");
        }
    }

    function resetForm() {
        form.reset();
        form.person_id = "";
        form.sale_date = defaultDate;
        form.sale_number = saleNumber;
        form.till_id = userTills.length === 1 ? userTills[0].id : "";
        saleDetails = [];
        proofPaymentTypes = [];
        paymentTypesSelected = [];
        paymentSelectorKey++;
        clientId = "";
        clientLabel = "";
        clientSearch = "";
        productSearch = "";
    }

    function OpenClientForm() {
        showClientForm = true;
    }

    function cancelSale() {
        if (
            (saleDetails.length || proofPaymentTypes.length) &&
            !window.confirm("Se perderán los datos de la venta. ¿Cancelar?")
        )
            return;
        window.history.back();
    }

    function handleSubmit() {
        if (receivedAmount > totals.total) {
            openAlerts(
                `El monto recibido (Gs. ${money(receivedAmount)}) supera el total de la venta (Gs. ${money(totals.total)}).`,
                "error",
            );
            return;
        }

        form.person_id = clientId;
        form.sale_details = saleDetails.map((detail) => ({
            product_id: detail.id,
            sd_qty: detail.quantity,
            sd_amount: detail.product_selling_price,
        }));
        form.proofPayments = proofPaymentTypes;

        const options = {
            onSuccess: () => {
                openAlerts(
                    edit
                        ? "Venta actualizada exitosamente"
                        : "Venta creada exitosamente",
                    "success",
                );
                if (!edit) resetForm();
            },
            onError: handleValidationErrors,
        };
        if (edit) form.put(`/sales/${item.id}`, options);
        else form.post("/sales", options);
    }

    function handleKeydown(event) {
        if (event.altKey && event.key.toLowerCase() === "g") {
            event.preventDefault();
            formElement?.requestSubmit();
        } else if (event.key === "F2") {
            event.preventDefault();
            productCombobox?.focus();
        } else if (event.key === "F9" && canSave) {
            event.preventDefault();
            formElement?.requestSubmit();
        }
    }

    function closeDropdowns(event) {
        if (!event.target.closest("[data-client-combo]"))
            showClientResults = false;
    }

    $: canSave =
        !form.processing &&
        saleDetails.length > 0 &&
        !!clientId &&
        !!form.till_id &&
        proofPaymentTypes.length > 0 &&
        !exceedsTotal;

    onMount(() => {
        window.addEventListener("keydown", handleKeydown);
        document.addEventListener("click", closeDropdowns);
        unregisterHelpGuides = registerHelpGuides([
            {
                id: "sales-create",
                title: "Registrar una venta",
                version: 1,
                autoStart: autoStartGuide,
                steps: [
                    {
                        element: '[data-testid="sales-guide-heading"]',
                        popover: {
                            title: "Registrar una venta",
                            description:
                                "Sigue estos pasos para completar la venta. Puedes avanzar o cerrar la guía cuando quieras.",
                        },
                    },
                    {
                        element: '[data-testid="sales-guide-client"]',
                        popover: {
                            title: "Selecciona el cliente",
                            description:
                                "Busca y elige un cliente. También puedes buscarlo en la ventana de selección o crear uno nuevo.",
                        },
                    },
                    {
                        element: "#sale-date",
                        popover: {
                            title: "Indica la fecha",
                            description:
                                "Confirma la fecha de la venta. La caja se selecciona en el siguiente paso.",
                        },
                    },
                    {
                        element: "#sale-till",
                        popover: {
                            title: "Selecciona la caja",
                            description:
                                "Elige la caja abierta que recibirá los pagos de esta venta.",
                        },
                    },
                    {
                        element: '[data-testid="sales-guide-products"]',
                        popover: {
                            title: "Agrega productos",
                            description:
                                "Busca por nombre o código y elige un resultado para incorporarlo a la venta.",
                        },
                    },
                    {
                        element: '[data-testid="sales-guide-details"]',
                        popover: {
                            title: "Revisa el detalle",
                            description:
                                "Ajusta cantidades y precios cuando corresponda, revisa el IVA mostrado y quita las líneas que no necesites.",
                        },
                    },
                    {
                        element: '[data-testid="sales-guide-totals"]',
                        popover: {
                            title: "Verifica los totales",
                            description:
                                "Revisa los subtotales, la liquidación de IVA y el total calculado.",
                        },
                    },
                    {
                        element: '[data-testid="sales-guide-payments"]',
                        popover: {
                            title: "Registra el pago",
                            description:
                                "Selecciona uno o varios tipos de pago. Completa los importes y referencias que aparezcan.",
                        },
                    },
                    {
                        element: '[data-testid="sales-guide-save"]',
                        popover: {
                            title: "Guarda la venta",
                            description:
                                "Cuando completes los campos requeridos, confirma el total a cobrar y guarda la venta.",
                        },
                    },
                ],
            },
        ]);
        if (edit && item?.proofPayments) {
            paymentTypesSelected = item.proofPayments.map((payment) => ({
                value: payment.payment_type_id,
                label:
                    payment.payment_type?.paymentTypeDesc ||
                    paymentTypes.find(
                        (type) =>
                            String(type.id) === String(payment.payment_type_id),
                    )?.paymentTypeDesc ||
                    "",
            }));
            filterProofPaymentTypes();
        }
        productCombobox?.focus();
    });

    onDestroy(() => {
        unregisterHelpGuides?.();
        window.removeEventListener("keydown", handleKeydown);
        document.removeEventListener("click", closeDropdowns);
        clearTimeout(clientSearchTimer);
    });
</script>

<svelte:head>
    <title>{edit ? "Actualizar Venta" : "Nueva Venta"}</title>
</svelte:head>

{#if showPersonSearchForm}
    <Modal on:close={() => (showPersonSearchForm = false)}>
        <SearchPersons
            label="Cliente"
            type="2"
            on:selectPerson={selectClient}
            on:close={() => (showPersonSearchForm = false)}
        />
    </Modal>
{/if}
{#if showClientForm}
    <Modal on:close={() => (showClientForm = false)}>
        <ClientForm
            on:ClientSelected={selectClient}
            from="sales"
            edit={false}
            on:close={() => (showClientForm = false)}
        />
    </Modal>
{/if}
{#if openAlert}
    <Alert {alertMessage} {alertType} on:close={closeAlert} />
{/if}

<form bind:this={formElement} on:submit|preventDefault={handleSubmit}>
    <header
        class="mb-5 flex flex-col items-stretch justify-between gap-3 sm:flex-row sm:items-center"
        data-testid="sales-guide-heading"
    >
        <div>
            <p class="text-sm opacity-60">
                Administración › Ventas › {edit ? "Editar" : "Nueva"}
            </p>
            <h1 class="text-2xl font-semibold">
                {edit ? "Actualizar venta" : "Nueva venta"}
            </h1>
        </div>
        <div class="flex items-center gap-2">
            {#if !autoStartGuide && userId}
                <HelpButton {userId} testId="help-button-modal" />
            {/if}
            <button class="btn btn-ghost min-h-11" type="button" on:click={cancelSale}>
                Cancelar venta
            </button>
        </div>
    </header>

    <section
        class="rounded-xl border border-base-300 bg-base-100 p-3 shadow-sm sm:p-6"
        aria-label="Datos de la venta"
    >
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div
                class="relative sm:col-span-2"
                data-client-combo
                data-testid="sales-guide-client"
            >
                <label class="mb-1 block text-sm font-medium" for="sale-client">
                    Cliente <span class="text-error">*</span>
                </label>
                <div class="flex gap-2">
                    <input
                        id="sale-client"
                        class="input input-bordered w-full"
                        class:input-error={form.errors?.person_id}
                        type="text"
                        autocomplete="off"
                        placeholder="Buscar por nombre o RUC"
                        bind:value={clientSearch}
                        on:input={handleClientInput}
                        on:focus={() => {
                            if (clientSearch.trim().length >= 2)
                                showClientResults = true;
                        }}
                        role="combobox"
                        aria-autocomplete="list"
                        aria-expanded={showClientResults}
                        aria-controls="sale-client-results"
                        aria-activedescendant={
                            showClientResults &&
                            selectedClientIndex >= 0 &&
                            clientResults.length
                            ? `sale-client-option-${clientResults[selectedClientIndex].id}`
                            : undefined}
                        on:keydown={handleClientKeydown}
                        required
                    />
                    <button
                        class="btn btn-square btn-primary min-h-11 min-w-11"
                        type="button"
                        aria-label="Buscar cliente"
                        on:click={() => (showPersonSearchForm = true)}
                    >
                        <SearchIcon />
                    </button>
                    <button
                        class="btn btn-square btn-outline min-h-11 min-w-11"
                        type="button"
                        aria-label="Crear cliente"
                        on:click={OpenClientForm}
                    >
                        +
                    </button>
                </div>
                {#if form.errors?.person_id}<p class="mt-1 text-sm text-error">
                        {form.errors.person_id}
                    </p>{/if}
                {#if showClientResults}
                    <div
                        class="absolute z-30 mt-1 max-h-64 w-full overflow-auto rounded-box border border-base-300 bg-base-100 shadow-xl"
                    >
                        <div
                            id="sale-client-results"
                            role="listbox"
                            aria-label="Resultados de clientes"
                        >
                            {#if clientsLoading}
                                <p class="p-3 text-sm opacity-70">
                                    Buscando clientes…
                                </p>
                            {:else if clientResults.length}
                                {#each clientResults as person, index (person.id)}
                                    <button
                                        id={`sale-client-option-${person.id}`}
                                        class="flex w-full items-center justify-between gap-3 p-3 text-left hover:bg-base-200"
                                        class:bg-base-200={selectedClientIndex === index}
                                        type="button"
                                        role="option"
                                        aria-selected={selectedClientIndex === index}
                                        on:mouseenter={() => (selectedClientIndex = index)}
                                        on:click={() => chooseClient(person)}
                                    >
                                        <span>{getClientLabel(person)}</span>
                                        <span class="text-sm opacity-60">
                                            {person.person_ruc ||
                                                person.person_idnumber ||
                                                ""}
                                        </span>
                                    </button>
                                {/each}
                            {:else if clientSearch.trim().length >= 2}
                                <p class="p-3 text-sm opacity-70">
                                    No se encontraron clientes.
                                </p>
                            {/if}
                        </div>
                        <button
                            class="w-full border-t border-base-300 p-3 text-left font-medium text-primary hover:bg-base-200"
                            type="button"
                            on:click={OpenClientForm}
                        >
                            + Nuevo cliente
                        </button>
                    </div>
                {/if}
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium" for="sale-number">
                    Factura Nº
                </label>
                <input
                    id="sale-number"
                    class="input input-bordered w-full"
                    value={form.sale_number}
                    readonly
                />
                <p class="mt-1 text-xs opacity-60">Se asigna al guardar</p>
                {#if form.errors?.sale_number}<p
                        class="mt-1 text-sm text-error"
                    >
                        {form.errors.sale_number}
                    </p>{/if}
            </div>

            <div data-testid="sales-guide-date">
                <label class="mb-1 block text-sm font-medium" for="sale-date">
                    Fecha <span class="text-error">*</span>
                </label>
                <input
                    id="sale-date"
                    class="input input-bordered w-full"
                    type="date"
                    bind:value={form.sale_date}
                    required
                />
                {#if form.errors?.sale_date}<p class="mt-1 text-sm text-error">
                        {form.errors.sale_date}
                    </p>{/if}
            </div>

            <div data-testid="sales-guide-till">
                <label class="mb-1 block text-sm font-medium" for="sale-till">
                    Caja <span class="text-error">*</span>
                </label>
                <select
                    id="sale-till"
                    class="select select-bordered w-full"
                    class:select-error={form.errors?.till_id}
                    bind:value={form.till_id}
                    required
                >
                    <option value="" disabled>Seleccione una caja</option>
                    {#each userTills as till (till.id)}
                        <option value={till.id}>{till.till_name}</option>
                    {/each}
                </select>
                {#if form.errors?.till_id}<p class="mt-1 text-sm text-error">
                        {form.errors.till_id}
                    </p>{/if}
                {#if !userTills.length}<p class="mt-1 text-sm text-warning">
                        No tenés cajas abiertas. Abrí una caja en la sección
                        Cajas para poder registrar ventas.
                    </p>{/if}
            </div>
        </div>
    </section>

    <section class="mt-6" aria-label="Productos">
        <h2 class="mb-2 text-lg font-semibold">Productos</h2>
        <div data-testid="sales-guide-products">
            <ProductCombobox
                bind:this={productCombobox}
                bind:search={productSearch}
                inputId="sale-product"
                on:select={handleProductSelect}
            />
        </div>

        {#if form.errors?.sale_details}<p class="mt-2 text-sm text-error">
                {form.errors.sale_details}
            </p>{/if}
        <div
            class="mt-3 rounded-xl border border-base-300 bg-base-100"
            data-testid="sales-guide-details"
        >
            <table class="table w-full sales-detail-table">
                <thead>
                    <tr>
                        <th class="w-28">Cant.</th>
                        <th>Producto</th>
                        <th class="w-24">IVA</th>
                        <th class="w-36 text-right">P. unitario</th>
                        <th class="w-36 text-right">Total</th>
                        <th class="w-24 text-right">
                            <span class="sr-only">Acciones</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {#each saleDetails as detail, index (detail.id)}
                        <tr>
                            <td data-label="Cantidad">
                                <span class="sales-cell-label">Cantidad</span>
                                <input
                                    class="input input-bordered input-sm min-h-11 w-full text-center sm:w-24"
                                    class:input-error={getFieldError(`sale_details.${index}.sd_qty`)}
                                    type="number"
                                    min={detail.allows_decimals ? "0.1" : "1"}
                                    step={detail.allows_decimals ? "0.1" : "1"}
                                    aria-label={`Cantidad de ${detail.product_name}`}
                                    aria-invalid={!!getFieldError(`sale_details.${index}.sd_qty`)}
                                    value={detail.quantity}
                                    on:input={(event) =>
                                        updateDetail(
                                            detail,
                                            "quantity",
                                            event.currentTarget.value,
                                        )}
                                />
                                {#if getFieldError(`sale_details.${index}.sd_qty`)}
                                    <p class="mt-1 text-xs text-error">
                                        {getFieldError(`sale_details.${index}.sd_qty`)}
                                    </p>
                                {/if}
                            </td>
                            <td data-label="Producto">
                                <span class="sales-cell-label">Producto</span>
                                <span class="block font-medium">
                                    {detail.product_name}
                                </span>
                                {#if getFieldError(`sale_details.${index}.product_id`)}
                                    <span class="mt-1 block text-xs text-error">
                                        {getFieldError(`sale_details.${index}.product_id`)}
                                    </span>
                                {/if}
                                {#if detail.unit_name}<span
                                        class="text-xs opacity-60"
                                    >
                                        {detail.unit_name}
                                    </span>{/if}
                            </td>
                            <td data-label="IVA">
                                <span class="sales-cell-label">IVA</span>
                                <span class="badge badge-ghost">
                                    {Number(detail.iva_type_percent)
                                        ? `${detail.iva_type_percent}%`
                                        : "Exenta"}
                                </span>
                            </td>
                            <td data-label="Precio unitario" class="text-right">
                                <span class="sales-cell-label">Precio unitario</span>
                                <input
                                    class="input input-bordered input-sm min-h-11 w-full text-right sm:w-32"
                                    class:input-error={getFieldError(`sale_details.${index}.sd_amount`)}
                                    type="number"
                                    min="0"
                                    step="1"
                                    aria-label={`Precio unitario de ${detail.product_name}`}
                                    aria-invalid={!!getFieldError(`sale_details.${index}.sd_amount`)}
                                    value={detail.product_selling_price}
                                    on:input={(event) =>
                                        updateDetail(
                                            detail,
                                            "product_selling_price",
                                            event.currentTarget.value,
                                        )}
                                />
                                {#if getFieldError(`sale_details.${index}.sd_amount`)}
                                    <p class="mt-1 text-xs text-error">
                                        {getFieldError(`sale_details.${index}.sd_amount`)}
                                    </p>
                                {/if}
                            </td>
                            <td data-label="Total" class="text-right font-semibold">
                                <span class="sales-cell-label">Total</span>
                                {money(
                                    Number(detail.product_selling_price) *
                                        Number(detail.quantity),
                                )}
                            </td>
                            <td data-label="Acciones" class="text-right">
                                <button
                                    class="btn btn-ghost btn-sm min-h-11 text-error"
                                    type="button"
                                    aria-label={`Quitar ${detail.product_name}`}
                                    on:click={() => removeDetail(detail.id)}
                                >
                                    Quitar
                                </button>
                            </td>
                        </tr>
                    {:else}
                        <tr class="sales-empty-row">
                            <td
                                colspan="6"
                                class="py-10 text-center text-sm opacity-60"
                                data-label="Productos"
                            >
                                <strong class="mb-1 block text-base-content">
                                    Todavía no hay productos
                                </strong>
                                Busca por nombre o escanea un código para agregar
                                el primero.
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>

        <div
            class="card mt-4 ml-auto max-w-md border border-base-300 bg-base-100 shadow-sm"
            aria-live="polite"
            data-testid="sales-guide-totals"
        >
            <div class="card-body gap-1 p-4">
                <div class="flex justify-between text-sm opacity-70">
                    <span>Subtotal exentas</span><span>
                        {money(totals.exenta)}
                    </span>
                </div>
                <div class="flex justify-between text-sm opacity-70">
                    <span>Subtotal 5%</span><span>{money(totals.five)}</span>
                </div>
                <div class="flex justify-between text-sm opacity-70">
                    <span>Subtotal 10%</span><span>{money(totals.ten)}</span>
                </div>
                <div class="flex justify-between text-sm opacity-70">
                    <span>Liquidación IVA (5% + 10%)</span><span>
                        {money(totals.vat)}
                    </span>
                </div>
                <div
                    class="mt-2 flex justify-between border-t border-base-300 pt-3 text-xl font-bold"
                >
                    <span>Total</span><span>Gs. {money(totals.total)}</span>
                </div>
            </div>
        </div>
    </section>

    <footer
        class="static z-20 -mx-2 mt-6 border-t border-base-300 bg-base-100/95 p-3 shadow-lg backdrop-blur sm:sticky sm:bottom-0 sm:-mx-6 sm:p-4 sm:px-6"
    >
        <div class="flex flex-col gap-3 xl:flex-row xl:items-end">
            <fieldset
                class="w-full xl:max-w-xs"
                data-testid="sales-guide-payments"
            >
                <legend class="mb-1 text-sm font-medium">
                    Tipo de pago <span class="text-error">*</span>
                </legend>
                {#key paymentSelectorKey}
                    <SelectMultiple
                        name="paymentTypes"
                        options={paymentTypesProcessed}
                        bind:selected={paymentTypesSelected}
                        placeholder="Seleccione los tipos de pago"
                        on:change={handleChangePaymentType}
                    />
                {/key}
                {#if form.errors?.proofPayments}<p
                        class="mt-1 text-sm text-error"
                    >
                        {form.errors.proofPayments}
                    </p>{/if}
            </fieldset>

            {#if proofPaymentTypes.length}
                <div
                    class="flex max-h-32 flex-1 flex-wrap gap-3 overflow-y-auto"
                >
                    {#each proofPaymentTypes as payment, index (payment.value)}
                        <div class="min-w-36 flex-1">
                            {#if getFieldError(`proofPayments.${index}.value`)}
                                <p class="mb-1 text-xs text-error">
                                    {getFieldError(`proofPayments.${index}.value`)}
                                </p>
                            {/if}
                            <label
                                class="mb-1 block text-xs opacity-70"
                                for={`payment-${payment.value}`}
                            >
                                Monto {payment.paymentTypeDesc}
                            </label>
                            <input
                                id={`payment-${payment.value}`}
                                class="input input-bordered input-sm w-full"
                                class:input-error={getFieldError(`proofPayments.${index}.amount`)}
                                type="number"
                                min="0"
                                step="0.01"
                                aria-invalid={!!getFieldError(`proofPayments.${index}.amount`)}
                                value={payment.amount}
                                on:input={(event) =>
                                    updatePayment(
                                        payment,
                                        "amount",
                                        event.currentTarget.value,
                                    )}
                            />
                            {#if getFieldError(`proofPayments.${index}.amount`)}
                                <p class="mt-1 text-xs text-error">
                                    {getFieldError(`proofPayments.${index}.amount`)}
                                </p>
                            {/if}
                            {#if payment.paymentTypeDesc !== "Efectivo"}
                                <input
                                    class="input input-bordered input-sm mt-1 w-full"
                                    type="text"
                                    aria-label={payment.label}
                                    placeholder={payment.label}
                                    value={payment.td_pr_desc}
                                    on:input={(event) =>
                                        updatePayment(
                                            payment,
                                            "td_pr_desc",
                                            event.currentTarget.value,
                                        )}
                                />
                            {/if}
                        </div>
                    {/each}
                </div>
            {/if}

            <div
                class="flex flex-col items-stretch gap-3 sm:flex-row sm:items-end sm:justify-between xl:ml-auto xl:justify-end"
            >
                {#if proofPaymentTypes.length}
                    <div class="text-left text-xs opacity-70 sm:text-right">
                        <span class="block">
                            Recibido: Gs. {money(receivedAmount)}
                        </span>
                        {#if receivedAmount < totals.total}<span
                                class="text-error"
                            >
                                Pendiente: Gs. {money(
                                    totals.total - receivedAmount,
                                )}
                            </span>{/if}
                        {#if exceedsTotal}<span class="block text-error">
                                Excede el total en Gs. {money(
                                    receivedAmount - totals.total,
                                )}
                            </span>{/if}
                    </div>
                {/if}
                <div
                    class="whitespace-nowrap text-left sm:text-right"
                    data-testid="sales-guide-save"
                >
                    <small class="block text-xs opacity-60">
                        Total a cobrar (Gs.)
                    </small>
                    <strong class="text-xl tabular-nums">
                        {money(totals.total)}
                    </strong>
                </div>
                <button
                    class="btn btn-primary min-h-11 w-full sm:min-w-36 sm:w-auto"
                    type="submit"
                    data-testid="sales-save-button"
                    disabled={!canSave}
                >
                    {form.processing ? "Guardando…" : "Guardar venta"}
                </button>
            </div>
        </div>
        {#if !proofPaymentTypes.length}<p class="mt-2 text-xs opacity-60">
                Selecciona un tipo de pago para guardar la venta. Atajos: F2
                buscar producto · F9 guardar.
            </p>{/if}
    </footer>
</form>
